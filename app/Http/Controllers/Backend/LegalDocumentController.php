<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Services\AiChatService;
use App\Services\DocumentTextExtractor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LegalDocumentController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'legal_document';
        parent::__construct();

        $user = auth('web')->user();
        if (
            $user && !$user->isSuperAdmin()
            && !Gate::allows('legal_document')
            && !Gate::allows('investment_guide')
        ) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $hasTable = Schema::hasTable('legal_documents');
        $keyword = trim((string) $request->input('keyword', ''));
        $level = $request->input('level', 'all');
        $docType = $request->input('doc_type', 'all');
        $status = $request->input('status', 'all');
        $permission = $request->input('permission', 'all');

        $documents = collect();
        $expiringSoonCount = 0;
        $stats = ['total' => 0, 'active' => 0, 'expired' => 0, 'expiring_soon' => 0];

        if ($hasTable) {
            // Tự động chuyển hết hiệu lực nếu đã qua expired_date
            LegalDocument::where('status', 'active')
                ->whereNotNull('expired_date')
                ->whereDate('expired_date', '<', now()->toDateString())
                ->update(['status' => 'expired']);

            $stats['total'] = LegalDocument::count();
            $stats['active'] = LegalDocument::where('status', 'active')->count();
            $stats['expired'] = LegalDocument::where('status', 'expired')->count();
            $expiringSoonCount = LegalDocument::where('status', 'active')
                ->whereNotNull('expired_date')
                ->whereDate('expired_date', '>=', now()->toDateString())
                ->whereDate('expired_date', '<=', now()->addDays(30)->toDateString())
                ->count();
            $stats['expiring_soon'] = $expiringSoonCount;

            $q = LegalDocument::with(['replacedBy:id,doc_number,title', 'creator:id,name'])
                ->withCount('versions')
                ->orderByDesc('updated_at');

            if ($keyword !== '') {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('doc_number', 'like', "%{$keyword}%")
                        ->orWhere('title', 'like', "%{$keyword}%")
                        ->orWhere('issuing_agency', 'like', "%{$keyword}%")
                        ->orWhere('summary', 'like', "%{$keyword}%")
                        ->orWhere('extracted_text', 'like', "%{$keyword}%");
                });
            }
            if ($level !== 'all') {
                $q->where('level', $level);
            }
            if ($docType !== 'all') {
                $q->where('doc_type', $docType);
            }
            if ($permission !== 'all') {
                $q->where('download_permission', $permission);
            }
            if ($status === 'expiring_soon') {
                $q->where('status', 'active')
                    ->whereNotNull('expired_date')
                    ->whereDate('expired_date', '>=', now()->toDateString())
                    ->whereDate('expired_date', '<=', now()->addDays(30)->toDateString());
            } elseif (in_array($status, ['active', 'expired'], true)) {
                $q->where('status', $status);
            }

            $documents = $q->paginate(15)->withQueryString();
        }

        return view('backend.legal_document.index', compact(
            'documents',
            'stats',
            'expiringSoonCount',
            'keyword',
            'level',
            'docType',
            'status',
            'permission',
            'hasTable'
        ));
    }

    public function create()
    {
        $document = new LegalDocument([
            'level' => 'city',
            'doc_type' => 'decision',
            'status' => 'active',
            'download_permission' => 'public',
        ]);
        $otherDocuments = LegalDocument::orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get(['id', 'doc_number', 'title']);

        return view('backend.legal_document.form', compact('document', 'otherDocuments'));
    }

    public function edit(LegalDocument $document)
    {
        $document->load(['versions.creator:id,name', 'replacedBy:id,doc_number,title']);
        $otherDocuments = LegalDocument::where('id', '!=', $document->id)
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get(['id', 'doc_number', 'title']);

        return view('backend.legal_document.form', compact('document', 'otherDocuments'));
    }

    public function save(Request $request, DocumentTextExtractor $extractor, ?LegalDocument $document = null)
    {
        $isNew = !$document || !$document->exists;
        $user = auth('web')->user();

        $validated = $request->validate([
            'doc_number' => 'required|string|max:120',
            'title' => 'required|string|max:500',
            'level' => 'required|in:central,city,sector',
            'doc_type' => 'required|in:law,resolution,decree,decision,circular,directive,other',
            'issuing_agency' => 'nullable|string|max:255',
            'issued_date' => 'nullable|date',
            'effective_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
            'status' => 'required|in:active,expired',
            'replaced_by_id' => 'nullable|exists:legal_documents,id',
            'download_permission' => 'required|in:public,logged_in,internal',
            'summary' => 'nullable|string|max:5000',
            'extracted_text' => 'nullable|string',
            'change_note' => 'nullable|string|max:500',
            'document_file' => ($isNew ? 'nullable' : 'nullable') . '|file|mimes:pdf,docx,doc,txt|max:25600',
        ], [
            'doc_number.required' => 'Vui lòng nhập số hiệu văn bản.',
            'title.required' => 'Vui lòng nhập tên / trích yếu văn bản.',
            'document_file.mimes' => 'Tệp đính kèm chỉ hỗ trợ định dạng PDF, DOCX, DOC hoặc TXT.',
            'document_file.max' => 'Dung lượng tệp tối đa 25MB.',
        ]);

        // Tránh tự tham chiếu chính mình làm văn bản thay thế
        if (!$isNew && !empty($validated['replaced_by_id']) && (int) $validated['replaced_by_id'] === (int) $document->id) {
            $validated['replaced_by_id'] = null;
        }

        $filePath = $isNew ? null : $document->file_path;
        $fileName = $isNew ? null : $document->file_name;
        $fileSize = $isNew ? 0 : (int) $document->file_size;
        $fileExt = $isNew ? null : $document->file_ext;
        $extractedText = array_key_exists('extracted_text', $validated) && $validated['extracted_text'] !== null
            ? trim((string) $validated['extracted_text'])
            : ($isNew ? '' : (string) $document->extracted_text);

        $ocrWarning = $isNew ? null : $document->ocr_warning;

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
            $storedName = date('Ymd_His_') . Str::random(10) . '.' . $ext;
            $storedPath = $file->storeAs('legal_documents', $storedName, 'local');

            $filePath = $storedPath;
            $fileName = $file->getClientOriginalName();
            $fileSize = (int) $file->getSize();
            $fileExt = $ext;

            // Tự động trích xuất text toàn văn từ file PDF/DOCX/TXT vừa upload (bọc try/catch tránh lỗi 500)
            $absPath = Storage::disk('local')->path($storedPath);
            $autoText = '';
            try {
                $autoText = $extractor->extract($absPath, $ext);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('LegalDocument PDF extract failed: ' . $e->getMessage(), [
                    'file' => $fileName,
                ]);
            }
            if (mb_strlen(trim($autoText), 'UTF-8') >= 20) {
                $extractedText = $autoText;
                $ocrWarning = null;
            } elseif (mb_strlen(trim($extractedText), 'UTF-8') < 20) {
                // Báo lỗi OCR rõ ràng cho BTV, không lập chỉ mục rỗng âm thầm
                $ocrWarning = 'Tệp đính kèm không trích xuất được nội dung văn bản (có thể là file scan dạng ảnh hoặc PDF mã hóa). Vui lòng thực hiện OCR hoặc nhập nội dung toàn văn thủ công để đảm bảo tìm kiếm toàn văn và lập chỉ mục AI.';
            } else {
                $ocrWarning = null;
            }
        } elseif (mb_strlen(trim($extractedText)) >= 20) {
            $ocrWarning = null;
        }

        $data = [
            'doc_number' => trim($validated['doc_number']),
            'title' => trim($validated['title']),
            'level' => $validated['level'],
            'doc_type' => $validated['doc_type'],
            'issuing_agency' => trim((string) ($validated['issuing_agency'] ?? '')) ?: null,
            'issued_date' => $validated['issued_date'] ?? null,
            'effective_date' => $validated['effective_date'] ?? null,
            'expired_date' => $validated['expired_date'] ?? null,
            'status' => $validated['status'],
            'replaced_by_id' => $validated['replaced_by_id'] ?? null,
            'download_permission' => $validated['download_permission'],
            'summary' => trim((string) ($validated['summary'] ?? '')) ?: null,
            'extracted_text' => $extractedText !== '' ? $extractedText : null,
            'ocr_warning' => $ocrWarning,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'file_ext' => $fileExt,
            'updated_by' => $user?->id,
        ];

        if ($isNew) {
            $baseSlug = Str::slug($data['doc_number'] . '-' . Str::limit($data['title'], 80, '')) ?: 'van-ban';
            $slug = $baseSlug;
            $i = 1;
            while (LegalDocument::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . (++$i);
            }
            $data['slug'] = $slug;
            $data['version_number'] = 1;
            $data['created_by'] = $user?->id;

            $document = LegalDocument::create($data);
        } else {
            $data['version_number'] = ((int) $document->version_number) + 1;
            $document->update($data);
        }

        // Lưu lịch sử phiên bản văn bản
        LegalDocumentVersion::create([
            'legal_document_id' => $document->id,
            'version_number' => $document->version_number,
            'change_note' => trim((string) ($validated['change_note'] ?? '')) ?: ($isNew ? 'Tạo mới văn bản' : 'Cập nhật thông tin / tệp văn bản'),
            'snapshot' => [
                'doc_number' => $document->doc_number,
                'title' => $document->title,
                'level' => $document->level,
                'doc_type' => $document->doc_type,
                'status' => $document->status,
                'download_permission' => $document->download_permission,
                'effective_date' => optional($document->effective_date)->toDateString(),
                'expired_date' => optional($document->expired_date)->toDateString(),
                'replaced_by_id' => $document->replaced_by_id,
                'file_name' => $document->file_name,
            ],
            'created_by' => $user?->id,
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => $isNew ? 'legal_doc_create' : 'legal_doc_update',
            'model_type' => LegalDocument::class,
            'model_id' => $document->id,
            'changes' => [
                'doc_number' => $document->doc_number,
                'version' => $document->version_number,
                'status' => $document->status,
                'download_permission' => $document->download_permission,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Đồng bộ tự động sang kho tri thức AI Chatbot (hoặc gỡ khỏi AI nếu Hết hiệu lực / Nội bộ)
        $aiSyncMsg = $this->syncDocumentWithAi($document);

        $redirect = redirect()->route('backend_legal_document_edit', $document->id)
            ->with('success', ($isNew ? 'Đã thêm mới văn bản pháp lý thành công!' : "Đã cập nhật văn bản (phiên bản v{$document->version_number}).") . ($aiSyncMsg ? " ({$aiSyncMsg})" : ''));

        if (!empty($ocrWarning)) {
            $redirect->with('ocr_warning', $ocrWarning);
        }

        return $redirect;
    }

    public function syncAi(LegalDocument $document)
    {
        $msg = $this->syncDocumentWithAi($document);
        return redirect()->back()->with('success', 'Kết quả đồng bộ AI: ' . $msg);
    }

    protected function syncDocumentWithAi(LegalDocument $document): string
    {
        if (!Schema::hasColumn('legal_documents', 'ai_sync_status')) {
            return '';
        }

        try {
            $aiService = app(AiChatService::class);
        } catch (\Throwable $e) {
            return 'Chưa cấu hình AiChatService';
        }

        // Nếu văn bản đã Hết hiệu lực hoặc là tài liệu Nội bộ -> gỡ khỏi ngữ cảnh AI
        if ($document->status !== 'active' || $document->download_permission === 'internal') {
            if (!empty($document->ai_doc_id)) {
                try {
                    $aiService->deleteKnowledgeDoc((string) $document->ai_doc_id);
                } catch (\Throwable $e) {
                    // Tiếp tục đánh dấu removed
                }
            }
            $document->update([
                'ai_doc_id' => null,
                'ai_sync_status' => 'removed',
                'ai_synced_at' => now(),
                'ai_sync_error' => null,
            ]);
            return $document->status !== 'active'
                ? 'Đã gỡ khỏi ngữ cảnh AI do văn bản hết hiệu lực'
                : 'Không đẩy lên AI do văn bản thuộc mức Nội bộ';
        }

        // Không đẩy chỉ mục rỗng sang AI nếu file scan lỗi OCR và chưa có text
        $fullText = trim((string) $document->extracted_text);
        $summaryText = trim((string) $document->summary);
        if ($fullText === '' && $summaryText === '' && !$document->file_path) {
            $document->update([
                'ai_sync_status' => 'skipped',
                'ai_sync_error' => 'Chưa có nội dung toàn văn hoặc tệp đính kèm để lập chỉ mục AI.',
            ]);
            return 'Bỏ qua đồng bộ AI do chưa có nội dung văn bản';
        }

        try {
            // Xóa bản vector cũ trên AI trước khi đẩy bản mới để tránh trùng lặp
            if (!empty($document->ai_doc_id)) {
                try {
                    $aiService->deleteKnowledgeDoc((string) $document->ai_doc_id);
                } catch (\Throwable $e) {
                    // Ignore old doc delete errors
                }
            }

            $publicUrl = route('legal_documents.show', $document->slug);
            $aiTitle = $document->doc_number . ' - ' . $document->title;

            if ($fullText !== '' || $summaryText !== '') {
                $composedText = "Số hiệu văn bản: {$document->doc_number}\n"
                    . "Tên văn bản: {$document->title}\n"
                    . "Cấp ban hành: {$document->level_label}\n"
                    . "Loại văn bản: {$document->doc_type_label}\n"
                    . ($document->issuing_agency ? "Cơ quan ban hành: {$document->issuing_agency}\n" : '')
                    . ($document->effective_date ? "Ngày hiệu lực: {$document->effective_date->format('d/m/Y')}\n" : '')
                    . "Đường dẫn tra cứu trên Cổng: {$publicUrl}\n\n"
                    . ($summaryText !== '' ? "Tóm tắt:\n{$summaryText}\n\n" : '')
                    . ($fullText !== '' ? "Nội dung toàn văn:\n{$fullText}" : '');

                $resp = $aiService->createKnowledgeFromText([
                    'title' => $aiTitle,
                    'text' => $composedText,
                    'language' => 'vi',
                    'summary_mode' => 'none',
                ]);
            } else {
                $absPath = Storage::disk('local')->path($document->file_path);
                $resp = $aiService->createKnowledgeFromPath($absPath, $document->file_name ?: basename($absPath), [
                    'title' => $aiTitle,
                    'language' => 'vi',
                    'summary_mode' => 'none',
                ]);
            }

            if ($resp && $resp->successful()) {
                $body = $resp->json() ?? [];
                $aiDocId = (string) ($body['doc_id'] ?? $body['document_id'] ?? $body['id'] ?? $body['job_id'] ?? '');
                $document->update([
                    'ai_doc_id' => $aiDocId !== '' ? $aiDocId : $document->ai_doc_id,
                    'ai_sync_status' => 'synced',
                    'ai_synced_at' => now(),
                    'ai_sync_error' => null,
                ]);
                return 'Đã đồng bộ kho tri thức AI';
            }

            $err = 'AI API HTTP ' . ($resp ? $resp->status() : 'N/A') . ': ' . mb_substr((string) ($resp ? $resp->body() : ''), 0, 250);
            $document->update([
                'ai_sync_status' => 'failed',
                'ai_sync_error' => $err,
            ]);
            return 'Đồng bộ AI chưa thành công (có thể bấm Đồng bộ lại sau)';
        } catch (\Throwable $e) {
            $document->update([
                'ai_sync_status' => 'failed',
                'ai_sync_error' => mb_substr($e->getMessage(), 0, 300),
            ]);
            return 'Lỗi kết nối dịch vụ AI (đã lưu để đồng bộ lại sau)';
        }
    }

    public function markExpired(Request $request, LegalDocument $document)
    {
        $user = auth('web')->user();
        $document->update([
            'status' => 'expired',
            'expired_date' => $document->expired_date ?: now()->toDateString(),
            'version_number' => ((int) $document->version_number) + 1,
            'updated_by' => $user?->id,
        ]);

        // Gỡ khỏi ngữ cảnh AI Chatbot nhưng giữ nguyên trên web + lịch sử truy vết
        $this->syncDocumentWithAi($document);

        LegalDocumentVersion::create([
            'legal_document_id' => $document->id,
            'version_number' => $document->version_number,
            'change_note' => 'Đánh dấu Hết hiệu lực',
            'snapshot' => [
                'doc_number' => $document->doc_number,
                'title' => $document->title,
                'status' => 'expired',
                'expired_date' => optional($document->expired_date)->toDateString(),
            ],
            'created_by' => $user?->id,
            'created_at' => now(),
        ]);

        return redirect()->back()->with('success', "Đã đánh dấu hết hiệu lực văn bản {$document->doc_number}.");
    }

    public function download(LegalDocument $document)
    {
        if (!$document->file_path || !Storage::disk('local')->exists($document->file_path)) {
            return redirect()->back()->withErrors(['msg' => 'Tệp đính kèm không tồn tại trên máy chủ.']);
        }
        $document->increment('download_count');
        return Storage::disk('local')->download($document->file_path, $document->file_name ?: basename($document->file_path));
    }

    public function delete(Request $request, LegalDocument $document)
    {
        $user = auth('web')->user();
        $id = $document->id;
        $docNumber = $document->doc_number;

        if (!empty($document->ai_doc_id)) {
            try {
                app(AiChatService::class)->deleteKnowledgeDoc((string) $document->ai_doc_id);
            } catch (\Throwable $e) {
                // Continue deleting local record
            }
        }

        if ($document->file_path && Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }
        $document->versions()->delete();
        $document->delete();

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'legal_doc_delete',
            'model_type' => LegalDocument::class,
            'model_id' => $id,
            'changes' => ['doc_number' => $docNumber],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('backend_legal_document_index')->with('success', "Đã xóa văn bản {$docNumber}.");
    }
}
