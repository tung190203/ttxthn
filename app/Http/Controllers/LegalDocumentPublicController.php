<?php

namespace App\Http\Controllers;

use App\Models\LegalDocument;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LegalDocumentPublicController extends Controller
{
    public function index(Request $request)
    {
        // Tạm ẩn Thư viện văn bản pháp lý trên giao diện công khai theo yêu cầu TTXT (CMS /backend/legal-documents vẫn hoạt động bình thường)
        abort(404);
        $setting = Setting::getAllSetting();
        $setting['meta_title'] = 'Thư viện văn bản pháp lý';

        $keyword = trim((string) $request->input('q', ''));
        $level = $request->input('level', 'all');
        $docType = $request->input('doc_type', 'all');
        $status = $request->input('status', 'all');

        $isAdmin = Auth::guard('web')->check();
        $documents = collect();

        if (Schema::hasTable('legal_documents')) {
            $q = LegalDocument::with(['replacedBy:id,doc_number,title,slug'])
                ->orderByRaw("FIELD(status, 'active', 'expired')")
                ->orderByDesc('issued_date')
                ->orderByDesc('id');

            // Tài liệu nội bộ chỉ hiển thị cho cán bộ CMS
            if (!$isAdmin) {
                $q->whereIn('download_permission', ['public', 'logged_in']);
            }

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
            if (in_array($status, ['active', 'expired'], true)) {
                $q->where('status', $status);
            }

            $documents = $q->paginate(12)->withQueryString();
        }

        return view('frontend.home.legal_documents', compact(
            'setting',
            'documents',
            'keyword',
            'level',
            'docType',
            'status'
        ));
    }

    public function show(string $slug)
    {
        abort(404);

        $setting = Setting::getAllSetting();
        $document = LegalDocument::with(['replacedBy:id,doc_number,title,slug', 'replaces:id,doc_number,title,slug', 'versions.creator:id,name'])
            ->where('slug', $slug)
            ->firstOrFail();

        if ($document->download_permission === 'internal' && !Auth::guard('web')->check()) {
            abort(403, 'Văn bản này chỉ dành cho nội bộ quản trị.');
        }

        $document->increment('view_count');
        $setting['meta_title'] = $document->doc_number . ' - ' . $document->title;

        $canDownload = $this->canCurrentUserDownload($document);

        return view('frontend.home.legal_document_detail', compact(
            'setting',
            'document',
            'canDownload'
        ));
    }

    public function download(string $slug)
    {
        abort(404);

        $document = LegalDocument::where('slug', $slug)->firstOrFail();

        if ($document->download_permission === 'internal' && !Auth::guard('web')->check()) {
            abort(403, 'Tài liệu nội bộ chỉ dành cho cán bộ quản trị CMS.');
        }

        if ($document->download_permission === 'logged_in' && !Auth::guard('guest')->check() && !Auth::guard('web')->check()) {
            return redirect()->route('legal_documents.show', $document->slug)
                ->with('error', 'Vui lòng đăng nhập tài khoản Nhà đầu tư để tải xuống văn bản này.');
        }

        if (!$document->file_path || !Storage::disk('local')->exists($document->file_path)) {
            return redirect()->back()->with('error', 'Tệp đính kèm hiện chưa có trên hệ thống.');
        }

        $document->increment('download_count');
        return Storage::disk('local')->download($document->file_path, $document->file_name ?: basename($document->file_path));
    }

    protected function canCurrentUserDownload(LegalDocument $document): bool
    {
        if ($document->download_permission === 'public') {
            return true;
        }
        if ($document->download_permission === 'logged_in') {
            return Auth::guard('guest')->check() || Auth::guard('web')->check();
        }
        return Auth::guard('web')->check();
    }
}
