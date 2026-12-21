<?php

namespace App\Http\Controllers\Backend\VrTour;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Hotspot;
use App\Models\Project;
use App\Models\VrtourDistributionLog;
use App\Models\VrtourQrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DistributionController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'vr_tour';
        $this->selectedSubMenu('distribution');
        parent::__construct();

        $user = auth('web')->user();
        if (
            $user && !$user->isSuperAdmin()
            && !Gate::allows('vr_tour/distribution')
            && !Gate::allows('vr_tour/approval')
            && !Gate::allows('vr_tour/skin')
        ) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $keyword = trim((string) $request->input('keyword', ''));
        $qrStatus = $request->input('qr_status', 'all'); // all | active | none | revoked

        $projectsQuery = Project::query()
            ->whereNull('parent_id')
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->whereNotNull('link_vrtour')
            ->where('link_vrtour', '!=', '')
            ->orderByDesc('id');

        if ($keyword !== '') {
            $like = '%' . mb_strtolower($keyword) . '%';
            $projectsQuery->where(function ($q) use ($like) {
                $q->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.vi'))) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(name) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(slug) LIKE ?", [$like]);
            });
        }

        $projects = $projectsQuery->get();
        $projectIds = $projects->pluck('id');

        $hasTables = Schema::hasTable('vrtour_qr_codes') && Schema::hasTable('vrtour_distribution_logs');

        $qrByProject = collect();
        $channelTotalsByProject = collect();
        $hotspotsByProject = collect();
        $dailyTrend = [];
        $summary = [
            'total_vrtours' => $projects->count(),
            'active_qrs' => 0,
            'total_qr_scans' => 0,
            'total_iframe_views' => 0,
        ];

        if ($projectIds->isNotEmpty()) {
            $hotspotsByProject = Hotspot::whereIn('vrtour_id', $projectIds)
                ->where('is_draft', false)
                ->orderBy('id')
                ->get(['id', 'vrtour_id', 'potision', 'tooltip'])
                ->groupBy('vrtour_id');
        }

        if ($hasTables && $projectIds->isNotEmpty()) {
            $allQrs = VrtourQrCode::with(['creator:id,name', 'revoker:id,name'])
                ->whereIn('project_id', $projectIds)
                ->orderByDesc('version')
                ->get();

            $qrByProject = $allQrs->groupBy('project_id');

            $logAgg = VrtourDistributionLog::select(
                'project_id',
                'channel',
                DB::raw('COUNT(*) as total')
            )
                ->whereIn('project_id', $projectIds)
                ->groupBy('project_id', 'channel')
                ->get();

            foreach ($logAgg as $row) {
                $pid = $row->project_id;
                if (!isset($channelTotalsByProject[$pid])) {
                    $channelTotalsByProject[$pid] = ['qr' => 0, 'iframe' => 0];
                }
                $curr = $channelTotalsByProject[$pid];
                $curr[$row->channel] = (int) $row->total;
                $channelTotalsByProject[$pid] = $curr;
            }

            $summary['active_qrs'] = $allQrs->where('status', 'active')->count();
            $summary['total_qr_scans'] = (int) VrtourDistributionLog::where('channel', 'qr')->count();
            $summary['total_iframe_views'] = (int) VrtourDistributionLog::where('channel', 'iframe')->count();

            // Biểu đồ xu hướng 14 ngày gần nhất theo kênh QR vs Iframe
            $startDate = now()->subDays(13)->startOfDay();
            $rawDaily = VrtourDistributionLog::select(
                DB::raw('DATE(created_at) as d'),
                'channel',
                DB::raw('COUNT(*) as total')
            )
                ->where('created_at', '>=', $startDate)
                ->groupBy('d', 'channel')
                ->get();

            $dailyMap = [];
            foreach ($rawDaily as $r) {
                $dailyMap[$r->d][$r->channel] = (int) $r->total;
            }
            for ($i = 13; $i >= 0; $i--) {
                $day = now()->subDays($i)->format('Y-m-d');
                $dailyTrend[] = [
                    'label' => now()->subDays($i)->format('d/m'),
                    'qr' => $dailyMap[$day]['qr'] ?? 0,
                    'iframe' => $dailyMap[$day]['iframe'] ?? 0,
                ];
            }
        }

        $items = $projects->map(function (Project $project) use ($qrByProject, $channelTotalsByProject, $hotspotsByProject) {
            $projectQrs = $qrByProject->get($project->id, collect());
            $activeQr = $projectQrs->firstWhere('status', 'active');
            $latestQr = $projectQrs->first();
            $counts = $channelTotalsByProject->get($project->id, ['qr' => 0, 'iframe' => 0]);

            $status = 'none';
            if ($activeQr) {
                $status = 'active';
            } elseif ($latestQr) {
                $status = 'revoked';
            }

            $embedConfig = $activeQr && is_array($activeQr->embed_config)
                ? $activeQr->embed_config
                : [
                    'width' => '100%',
                    'height' => '600px',
                    'autoplay' => true,
                    'controls' => true,
                    'hotspot_id' => $activeQr ? $activeQr->hotspot_id : null,
                ];

            return (object) [
                'project' => $project,
                'active_qr' => $activeQr,
                'latest_qr' => $latestQr,
                'qr_versions' => $projectQrs,
                'qr_status' => $status,
                'qr_scans' => (int) ($counts['qr'] ?? 0),
                'iframe_views' => (int) ($counts['iframe'] ?? 0),
                'hotspots' => $hotspotsByProject->get($project->id, collect()),
                'embed_config' => $embedConfig,
                'embed_base_url' => route('show_Vrtour_embed', ['slug' => $project->slug]),
                'direct_base_url' => route('show_Vrtour', ['slug' => $project->slug]),
            ];
        });

        if ($qrStatus !== 'all') {
            $items = $items->filter(fn($item) => $item->qr_status === $qrStatus)->values();
        }

        return view('backend.vrtour.distribution.index', compact(
            'items',
            'summary',
            'dailyTrend',
            'keyword',
            'qrStatus',
            'hasTables'
        ));
    }

    public function generate(Request $request, Project $project)
    {
        $user = auth('web')->user();
        $hotspotId = $request->filled('hotspot_id') ? (int) $request->input('hotspot_id') : null;
        $reason = trim((string) $request->input('reason', ''));

        $embedConfig = [
            'width' => trim((string) $request->input('width', '100%')) ?: '100%',
            'height' => trim((string) $request->input('height', '600px')) ?: '600px',
            'autoplay' => $request->boolean('autoplay', true),
            'controls' => $request->boolean('controls', true),
            'hotspot_id' => $hotspotId,
        ];

        $targetUrl = $hotspotId
            ? route('show_Vrtour_hotspot', ['slug' => $project->slug, 'hotspot' => $hotspotId])
            : route('show_Vrtour', ['slug' => $project->slug]);

        $newQr = DB::transaction(function () use ($project, $user, $hotspotId, $targetUrl, $embedConfig, $reason) {
            // Vô hiệu hóa các bản QR đang active trước đó của dự án
            VrtourQrCode::where('project_id', $project->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'revoked',
                    'revoked_by' => $user?->id,
                    'revoked_at' => now(),
                    'revoked_reason' => $reason !== '' ? $reason : 'Cấp mới phiên bản mã QR',
                ]);

            $nextVersion = ((int) VrtourQrCode::where('project_id', $project->id)->max('version')) + 1;

            do {
                $code = 'VR' . strtoupper(Str::random(8));
            } while (VrtourQrCode::where('code', $code)->exists());

            return VrtourQrCode::create([
                'project_id' => $project->id,
                'hotspot_id' => $hotspotId,
                'code' => $code,
                'version' => $nextVersion,
                'status' => 'active',
                'target_url' => $targetUrl,
                'embed_config' => $embedConfig,
                'created_by' => $user?->id,
            ]);
        });

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_qr_generate',
            'model_type' => VrtourQrCode::class,
            'model_id' => $newQr->id,
            'changes' => [
                'project_id' => $project->id,
                'code' => $newQr->code,
                'version' => $newQr->version,
                'hotspot_id' => $hotspotId,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'qr' => $newQr,
                'short_url' => $newQr->short_url,
                'message' => "Đã sinh mã QR phiên bản v{$newQr->version} ({$newQr->code}).",
            ]);
        }

        return redirect()->route('backend_vrtour_distribution_index')
            ->with('success', "Đã sinh mã QR phiên bản v{$newQr->version} ({$newQr->code}) cho dự án {$project->name}.");
    }

    public function saveEmbedConfig(Request $request, Project $project)
    {
        $user = auth('web')->user();
        $hotspotId = $request->filled('hotspot_id') ? (int) $request->input('hotspot_id') : null;
        $embedConfig = [
            'width' => trim((string) $request->input('width', '100%')) ?: '100%',
            'height' => trim((string) $request->input('height', '600px')) ?: '600px',
            'autoplay' => $request->boolean('autoplay', true),
            'controls' => $request->boolean('controls', true),
            'hotspot_id' => $hotspotId,
        ];

        $activeQr = VrtourQrCode::where('project_id', $project->id)
            ->where('status', 'active')
            ->latest('version')
            ->first();

        if ($activeQr) {
            $activeQr->embed_config = $embedConfig;
            $activeQr->hotspot_id = $hotspotId;
            $activeQr->target_url = $hotspotId
                ? route('show_Vrtour_hotspot', ['slug' => $project->slug, 'hotspot' => $hotspotId])
                : route('show_Vrtour', ['slug' => $project->slug]);
            $activeQr->save();
        } else {
            return $this->generate($request, $project);
        }

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_embed_config_update',
            'model_type' => VrtourQrCode::class,
            'model_id' => $activeQr->id,
            'changes' => $embedConfig,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu cấu hình nhúng iframe & QR thành công.',
            'embed_config' => $embedConfig,
        ]);
    }

    public function revoke(Request $request, VrtourQrCode $qrCode)
    {
        $request->validate([
            'revoked_reason' => 'required|string|min:3|max:500',
        ], [
            'revoked_reason.required' => 'Vui lòng nhập lý do vô hiệu hóa mã QR.',
            'revoked_reason.min' => 'Lý do cần tối thiểu 3 ký tự.',
        ]);

        $user = auth('web')->user();
        $reason = trim((string) $request->input('revoked_reason'));

        $qrCode->update([
            'status' => 'revoked',
            'revoked_by' => $user?->id,
            'revoked_at' => now(),
            'revoked_reason' => $reason,
        ]);

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'vrtour_qr_revoke',
            'model_type' => VrtourQrCode::class,
            'model_id' => $qrCode->id,
            'changes' => [
                'code' => $qrCode->code,
                'version' => $qrCode->version,
                'reason' => $reason,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->boolean('regenerate') && $qrCode->project) {
            return $this->generate($request, $qrCode->project);
        }

        return redirect()->route('backend_vrtour_distribution_index')
            ->with('success', "Đã vô hiệu hóa mã QR {$qrCode->code} (v{$qrCode->version}).");
    }
}
