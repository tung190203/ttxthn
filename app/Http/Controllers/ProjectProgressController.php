<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MilestoneItem;
use App\Models\ProgressTemplate;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Services\ProjectProgressDiffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class ProjectProgressController extends Controller
{
    public static function cacheKey(int $projectId, string $locale): string
    {
        return "project_progress:{$projectId}:{$locale}";
    }

    public static function clearCache(int $projectId): void
    {
        foreach (['vi', 'en', 'vn'] as $loc) {
            Cache::forget(self::cacheKey($projectId, $loc));
        }
    }

    /**
     * GET /api/projects/{id}/progress
     * Bản đã xuất bản cho trang chi tiết dự án (không trả %).
     */
    public function publicShow(Request $request, int $id)
    {
        $locale = $request->query('lang', app()->getLocale());
        if ($locale === 'vn') {
            $locale = 'vi';
        }
        if (!in_array($locale, ['vi', 'en'], true)) {
            $locale = 'vi';
        }

        $payload = Cache::remember(self::cacheKey($id, $locale), 300, function () use ($id, $locale) {
            $progress = ProjectProgress::with(['milestones.items'])
                ->where('project_id', $id)
                ->first();

            if (!$progress || !$progress->enabled) {
                return [
                    'enabled'      => false,
                    'note'         => '',
                    'published_at' => null,
                    'published_date_display' => null,
                    'milestones'   => [],
                ];
            }

            return $progress->toPublicArray($locale);
        });

        return response()->json($payload);
    }

    /**
     * GET /cms/api/projects/{id}/progress
     * Dữ liệu chi tiết cho CMS editor (song ngữ VI/EN).
     */
    public function cmsShow(int $id)
    {
        $project = Project::withoutGlobalScopes()->findOrFail($id);

        if (!Gate::allows('project/edit', $project) && !Gate::allows('project')) {
            return response()->json(['message' => 'Không có quyền truy cập.'], 403);
        }

        $progress = ProjectProgress::with(['milestones.items', 'updater'])
            ->where('project_id', $project->id)
            ->first();

        if (!$progress && $project->parent_id) {
            $progress = ProjectProgress::with(['milestones.items', 'updater'])
                ->where('project_id', $project->parent_id)
                ->first();
        }

        $templates = ProgressTemplate::orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->values()
            ->map(fn(ProgressTemplate $t, int $idx) => [
                'id'    => $t->id,
                'order' => $idx + 1,
                'name'  => [
                    'vi' => (string) ($t->getTranslation('name', 'vi', false) ?? ''),
                    'en' => (string) ($t->getTranslation('name', 'en', false) ?? ''),
                ],
            ])->all();

        if (!$progress) {
            return response()->json([
                'project_id'        => $project->id,
                'enabled'           => false,
                'note'              => ['vi' => '', 'en' => ''],
                'updated_at'        => null,
                'updated_by'        => null,
                'updater_name'      => null,
                'published_at'      => null,
                'milestones'        => [],
                'default_templates' => $templates,
            ]);
        }

        $data = $progress->toCmsArray();
        $data['default_templates'] = $templates;

        return response()->json($data);
    }

    /**
     * Validate và chuẩn hoá dữ liệu payload tiến độ dự án.
     * Trả về ['ok' => true, 'data' => [...]] hoặc ['ok' => false, 'status' => 400, 'message' => ...].
     */
    public static function validateAndNormalizePayload(array $payload): array
    {
        $enabled = filter_var($payload['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $rawMilestones = $payload['milestones'] ?? [];

        if (!is_array($rawMilestones)) {
            return ['ok' => false, 'status' => 400, 'message' => 'Danh sách mốc tiến độ không hợp lệ.'];
        }

        if (count($rawMilestones) > ProjectMilestone::MAX_MILESTONES) {
            return [
                'ok'      => false,
                'status'  => 400,
                'message' => 'Tối đa chỉ được cấu hình ' . ProjectMilestone::MAX_MILESTONES . ' mốc tiến độ.',
            ];
        }

        if ($enabled && count($rawMilestones) === 0) {
            return [
                'ok'      => false,
                'status'  => 400,
                'message' => 'Cần ít nhất 1 mốc tiến độ khi bật hiển thị tiến độ.',
            ];
        }

        // Validate note
        $noteVi = trim((string) data_get($payload, 'note.vi', is_string($payload['note'] ?? null) ? $payload['note'] : ''));
        $noteEn = trim((string) data_get($payload, 'note.en', ''));

        if (mb_strlen($noteVi) > 3000 || mb_strlen($noteEn) > 3000) {
            return [
                'ok'      => false,
                'status'  => 400,
                'message' => 'Thuyết minh tiến độ tối đa 3.000 ký tự.',
            ];
        }

        // Validate milestones & items strictly (chỉ cho phép done / doing / todo; lỗi trả 400 theo mục 6.2)
        $cleanMilestones = [];
        $visibleCount = 0;
        foreach ($rawMilestones as $mIdx => $m) {
            if (!is_array($m)) {
                return ['ok' => false, 'status' => 400, 'message' => 'Dữ liệu mốc không hợp lệ.'];
            }

            $isVisible = filter_var($m['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN);
            if ($isVisible) {
                $visibleCount++;
            }

            $status = (string) ($m['status'] ?? '');
            if (!in_array($status, ProjectMilestone::VALID_STATUSES, true)) {
                return [
                    'ok'              => false,
                    'status'          => 400,
                    'message'         => 'Trạng thái mốc không hợp lệ (chỉ chấp nhận: done, doing, todo).',
                    'milestone_index' => $mIdx,
                ];
            }

            $nameVi = trim((string) data_get($m, 'name.vi', is_string($m['name'] ?? null) ? $m['name'] : ''));
            $nameEn = trim((string) data_get($m, 'name.en', ''));

            if ($nameVi === '') {
                return [
                    'ok'              => false,
                    'status'          => 400,
                    'message'         => 'Tên mốc thứ ' . ($mIdx + 1) . ' không được để trống.',
                    'milestone_index' => $mIdx,
                ];
            }
            if (mb_strlen($nameVi) > ProjectMilestone::MAX_NAME_LENGTH || mb_strlen($nameEn) > ProjectMilestone::MAX_NAME_LENGTH) {
                return [
                    'ok'              => false,
                    'status'          => 400,
                    'message'         => 'Tên mốc thứ ' . ($mIdx + 1) . ' tối đa ' . ProjectMilestone::MAX_NAME_LENGTH . ' ký tự.',
                    'milestone_index' => $mIdx,
                ];
            }

            $expVi = trim((string) data_get($m, 'explanation.vi', is_string($m['explanation'] ?? null) ? $m['explanation'] : ''));
            $expEn = trim((string) data_get($m, 'explanation.en', ''));

            if (mb_strlen($expVi) > 300 || mb_strlen($expEn) > 300) {
                return [
                    'ok'              => false,
                    'status'          => 400,
                    'message'         => 'Giải trình của mốc "' . $nameVi . '" tối đa 300 ký tự.',
                    'milestone_index' => $mIdx,
                    'field'           => 'explanation',
                ];
            }

            $rawItems = $m['items'] ?? [];
            if (!is_array($rawItems)) {
                return ['ok' => false, 'status' => 400, 'message' => 'Danh sách nội dung con không hợp lệ.'];
            }

            $cleanItems = [];
            foreach ($rawItems as $iIdx => $item) {
                if (!is_array($item)) {
                    return ['ok' => false, 'status' => 400, 'message' => 'Nội dung con không hợp lệ.'];
                }

                $itemStatus = (string) ($item['status'] ?? '');
                if (!in_array($itemStatus, ProjectMilestone::VALID_STATUSES, true)) {
                    return [
                        'ok'              => false,
                        'status'          => 400,
                        'message'         => 'Trạng thái nội dung con không hợp lệ (chỉ chấp nhận: done, doing, todo).',
                        'milestone_index' => $mIdx,
                    ];
                }

                $contentVi = trim((string) data_get($item, 'content.vi', is_string($item['content'] ?? null) ? $item['content'] : ''));
                $contentEn = trim((string) data_get($item, 'content.en', ''));

                if ($contentVi === '') {
                    return [
                        'ok'              => false,
                        'status'          => 400,
                        'message'         => 'Nội dung con thứ ' . ($iIdx + 1) . ' của mốc "' . $nameVi . '" không được để trống.',
                        'milestone_index' => $mIdx,
                    ];
                }
                if (mb_strlen($contentVi) > 3000 || mb_strlen($contentEn) > 3000) {
                    return [
                        'ok'              => false,
                        'status'          => 400,
                        'message'         => 'Nội dung con tối đa 3000 ký tự (khoảng 500 chữ).',
                        'milestone_index' => $mIdx,
                    ];
                }

                $timeLabel = trim((string) ($item['time_label'] ?? ''));
                if ($timeLabel !== '' && !preg_match('/^(0[1-9]|1[0-2])\/\d{4}$/', $timeLabel)) {
                    return [
                        'ok'              => false,
                        'status'          => 400,
                        'message'         => 'Thời gian ở mốc "' . $nameVi . '" phải theo định dạng MM/YYYY (ví dụ 12/2026).',
                        'milestone_index' => $mIdx,
                    ];
                }

                $cleanItems[] = [
                    'order'      => $iIdx + 1,
                    'content'    => ['vi' => $contentVi, 'en' => $contentEn],
                    'time_label' => $timeLabel,
                    'status'     => $itemStatus,
                ];
            }

            $cleanMilestones[] = [
                'order'       => $mIdx + 1,
                'is_visible'  => $isVisible,
                'name'        => ['vi' => $nameVi, 'en' => $nameEn],
                'status'      => $status,
                'explanation' => ['vi' => $expVi, 'en' => $expEn],
                'items'       => $cleanItems,
            ];
        }

        if ($enabled && $visibleCount === 0) {
            return [
                'ok'      => false,
                'status'  => 400,
                'message' => 'Vui lòng tích chọn ít nhất 1 mốc hiển thị khi bật tiến độ dự án.',
            ];
        }

        return [
            'ok'   => true,
            'data' => [
                'enabled'    => $enabled,
                'note_vi'    => $noteVi,
                'note_en'    => $noteEn,
                'milestones' => $cleanMilestones,
                'updated_at' => $payload['updated_at'] ?? null,
            ],
        ];
    }

    /**
     * Kiểm tra chống ghi đè đồng thời (Optimistic Locking -> 409).
     */
    public static function checkOptimisticLock(int $projectId, ?string $clientUpdatedAt): ?array
    {
        if ($clientUpdatedAt === null) {
            return null;
        }

        $existing = ProjectProgress::with(['updater'])
            ->where('project_id', $projectId)
            ->first();

        if ($existing && $existing->updated_at) {
            $dbTimestamp = $existing->updated_at->toIso8601String();
            if ($clientUpdatedAt !== $dbTimestamp) {
                $updaterName = $existing->updater
                    ? ($existing->updater->name ?: $existing->updater->email)
                    : 'người dùng khác';

                return [
                    'status'       => 409,
                    'message'      => "Dữ liệu tiến độ vừa được cập nhật bởi {$updaterName}, tải lại để xem.",
                    'updater_name' => $updaterName,
                    'updated_at'   => $dbTimestamp,
                ];
            }
        }

        return null;
    }

    /**
     * Lưu dữ liệu tiến độ đã chuẩn hoá vào dự án đích (kèm AuditLog, ActivityLog và xoá cache).
     */
    public static function saveProgressForProject(
        Project $targetProject,
        array $normalized,
        bool $isSuperAdmin,
        ?Request $request = null
    ): ProjectProgress {
        $user = auth('web')->user();
        $userId = $user ? $user->id : null;
        $now = now();

        $enabled = (bool) $normalized['enabled'];
        $noteVi = (string) $normalized['note_vi'];
        $noteEn = (string) $normalized['note_en'];
        $cleanMilestones = $normalized['milestones'];

        // Xác định bản tiến độ gốc trước khi ghi để tính diff chính xác cho log
        $baselineProgress = ProjectProgress::with(['milestones.items'])
            ->where('project_id', $targetProject->id)
            ->first();
        if (!$baselineProgress && $targetProject->parent_id) {
            $baselineProgress = ProjectProgress::with(['milestones.items'])
                ->where('project_id', $targetProject->parent_id)
                ->first();
        }

        $oldSnapshot = ProjectProgressDiffService::snapshotFromModel($baselineProgress);
        $newSnapshot = ProjectProgressDiffService::snapshotFromPayload($enabled, $noteVi, $noteEn, $cleanMilestones);
        $auditChanges = ProjectProgressDiffService::buildAuditChanges($oldSnapshot, $newSnapshot, $now->toIso8601String());
        $activityProps = ProjectProgressDiffService::buildActivityProperties(
            $oldSnapshot,
            $newSnapshot,
            $isSuperAdmin ? 'Cập nhật tiến độ' : 'Gửi duyệt cập nhật tiến độ'
        );

        DB::transaction(function () use ($targetProject, $enabled, $noteVi, $noteEn, $cleanMilestones, $userId, $now, $auditChanges, $activityProps, $request, $isSuperAdmin) {
            $progress = ProjectProgress::updateOrCreate(
                ['project_id' => $targetProject->id],
                [
                    'enabled'      => $enabled,
                    'note'         => ['vi' => $noteVi, 'en' => $noteEn],
                    'updated_by'   => $userId,
                    'published_at' => $now,
                ]
            );
            $progress->touch();

            // Thay thế danh sách mốc & nội dung con theo thứ tự mới
            ProjectMilestone::where('project_id', $targetProject->id)->delete();

            foreach ($cleanMilestones as $cm) {
                $milestone = ProjectMilestone::create([
                    'project_id'  => $targetProject->id,
                    'order'       => $cm['order'],
                    'is_visible'  => $cm['is_visible'],
                    'name'        => $cm['name'],
                    'status'      => $cm['status'],
                    'explanation' => $cm['explanation'],
                ]);

                foreach ($cm['items'] as $ci) {
                    MilestoneItem::create([
                        'milestone_id' => $milestone->id,
                        'order'        => $ci['order'],
                        'content'      => $ci['content'],
                        'time_label'   => $ci['time_label'] !== '' ? $ci['time_label'] : null,
                        'status'       => $ci['status'],
                    ]);
                }
            }

            // Ghi nhật ký thay đổi tiến độ chi tiết vào AuditLog
            AuditLog::create([
                'user_id'    => $userId,
                'action'     => $isSuperAdmin ? 'update_progress' : 'submit_progress_for_approval',
                'model_type' => Project::class,
                'model_id'   => $targetProject->id,
                'changes'    => $auditChanges,
                'ip_address' => $request ? $request->ip() : request()?->ip(),
                'user_agent' => $request ? $request->userAgent() : request()?->userAgent(),
            ]);

            // Ghi Spatie ActivityLog với đầy đủ diff cũ/mới (giống như chỉnh sửa thông tin chi tiết dự án)
            if ($activityProps !== null && function_exists('activity')) {
                activity()
                    ->performedOn($targetProject)
                    ->causedBy(auth('web')->user())
                    ->event('updated')
                    ->withProperties($activityProps)
                    ->log('updated');
            }
        });

        self::clearCache($targetProject->id);

        return ProjectProgress::with(['milestones.items', 'updater'])
            ->where('project_id', $targetProject->id)
            ->first();
    }

    /**
     * Xoá dữ liệu tiến độ gắn với một dự án (ví dụ bản nháp khi Super Admin đã ghi đè trực tiếp lên bản chính).
     */
    public static function deleteProgressForProject(int $projectId): void
    {
        ProjectMilestone::where('project_id', $projectId)->delete();
        ProjectProgress::where('project_id', $projectId)->delete();
        self::clearCache($projectId);
    }

    /**
     * PUT /cms/api/projects/{id}/progress
     * Lưu & xuất bản tiến độ dự án (kiểm tra trạng thái hợp lệ, giải trình mốc doing, chống ghi đè 409, ghi nhật ký).
     */
    public function cmsUpdate(Request $request, int $id)
    {
        $project = Project::withoutGlobalScopes()->findOrFail($id);

        if (!Gate::allows('project/edit', $project)) {
            return response()->json(['message' => 'Bạn không có quyền sửa dự án này.'], 403);
        }

        $validation = self::validateAndNormalizePayload($request->all());
        if (!$validation['ok']) {
            $errBody = ['message' => $validation['message']];
            if (isset($validation['milestone_index'])) {
                $errBody['milestone_index'] = $validation['milestone_index'];
            }
            if (isset($validation['field'])) {
                $errBody['field'] = $validation['field'];
            }
            return response()->json($errBody, $validation['status']);
        }

        $normalized = $validation['data'];

        // Kiểm tra chống ghi đè đồng thời (Optimistic Locking -> 409)
        $lockError = self::checkOptimisticLock($project->id, $normalized['updated_at']);
        if ($lockError !== null) {
            return response()->json([
                'message'      => $lockError['message'],
                'updater_name' => $lockError['updater_name'],
                'updated_at'   => $lockError['updated_at'],
            ], 409);
        }

        $user = auth('web')->user();
        $isSuperAdmin = $user && (bool) $user->is_super_admin;

        // Xác định dự án đích theo đúng luồng phê duyệt:
        // - Super Admin: xuất bản trực tiếp lên bản chính
        // - Tài khoản thường (nhóm quản lý dự án...): lưu vào bản nháp (pending) để chờ duyệt, không xuất bản thẳng lên web
        $targetProject = $project;
        $createdNewDraft = false;

        if ($isSuperAdmin) {
            if ($project->parent_id) {
                $targetProject = Project::withoutGlobalScopes()->find($project->parent_id) ?? $project;
            }
        } else {
            if ($project->status === 'approved' && !$project->is_draft) {
                $draft = Project::withoutGlobalScopes()
                    ->where('parent_id', $project->id)
                    ->where('is_draft', true)
                    ->where('submitted_by', $user?->id)
                    ->where('status', '!=', 'pending_delete')
                    ->first();
                if (!$draft) {
                    $locales = config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']);
                    $draft = $project->replicate();
                    $draft->parent_id = $project->id;
                    $draft->is_draft = true;

                    $draftSlugTranslations = [];
                    foreach (array_keys($locales) as $loc) {
                        $baseSlug = $project->getTranslation('slug', $loc, false)
                            ?: Str::slug((string) $project->getTranslation('name', $loc, false));
                        if (!Str::endsWith($baseSlug, '-draft')) {
                            $baseSlug .= '-draft';
                        }
                        $slug = $baseSlug;
                        $counter = 1;
                        while (Project::withoutGlobalScopes()->where("slug->{$loc}", $slug)->exists()) {
                            $slug = $baseSlug . '-' . $counter++;
                        }
                        $draftSlugTranslations[$loc] = $slug;
                    }
                    $draft->setTranslations('slug', $draftSlugTranslations);
                    $createdNewDraft = true;
                }

                $draft->status = 'pending';
                $draft->approval_level = $user && $user->is_approve ? 1 : 0;
                $draft->submitted_by = $user?->id;
                $draft->submitted_at = now();
                $draft->save();

                if ($createdNewDraft) {
                    $draft->districts()->sync($project->districts()->pluck('districts.id')->all());
                    if ($user && $user->group_id) {
                        $group = \App\Models\Group::find($user->group_id);
                        if ($group) {
                            $scopeData = $group->scope_data ?? [];
                            if (is_string($scopeData)) {
                                $scopeData = json_decode($scopeData, true) ?: [];
                            }
                            if (!empty($scopeData['project']) && is_array($scopeData['project']) && !in_array((string) $draft->id, $scopeData['project'])) {
                                $scopeData['project'][] = (string) $draft->id;
                                $group->scope_data = $scopeData;
                                $group->save();
                            }
                        }
                    }
                }

                $targetProject = $draft;
            } else {
                $project->status = 'pending';
                $project->approval_level = $user && $user->is_approve ? 1 : 0;
                $project->save();
                $targetProject = $project;
            }
        }

        $fresh = self::saveProgressForProject($targetProject, $normalized, $isSuperAdmin, $request);

        return response()->json([
            'success'          => true,
            'pending_approval' => !$isSuperAdmin,
            'draft_project_id' => !$isSuperAdmin ? $targetProject->id : null,
            'redirect_url'     => (!$isSuperAdmin && $targetProject->id !== $project->id)
                ? route('backend_project_edit', $targetProject->id) . '#project-tab-progress'
                : null,
            'message'          => $isSuperAdmin
                ? 'Đã lưu và xuất bản tiến độ dự án thành công.'
                : 'Đã lưu tiến độ và gửi yêu cầu phê duyệt! Thay đổi sẽ hiển thị trên website sau khi được duyệt.',
            'data'             => $fresh->toCmsArray(),
        ]);
    }

    /**
     * Gộp tiến độ dự án từ bản nháp sang bản chính khi Super Admin phê duyệt dự án.
     */
    public static function mergeDraftProgressIntoParent(Project $draft, Project $parent): bool
    {
        $draftProgress = ProjectProgress::with(['milestones.items'])
            ->where('project_id', $draft->id)
            ->first();

        if (!$draftProgress) {
            return false;
        }

        $now = now();

        $parentExisting = ProjectProgress::with(['milestones.items'])
            ->where('project_id', $parent->id)
            ->first();

        $oldSnapshot = ProjectProgressDiffService::snapshotFromModel($parentExisting);
        $newSnapshot = ProjectProgressDiffService::snapshotFromModel($draftProgress);
        $auditChanges = ProjectProgressDiffService::buildAuditChanges($oldSnapshot, $newSnapshot, $now->toIso8601String());
        $activityProps = ProjectProgressDiffService::buildActivityProperties(
            $oldSnapshot,
            $newSnapshot,
            'Đã duyệt cập nhật tiến độ'
        );

        DB::transaction(function () use ($draft, $parent, $draftProgress, $now, $auditChanges, $activityProps) {
            $noteVi = (string) ($draftProgress->getTranslation('note', 'vi', false) ?? '');
            $noteEn = (string) ($draftProgress->getTranslation('note', 'en', false) ?? '');

            $parentProgress = ProjectProgress::updateOrCreate(
                ['project_id' => $parent->id],
                [
                    'enabled'      => (bool) $draftProgress->enabled,
                    'note'         => ['vi' => $noteVi, 'en' => $noteEn],
                    'updated_by'   => $draftProgress->updated_by ?: auth('web')->id(),
                    'published_at' => $now,
                ]
            );
            $parentProgress->touch();

            ProjectMilestone::where('project_id', $parent->id)->delete();

            foreach ($draftProgress->milestones as $dm) {
                $newMilestone = ProjectMilestone::create([
                    'project_id'  => $parent->id,
                    'order'       => $dm->order,
                    'is_visible'  => $dm->is_visible,
                    'name'        => [
                        'vi' => (string) ($dm->getTranslation('name', 'vi', false) ?? ''),
                        'en' => (string) ($dm->getTranslation('name', 'en', false) ?? ''),
                    ],
                    'status'      => $dm->status,
                    'explanation' => [
                        'vi' => (string) ($dm->getTranslation('explanation', 'vi', false) ?? ''),
                        'en' => (string) ($dm->getTranslation('explanation', 'en', false) ?? ''),
                    ],
                ]);

                foreach ($dm->items as $di) {
                    MilestoneItem::create([
                        'milestone_id' => $newMilestone->id,
                        'order'        => $di->order,
                        'content'      => [
                            'vi' => (string) ($di->getTranslation('content', 'vi', false) ?? ''),
                            'en' => (string) ($di->getTranslation('content', 'en', false) ?? ''),
                        ],
                        'time_label'   => $di->time_label,
                        'status'       => $di->status,
                    ]);
                }
            }

            // Xoá tiến độ gắn với bản nháp sau khi đã gộp sang bản chính
            ProjectMilestone::where('project_id', $draft->id)->delete();
            $draftProgress->delete();

            AuditLog::create([
                'user_id'    => auth('web')->id(),
                'action'     => 'approve_progress',
                'model_type' => Project::class,
                'model_id'   => $parent->id,
                'changes'    => $auditChanges,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            if ($activityProps !== null && function_exists('activity')) {
                activity()
                    ->performedOn($parent)
                    ->causedBy(auth('web')->user())
                    ->event('updated')
                    ->withProperties($activityProps)
                    ->log('updated');
            }
        });

        self::clearCache($parent->id);
        self::clearCache($draft->id);

        return true;
    }

    /**
     * GET /cms/api/projects/{id}/progress/logs
     * Trả về lịch sử chỉnh sửa tiến độ triển khai của dự án (kèm diff cũ/mới chi tiết).
     */
    public function cmsLogs(int $id)
    {
        $project = Project::withoutGlobalScopes()->findOrFail($id);

        if (!Gate::allows('project/edit', $project) && !Gate::allows('project')) {
            return response()->json(['message' => 'Không có quyền truy cập.'], 403);
        }

        $rootProjectId = $project->parent_id ?: $project->id;
        $draftIds = Project::withoutGlobalScopes()
            ->where('parent_id', $rootProjectId)
            ->pluck('id')
            ->all();

        $projectIds = array_values(array_unique(array_merge([$project->id, $rootProjectId], $draftIds)));

        $activities = Activity::with('causer')
            ->where('subject_type', Project::class)
            ->whereIn('subject_id', $projectIds)
            ->where('properties', 'like', '%"project_progress"%')
            ->latest()
            ->limit(50)
            ->get();

        $logs = $activities->map(function (Activity $act) use ($rootProjectId) {
            $props = is_array($act->properties)
                ? $act->properties
                : (is_object($act->properties) ? $act->properties->toArray() : []);
            $attrs = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
            $old = is_array($props['old'] ?? null) ? $props['old'] : [];

            $changes = [];
            foreach ($attrs as $field => $newVal) {
                if ($field === 'project_progress' || $field === 'updated_at' || $field === 'created_at') {
                    continue;
                }
                $oldVal = array_key_exists($field, $old) ? (string) $old[$field] : '';
                $newStr = is_array($newVal) ? json_encode($newVal, JSON_UNESCAPED_UNICODE) : (string) $newVal;
                if ($oldVal !== $newStr) {
                    $changes[] = [
                        'field' => $field,
                        'old'   => $oldVal,
                        'new'   => $newStr,
                    ];
                }
            }

            return [
                'id'           => $act->id,
                'created_at'   => $act->created_at ? $act->created_at->format('H:i d/m/Y') : '',
                'causer_name'  => $act->causer ? ($act->causer->name ?: $act->causer->email) : 'System',
                'summary'      => (string) ($attrs['project_progress'] ?? 'Cập nhật tiến độ dự án'),
                'is_draft_log' => (int) $act->subject_id !== (int) $rootProjectId,
                'changes'      => $changes,
            ];
        })->values()->all();

        return response()->json(['logs' => $logs]);
    }

    /**
     * Màn CMS > Cài đặt hệ thống > Bộ mốc mặc định
     */
    public function templatePage()
    {
        if (!Gate::allows('setting') && !Gate::allows('project')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $this->selectedMainMenu = 'setting';
        $this->selectedSubMenu('progress_template');

        return view('backend.setting.progress_template');
    }

    /**
     * GET /cms/api/progress-template
     */
    public function getTemplate()
    {
        if (!Gate::allows('setting') && !Gate::allows('project')) {
            return response()->json(['message' => 'Không có quyền truy cập.'], 403);
        }

        $templates = ProgressTemplate::orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->values()
            ->map(fn(ProgressTemplate $t, int $idx) => [
                'id'    => $t->id,
                'order' => $idx + 1,
                'name'  => [
                    'vi' => (string) ($t->getTranslation('name', 'vi', false) ?? ''),
                    'en' => (string) ($t->getTranslation('name', 'en', false) ?? ''),
                ],
            ])->all();

        return response()->json(['templates' => $templates]);
    }

    /**
     * PUT /cms/api/progress-template
     * Chỉ áp dụng cho dự án bật tiến độ sau đó, không ghi đè dự án đã có dữ liệu.
     */
    public function updateTemplate(Request $request)
    {
        if (!Gate::allows('setting') && !Gate::allows('project')) {
            return response()->json(['message' => 'Không có quyền cập nhật bộ mốc mặc định.'], 403);
        }

        $raw = $request->input('templates', []);
        if (!is_array($raw) || count($raw) === 0) {
            return response()->json(['message' => 'Bộ mốc mặc định cần có ít nhất 1 mốc.'], 400);
        }

        if (count($raw) > ProjectMilestone::MAX_MILESTONES) {
            return response()->json([
                'message' => 'Bộ mốc mặc định tối đa ' . ProjectMilestone::MAX_MILESTONES . ' mốc.',
            ], 400);
        }

        $clean = [];
        foreach ($raw as $idx => $t) {
            $nameVi = trim((string) data_get($t, 'name.vi', is_string($t['name'] ?? null) ? $t['name'] : ''));
            $nameEn = trim((string) data_get($t, 'name.en', ''));

            if ($nameVi === '') {
                return response()->json(['message' => 'Tên mốc thứ ' . ($idx + 1) . ' không được để trống.'], 400);
            }
            if (mb_strlen($nameVi) > ProjectMilestone::MAX_NAME_LENGTH || mb_strlen($nameEn) > ProjectMilestone::MAX_NAME_LENGTH) {
                return response()->json(['message' => 'Tên mốc thứ ' . ($idx + 1) . ' tối đa ' . ProjectMilestone::MAX_NAME_LENGTH . ' ký tự.'], 400);
            }

            $clean[] = [
                'order' => $idx + 1,
                'name'  => ['vi' => $nameVi, 'en' => $nameEn],
            ];
        }

        DB::transaction(function () use ($clean) {
            ProgressTemplate::query()->delete();
            foreach ($clean as $row) {
                ProgressTemplate::create($row);
            }
        });

        $templates = ProgressTemplate::orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->values()
            ->map(fn(ProgressTemplate $t, int $idx) => [
                'id'    => $t->id,
                'order' => $idx + 1,
                'name'  => [
                    'vi' => (string) ($t->getTranslation('name', 'vi', false) ?? ''),
                    'en' => (string) ($t->getTranslation('name', 'en', false) ?? ''),
                ],
            ])->all();

        return response()->json([
            'success'   => true,
            'message'   => 'Đã lưu bộ mốc mặc định thành công.',
            'templates' => $templates,
        ]);
    }
}
