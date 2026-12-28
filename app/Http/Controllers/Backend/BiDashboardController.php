<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\BiDashboardPreference;
use App\Models\District;
use App\Models\Guest;
use App\Models\Interest;
use App\Models\Project;
use App\Models\ProjectIndustries;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class BiDashboardController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'bi_analytics';
        $this->selectedSubMenu('bi_dashboard');
        parent::__construct();

        $user = auth('web')->user();
        if ($user && !$user->isSuperAdmin() && !Gate::allows('bi_analytics/bi_dashboard')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $user = auth('web')->user();
        $industries = ProjectIndustries::orderBy('id')->get();
        $districts = District::orderBy('name')->get(['id', 'name']);

        $preference = null;
        if (Schema::hasTable('bi_dashboard_preferences') && $user) {
            $preference = BiDashboardPreference::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'widget_order' => BiDashboardPreference::DEFAULT_WIDGET_ORDER,
                    'hidden_widgets' => [],
                    'priority_kpis' => ['total_projects', 'total_capital', 'calling_projects', 'invested_projects', 'total_investors', 'total_bookmarks'],
                    'email_digest_enabled' => false,
                    'email_digest_frequency' => 'weekly',
                    'email_digest_recipient' => $user->email,
                ]
            );
        }

        $scope = $user ? $user->getScope('project') : [];
        $scopeLabel = (!$user || $user->isSuperAdmin() || empty($scope))
            ? 'Toàn bộ Thành phố (Lãnh đạo / Quản trị)'
            : 'Theo phạm vi phân công (' . count($scope) . ' dự án)';

        // Kiểm tra thời điểm cập nhật dữ liệu gần nhất (cảnh báo nếu > 24 giờ)
        $latestProjectAt = Project::max('updated_at');
        $latestGuestAt = Guest::max('updated_at');
        $lastSyncAt = collect([$latestProjectAt, $latestGuestAt])->filter()->max();
        $lastSyncCarbon = $lastSyncAt ? \Carbon\Carbon::parse($lastSyncAt) : null;
        $isStale24h = $lastSyncCarbon ? $lastSyncCarbon->diffInHours(now()) >= 24 : false;

        return view('backend.bi_dashboard.index', compact(
            'industries',
            'districts',
            'preference',
            'scopeLabel',
            'lastSyncCarbon',
            'isStale24h'
        ));
    }

    protected function buildFilteredProjectQuery(Request $request)
    {
        $user = auth('web')->user();
        $query = Project::with(['industry', 'districts'])
            ->whereNull('parent_id')
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('is_hidden')->orWhere('is_hidden', 0);
            });

        // Áp phân quyền phạm vi dự án (QL xem theo phạm vi phân công, LĐ/SuperAdmin xem toàn bộ)
        if ($user && !$user->isSuperAdmin()) {
            $scope = $user->getScope('project');
            if (!empty($scope)) {
                $query->whereIn('id', $scope);
            }
        }

        $period = $request->input('period', 'all'); // all | month | quarter | year
        if ($period === 'month') {
            $query->where('created_at', '>=', now()->startOfMonth());
        } elseif ($period === 'quarter') {
            $query->where('created_at', '>=', now()->startOfQuarter());
        } elseif ($period === 'year') {
            $query->where('created_at', '>=', now()->startOfYear());
        }

        if ($request->filled('industry_id') && $request->input('industry_id') !== 'all') {
            $query->where('industry_number', (int) $request->input('industry_id'));
        }

        if ($request->filled('district_id') && $request->input('district_id') !== 'all') {
            $distId = (int) $request->input('district_id');
            $query->whereHas('districts', fn($q) => $q->where('districts.id', $distId));
        }

        if ($request->filled('invest_status') && $request->input('invest_status') !== 'all') {
            $st = $request->input('invest_status');
            if ($st === 'calling') {
                $query->whereIn('is_invest', [0, 3]);
            } elseif ($st === 'invested') {
                $query->where('is_invest', 1);
            } elseif ($st === 'proposed') {
                $query->where('is_invest', 2);
            }
        }

        return $query;
    }

    protected function computeBiPayload(Request $request): array
    {
        $projects = $this->buildFilteredProjectQuery($request)->get();
        $projectIds = $projects->pluck('id');
        $period = $request->input('period', 'all');
        $compareMode = $request->input('compare_mode', 'year') === 'quarter' ? 'quarter' : 'year';

        // 1. 6 KPI tổng quan
        $totalProjects = $projects->count();
        $totalCapital = round((float) $projects->sum(fn($p) => is_numeric($p->price) ? (float) $p->price : 0), 1);
        $callingProjects = $projects->filter(fn($p) => in_array((int) $p->is_invest, [0, 3], true))->count();
        $investedProjects = $projects->filter(fn($p) => (int) $p->is_invest === 1)->count();

        $guestQuery = Guest::query();
        $bookmarkQuery = Interest::where('interestable_type', Project::class);
        if ($projectIds->isNotEmpty()) {
            $bookmarkQuery->whereIn('interestable_id', $projectIds);
        } elseif ($request->filled('industry_id') || $request->filled('district_id')) {
            $bookmarkQuery->whereRaw('1 = 0');
        }

        if ($period === 'month') {
            $guestQuery->where('created_at', '>=', now()->startOfMonth());
            $bookmarkQuery->where('created_at', '>=', now()->startOfMonth());
        } elseif ($period === 'quarter') {
            $guestQuery->where('created_at', '>=', now()->startOfQuarter());
            $bookmarkQuery->where('created_at', '>=', now()->startOfQuarter());
        } elseif ($period === 'year') {
            $guestQuery->where('created_at', '>=', now()->startOfYear());
            $bookmarkQuery->where('created_at', '>=', now()->startOfYear());
        }

        $kpis = [
            'total_projects' => $totalProjects,
            'total_capital' => $totalCapital,
            'calling_projects' => $callingProjects,
            'invested_projects' => $investedProjects,
            'total_investors' => $guestQuery->count(),
            'total_bookmarks' => $bookmarkQuery->count(),
        ];

        // 2. Phân bổ theo Lĩnh vực / Ngành
        $byIndustry = [];
        foreach ($projects as $p) {
            $indId = (int) ($p->industry_number ?: 0);
            $indName = $p->industry ? $p->industry->name : 'Chưa phân ngành';
            if (!isset($byIndustry[$indId])) {
                $byIndustry[$indId] = ['id' => $indId, 'label' => $indName, 'count' => 0, 'capital' => 0.0];
            }
            $byIndustry[$indId]['count']++;
            $byIndustry[$indId]['capital'] += is_numeric($p->price) ? (float) $p->price : 0.0;
        }
        usort($byIndustry, fn($a, $b) => $b['count'] <=> $a['count']);

        // 3. Phân bổ theo Địa bàn (Top 12)
        $byDistrict = [];
        foreach ($projects as $p) {
            if ($p->districts->isEmpty()) {
                if (!isset($byDistrict[0])) {
                    $byDistrict[0] = ['id' => 0, 'label' => 'Chưa gắn địa bàn', 'count' => 0];
                }
                $byDistrict[0]['count']++;
            } else {
                foreach ($p->districts as $d) {
                    if (!isset($byDistrict[$d->id])) {
                        $byDistrict[$d->id] = ['id' => $d->id, 'label' => $d->name, 'count' => 0];
                    }
                    $byDistrict[$d->id]['count']++;
                }
            }
        }
        usort($byDistrict, fn($a, $b) => $b['count'] <=> $a['count']);
        $byDistrict = array_slice($byDistrict, 0, 12);

        // 4. Phân bổ theo Quy mô vốn
        $capitalBuckets = [
            ['key' => 'under_100', 'label' => 'Dưới 100 tỷ', 'count' => 0],
            ['key' => '100_500', 'label' => '100 – 500 tỷ', 'count' => 0],
            ['key' => '500_2000', 'label' => '500 – 2.000 tỷ', 'count' => 0],
            ['key' => 'over_2000', 'label' => 'Trên 2.000 tỷ', 'count' => 0],
            ['key' => 'unknown', 'label' => 'Chưa cập nhật vốn', 'count' => 0],
        ];
        foreach ($projects as $p) {
            $val = is_numeric($p->price) ? (float) $p->price : 0;
            if ($val <= 0) {
                $capitalBuckets[4]['count']++;
            } elseif ($val < 100) {
                $capitalBuckets[0]['count']++;
            } elseif ($val < 500) {
                $capitalBuckets[1]['count']++;
            } elseif ($val <= 2000) {
                $capitalBuckets[2]['count']++;
            } else {
                $capitalBuckets[3]['count']++;
            }
        }

        // 5. So sánh chồng lớp giữa các kỳ (Năm nay vs Năm trước, hoặc Quý này vs Quý trước)
        $compare = ['labels' => [], 'current_label' => '', 'prev_label' => '', 'current' => [], 'prev' => []];
        $allScopeProjects = Project::whereNull('parent_id')->where('is_draft', false)->where('status', 'approved')->get(['id', 'created_at']);
        $allBookmarks = Interest::where('interestable_type', Project::class)->get(['id', 'created_at']);

        if ($compareMode === 'quarter') {
            $curYear = now()->year;
            $prevYear = $curYear - 1;
            $compare['current_label'] = "Năm {$curYear} (Dự án + Quan tâm)";
            $compare['prev_label'] = "Năm {$prevYear} (Dự án + Quan tâm)";
            for ($q = 1; $q <= 4; $q++) {
                $compare['labels'][] = "Quý {$q}";
                $cStart = \Carbon\Carbon::create($curYear, ($q - 1) * 3 + 1, 1)->startOfDay();
                $cEnd = (clone $cStart)->addMonths(3)->subSecond();
                $pStart = \Carbon\Carbon::create($prevYear, ($q - 1) * 3 + 1, 1)->startOfDay();
                $pEnd = (clone $pStart)->addMonths(3)->subSecond();

                $compare['current'][] = $allScopeProjects->whereBetween('created_at', [$cStart, $cEnd])->count()
                    + $allBookmarks->whereBetween('created_at', [$cStart, $cEnd])->count();
                $compare['prev'][] = $allScopeProjects->whereBetween('created_at', [$pStart, $pEnd])->count()
                    + $allBookmarks->whereBetween('created_at', [$pStart, $pEnd])->count();
            }
        } else {
            $curYear = now()->year;
            $prevYear = $curYear - 1;
            $compare['current_label'] = "Năm {$curYear}";
            $compare['prev_label'] = "Năm {$prevYear}";
            for ($m = 1; $m <= 12; $m++) {
                $compare['labels'][] = "T{$m}";
                $cStart = \Carbon\Carbon::create($curYear, $m, 1)->startOfMonth();
                $cEnd = (clone $cStart)->endOfMonth();
                $pStart = \Carbon\Carbon::create($prevYear, $m, 1)->startOfMonth();
                $pEnd = (clone $pStart)->endOfMonth();

                $compare['current'][] = $allScopeProjects->whereBetween('created_at', [$cStart, $cEnd])->count()
                    + $allBookmarks->whereBetween('created_at', [$cStart, $cEnd])->count();
                $compare['prev'][] = $allScopeProjects->whereBetween('created_at', [$pStart, $pEnd])->count()
                    + $allBookmarks->whereBetween('created_at', [$pStart, $pEnd])->count();
            }
        }

        return [
            'kpis' => $kpis,
            'by_industry' => array_values($byIndustry),
            'by_district' => array_values($byDistrict),
            'by_capital' => $capitalBuckets,
            'period_compare' => $compare,
            'generated_at' => now()->format('H:i:s d/m/Y'),
        ];
    }

    public function getData(Request $request)
    {
        $user = auth('web')->user();
        $scope = ($user && !$user->isSuperAdmin()) ? (array) $user->getScope('project') : [];
        $scopeKey = empty($scope) ? 'all' : md5(json_encode($scope));
        $cacheKey = 'bi_dashboard_data_' . md5(json_encode([
            'period' => $request->input('period', 'all'),
            'industry_id' => $request->input('industry_id', 'all'),
            'district_id' => $request->input('district_id', 'all'),
            'invest_status' => $request->input('invest_status', 'all'),
            'compare_mode' => $request->input('compare_mode', 'year'),
            'scope' => $scopeKey,
        ]));

        $data = Cache::remember($cacheKey, 60, fn () => $this->computeBiPayload($request));

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Drill-down: trả về danh sách dự án chi tiết khi click vào 1 cột/miếng biểu đồ
     */
    public function drilldown(Request $request)
    {
        $dimension = $request->input('dimension'); // industry | district | capital
        $key = $request->input('key');

        $query = $this->buildFilteredProjectQuery($request);

        if ($dimension === 'industry') {
            if ((int) $key === 0) {
                $query->whereNull('industry_number');
            } else {
                $query->where('industry_number', (int) $key);
            }
        } elseif ($dimension === 'district') {
            if ((int) $key === 0) {
                $query->doesntHave('districts');
            } else {
                $query->whereHas('districts', fn($q) => $q->where('districts.id', (int) $key));
            }
        } elseif ($dimension === 'capital') {
            if ($key === 'under_100') {
                $query->where('price', '>', 0)->where('price', '<', 100);
            } elseif ($key === '100_500') {
                $query->where('price', '>=', 100)->where('price', '<', 500);
            } elseif ($key === '500_2000') {
                $query->where('price', '>=', 500)->where('price', '<=', 2000);
            } elseif ($key === 'over_2000') {
                $query->where('price', '>', 2000);
            } else {
                $query->where(fn($q) => $q->whereNull('price')->orWhere('price', '<=', 0));
            }
        }

        $items = $query->orderByDesc('price')->take(100)->get()->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'industry' => $p->industry->name ?? '—',
                'districts' => $p->districts->pluck('name')->implode(', ') ?: '—',
                'price' => is_numeric($p->price) && (float) $p->price > 0 ? number_format((float) $p->price, 0, ',', '.') . ' tỷ' : '—',
                'area' => $p->area ? ($p->area . ' ' . ($p->unit_type_text ?? 'ha')) : '—',
                'edit_url' => route('backend_project_edit', $p->id),
                'public_url' => !empty($p->slug) ? route('project_detail', ['slug' => $p->slug]) : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total' => $items->count(),
            'items' => $items,
        ]);
    }

    /**
     * Lưu tùy chỉnh bố cục widget cá nhân & lịch nhận email tóm tắt tự động
     */
    public function savePreferences(Request $request)
    {
        $user = auth('web')->user();
        if (!$user || !Schema::hasTable('bi_dashboard_preferences')) {
            return response()->json(['success' => false, 'message' => 'Không thể lưu cấu hình.'], 400);
        }

        $pref = BiDashboardPreference::firstOrNew(['user_id' => $user->id]);

        if ($request->has('widget_order')) {
            $pref->widget_order = array_values((array) $request->input('widget_order'));
        }
        if ($request->has('hidden_widgets')) {
            $pref->hidden_widgets = array_values((array) $request->input('hidden_widgets'));
        }
        if ($request->has('priority_kpis')) {
            $pref->priority_kpis = array_values((array) $request->input('priority_kpis'));
        }
        if ($request->has('email_digest_enabled')) {
            $pref->email_digest_enabled = $request->boolean('email_digest_enabled');
        }
        if ($request->filled('email_digest_frequency')) {
            $freq = $request->input('email_digest_frequency');
            if (in_array($freq, ['daily', 'weekly', 'monthly'], true)) {
                $pref->email_digest_frequency = $freq;
            }
        }
        if ($request->has('email_digest_recipient')) {
            $pref->email_digest_recipient = trim((string) $request->input('email_digest_recipient')) ?: $user->email;
        }

        $pref->save();

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu cấu hình Dashboard BI cá nhân.',
        ]);
    }

    /**
     * Xuất snapshot Dashboard BI ra PDF phục vụ báo cáo cuộc họp
     */
    public function exportPdf(Request $request)
    {
        $user = auth('web')->user();
        $scope = ($user && !$user->isSuperAdmin()) ? (array) $user->getScope('project') : [];
        $scopeKey = empty($scope) ? 'all' : md5(json_encode($scope));
        $filterKey = md5(json_encode([
            'period' => $request->input('period', 'all'),
            'industry_id' => $request->input('industry_id', 'all'),
            'district_id' => $request->input('district_id', 'all'),
            'invest_status' => $request->input('invest_status', 'all'),
            'compare_mode' => $request->input('compare_mode', 'year'),
            'scope' => $scopeKey,
            'exportedBy' => $user->name ?? 'Quản trị viên',
        ]));

        $latestVersion = Cache::remember('bi_pdf_data_version', 30, function () {
            return (string) (Project::max('updated_at') ?? '0');
        });

        $cacheDir = storage_path('framework/cache/pdf_bi');
        $cacheFile = $cacheDir . '/bi_' . md5($filterKey . '_' . $latestVersion) . '.pdf';
        $downloadName = 'dashboard-bi-hanoi-' . now()->format('Ymd_His') . '.pdf';

        if (File::exists($cacheFile) && (time() - File::lastModified($cacheFile)) < 180 && File::size($cacheFile) > 0) {
            return response()->download($cacheFile, $downloadName, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $payload = $this->computeBiPayload($request);

        $pdf = Pdf::loadView('backend.bi_dashboard.pdf', [
            'payload' => $payload,
            'exportedBy' => $user->name ?? 'Quản trị viên',
            'period' => $request->input('period', 'all'),
        ])->setPaper('a4', 'landscape');

        $binary = $pdf->output();
        try {
            File::ensureDirectoryExists($cacheDir);
            $tmpFile = $cacheDir . '/tmp_' . uniqid('', true) . '.pdf';
            if (file_put_contents($tmpFile, $binary) !== false) {
                @rename($tmpFile, $cacheFile);
            }
        } catch (\Throwable $e) {
            // fallback: vẫn trả PDF bình thường nếu không ghi được cache
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Content-Length' => strlen($binary),
        ]);
    }
}
