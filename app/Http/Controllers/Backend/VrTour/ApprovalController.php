<?php

namespace App\Http\Controllers\Backend\VrTour;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Hotspot;
use App\Models\Panorama;
use App\Models\Project;
use App\Models\VrtourPublishSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ApprovalController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'vr_tour';
        $this->selectedSubMenu('approval');
        parent::__construct();
        if (!Gate::allows('vr_tour/approval')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $user = auth('web')->user();
        $filter['name'] = $request->get('name', '');
        $activeTab = $request->get('tab', 'approved');
        $hasScheduleTable = Schema::hasTable('vrtour_publish_schedules');

        // Tự động xuất bản các lịch đã đến giờ nếu cron chưa kịp chạy
        if ($hasScheduleTable) {
            $due = VrtourPublishSchedule::with('project')
                ->where('status', 'scheduled')
                ->where('scheduled_at', '<=', now())
                ->get();
            foreach ($due as $item) {
                if ($item->project && $item->project->hide_vrtour) {
                    $item->project->update(['hide_vrtour' => 0]);
                }
                $item->update(['status' => 'published', 'published_at' => now()]);
            }
        }

        $query = Project::query()->visibleFor($user);
        $scope = $user->getScope('project');

        if (!empty($scope)) {
            $query->whereIn('id', $scope);
        }
        if (!empty($filter['name'])) {
            $query->where('name', 'like', '%' . $filter['name'] . '%');
        }

        $query->select(['id', 'name', 'link_vrtour', 'hide_vrtour'])->withCount([
            'panoramas as content_pending_count' => function ($q) {
                $q->where('status', 'pending');
            },
            'panoramas as content_approved_count' => function ($q) {
                $q->where('status', 'approved')->where('is_draft', 0);
            },
            'hotspots as hotspot_pending_count' => function ($q) {
                $q->where('status', 'pending');
            },
            'hotspots as hotspot_approved_count' => function ($q) {
                $q->where('status', 'approved')->where('is_draft', 0);
            },
            'skinApprovals as skinApproval_pending_count' => function ($q) {
                $q->where('status', 'pending');
            },
            'skinApprovals as skinApproval_approved_count' => function ($q) {
                $q->where('status', 'approved')->where('is_draft', 0);
            },
            'hotspotPositions as hotspotPosition_pending_count' => fn($q) => $q->where('status', 'pending'),
            'hotspotPositions as hotspotPosition_approved_count' => fn($q) => $q->where('status', 'approved')->whereNotNull('approved_data'),
        ]);

        $pendingCount = (clone $query)->get()->filter(function ($project) {
            return $project->content_pending_count > 0
                || $project->hotspot_pending_count > 0
                || $project->skinApproval_pending_count > 0
                || $project->hotspotPosition_pending_count > 0;
        })->count();

        $scheduledCount = 0;
        $schedules = collect();
        $activeScheduleByProject = [];

        if ($hasScheduleTable) {
            $schedQuery = VrtourPublishSchedule::with(['project:id,name,slug,link_vrtour,hide_vrtour', 'creator:id,name', 'postponer:id,name'])
                ->orderByRaw("FIELD(status, 'scheduled', 'postponed', 'published', 'cancelled')")
                ->orderBy('scheduled_at');

            if (!empty($scope)) {
                $schedQuery->whereIn('project_id', $scope);
            }
            if (!empty($filter['name'])) {
                $kw = $filter['name'];
                $schedQuery->whereHas('project', fn($q) => $q->where('name', 'like', '%' . $kw . '%'));
            }

            $scheduledCount = VrtourPublishSchedule::whereIn('status', ['scheduled', 'postponed'])
                ->when(!empty($scope), fn($q) => $q->whereIn('project_id', $scope))
                ->count();

            $activeScheduleByProject = VrtourPublishSchedule::whereIn('status', ['scheduled', 'postponed'])
                ->orderByDesc('id')
                ->get()
                ->keyBy('project_id')
                ->all();

            if ($activeTab === 'scheduled') {
                $schedules = $schedQuery->paginate(15)->withQueryString();
            }
        }

        if ($activeTab == 'pending') {
            $query->havingRaw(
                'content_pending_count > 0
                OR hotspot_pending_count > 0
                OR skinApproval_pending_count > 0
                OR hotspotPosition_pending_count > 0'
            );
        } elseif ($activeTab !== 'scheduled') {
            $query->havingRaw(
                'content_pending_count = 0
                AND hotspot_pending_count = 0
                AND skinApproval_pending_count = 0
                AND hotspotPosition_pending_count = 0'
            );
        }

        $projects = $activeTab === 'scheduled'
            ? collect()
            : $query->orderBy('name')->paginate(10)->withQueryString();

        return view(
            'backend.vrtour.approval.index',
            compact(
                'projects',
                'schedules',
                'activeScheduleByProject',
                'filter',
                'activeTab',
                'pendingCount',
                'scheduledCount',
                'hasScheduleTable'
            )
        );
    }

    public function getPendingCount()
    {
        $user = auth('web')->user();
        $scope = $user->getScope('project');

        $count = Project::query()
            ->visibleFor($user)
            ->when(!empty($scope), fn($q) => $q->whereIn('id', $scope))
            ->where(function ($query) {
                foreach (['panoramas', 'hotspots', 'skinApprovals', 'hotspotPositions'] as $relation) {
                    $query->orWhereHas($relation, fn($q) => $q->where('status', 'pending'));
                }
            })
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Lên lịch xuất bản VRTour theo ngày giờ cụ thể
     */
    public function schedulePublish(Request $request, Project $project)
    {
        $validated = $request->validate([
            'scheduled_at' => 'required|date|after:now',
            'note' => 'nullable|string|max:1000',
        ], [
            'scheduled_at.required' => 'Vui lòng chọn thời điểm xuất bản.',
            'scheduled_at.after' => 'Thời điểm lên lịch phải ở tương lai.',
        ]);

        $user = auth('web')->user();

        // Hủy lịch đang chờ cũ của cùng dự án nếu có
        VrtourPublishSchedule::where('project_id', $project->id)
            ->whereIn('status', ['scheduled', 'postponed'])
            ->update(['status' => 'cancelled']);

        $schedule = VrtourPublishSchedule::create([
            'project_id' => $project->id,
            'scheduled_at' => $validated['scheduled_at'],
            'status' => 'scheduled',
            'note' => trim((string) ($validated['note'] ?? '')) ?: null,
            'created_by' => $user?->id,
        ]);

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_schedule_create',
            'model_type' => VrtourPublishSchedule::class,
            'model_id' => $schedule->id,
            'changes' => [
                'project_id' => $project->id,
                'scheduled_at' => optional($schedule->scheduled_at)->toIso8601String(),
                'note' => $schedule->note,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('backend_vrtour_approval_index', ['tab' => 'scheduled'])
            ->with('success', "Đã lên lịch xuất bản VRTour \"{$project->name}\" lúc " . $schedule->scheduled_at->format('H:i d/m/Y') . '.');
    }

    /**
     * Lãnh đạo trì hoãn lịch xuất bản VRTour (nhập lý do + tùy chọn dời sang ngày giờ mới)
     */
    public function postponeSchedule(Request $request, VrtourPublishSchedule $schedule)
    {
        $validated = $request->validate([
            'postpone_reason' => 'required|string|min:3|max:1000',
            'new_scheduled_at' => 'nullable|date|after:now',
        ], [
            'postpone_reason.required' => 'Vui lòng nhập lý do trì hoãn xuất bản.',
            'postpone_reason.min' => 'Lý do trì hoãn cần tối thiểu 3 ký tự.',
            'new_scheduled_at.after' => 'Thời điểm dời lịch mới phải ở tương lai.',
        ]);

        $user = auth('web')->user();
        $hasNewTime = !empty($validated['new_scheduled_at']);

        $schedule->update([
            'status' => $hasNewTime ? 'scheduled' : 'postponed',
            'scheduled_at' => $hasNewTime ? $validated['new_scheduled_at'] : $schedule->scheduled_at,
            'postpone_reason' => trim($validated['postpone_reason']),
            'postponed_by' => $user?->id,
            'postponed_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_schedule_postpone',
            'model_type' => VrtourPublishSchedule::class,
            'model_id' => $schedule->id,
            'changes' => [
                'status' => $schedule->status,
                'scheduled_at' => optional($schedule->scheduled_at)->toIso8601String(),
                'postpone_reason' => $schedule->postpone_reason,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = $hasNewTime
            ? 'Đã dời lịch xuất bản sang ' . $schedule->scheduled_at->format('H:i d/m/Y') . '.'
            : 'Đã tạm hoãn lịch xuất bản VRTour.';

        return redirect()->route('backend_vrtour_approval_index', ['tab' => 'scheduled'])
            ->with('success', $msg);
    }

    /**
     * Xuất bản ngay 1 lịch đang chờ/tạm hoãn
     */
    public function publishScheduleNow(Request $request, VrtourPublishSchedule $schedule)
    {
        $user = auth('web')->user();
        if ($schedule->project && $schedule->project->hide_vrtour) {
            $schedule->project->update(['hide_vrtour' => 0]);
        }

        $schedule->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_schedule_publish_now',
            'model_type' => VrtourPublishSchedule::class,
            'model_id' => $schedule->id,
            'changes' => ['project_id' => $schedule->project_id],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('backend_vrtour_approval_index', ['tab' => 'scheduled'])
            ->with('success', 'Đã xuất bản VRTour ngay lập tức.');
    }

    /**
     * Hủy lịch xuất bản
     */
    public function cancelSchedule(Request $request, VrtourPublishSchedule $schedule)
    {
        $user = auth('web')->user();
        $schedule->update(['status' => 'cancelled']);

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_schedule_cancel',
            'model_type' => VrtourPublishSchedule::class,
            'model_id' => $schedule->id,
            'changes' => ['project_id' => $schedule->project_id],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('backend_vrtour_approval_index', ['tab' => 'scheduled'])
            ->with('success', 'Đã hủy lịch xuất bản VRTour.');
    }

    /**
     * Kiểm tra tự động tài nguyên / link hỏng trong VRTour & Hotspot trước khi phê duyệt
     */
    public function checkBrokenResources(Project $project)
    {
        $checked = 0;
        $broken = [];
        $httpChecks = 0;
        $maxHttpChecks = 20;

        $checkResource = function (string $type, string $code, string $label, ?string $rawUrl) use (&$checked, &$broken, &$httpChecks, $maxHttpChecks, $project) {
            $url = trim((string) $rawUrl);
            if ($url === '') {
                return;
            }
            $checked++;

            // Nếu là đường dẫn tương đối trong thư mục VRTour hoặc local public/storage
            if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                $cleanRel = ltrim($url, '/');
                $localExists = file_exists(public_path($cleanRel))
                    || file_exists(storage_path('app/public/' . $cleanRel));
                if ($localExists) {
                    return;
                }
                // Thử ghép với link_vrtour gốc nếu là tài nguyên nằm trong gói 3DVista
                $base = rtrim((string) $project->link_vrtour, '/');
                if ($base !== '' && (str_starts_with($base, 'http://') || str_starts_with($base, 'https://'))) {
                    $url = $base . '/' . $cleanRel;
                } else {
                    $broken[] = [
                        'type' => $type,
                        'code' => $code,
                        'label' => $label,
                        'url' => $rawUrl,
                        'error' => 'Không tìm thấy tệp cục bộ trên máy chủ',
                    ];
                    return;
                }
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                $broken[] = [
                    'type' => $type,
                    'code' => $code,
                    'label' => $label,
                    'url' => $url,
                    'error' => 'Định dạng URL không hợp lệ',
                ];
                return;
            }

            if ($httpChecks >= $maxHttpChecks) {
                return;
            }
            $httpChecks++;

            try {
                $resp = Http::timeout(3)->withoutVerifying()->head($url);
                if ($resp->status() === 405 || $resp->status() === 403) {
                    $resp = Http::timeout(3)->withoutVerifying()->get($url);
                }
                if ($resp->status() >= 400) {
                    $broken[] = [
                        'type' => $type,
                        'code' => $code,
                        'label' => $label,
                        'url' => $url,
                        'error' => 'HTTP ' . $resp->status(),
                    ];
                }
            } catch (\Throwable $e) {
                $broken[] = [
                    'type' => $type,
                    'code' => $code,
                    'label' => $label,
                    'url' => $url,
                    'error' => 'Không thể kết nối / Timeout',
                ];
            }
        };

        // 1. Kiểm tra link VRTour chính của dự án
        if (empty($project->link_vrtour)) {
            $broken[] = [
                'type' => 'VRTour',
                'code' => 'ROOT',
                'label' => 'Đường dẫn VRTour chính',
                'url' => '(trống)',
                'error' => 'Dự án chưa cấu hình link VRTour',
            ];
        } else {
            $checkResource('VRTour', 'ROOT', 'Đường dẫn VRTour chính', $project->link_vrtour);
        }

        // 2. Kiểm tra URL tài nguyên của các Hotspot (ưu tiên bản chờ duyệt & bản gốc)
        $hotspots = Hotspot::where('vrtour_id', $project->id)
            ->orderByDesc('is_draft')
            ->get(['id', 'potision', 'tooltip', 'url', 'is_draft']);

        foreach ($hotspots as $hs) {
            $label = ($hs->tooltip ?: ($hs->potision ?: ('Hotspot #' . $hs->id))) . ($hs->is_draft ? ' (Chờ duyệt)' : '');
            $checkResource('Hotspot', (string) ($hs->potision ?: ('#' . $hs->id)), $label, $hs->url);
        }

        // 3. Kiểm tra file audio trong Panorama
        $panoramas = Panorama::where('vrtour_id', $project->id)
            ->orderByDesc('is_draft')
            ->get(['id', 'ids', 'title', 'audio', 'audio_en', 'is_draft']);

        foreach ($panoramas as $pano) {
            $label = ($pano->title ?: ('Cảnh #' . $pano->id)) . ($pano->is_draft ? ' (Chờ duyệt)' : '');
            if (!empty($pano->audio)) {
                $checkResource('Audio VI', (string) ($pano->ids ?: ('#' . $pano->id)), $label, $pano->audio);
            }
            if (!empty($pano->audio_en)) {
                $checkResource('Audio EN', (string) ($pano->ids ?: ('#' . $pano->id)), $label, $pano->audio_en);
            }
        }

        return response()->json([
            'success' => true,
            'project_name' => $project->name,
            'total_checked' => $checked,
            'broken_count' => count($broken),
            'broken_items' => $broken,
            'truncated_http' => $httpChecks >= $maxHttpChecks,
        ]);
    }
}
