<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MilestoneItem;
use App\Models\ProgressTemplate;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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
     * PUT /cms/api/projects/{id}/progress
     * Lưu & xuất bản tiến độ dự án (kiểm tra trạng thái hợp lệ, giải trình mốc doing, chống ghi đè 409, ghi nhật ký).
     */
    public function cmsUpdate(Request $request, int $id)
    {
        $project = Project::withoutGlobalScopes()->findOrFail($id);

        if (!Gate::allows('project/edit', $project)) {
            return response()->json(['message' => 'Bạn không có quyền sửa dự án này.'], 403);
        }

        $payload = $request->all();
        $enabled = filter_var($payload['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $rawMilestones = $payload['milestones'] ?? [];

        if (!is_array($rawMilestones)) {
            return response()->json(['message' => 'Danh sách mốc tiến độ không hợp lệ.'], 400);
        }

        if (count($rawMilestones) > ProjectMilestone::MAX_MILESTONES) {
            return response()->json([
                'message' => 'Tối đa chỉ được cấu hình ' . ProjectMilestone::MAX_MILESTONES . ' mốc tiến độ.',
            ], 400);
        }

        if ($enabled && count($rawMilestones) === 0) {
            return response()->json([
                'message' => 'Cần ít nhất 1 mốc tiến độ khi bật hiển thị tiến độ.',
            ], 400);
        }

        // Validate note
        $noteVi = trim((string) data_get($payload, 'note.vi', is_string($payload['note'] ?? null) ? $payload['note'] : ''));
        $noteEn = trim((string) data_get($payload, 'note.en', ''));

        if (mb_strlen($noteVi) > 3000 || mb_strlen($noteEn) > 3000) {
            return response()->json([
                'message' => 'Thuyết minh tiến độ tối đa 3.000 ký tự.',
            ], 400);
        }

        // Validate milestones & items strictly (chỉ cho phép done / doing / todo; lỗi trả 400 theo mục 6.2)
        $cleanMilestones = [];
        $visibleCount = 0;
        foreach ($rawMilestones as $mIdx => $m) {
            if (!is_array($m)) {
                return response()->json(['message' => 'Dữ liệu mốc không hợp lệ.'], 400);
            }

            $isVisible = filter_var($m['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN);
            if ($isVisible) {
                $visibleCount++;
            }

            $status = (string) ($m['status'] ?? '');
            if (!in_array($status, ProjectMilestone::VALID_STATUSES, true)) {
                return response()->json([
                    'message' => "Trạng thái mốc không hợp lệ (chỉ chấp nhận: done, doing, todo).",
                    'milestone_index' => $mIdx,
                ], 400);
            }

            $nameVi = trim((string) data_get($m, 'name.vi', is_string($m['name'] ?? null) ? $m['name'] : ''));
            $nameEn = trim((string) data_get($m, 'name.en', ''));

            if ($nameVi === '') {
                return response()->json([
                    'message' => 'Tên mốc thứ ' . ($mIdx + 1) . ' không được để trống.',
                    'milestone_index' => $mIdx,
                ], 400);
            }
            if (mb_strlen($nameVi) > ProjectMilestone::MAX_NAME_LENGTH || mb_strlen($nameEn) > ProjectMilestone::MAX_NAME_LENGTH) {
                return response()->json([
                    'message' => 'Tên mốc thứ ' . ($mIdx + 1) . ' tối đa ' . ProjectMilestone::MAX_NAME_LENGTH . ' ký tự.',
                    'milestone_index' => $mIdx,
                ], 400);
            }

            $expVi = trim((string) data_get($m, 'explanation.vi', is_string($m['explanation'] ?? null) ? $m['explanation'] : ''));
            $expEn = trim((string) data_get($m, 'explanation.en', ''));

            if ($isVisible && $status === ProjectMilestone::STATUS_DOING && $expVi === '') {
                return response()->json([
                    'message' => 'Mốc "' . $nameVi . '" đang triển khai bắt buộc phải nhập giải trình đang làm gì.',
                    'milestone_index' => $mIdx,
                    'field' => 'explanation',
                ], 400);
            }
            if (mb_strlen($expVi) > 300 || mb_strlen($expEn) > 300) {
                return response()->json([
                    'message' => 'Giải trình của mốc "' . $nameVi . '" tối đa 300 ký tự.',
                    'milestone_index' => $mIdx,
                    'field' => 'explanation',
                ], 400);
            }

            $rawItems = $m['items'] ?? [];
            if (!is_array($rawItems)) {
                return response()->json(['message' => 'Danh sách nội dung con không hợp lệ.'], 400);
            }

            $cleanItems = [];
            foreach ($rawItems as $iIdx => $item) {
                if (!is_array($item)) {
                    return response()->json(['message' => 'Nội dung con không hợp lệ.'], 400);
                }

                $itemStatus = (string) ($item['status'] ?? '');
                if (!in_array($itemStatus, ProjectMilestone::VALID_STATUSES, true)) {
                    return response()->json([
                        'message' => 'Trạng thái nội dung con không hợp lệ (chỉ chấp nhận: done, doing, todo).',
                        'milestone_index' => $mIdx,
                    ], 400);
                }

                $contentVi = trim((string) data_get($item, 'content.vi', is_string($item['content'] ?? null) ? $item['content'] : ''));
                $contentEn = trim((string) data_get($item, 'content.en', ''));

                if ($contentVi === '') {
                    return response()->json([
                        'message' => 'Nội dung con thứ ' . ($iIdx + 1) . ' của mốc "' . $nameVi . '" không được để trống.',
                        'milestone_index' => $mIdx,
                    ], 400);
                }
                if (mb_strlen($contentVi) > 500 || mb_strlen($contentEn) > 500) {
                    return response()->json([
                        'message' => 'Nội dung con tối đa 500 ký tự.',
                        'milestone_index' => $mIdx,
                    ], 400);
                }

                $timeLabel = trim((string) ($item['time_label'] ?? ''));
                if ($timeLabel !== '' && !preg_match('/^(0[1-9]|1[0-2])\/\d{4}$/', $timeLabel)) {
                    return response()->json([
                        'message' => 'Thời gian ở mốc "' . $nameVi . '" phải theo định dạng MM/YYYY (ví dụ 12/2026).',
                        'milestone_index' => $mIdx,
                    ], 400);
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
            return response()->json([
                'message' => 'Vui lòng tích chọn ít nhất 1 mốc hiển thị khi bật tiến độ dự án.',
            ], 400);
        }

        // Kiểm tra chống ghi đè đồng thời (Optimistic Locking -> 409)
        $existing = ProjectProgress::with(['milestones', 'updater'])
            ->where('project_id', $project->id)
            ->first();

        $clientUpdatedAt = $payload['updated_at'] ?? null;
        if ($existing && $existing->updated_at) {
            $dbTimestamp = $existing->updated_at->toIso8601String();
            if ($clientUpdatedAt !== null && $clientUpdatedAt !== $dbTimestamp) {
                $updaterName = $existing->updater
                    ? ($existing->updater->name ?: $existing->updater->email)
                    : 'người dùng khác';

                return response()->json([
                    'message' => "Dữ liệu vừa được cập nhật bởi {$updaterName}, tải lại để xem.",
                    'updater_name' => $updaterName,
                    'updated_at' => $dbTimestamp,
                ], 409);
            }
        }

        // Thu thập diff để ghi nhật ký (mục 6.2)
        $oldMilestonesByOrder = [];
        if ($existing) {
            foreach ($existing->milestones as $om) {
                $oldMilestonesByOrder[$om->order] = [
                    'name'        => $om->getTranslation('name', 'vi', false),
                    'status'      => $om->status,
                    'explanation' => $om->getTranslation('explanation', 'vi', false),
                ];
            }
        }

        $milestoneChanges = [];
        foreach ($cleanMilestones as $cm) {
            $old = $oldMilestonesByOrder[$cm['order']] ?? null;
            if (!$old) {
                $milestoneChanges[] = [
                    'order'      => $cm['order'],
                    'name'       => $cm['name']['vi'],
                    'change'     => 'added',
                    'status_to'  => $cm['status'],
                    'explanation_to' => $cm['explanation']['vi'],
                ];
            } else {
                $statusChanged = $old['status'] !== $cm['status'];
                $expChanged = (string) $old['explanation'] !== (string) $cm['explanation']['vi'];
                if ($statusChanged || $expChanged) {
                    $milestoneChanges[] = [
                        'order'            => $cm['order'],
                        'name'             => $cm['name']['vi'],
                        'status_from'      => $old['status'],
                        'status_to'        => $cm['status'],
                        'explanation_from' => $old['explanation'],
                        'explanation_to'   => $cm['explanation']['vi'],
                    ];
                }
            }
        }

        $userId = auth('web')->id();
        $now = now();

        DB::transaction(function () use ($project, $enabled, $noteVi, $noteEn, $cleanMilestones, $userId, $now, $existing, $milestoneChanges, $request) {
            $progress = ProjectProgress::updateOrCreate(
                ['project_id' => $project->id],
                [
                    'enabled'      => $enabled,
                    'note'         => ['vi' => $noteVi, 'en' => $noteEn],
                    'updated_by'   => $userId,
                    'published_at' => $now,
                ]
            );
            $progress->touch();

            // Thay thế danh sách mốc & nội dung con theo thứ tự mới
            ProjectMilestone::where('project_id', $project->id)->delete();

            foreach ($cleanMilestones as $cm) {
                $milestone = ProjectMilestone::create([
                    'project_id'  => $project->id,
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

            // Ghi nhật ký thay đổi tiến độ (mục 6.2)
            AuditLog::create([
                'user_id'    => $userId,
                'action'     => 'update_progress',
                'model_type' => Project::class,
                'model_id'   => $project->id,
                'changes'    => [
                    'enabled_from'      => $existing ? (bool) $existing->enabled : false,
                    'enabled_to'        => $enabled,
                    'published_at'      => $now->toIso8601String(),
                    'milestone_changes' => $milestoneChanges,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Ghi Spatie ActivityLog khi tiến độ được bật để đồng bộ Nhật ký hoạt động & popup thông báo đẩy
            if ($enabled && function_exists('activity')) {
                $changedNames = collect($milestoneChanges)
                    ->pluck('name')
                    ->filter()
                    ->take(3)
                    ->implode(', ');
                $progressSummary = $changedNames !== ''
                    ? 'Cập nhật tiến độ: ' . $changedNames
                    : 'Cập nhật tiến độ dự án';

                activity()
                    ->performedOn($project)
                    ->causedBy(auth('web')->user())
                    ->event('updated')
                    ->withProperties([
                        'attributes' => [
                            'project_progress' => $progressSummary,
                        ],
                        'old' => [
                            'project_progress' => '',
                        ],
                    ])
                    ->log('updated');
            }
        });

        self::clearCache($project->id);

        $fresh = ProjectProgress::with(['milestones.items', 'updater'])
            ->where('project_id', $project->id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu và xuất bản tiến độ dự án thành công.',
            'data'    => $fresh->toCmsArray(),
        ]);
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
