<?php

namespace App\Http\Controllers\Backend;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\InvestmentGuide;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectIndustries;
use App\Models\User;
use App\Models\VisitLog;
use App\Models\SiteVisitor;
use Spatie\Activitylog\Models\Activity;
use App\Services\LogExportService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{

    protected $logExportService;

    public function __construct(LogExportService $logExportService)
    {
        $this->selectedMainMenu = 'dashboard';
        $this->logExportService = $logExportService;
        parent::__construct();
    }

    public function index(Request $request)
    {
        $user = auth('web')->user();
        if ($user->status_approve != 'approved') {
            auth('web')->logout();
            return redirect()->route('login')->with('error', 'Tài khoản của bạn đang chờ phê duyệt hoặc bị từ chối. Vui lòng liên hệ quản trị viên.');
        }

        // A member with the Dashboard permission is intentionally read-only:
        // they can see the same reporting screen without receiving permissions
        // for any content or system-management module.
        if ($user->isSuperAdmin() || $user->hasPermission('dashboard')) {
            $canUseDashHtmlCache = !$request->ajax()
                && !$request->filled('search_log')
                && !$request->filled('event_log')
                && (int) $request->get('activity_page', 1) === 1
                && (int) $request->get('range', 6) === 6
                && !$request->filled('visitor_month')
                && !session()->has('errors')
                && !session()->has('success')
                && !session()->has('error')
                && !session()->has('status');

            $dashHtmlFile = storage_path('framework/cache/page_html_dash_' . $user->id . '_' . app()->getLocale() . '.html');
            $dashLockKey = 'lock_page_html_dash_' . $user->id . '_' . app()->getLocale();
            if ($canUseDashHtmlCache && is_file($dashHtmlFile) && filesize($dashHtmlFile) > 4096) {
                $age = time() - (int) @filemtime($dashHtmlFile);
                if ($age < 180 || !Cache::add($dashLockKey, 1, 30)) {
                    $cachedHtml = @file_get_contents($dashHtmlFile);
                    if (is_string($cachedHtml) && $cachedHtml !== '') {
                        $csrf = csrf_token();
                        if (is_string($csrf) && $csrf !== '') {
                            $cachedHtml = str_replace('__PAGE_CSRF_PH__', $csrf, $cachedHtml);
                        }
                        return response($cachedHtml, 200, ['Content-Type' => 'text/html; charset=utf-8']);
                    }
                }
            }

            $coreStats = Cache::remember('dashboard_core_project_stats_v1', 300, function () {
                $quantityProjects = Project::publicVisible()->count() ?? 0;
                $quantityUser = Guest::count() ?? 0;
                $quantityPost = Post::count() ?? 0;
                $quantityInvestmentGuide = InvestmentGuide::count() ?? 0;

                // Project completion stats (cùng bộ lọc dự án công khai với tổng số dự án)
                $totalInvestment = Project::publicVisible()->sum('price') ?? 0;

                $allProjects = Project::publicVisible()
                    ->select('id', 'name', 'lat', 'lng', 'link_vrtour', 'vrtour_code', 'legal_file', 'legal_description', 'is_invest')
                    ->get();

                $has_general_info_count = 0;
                $has_general_info = collect();
                $missing_general_info = collect();
                $has_location_count = 0;
                $has_location = collect();
                $missing_location = collect();
                $has_vrtour_count = 0;
                $has_vrtour = collect();
                $missing_vrtour = collect();
                $has_legal_count = 0;
                $has_legal_projects = collect();
                $missing_legal = collect();
                $has_investor_count = 0;
                $has_investor = collect();
                $missing_investor = collect();
                $has_calling_investment_count = 0;
                $has_calling_investment = collect();
                $missing_calling_investment = collect();
                $has_proposed_investor_count = 0;
                $has_proposed_investor = collect();
                $missing_proposed_investor = collect();

                foreach ($allProjects as $p) {
                    if (!empty($p->name)) {
                        $has_general_info_count++;
                        $has_general_info->push($p);
                    } else {
                        $missing_general_info->push($p);
                    }

                    if (!empty($p->lat) && !empty($p->lng)) {
                        $has_location_count++;
                        $has_location->push($p);
                    } else {
                        $missing_location->push($p);
                    }

                    if (!empty($p->link_vrtour)) {
                        $has_vrtour_count++;
                        $has_vrtour->push($p);
                    } else {
                        $missing_vrtour->push($p);
                    }

                    $has_legal = false;
                    if (!empty($p->legal_file) && $p->legal_file !== 'null') {
                        $has_legal = true;
                    }

                    if (!$has_legal && !empty($p->legal_description)) {
                        $vi = $p->getTranslation('legal_description', 'vi', false);
                        $en = $p->getTranslation('legal_description', 'en', false);

                        $vi_decoded = is_string($vi) ? json_decode($vi, true) : $vi;
                        $en_decoded = is_string($en) ? json_decode($en, true) : $en;

                        $vi_has_content = (!empty($vi) && $vi !== '[]' && $vi !== 'null' && (!is_array($vi_decoded) || count($vi_decoded) > 0));
                        $en_has_content = (!empty($en) && $en !== '[]' && $en !== 'null' && (!is_array($en_decoded) || count($en_decoded) > 0));

                        if ($vi_has_content || $en_has_content) {
                            $has_legal = true;
                        }
                    }

                    if ($has_legal) {
                        $has_legal_count++;
                        $has_legal_projects->push($p);
                    } else {
                        $missing_legal->push($p);
                    }

                    $investStatus = (int) ($p->is_invest ?? 0);

                    if ($investStatus === 0) {
                        $has_calling_investment_count++;
                        $has_calling_investment->push($p);
                    } else {
                        $missing_calling_investment->push($p);
                    }

                    if ($investStatus === 1) {
                        $has_investor_count++;
                        $has_investor->push($p);
                    } else {
                        $missing_investor->push($p);
                    }

                    if ($investStatus === 2) {
                        $has_proposed_investor_count++;
                        $has_proposed_investor->push($p);
                    } else {
                        $missing_proposed_investor->push($p);
                    }
                }

                $projectStats = [
                    'total' => $quantityProjects,
                    'has_general_info' => $has_general_info_count,
                    'has_location' => $has_location_count,
                    'has_vrtour' => $has_vrtour_count,
                    'has_legal' => $has_legal_count,
                    'has_calling_investment' => $has_calling_investment_count,
                    'has_investor' => $has_investor_count,
                    'has_proposed_investor' => $has_proposed_investor_count,
                ];

                $missingProjects = [
                    'general_info' => $missing_general_info,
                    'location' => $missing_location,
                    'vrtour' => $missing_vrtour,
                    'legal' => $missing_legal,
                    'calling_investment' => $missing_calling_investment,
                    'investor' => $missing_investor,
                    'proposed_investor' => $missing_proposed_investor,
                ];

                $hasProjects = [
                    'general_info' => $has_general_info,
                    'location' => $has_location,
                    'vrtour' => $has_vrtour,
                    'legal' => $has_legal_projects,
                    'calling_investment' => $has_calling_investment,
                    'investor' => $has_investor,
                    'proposed_investor' => $has_proposed_investor,
                ];

                return compact(
                    'quantityProjects',
                    'quantityUser',
                    'quantityPost',
                    'quantityInvestmentGuide',
                    'totalInvestment',
                    'projectStats',
                    'missingProjects',
                    'hasProjects'
                );
            });

            extract($coreStats);

            // Visitor Stats
            $todayDate = now()->toDateString();
            $visitStats = Cache::remember('dashboard_visit_stats_' . $todayDate, 600, function () use ($todayDate) {
                return [
                    'unique_ips_today' => VisitLog::whereDate('created_at', $todayDate)->count(),
                    'bots_today' => VisitLog::whereDate('created_at', $todayDate)->where('is_bot', true)->count(),
                ];
            });

            $visitorMonthInput = $request->get('visitor_month', now()->format('Y-m'));
            try {
                $visitorMonth = \Carbon\Carbon::createFromFormat('Y-m', $visitorMonthInput)->startOfMonth();
            } catch (\Exception $e) {
                $visitorMonth = now()->startOfMonth();
            }
            $visitorMonthStart = $visitorMonth->copy()->startOfMonth();
            $visitorMonthEnd = $visitorMonth->copy()->endOfMonth();

            $cacheKeyMonth = 'dashboard_site_visitor_stats_' . $visitorMonth->format('Y_m');
            $cacheDuration = $visitorMonth->isCurrentMonth() ? 600 : 86400 * 30; // 10 mins current, 30 days past

            $siteVisitorStats = Cache::remember($cacheKeyMonth, $cacheDuration, function () use ($visitorMonthStart, $visitorMonthEnd, $visitorMonth) {
                $totalSiteVisitors = SiteVisitor::whereBetween('visit_date', [
                        $visitorMonthStart->toDateString(),
                        $visitorMonthEnd->toDateString(),
                    ])
                    ->distinct('ip_address')
                    ->count('ip_address');

                $returningVisitors = \DB::table(function ($query) use ($visitorMonthStart, $visitorMonthEnd) {
                    $query->from('site_visitors')
                        ->select('ip_address')
                        ->whereBetween('visit_date', [
                            $visitorMonthStart->toDateString(),
                            $visitorMonthEnd->toDateString(),
                        ])
                        ->groupBy('ip_address')
                        ->havingRaw('COUNT(DISTINCT visit_date) >= 2');
                }, 'sub')->count();

                $totalHitsInMonth = SiteVisitor::whereBetween('visit_date', [
                        $visitorMonthStart->toDateString(),
                        $visitorMonthEnd->toDateString(),
                    ])
                    ->sum('hits');

                return [
                    'total_visitors' => $totalSiteVisitors,
                    'returning_visitors' => $returningVisitors,
                    'visitors_in_month' => $totalSiteVisitors,
                    'total_hits_in_month' => $totalHitsInMonth,
                    'month_label' => $visitorMonth->format('m/Y'),
                    'month_value' => $visitorMonth->format('Y-m'),
                ];
            });
            
            $monthIps = Cache::remember('dashboard_site_visitor_month_ips_' . $visitorMonth->format('Y_m'), $cacheDuration, function () use ($visitorMonthStart, $visitorMonthEnd) {
                return SiteVisitor::select(
                        'ip_address',
                        \DB::raw('SUM(hits) as hits'),
                        \DB::raw('COUNT(DISTINCT visit_date) as visit_days'),
                        \DB::raw('MIN(visit_date) as first_visit_date'),
                        \DB::raw('MAX(visit_date) as last_visit_date')
                    )
                    ->whereBetween('visit_date', [
                        $visitorMonthStart->toDateString(),
                        $visitorMonthEnd->toDateString(),
                    ])
                    ->groupBy('ip_address')
                    ->orderByDesc('hits')
                    ->limit(2000)
                    ->get();
            });

            $visitorMonthlyLabels = [];
            $visitorMonthlyData = [];
            $returningVisitorMonthlyData = [];
            for ($i = 11; $i >= 0; $i--) {
                $month = now()->startOfMonth()->subMonths($i);
                $start = $month->copy()->startOfMonth()->toDateString();
                $end = $month->copy()->endOfMonth()->toDateString();
                
                $cacheKey = 'dashboard_visitor_month_loop_' . $month->format('Y_m');
                $cacheLoopDuration = $month->isCurrentMonth() ? 600 : 86400 * 30;

                $data = Cache::remember($cacheKey, $cacheLoopDuration, function () use ($start, $end) {
                    $monthlyData = SiteVisitor::whereBetween('visit_date', [$start, $end])
                        ->distinct('ip_address')
                        ->count('ip_address');
                    
                    $returningData = \DB::table(function ($query) use ($start, $end) {
                        $query->from('site_visitors')
                            ->select('ip_address')
                            ->whereBetween('visit_date', [$start, $end])
                            ->groupBy('ip_address')
                            ->havingRaw('COUNT(DISTINCT visit_date) >= 2');
                    }, 'sub')->count();

                    return [
                        'monthly' => $monthlyData,
                        'returning' => $returningData,
                    ];
                });

                $visitorMonthlyLabels[] = $month->format('m/Y');
                $visitorMonthlyData[] = $data['monthly'];
                $returningVisitorMonthlyData[] = $data['returning'];
            }

            // Historical Visit stats for the last 7 days
            $visitChartLabels = [];
            $visitChartData = [];
            $botChartData = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = now()->subDays($i)->format('Y-m-d');
                
                $cacheKeyDaily = 'dashboard_visit_log_daily_' . $d;
                $cacheDailyDuration = ($i === 0) ? 600 : 86400 * 30;

                $visitData = Cache::remember($cacheKeyDaily, $cacheDailyDuration, function () use ($d) {
                    return [
                        'total' => VisitLog::whereDate('created_at', $d)->count(),
                        'bot' => VisitLog::whereDate('created_at', $d)->where('is_bot', true)->count(),
                    ];
                });

                $visitChartLabels[] = now()->subDays($i)->format('d/m');
                $visitChartData[] = $visitData['total'];
                $botChartData[] = $visitData['bot'];
            }

            // Monthly Activity Chart Data + Industry distribution (cached 60s)
            $range = (int) $request->get('range', 6);
            if ($range <= 0 || $range > 24) $range = 6; // Limit range for performance

            $chartCacheKey = 'dashboard_monthly_industry_' . $range . '_' . app()->getLocale();
            $chartStats = Cache::remember($chartCacheKey, 300, function () use ($range) {
                $rangeStartDate = now()->startOfMonth()->subMonths($range - 1);

                $projectByMonth = Project::where('created_at', '>=', $rangeStartDate)
                    ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym');
                $postByMonth = Post::where('created_at', '>=', $rangeStartDate)
                    ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym');
                $guestByMonth = Guest::where('created_at', '>=', $rangeStartDate)
                    ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym');
                $guideByMonth = InvestmentGuide::where('created_at', '>=', $rangeStartDate)
                    ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym');

                $chartLabels = [];
                $projectChartData = [];
                $postChartData = [];
                $guestChartData = [];
                $investmentGuideChartData = [];

                for ($i = $range - 1; $i >= 0; $i--) {
                    $date = now()->startOfMonth()->subMonths($i);
                    $ym = $date->format('Y-m');
                    $month = $date->format('m');

                    $chartLabels[] = 'Tháng ' . (int)$month;
                    $projectChartData[] = (int) ($projectByMonth[$ym] ?? 0);
                    $postChartData[] = (int) ($postByMonth[$ym] ?? 0);
                    $guestChartData[] = (int) ($guestByMonth[$ym] ?? 0);
                    $investmentGuideChartData[] = (int) ($guideByMonth[$ym] ?? 0);
                }

                $industries = ProjectIndustries::all();
                $industryCounts = Project::publicVisible()
                    ->selectRaw('industry_number, COUNT(*) as total')
                    ->groupBy('industry_number')
                    ->pluck('total', 'industry_number');
                $industryLabels = [];
                $industryData = [];
                foreach ($industries as $industry) {
                    $industryLabels[] = $industry->getTranslation('name', app()->getLocale());
                    $industryData[] = (int) ($industryCounts[$industry->id] ?? 0);
                }

                return compact(
                    'chartLabels',
                    'projectChartData',
                    'postChartData',
                    'guestChartData',
                    'investmentGuideChartData',
                    'industryLabels',
                    'industryData'
                );
            });
            extract($chartStats);

            // Activity Logs
            $activitySearch = $request->get('search_log');
            $activityEvent = $request->get('event_log');
            $activityPage = (int) $request->get('activity_page', 1);

            $queryActivities = function () use ($activitySearch, $activityEvent, $request) {
                return Activity::with(['causer', 'subject'])
                    ->whereNotNull('causer_id')
                    ->latest()
                    ->when($activitySearch, function ($query) use ($activitySearch) {
                        return $query->where('description', 'like', "%{$activitySearch}%")
                            ->orWhere('properties', 'like', "%{$activitySearch}%")
                            ->orWhereHasMorph('causer', [User::class], function ($q) use ($activitySearch) {
                                $q->where('name', 'like', "%{$activitySearch}%");
                            });
                    })
                    ->when($activityEvent, function ($query) use ($activityEvent) {
                        return $query->where('event', $activityEvent);
                    })
                    ->where(function ($query) {
                        $query->where('event', '!=', 'created')
                              ->orWhere(function ($q) {
                                  $q->where('properties', 'not like', '%"is_draft":1%')
                                    ->where('properties', 'not like', '%"is_draft":true%')
                                    ->where('properties', 'not like', '%"status_approve":"draft"%');
                              });
                    })
                    ->where(function ($query) {
                        $query->where('event', '!=', 'updated')
                              ->orWhere(function ($q) {
                                  $q->whereNotNull('properties')
                                    ->where('properties', '!=', '[]')
                                    ->where('properties', '!=', '{}')
                                    ->where('properties', '!=', '{"attributes":[],"old":[]}')
                                    ->where('properties', '!=', '{"old":[],"attributes":[]}');
                              });
                    })
                    ->paginate(10, ['*'], 'activity_page')
                    ->appends($request->all());
            };

            if (!$activitySearch && !$activityEvent && $activityPage === 1 && !$request->ajax()) {
                $activities = Cache::remember('dashboard_default_activities_p1', 120, $queryActivities);
            } else {
                $activities = $queryActivities();
            }

            if ($request->ajax()) {
                return view('backend.dashboard.partials._activity_log_table', compact('activities'))->render();
            }

            $view = view('backend.dashboard.index', compact(
                'quantityProjects',
                'quantityUser',
                'quantityPost',
                'quantityInvestmentGuide',
                'chartLabels',
                'projectChartData',
                'postChartData',
                'guestChartData',
                'investmentGuideChartData',
                'industryLabels',
                'industryData',
                'range',
                'activities',
                'visitStats',
                'visitChartLabels',
                'visitChartData',
                'botChartData',
                'totalInvestment',
                'projectStats',
                'hasProjects',
                'missingProjects',
                'siteVisitorStats',
                'monthIps',
                'visitorMonthlyLabels',
                'visitorMonthlyData',
                'returningVisitorMonthlyData'
            ));

            if ($canUseDashHtmlCache) {
                $html = $view->render();
                try {
                    $csrf = csrf_token();
                    $toStore = (is_string($csrf) && strlen($csrf) >= 16)
                        ? str_replace($csrf, '__PAGE_CSRF_PH__', $html)
                        : $html;
                    @mkdir(dirname($dashHtmlFile), 0775, true);
                    $tmp = $dashHtmlFile . '.tmp_' . uniqid('', true);
                    if (@file_put_contents($tmp, $toStore) !== false) {
                        @rename($tmp, $dashHtmlFile);
                    }
                } catch (\Throwable $e) {
                    // ignore cache write error
                }
                return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
            }

            return $view;
        }
        $permissions = $user->getAllPermissionsFromGroup();
        $permissions = array_values(array_filter($permissions, fn($p) => $p !== 'backend_access'));
        if (empty($permissions)) {
            return view('backend.no_permission', [
                'message' => 'Bạn chưa được cấp quyền truy cập bất kỳ chức năng nào. Vui lòng liên hệ quản trị viên.',
                'hideSidebar' => true,
                'hideHeader' => true,
                'hideFooter' => true,
                'hideBreadcrumb' => true
            ]);
        }

        $moduleRouteMap = [
            'project' => 'backend_project',
            'post' => 'backend_post',
            'category' => 'backend_category',
            'investment_guide' => 'backend_investment_guide',
            'legal_document' => 'backend_legal_document_index',
            'guest' => 'backend_guest',
            'contact' => 'backend_contact',
            'menu' => 'backend_menu',
            'popup' => 'backend_popup',
            'user' => 'backend_user',
            'group' => 'backend_group',
            'map' => 'backend_map_layer',
            'bi_analytics' => 'backend_bi_dashboard',
            'reports' => 'backend_periodic_reports',
            'setting' => 'backend_setting_general',
            'chatbot_management' => 'backend_chatbot_overview',
            'file_manager' => 'backend_file_manager',
        ];

        foreach ($permissions as $perm) {
            $routeName = 'backend_' . str_replace('/', '_', $perm);
            if ($routeName === 'backend_vr_tour' || str_starts_with($perm, 'vr_tour')) {
                return redirect()->route($user->is_approve ? 'backend_vrtour_approval_index' : 'backend_vrtour_skin_index');
            }
            if (app('router')->has($routeName)) {
                return redirect()->route($routeName);
            }
            $baseModule = explode('/', $perm)[0];
            if (isset($moduleRouteMap[$baseModule]) && app('router')->has($moduleRouteMap[$baseModule])) {
                return redirect()->route($moduleRouteMap[$baseModule]);
            }
        }

        return view('backend.no_permission', [
            'message' => 'Không tìm thấy trang phù hợp với quyền của bạn.',
            'hideSidebar' => true
        ]);
    }

    public function exportLogs(Request $request)
    {
        try {
            $months = max(1, min(24, (int) $request->get('months', 3)));
            $format = in_array($request->get('format', 'csv'), ['csv', 'excel'], true) ? $request->get('format', 'csv') : 'csv';
            $result = $this->logExportService->exportToZip($months, false, null, $format);

            if (!$result || empty($result['path']) || !is_file($result['path'])) {
                return back()->with('error', 'Không có dữ liệu nhật ký để xuất trong khoảng thời gian đã chọn.');
            }

            return response()->download($result['path'], $result['name'])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            Log::error('Dashboard exportLogs failed: ' . $e->getMessage());
            return back()->with('error', 'Không thể xuất nhật ký lúc này. Vui lòng thử lại sau.');
        }
    }
}
