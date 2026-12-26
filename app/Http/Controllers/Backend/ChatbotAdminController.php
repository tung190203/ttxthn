<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Services\AiChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ChatbotAdminController extends Controller
{
    protected $aiChatService;

    public function __construct(AiChatService $aiChatService)
    {
        $this->aiChatService = $aiChatService;
        parent::__construct();
    }

    private function proxyResponse($response)
    {
        $contentType = $response->header('Content-Type') ?? '';
        
        if (str_contains(strtolower($contentType), 'application/json')) {
            return response($response->body(), $response->status())->header('Content-Type', 'application/json');
        }

        return response()->json([
            'message' => 'Lỗi từ máy chủ AI (HTTP ' . $response->status() . ')',
            'error' => 'Phản hồi không hợp lệ từ AI service.'
        ], $response->status() >= 400 ? $response->status() : 500);
    }

    private function logAiUsage(string $endpoint, array $payload): void
    {
        $tokens = (array) Arr::get($payload, 'tokens', []);
        $models = Arr::get($payload, 'models_used', []);
        $firstModel = is_array($models) ? Arr::first($models) : null;

        AiUsageLog::create([
            'endpoint' => $endpoint,
            'user_id' => optional(auth('web')->user())->id,
            'model_used' => Arr::get($firstModel, 'model') ?: Arr::get($payload, 'model_used'),
            'input_tokens' => (int) (Arr::get($tokens, 'input') ?? Arr::get($tokens, 'input_tokens') ?? Arr::get($tokens, 'llm_input') ?? Arr::get($tokens, 'embedding_input') ?? 0),
            'output_tokens' => (int) (Arr::get($tokens, 'output') ?? Arr::get($tokens, 'output_tokens') ?? Arr::get($tokens, 'llm_output') ?? 0),
            'cost_usd' => (float) (Arr::get($payload, 'cost_usd_total') ?? Arr::get($tokens, 'cost_usd') ?? Arr::get($payload, 'cost_usd') ?? 0),
            'payload_json' => $payload,
            'called_at' => now(),
        ]);
    }

    // --- Sync ---
    public function getSyncSettings()
    {
        return $this->proxyResponse($this->aiChatService->getAdminSyncSettings());
    }

    public function updateSyncSettings(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->updateAdminSyncSettings($request->all()));
    }

    public function triggerSync(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->triggerAdminSync($request->get('mode', 'delta')));
    }

    public function swapSlots()
    {
        return $this->proxyResponse($this->aiChatService->swapAdminSyncSlots());
    }

    public function getExtractConfig()
    {
        return $this->proxyResponse($this->aiChatService->getExtractConfig());
    }

    public function extract(Request $request)
    {
        set_time_limit(300);
        $validated = $request->validate([
            'file' => 'required_without:file_url|file|max:20480',
            'file_url' => 'required_without:file|nullable|string|max:2048',
            'summary_mode' => 'nullable|in:auto,short,normal,detailed,none',
            'language' => 'nullable|in:vi,en,auto',
        ]);

        if ($request->hasFile('file')) {
            $response = $this->aiChatService->extractContent(
                $request->file('file'),
                $validated['summary_mode'] ?? 'auto',
                $validated['language'] ?? 'auto'
            );
        } else {
            $path = $this->resolveCkfinderFilePath($validated['file_url']);
            $response = $this->aiChatService->extractContentFromPath(
                $path,
                basename(parse_url($validated['file_url'], PHP_URL_PATH) ?: $path),
                $validated['summary_mode'] ?? 'auto',
                $validated['language'] ?? 'auto'
            );
        }

        return $this->proxyResponse($response);
    }

    public function getExtractJob($jobId)
    {
        $response = $this->aiChatService->getExtractJob($jobId);

        if ($response->successful()) {
            $data = $response->json() ?? [];
            if (($data['status'] ?? '') === 'completed' && !empty($data['usage'])) {
                $models = Arr::get($data, 'usage.models', []);
                $this->logAiUsage('/admin/extract', [
                    'model_used' => Arr::get($models, '0.model'),
                    'cost_usd_total' => array_sum(array_column($models, 'cost_usd')),
                    'tokens' => [
                        'input' => array_sum(array_column($models, 'input_tokens')),
                        'output' => array_sum(array_column($models, 'output_tokens')),
                    ]
                ]);
            }
        }

        return $this->proxyResponse($response);
    }

    public function getKnowledgeConfig()
    {
        return $this->proxyResponse($this->aiChatService->getKnowledgeConfig());
    }

    public function createKnowledge(Request $request)
    {
        set_time_limit(300);
        $validated = $request->validate([
            'file_url' => 'required_without:text|nullable|string|max:2048',
            'text' => 'required_without:file_url|nullable|string',
            'title' => 'nullable|string|max:500',
            'language' => 'nullable|in:auto,vi,en',
            'summary_mode' => 'nullable|in:none,auto,short,normal,detailed',
            'doc_status' => 'nullable|in:published,draft',
            'expires_at' => 'nullable|string|max:64',
        ]);

        if (!empty($validated['file_url'])) {
            $path = $this->resolveCkfinderFilePath($validated['file_url']);
            $response = $this->aiChatService->createKnowledgeFromPath(
                $path,
                basename(parse_url($validated['file_url'], PHP_URL_PATH) ?: $path),
                $validated
            );
        } else {
            $response = $this->aiChatService->createKnowledgeFromText($validated);
        }

        return $this->proxyResponse($response);
    }

    public function updateKnowledgeDoc(Request $request, $docId)
    {
        return $this->proxyResponse($this->aiChatService->updateKnowledgeDoc($docId, $request->all()));
    }

    public function exportKnowledgeDocs(Request $request)
    {
        $response = $this->aiChatService->exportKnowledgeDocs($request->query());
        if (!$response->successful()) {
            return $this->proxyResponse($response);
        }
        $contentType = $response->header('Content-Type') ?? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $contentDisposition = $response->header('Content-Disposition') ?? 'attachment; filename="tai_lieu_noi_bo.xlsx"';
        return response($response->body(), $response->status())
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $contentDisposition);
    }

    public function getKnowledgeJobs(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getKnowledgeJobs($request->query()));
    }

    public function getKnowledgeJob($jobId)
    {
        return $this->proxyResponse($this->aiChatService->getKnowledgeJob($jobId));
    }

    public function getKnowledgeDocs(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getKnowledgeDocs($request->query()));
    }

    public function getKnowledgeDoc($docId)
    {
        return $this->proxyResponse($this->aiChatService->getKnowledgeDoc($docId));
    }

    public function deleteKnowledgeDoc($docId)
    {
        return $this->proxyResponse($this->aiChatService->deleteKnowledgeDoc($docId));
    }

    public function getUsage(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminUsage($request->query()));
    }

    public function getUsageSummary(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminUsageSummary($request->query()));
    }

    public function getSyncHistory(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminSyncHistory($request->query()));
    }

    private function resolveCkfinderFilePath(string $fileUrl): string
    {
        $urlPath = parse_url($fileUrl, PHP_URL_PATH) ?: '';
        $decodedPath = urldecode($urlPath);

        if (str_starts_with($decodedPath, 'uploads/') || str_starts_with($decodedPath, 'storage/')) {
            $decodedPath = '/' . $decodedPath;
        }

        $uploadsPosition = strpos($decodedPath, '/uploads/');
        if ($uploadsPosition !== false) {
            $decodedPath = substr($decodedPath, $uploadsPosition);
        }

        $storagePosition = strpos($decodedPath, '/storage/');
        if ($storagePosition !== false) {
            $decodedPath = substr($decodedPath, $storagePosition);
        }

        if (!str_starts_with($decodedPath, '/uploads/') && !str_starts_with($decodedPath, '/storage/')) {
            throw ValidationException::withMessages([
                'file_url' => 'Không nhận diện được đường dẫn file CKFinder.',
            ]);
        }

        $extension = strtolower(pathinfo($decodedPath, PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'docx', 'doc', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'md'];
        if (!in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'file_url' => 'Định dạng file không được hỗ trợ.',
            ]);
        }

        $candidatePath = str_starts_with($decodedPath, '/storage/')
            ? storage_path('app/public/' . ltrim(substr($decodedPath, strlen('/storage/')), '/'))
            : public_path(ltrim($decodedPath, '/'));

        $allowedRoots = array_filter([
            realpath(public_path('uploads')),
            realpath(storage_path('app/public')),
        ]);

        $realPath = realpath($candidatePath);
        $isAllowedPath = false;
        foreach ($allowedRoots as $root) {
            if ($realPath && ($realPath === $root || str_starts_with($realPath, $root . DIRECTORY_SEPARATOR))) {
                $isAllowedPath = true;
                break;
            }
        }

        if (!$realPath || !$isAllowedPath || !is_file($realPath)) {
            throw ValidationException::withMessages([
                'file_url' => 'Không tìm thấy file đã chọn.',
            ]);
        }

        if (filesize($realPath) > 20 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'file_url' => 'File vượt quá giới hạn 20MB.',
            ]);
        }

        return $realPath;
    }

    // --- Prompts ---
    public function getPrompts()
    {
        return $this->proxyResponse($this->aiChatService->getAdminPrompts());
    }

    public function updatePrompt(Request $request, $key, $language)
    {
        return $this->proxyResponse($this->aiChatService->updateAdminPrompt($key, $language, $request->get('content')));
    }

    public function resetPrompt($key, $language)
    {
        return $this->proxyResponse($this->aiChatService->resetAdminPrompt($key, $language));
    }

    // --- Blacklist ---
    public function getBlacklist()
    {
        return $this->proxyResponse($this->aiChatService->getAdminBlacklist());
    }

    public function addBlacklistKeyword(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->addAdminBlacklistKeyword($request->all()));
    }

    public function updateBlacklistKeyword(Request $request, $keywordId)
    {
        return $this->proxyResponse($this->aiChatService->updateAdminBlacklistKeyword($keywordId, $request->all()));
    }

    public function deleteBlacklistKeyword($keywordId)
    {
        return $this->proxyResponse($this->aiChatService->deleteAdminBlacklistKeyword($keywordId));
    }

    public function updateBlacklistRefusal(Request $request, $group, $language)
    {
        return $this->proxyResponse($this->aiChatService->updateAdminBlacklistRefusal($group, $language, $request->get('content')));
    }

    public function resetBlacklistRefusal($group, $language)
    {
        return $this->proxyResponse($this->aiChatService->resetAdminBlacklistRefusal($group, $language));
    }

    public function getBlacklistLog(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminBlacklistLog($request->all()));
    }

    // --- Sessions & Feedback ---
    public function getSessions(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminSessions($request->all()));
    }

    public function getSessionDetail($sessionId)
    {
        return $this->proxyResponse($this->aiChatService->getAdminSessionDetail($sessionId));
    }

    public function exportSessions(Request $request)
    {
        // Because export can be a file download (CSV/TXT/JSON), we need to return the actual stream/content and correct content-type
        $response = $this->aiChatService->exportAdminSessions($request->all());
        $contentType = $response->header('Content-Type') ?? 'application/json';
        $contentDisposition = $response->header('Content-Disposition') ?? 'attachment; filename="export.json"';
        return response($response->body(), $response->status())
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $contentDisposition);
    }

    public function exportSingleSession(Request $request, $sessionId)
    {
        $type = $request->get('type', 'json');
        $response = $this->aiChatService->exportAdminSingleSession($sessionId, $type);
        $contentType = $response->header('Content-Type') ?? 'application/json';
        $contentDisposition = $response->header('Content-Disposition') ?? "attachment; filename=\"session_{$sessionId}.{$type}\"";
        return response($response->body(), $response->status())
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $contentDisposition);
    }

    public function getFeedbackList(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminFeedbackList($request->all()));
    }

    // === Phase 2 Admin Endpoints (4.5 - 4.18) ===

    public function getSessionStats(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminSessionStats($request->query()));
    }

    public function getCitationsStats(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getAdminCitationsStats($request->query()));
    }

    public function getAlertEmails()
    {
        return $this->proxyResponse($this->aiChatService->getAlertEmails());
    }

    public function updateAlertEmails(Request $request)
    {
        $validated = $request->validate([
            'emails' => 'present|array',
            'emails.*' => 'email',
        ]);
        return $this->proxyResponse($this->aiChatService->updateAlertEmails($validated['emails']));
    }

    public function testAlertEmails()
    {
        return $this->proxyResponse($this->aiChatService->testAlertEmails());
    }

    public function getPageScenarios()
    {
        return $this->proxyResponse($this->aiChatService->getPageScenarios());
    }

    public function updatePageScenario(Request $request, $page, $language)
    {
        return $this->proxyResponse($this->aiChatService->updatePageScenario($page, $language, $request->all()));
    }

    public function resetPageScenario($page, $language)
    {
        return $this->proxyResponse($this->aiChatService->resetPageScenario($page, $language));
    }

    public function getConfigHistory(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getConfigHistory($request->query()));
    }

    public function restoreConfigHistory(Request $request, $id)
    {
        $version = in_array($request->input('version'), ['before', 'after'], true)
            ? $request->input('version')
            : 'before';
        return $this->proxyResponse($this->aiChatService->restoreConfigHistory($id, $version));
    }

    public function getQualityReport(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getQualityReport($request->query()));
    }

    public function getQualityReview(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getQualityReview($request->query()));
    }

    public function getQualityImprovements(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getQualityImprovements($request->query()));
    }

    public function createQualityImprovement(Request $request)
    {
        $validated = $request->validate([
            'message_id' => 'required|string|max:120',
            'note' => 'nullable|string|max:1000',
        ]);
        return $this->proxyResponse($this->aiChatService->createQualityImprovement($validated));
    }

    public function updateQualityImprovement(Request $request, $id)
    {
        return $this->proxyResponse($this->aiChatService->updateQualityImprovement($id, $request->all()));
    }

    public function deleteQualityImprovement($id)
    {
        return $this->proxyResponse($this->aiChatService->deleteQualityImprovement($id));
    }

    public function getWeeklyReportSettings()
    {
        return $this->proxyResponse($this->aiChatService->getWeeklyReportSettings());
    }

    public function updateWeeklyReportSettings(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->updateWeeklyReportSettings($request->all()));
    }

    public function previewWeeklyReport(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->previewWeeklyReport($request->query()));
    }

    public function sendWeeklyReportNow(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->sendWeeklyReportNow($request->query()));
    }

    public function getModelRollout()
    {
        return $this->proxyResponse($this->aiChatService->getModelRollout());
    }

    public function updateModelRollout(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->updateModelRollout($request->all()));
    }

    public function rollbackModelRollout()
    {
        return $this->proxyResponse($this->aiChatService->rollbackModelRollout());
    }

    public function createRolloutApproval(Request $request)
    {
        $user = auth('web')->user();
        $validated = $request->validate([
            'eval_run_id' => 'required|integer|min:1',
            'note' => 'nullable|string|max:1000',
        ]);
        $validated['requested_by'] = $user?->name ?: 'Admin';
        return $this->proxyResponse($this->aiChatService->createRolloutApproval($validated));
    }

    public function getRolloutApprovals(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getRolloutApprovals($request->query()));
    }

    public function decideRolloutApproval(Request $request, $id)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['detail' => 'Chưa đăng nhập'], 401);
        }

        // Mục 4.15: Website tự kiểm tra vai trò Quản lý / Lãnh đạo, không cho người dùng tự nhập level/name
        $groupName = mb_strtolower((string) ($user->group->name ?? ''), 'UTF-8');
        $allowedLevels = [];
        if ($user->isSuperAdmin()) {
            $allowedLevels = ['manager', 'leader'];
        } elseif (str_contains($groupName, 'lãnh đạo') || str_contains($groupName, 'lanh dao') || str_contains($groupName, '(lđ)')) {
            $allowedLevels = ['leader'];
        } elseif (str_contains($groupName, 'quản lý') || str_contains($groupName, 'quan ly') || str_contains($groupName, '(ql)')) {
            $allowedLevels = ['manager'];
        }

        if (empty($allowedLevels)) {
            return response()->json([
                'detail' => 'Chỉ tài khoản vai trò Quản lý hoặc Lãnh đạo mới có quyền phê duyệt triển khai model AI.',
            ], 403);
        }

        $requestedLevel = $request->input('level');
        $level = in_array($requestedLevel, $allowedLevels, true) ? $requestedLevel : $allowedLevels[0];

        $validated = $request->validate([
            'approve' => 'required|boolean',
            'note' => 'nullable|string|max:1000',
        ]);

        if (!$validated['approve'] && trim((string) ($validated['note'] ?? '')) === '') {
            return response()->json(['detail' => 'Vui lòng nhập lý do khi từ chối phê duyệt.'], 422);
        }

        return $this->proxyResponse($this->aiChatService->decideRolloutApproval($id, [
            'level' => $level,
            'approve' => (bool) $validated['approve'],
            'name' => (string) $user->name,
            'note' => (string) ($validated['note'] ?? ''),
        ]));
    }

    public function compareModelRollout(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->compareModelRollout($request->query()));
    }

    public function getConfigDrafts()
    {
        return $this->proxyResponse($this->aiChatService->getConfigDrafts());
    }

    public function saveConfigDraft(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->saveConfigDraft($request->all()));
    }

    public function applyConfigDrafts(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->applyConfigDrafts($request->all()));
    }

    public function deleteConfigDraft(Request $request)
    {
        $scope = (string) $request->query('scope', '');
        $target = (string) $request->query('target', '');
        return $this->proxyResponse($this->aiChatService->deleteConfigDraft($scope, $target));
    }

    public function startEvalRun(Request $request)
    {
        $payload = [];
        if ($request->filled('model')) {
            $payload['model'] = (string) $request->input('model');
        }
        return $this->proxyResponse($this->aiChatService->startEvalRun($payload));
    }

    public function getEvalRuns(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->getEvalRuns($request->query()));
    }

    public function getEvalRunDetail($id)
    {
        return $this->proxyResponse($this->aiChatService->getEvalRunDetail($id));
    }

    public function compareEvalRuns(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->compareEvalRuns($request->query()));
    }

    public function getEvalSettings()
    {
        return $this->proxyResponse($this->aiChatService->getEvalSettings());
    }

    public function updateEvalSettings(Request $request)
    {
        return $this->proxyResponse($this->aiChatService->updateEvalSettings($request->all()));
    }

    public function getProceduresStatus()
    {
        return $this->proxyResponse($this->aiChatService->getProceduresStatus());
    }

    public function exportProceduresExcel()
    {
        $response = $this->aiChatService->exportProceduresExcel();
        if (!$response->successful()) {
            return $this->proxyResponse($response);
        }
        $contentType = $response->header('Content-Type') ?? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $contentDisposition = $response->header('Content-Disposition') ?? 'attachment; filename="kho_thu_tuc.xlsx"';
        return response($response->body(), $response->status())
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $contentDisposition);
    }

    public function importProceduresExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:5120',
        ], [
            'file.required' => 'Vui lòng chọn file Excel (.xlsx).',
            'file.mimes' => 'Chỉ hỗ trợ file định dạng .xlsx.',
            'file.max' => 'File không được vượt quá 5MB.',
        ]);

        $dryRun = filter_var($request->query('dry_run', 'true'), FILTER_VALIDATE_BOOLEAN);
        return $this->proxyResponse($this->aiChatService->importProceduresExcel($request->file('file'), $dryRun));
    }
}
