<?php

namespace App\Http\Controllers\Backend\VrTour;

use App\Http\Controllers\Controller;
use App\Models\Panorama;
use App\Models\Project;
use App\Models\VrtourHotspotPosition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use App\Models\VrtourVersion;

class EditVrtourHotspotController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'vr_tour';
        $this->selectedSubMenu('edit-hotspot');
        parent::__construct();

        if (!Gate::allows('vr_tour/edit-hotspot')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function list(Request $request)
    {
        $keyword = trim((string) $request->input('keyword'));

        $projects = $this->accessibleProjects()
            ->whereNotNull('link_vrtour')->where('link_vrtour', '!=', '')
            ->when($keyword !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('vrtour_code', 'like', "%{$keyword}%")))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('backend.vrtour.edit-hotspot.list', compact('projects', 'keyword'));
    }

    public function index($vrtour_id)
    {
        $this->project($vrtour_id);

        $panorama = collect($this->fetch($vrtour_id, 'get-data-pano.json'))
            ->first();

        abort_unless($panorama && !empty($panorama['id']), 404, 'Dự án chưa có Panorama.');

        return redirect()->route('backend_vrtour_edit_hotspot_panorama', [
            'vrtour_id' => $vrtour_id,
            'panorama_id' => $panorama['id'],
        ]);
    }

    /**
     * Trang xem trước Panorama và Hotspot.
     */
    public function preview($vrtour_id, $panorama_id)
    {
        $vrtour = $this->project($vrtour_id);
        $panorama = $this->findPanorama($vrtour_id, $panorama_id);

        return view('backend.vrtour.edit-hotspot.preview', compact(
            'vrtour',
            'panorama',
            'panorama_id'
        ));
    }

    /**
     * Hiển thị trang chỉnh sửa theo Panorama.
     */
    public function edit($vrtour_id, $panorama_id)
    {
        $vrtour = $this->project($vrtour_id);
        $panorama = $this->findPanorama($vrtour_id, $panorama_id);

        return view('backend.vrtour.edit-hotspot.index', compact(
            'vrtour',
            'panorama',
            'panorama_id'
        ));
    }
    public function getData($vrtour_id, $panorama_id)
    {
        $panorama = $this->findPanorama($vrtour_id, $panorama_id);

        $user = auth('web')->user();
        $row = $this->ticket($vrtour_id, $panorama_id)->with('user')->first();

        $labelAudio = $row?->label_audio ?: 'toancanh';

        $audio = Panorama::query()
            ->where('vrtour_id', $vrtour_id)
            ->where('label_audio', $labelAudio)
            ->where('is_draft', false)
            ->first();

        $audioUrl = function ($path) {
            if (!$path) {
                return null;
            }

            return preg_match('/^https?:\/\//i', $path)
                ? $path
                : url('/' . ltrim($path, '/'));
        };

        $pending = $row?->status === 'pending';

        // Nháp bị từ chối chỉ hiện lại cho người gửi để sửa tiếp.
        $showDraft = $pending || $row?->user_id === $user->id;

        $approved = $row?->approved_data ?? [];
        $draft = $row?->draft_data ?? [];

        $source = $this->source($vrtour_id, $panorama_id);

        $hotspots = $source->map(function ($h) use ($approved, $draft, $showDraft) {
            $value = ($showDraft ? ($draft[$h['id']] ?? null) : null)
                ?? ($approved[$h['id']] ?? null);

            if (!$value) {
                return $h;
            }

            $hidden = $this->state($h)['enabled'] && !$value['enabled'];

            return array_merge($h, $value, ['hidden' => $hidden]);
        })->values();

        $changes = collect($draft)
            ->filter(fn($v, $id) => $source->has($id))
            ->map(fn($new, $id) => [
                'id'  => $id,
                'old' => $approved[$id] ?? $this->state($source[$id]),
                'new' => $new,
            ])->values();

        return response()->json([
            'success'      => true,
            'panorama'     => $panorama,
            'panorama_id'  => $panorama_id,
            'hotspots'     => $hotspots,
            'revision'     => $row?->revision ?? 0,

            'ticket' => $changes->isEmpty() ? null : [
                'status'     => $row->status,
                'level'      => $row->approval_level,
                'user'       => $row->user?->name,
                'reason'     => $row->reject_reason,
                'updated_at' => $row->updated_at?->format('d/m/Y H:i'),
                'changes'    => $changes,
            ],

            'audio' => [
                'label_audio' => $labelAudio,
                'vn' => $audioUrl($audio?->audio),
                'en' => $audioUrl($audio?->audio_en),
            ],

            'canEdit'   => !$pending || (!$user->is_super_admin && $row->user_id === $user->id),
            'canReview' => $pending && ($user->is_super_admin || ($user->is_approve && $row->approval_level < 1)),
            'canReject' => $pending && ($user->is_super_admin || $user->is_approve),
        ]);
    }

    public function saveJson(Request $request, $vrtour_id, $panorama_id)
    {
        $this->project($vrtour_id);
        $this->findPanorama($vrtour_id, $panorama_id);

        $data = $request->validate([
            'revision'         => 'required|integer',
            'hotspots'         => 'required|array',
            'hotspots.*.id'    => 'required|string',
            'hotspots.*.yaw'   => 'required|numeric',
            'hotspots.*.pitch' => 'required|numeric',
        ]);

        $hotspots = $request->input('hotspots');
        $source = $this->source($vrtour_id, $panorama_id);
        $user = auth('web')->user();

        $message = DB::transaction(function () use (
            $data,
            $hotspots,
            $source,
            $user,
            $vrtour_id,
            $panorama_id
        ) {
            $row = $this->lockedTicket($vrtour_id, $panorama_id, $data['revision']);

            if ($row?->status === 'pending') {
                abort_if($user->is_super_admin, 423, 'Hãy duyệt hoặc từ chối phiếu đang chờ trước khi sửa.');
                abort_if($row->user_id !== $user->id, 423, 'Người khác đang có phiếu chờ duyệt.');
            }

            $approved = $row?->approved_data ?? [];
            $draft = [];

            foreach ($hotspots as $h) {
                $id = $h['id'];

                if (!$source->has($id)) {
                    continue;
                }

                $new = $this->state($h);

                if ($new != ($approved[$id] ?? $this->state($source[$id]))) {
                    $draft[$id] = $new;
                }
            }

            if (!$draft) {
                if ($row) {
                    $this->discard($row);
                }

                return 'Không có thay đổi so với bản đã duyệt.';
            }

            if ($row?->status === 'pending' && $row->draft_data == $draft) {
                return 'Phiếu không có gì mới.';
            }

            $isAdmin = (bool) $user->is_super_admin;

            $row ??= new VrtourHotspotPosition([
                'vrtour_id' => $vrtour_id,
                'panorama_id' => $panorama_id,
            ]);

            $row->fill([
                'approved_data'  => $isAdmin ? array_merge($approved, $draft) : ($approved ?: null),
                'draft_data'     => $isAdmin ? null : $draft,
                'status'         => $isAdmin ? 'approved' : 'pending',
                'approval_level' => $isAdmin ? 2 : ($user->is_approve ? 1 : 0),
                'revision'       => (int) $row->revision + 1,
                'user_id'        => $user->id,
                'reject_reason'  => null,
            ])->save();

            if (!$isAdmin) {
                return 'Đã gửi duyệt cấp ' . ($user->is_approve ? 2 : 1) . '.';
            }

            $version = VrtourVersion::recordHotspotPosition(
                (int) $vrtour_id,
                $user->id,
                $this->positionPairs($approved, $draft, $source)
            );

            return $this->withNotice('Đã cập nhật vị trí.', $version);
        });

        if ($user->is_super_admin) {
            Project::findOrFail($vrtour_id)->syncHotspotPositionFile($panorama_id);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function review(Request $request, $vrtour_id, $panorama_id)
    {
        $this->project($vrtour_id);
        $this->findPanorama($vrtour_id, $panorama_id);

        $user = auth('web')->user();

        abort_unless($user->is_super_admin || $user->is_approve, 403);

        $data = $request->validate([
            'revision' => 'required|integer',
            'action'   => 'required|in:approve,reject',
            'reason'   => 'required_if:action,reject|nullable|string|max:1000',
        ]);

        $source = $data['action'] === 'approve' && $user->is_super_admin
            ? $this->source($vrtour_id, $panorama_id)
            : collect();

        $message = DB::transaction(function () use (
            $data,
            $user,
            $vrtour_id,
            $panorama_id,
            $source
        ) {
            $row = $this->lockedTicket($vrtour_id, $panorama_id, $data['revision']);

            abort_unless($row?->status === 'pending', 422, 'Không còn phiếu chờ duyệt.');

            $pairs = [];

            if ($data['action'] === 'reject') {
                $row->fill([
                    'status' => 'rejected',
                    'approval_level' => 0,
                    'reject_reason' => $data['reason'],
                ]);
            } elseif ($user->is_super_admin) {
                $approved = $row->approved_data ?? [];
                $pairs = $this->positionPairs($approved, $row->draft_data, $source);

                $row->fill([
                    'approved_data'  => array_merge($approved, $row->draft_data),
                    'draft_data'     => null,
                    'status'         => 'approved',
                    'approval_level' => 2,
                ]);
            } else {
                abort_if($row->approval_level >= 1, 422, 'Phiếu đã qua duyệt cấp 1.');
                $row->approval_level = 1;
            }

            $row->revision++;
            $row->save();

            if (!$pairs) {
                return 'Đã xử lý phiếu.';
            }

            $version = VrtourVersion::recordHotspotPosition(
                (int) $vrtour_id,
                $row->user_id,
                $pairs,
                [
                    'confirmed_by' => $user->id,
                    'confirmed_at' => now(),
                ]
            );

            return $this->withNotice('Đã xử lý phiếu.', $version);
        });

        if ($data['action'] === 'approve' && $user->is_super_admin) {
            Project::findOrFail($vrtour_id)->syncHotspotPositionFile($panorama_id);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function resetJson($vrtour_id, $panorama_id)
    {
        $project = $this->project($vrtour_id);
        $this->findPanorama($vrtour_id, $panorama_id);

        $user = auth('web')->user();

        DB::transaction(function () use ($vrtour_id, $panorama_id, $user) {
            Project::whereKey($vrtour_id)->lockForUpdate()->first();

            $row = $this->ticket($vrtour_id, $panorama_id)->lockForUpdate()->first();

            if (!$row) {
                return;
            }

            abort_unless(
                $user->is_super_admin || $row->user_id == $user->id,
                403,
                'Bạn không có quyền khôi phục dữ liệu này.'
            );

            $row->update([
                'approved_data'  => null,
                'draft_data'     => null,
                'status'         => 'approved',
                'approval_level' => 2,
                'reject_reason'  => null,
                'revision'       => $row->revision + 1,
            ]);
        });

        $project->syncHotspotPositionFile($panorama_id);

        return response()->json([
            'success' => true,
            'message' => 'Đã khôi phục toàn bộ vị trí Hotspot về dữ liệu gốc.',
        ]);
    }

    /** Lấy ảnh hotspot hộ trình duyệt (tránh bị CSP chặn) */
    public function media($vrtour_id, $file)
    {
        abort_unless(preg_match('/^[A-Za-z0-9_\-]+\.(png|jpe?g|webp)$/i', $file), 404);

        return $this->proxy($vrtour_id, $file);
    }

    public function tile($vrtour_id, $panorama_id, $face, $level, $row, $column)
    {
        abort_unless(
            preg_match('/^[fblrud]$/', $face)
                && ctype_digit($level . $row . $column),
            404
        );

        $this->findPanorama($vrtour_id, $panorama_id);

        return $this->proxy(
            $vrtour_id,
            $panorama_id . "_0/{$face}/{$level}/{$row}_{$column}.jpg"
        );
    }

    private function proxy($vrtour_id, string $path)
    {
        $response = Http::timeout(10)->get($this->tourUrl($vrtour_id) . '/media/' . $path);
        abort_unless($response->successful(), 404);

        return response($response->body())
            ->header('Content-Type', $response->header('Content-Type'))
            ->header('Cache-Control', 'private, max-age=3600');
    }

    private function accessibleProjects()
    {
        $user = auth('web')->user();
        $scope = $user->getScope('project');

        return Project::query()->visibleFor($user)->when(!empty($scope), fn($q) => $q->whereIn('id', $scope));
    }

    private function project($vrtour_id)
    {
        return $this->accessibleProjects()->findOrFail($vrtour_id);
    }

    private function tourUrl($vrtour_id): string
    {
        $url = $this->project($vrtour_id)->vrtourBaseUrl();
        abort_if($url === '', 422, 'Dự án chưa cấu hình link VRTour.');
        return $url;
    }

    private function fetch($vrtour_id, string $file): array
    {
        return Http::connectTimeout(5)->timeout(10)
            ->get($this->tourUrl($vrtour_id) . '/vista3d/' . $file)
            ->throw()->json() ?? [];
    }

    private function findPanorama($vrtour_id, string $panorama_id): array
    {
        $panorama = collect($this->fetch($vrtour_id, 'get-data-pano.json'))->firstWhere('id', $panorama_id);

        abort_unless($panorama, 404, 'Không tìm thấy Panorama cần chỉnh sửa.');

        return $panorama;
    }

    private function source($vrtour_id, string $panorama_id)
    {
        return collect($this->fetch($vrtour_id, 'get-data-hotspot.json'))
            ->where('panoramaId', $panorama_id)
            ->keyBy('id');
    }

    private function ticket($vrtour_id, string $panorama_id)
    {
        return VrtourHotspotPosition::where('vrtour_id', $vrtour_id)
            ->where('panorama_id', $panorama_id);
    }

    private function lockedTicket($vrtour_id, string $panorama_id, $revision)
    {
        Project::whereKey($vrtour_id)->lockForUpdate()->first();

        $row = $this->ticket($vrtour_id, $panorama_id)->first();

        abort_if(
            ($row?->revision ?? 0) !== (int) $revision,
            409,
            'Phiếu vừa được thay đổi, hãy tải lại trang.'
        );

        return $row;
    }

    private function discard(VrtourHotspotPosition $row): void
    {
        $row->approved_data
            ? $row->update(['draft_data' => null, 'status' => 'approved', 'revision' => $row->revision + 1])
            : $row->delete();
    }

    private function state(array $h): array
    {
        return [
            'yaw'     => round((float) $h['yaw'], 6),
            'pitch'   => round((float) $h['pitch'], 6),
            'enabled' => filter_var($h['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /** Ghép cặp trước/sau cho các hotspot được duyệt */
    private function positionPairs(array $approved, array $draft, $source): array
    {
        $pairs = [];
        foreach ($draft as $id => $new) {
            $h = $source->get($id);
            // label chỉ để hiển thị tên hotspot trong lịch sử
            $label = ['label' => $h['label'] ?? $h['name'] ?? $h['title'] ?? $id];
            $old = $approved[$id] ?? ($h ? $this->state($h) : null);

            $pairs[] = [$id, $old === null ? null : $old + $label, $new + $label];
        }

        return $pairs;
    }
    private function withNotice(string $message, ?VrtourVersion $version): string
    {
        $notice = $version?->pruneNotice();

        return $notice ? $message . ' ' . $notice : $message;
    }
}
