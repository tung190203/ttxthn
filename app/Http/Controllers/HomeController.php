<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use App\Mail\ContactAutoReplyMail;
use App\Models\Category;
use App\Models\Contact;
use App\Models\District;
use App\Models\Hotspot;
use App\Models\IndustrialProject;
use App\Models\Post;
use App\Models\InvestmentGuide;
use App\Models\InvestmentProductStatus;
use App\Models\Popup;
use App\Models\ProductType;
use App\Models\Project;
use App\Models\ProjectIndustries;
use App\Models\ProjectType;
use App\Transformers\ProjectTransformer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() && $request->has('ajax_investment_guide')) {
            $cat_id = $request->get('cat_id');
            $query = InvestmentGuide::whereNull('parent_id')
                ->where('status_approve', 'approved')
                ->where('published_at', '<=', Carbon::now())
                ->where('status', InvestmentGuide::STATUS_ACTIVE)
                ->orderBy('published_at', 'desc');

            if ($cat_id) {
                $query->where('cat_id', $cat_id);
            } else {
                $categoryIds = Category::where('id', Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK)
                    ->orWhere('parent_id', Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK)
                    ->pluck('id');
                $query->whereIn('cat_id', $categoryIds);
            }

            $investment_guides = $query->take(7)->get();
            return view('frontend.home.partials.investment_guides', compact('investment_guides'))->render();
        }

        $locale = app()->getLocale();
        $activeIndustryId = $request->industry;
        $guestId = Auth::guard('guest')->id();

        $canUseFullHtmlCache = !$guestId
            && !$request->ajax()
            && empty($activeIndustryId)
            && !$request->query()
            && !session()->has('errors')
            && !session()->has('success')
            && !session()->has('error')
            && !session()->has('status');

        $htmlCacheFile = storage_path('framework/cache/page_html_home_' . $locale . '.html');
        $htmlLockKey = 'lock_page_html_home_' . $locale;
        if ($canUseFullHtmlCache && is_file($htmlCacheFile) && filesize($htmlCacheFile) > 4096) {
            $age = time() - (int) @filemtime($htmlCacheFile);
            if ($age < 180 || !Cache::add($htmlLockKey, 1, 30)) {
                $cachedHtml = @file_get_contents($htmlCacheFile);
                if (is_string($cachedHtml) && $cachedHtml !== '') {
                    $csrf = csrf_token();
                    if (is_string($csrf) && $csrf !== '') {
                        $cachedHtml = str_replace('__PAGE_CSRF_PH__', $csrf, $cachedHtml);
                    }
                    return response($cachedHtml, 200, ['Content-Type' => 'text/html; charset=utf-8']);
                }
            }
        }

        $cacheKey = 'home_index_public_' . $locale . '_' . ($activeIndustryId ?: 'all');

        $cachedData = Cache::remember($cacheKey, 180, function () use ($locale, $activeIndustryId) {
            $setting = Setting::getAllSetting();
            $setting['meta_title'] = $locale === 'en' ? 'Hanoi Investment Map' : 'Bản đồ đầu tư Hà Nội';
            $list_post_popular = Post::where('status', Post::STATUS_ACTIVE)->where('published_at', '<=', Carbon::now())->popular(4)->whereNull('parent_id')->where('status_approve', 'approved')->get();
            $rawProjects = Project::withRelations()->publicVisible()->get();
            $projects = $rawProjects->map([ProjectTransformer::class, 'transform']);
            $types = ProjectType::all()->map(function ($type) {
                return [
                    'id' => $type->id,
                    'name' => $type->name,
                ];
            })->toArray();

            $allIndustries = ProjectIndustries::all();
            $industries = $allIndustries
                ->sortBy(function ($industry) use ($activeIndustryId) {
                    return $industry->id == $activeIndustryId ? 0 : 1;
                })
                ->values()
                ->map(function ($industry) {
                    return [
                        'id' => $industry->id,
                        'name' => $industry->name,
                    ];
                })
                ->toArray();

            $list_projects = $rawProjects->whereIn('industry_number', [6, 16])->map(function ($project) {
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                ];
            })->values()->toArray();
            $product_types = ProductType::all()->map(function ($productType) {
                return [
                    'id' => $productType->id,
                    'name' => $productType->name,
                ];
            })->toArray();
            $posts = Post::with(['category'])
                ->where('status', Post::STATUS_ACTIVE)
                ->where('published_at', '<=', Carbon::now())
                ->whereNull('parent_id')
                ->where('status_approve', 'approved')
                ->orderBy('published_at', 'desc')
                ->take(10)
                ->get()
                ->map(function ($post) {
                    return [
                        'id' => $post->id,
                        'name' => $post->name,
                        'slug' => $post->slug,
                        'image' => $post->image,
                        'published_at' => $post->published_at,
                        'description' => $post->description,
                        'category_name' => $post->category ? $post->category->name : 'TIN TỨC',
                        'is_interested' => false,
                    ];
                })->toArray();
            $list_industries = $allIndustries->map(function ($industry) {
                return [
                    'id' => $industry->id,
                    'name' => $industry->name,
                ];
            })->toArray();

            $filteredProjects = $rawProjects
                ->when($activeIndustryId, fn($col) => $col->where('industry_number', $activeIndustryId))
                ->sort(function ($a, $b) {
                    if ((int) $a->is_pinned !== (int) $b->is_pinned) {
                        return (int) $b->is_pinned <=> (int) $a->is_pinned;
                    }
                    $pinA = $a->pin_order === null ? 999999 : (int) $a->pin_order;
                    $pinB = $b->pin_order === null ? 999999 : (int) $b->pin_order;
                    if ($pinA !== $pinB) {
                        return $pinA <=> $pinB;
                    }
                    return ($b->updated_at?->timestamp ?? 0) <=> ($a->updated_at?->timestamp ?? 0);
                })
                ->values();

            $project_category = $filteredProjects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'detail_image' => $project->detail_image,
                    'name' => $project->name,
                    'slug' => $project->slug,
                    'type_number' => $project->type_number,
                    'industry_number' => $project->industry_number,
                    'industry_name' => $project->industry ? $project->industry->name : '',
                    'area' => $project->area,
                    'unit' => $project->unit_type_text,
                    'price' => $project->price,
                    'districts' => $project->districts->pluck('name')->implode(', '),
                    'is_invest' => $project->is_invest,
                    'is_interested' => false,
                ];
            })->toArray();
            $maxPrice = $rawProjects->max('price');
            $maxPriceSp = $rawProjects->where('industry_number', 6)->max('price');
            $popups = Popup::where('status_approve', 'approved')->get();

            $investment_guides = InvestmentGuide::whereNull('parent_id')
                ->where('status_approve', 'approved')
                ->where('published_at', '<=', Carbon::now())
                ->where('status', InvestmentGuide::STATUS_ACTIVE)
                ->orderBy('published_at', 'desc')
                ->take(7)
                ->get();

            $guide_category_parent = Category::where('id', Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK)->first();
            if (!$guide_category_parent) {
                $guide_category_parent = Category::where('type', Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK)->whereNull('parent_id')->first();
            }

            $guide_categories = Category::where('parent_id', $guide_category_parent ? $guide_category_parent->id : Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK)
                ->where('status_approve', 'approved')
                ->get();

            return compact(
                'project_category',
                'setting',
                'list_post_popular',
                'projects',
                'types',
                'industries',
                'list_projects',
                'product_types',
                'posts',
                'maxPrice',
                'maxPriceSp',
                'list_industries',
                'popups',
                'investment_guides',
                'guide_categories',
                'guide_category_parent'
            );
        });

        extract($cachedData);

        if ($guestId) {
            $interestedProjectIds = \App\Models\Interest::where('guest_id', $guestId)
                ->where('interestable_type', Project::class)
                ->pluck('interestable_id')
                ->flip()
                ->all();
            $interestedPostIds = \App\Models\Interest::where('guest_id', $guestId)
                ->where('interestable_type', Post::class)
                ->pluck('interestable_id')
                ->flip()
                ->all();

            foreach ($project_category as &$item) {
                $item['is_interested'] = isset($interestedProjectIds[$item['id']]);
            }
            unset($item);

            foreach ($posts as &$postItem) {
                $postItem['is_interested'] = isset($interestedPostIds[$postItem['id']]);
            }
            unset($postItem);
        }

        if ($request->ajax() && $request->has('ajax_project_slider')) {
            return view('frontend.home.partials.project_slider', compact('project_category'))->render();
        }

        $view = view(
            'frontend.home.index',
            compact(
                'project_category',
                'setting',
                'list_post_popular',
                'projects',
                'types',
                'industries',
                'list_projects',
                'product_types',
                'posts',
                'maxPrice',
                'maxPriceSp',
                'list_industries',
                'popups',
                'investment_guides',
                'guide_categories',
                'guide_category_parent'
            )
        );

        if ($canUseFullHtmlCache) {
            $html = $view->render();
            try {
                $csrf = csrf_token();
                $toStore = (is_string($csrf) && strlen($csrf) >= 16)
                    ? str_replace($csrf, '__PAGE_CSRF_PH__', $html)
                    : $html;
                @mkdir(dirname($htmlCacheFile), 0775, true);
                $tmp = $htmlCacheFile . '.tmp_' . uniqid('', true);
                if (@file_put_contents($tmp, $toStore) !== false) {
                    @rename($tmp, $htmlCacheFile);
                }
            } catch (\Throwable $e) {
                // ignore cache write error
            }
            return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        return $view;
    }

    public function projects(Request $request)
    {
        return cachedPublicHtmlResponse($request, 'projects_' . app()->getLocale(), function () use ($request) {
            return $this->renderProjectsPage($request);
        }, 180);
    }

    private function renderProjectsPage(Request $request)
    {
        $setting = Setting::getAllSetting();
        $setting['menu_active'] = __('app.project_link');
        $setting['meta_title'] = __('app.investment_projects');
        
        $isInvestFilter = $request->is_invest;
        $hasIsInvestFilter = !is_null($isInvestFilter) && $isInvestFilter !== '';
        $sidebarCacheKey = 'projects_sidebar_' . app()->getLocale() . '_' . ($hasIsInvestFilter ? $isInvestFilter : 'all');

        $sidebarData = Cache::remember($sidebarCacheKey, 180, function () use ($hasIsInvestFilter, $isInvestFilter) {
            $list_post_popular = Post::popular(Post::POSTS_TAKE)->where('status', Post::STATUS_ACTIVE)->whereNull('parent_id')->where('status_approve','approved')->where('published_at', '<=', Carbon::now())->get();

            $list_types = ProjectType::all()->map(function ($type) {
                return [
                    'id' => $type->id,
                    'name' => $type->name,
                ];
            })->toArray();

            $list_districts = District::withCount([
                'projects as invest_count' => function ($query) use ($hasIsInvestFilter, $isInvestFilter) {
                    $query->publicVisible()
                        ->when($hasIsInvestFilter, function ($q) use ($isInvestFilter) {
                            $q->where('is_invest', $isInvestFilter);
                        });
                }
            ])
            ->get()
            ->map(function ($district) {
                return [
                    'id' => $district->id,
                    'name' => $district->name,
                    'invest_count' => $district->invest_count,
                ];
            })
            ->toArray();

            $list_industries = ProjectIndustries::withCount([
                'projects as invest_count' => function ($query) use ($hasIsInvestFilter, $isInvestFilter) {
                    $query->publicVisible()
                        ->when($hasIsInvestFilter, function ($q) use ($isInvestFilter) {
                            $q->where('is_invest', $isInvestFilter);
                        });
                }
            ])
            ->get()
            ->map(function ($industry) {
                return [
                    'id' => $industry->id,
                    'name' => $industry->name,
                    'invest_count' => $industry->invest_count,
                ];
            })
            ->toArray();

            return compact('list_post_popular', 'list_types', 'list_districts', 'list_industries');
        });
        extract($sidebarData);
        $projects = Project::withRelations()->publicVisible()
            ->when($request->keyword, function ($query) use ($request) {
                return $query->searchByName($request->keyword);
            })            
            ->when($request->type_id, function ($query) use ($request) {
                $query->where('type_number', $request->type_id);
            })
            ->when($request->district_id, function ($query) use ($request) {
                $query->whereHas('districts', function ($q) use ($request) {
                    $q->where('districts.id', $request->district_id);
                });
            })
            ->when($request->industries, function ($query) use ($request) {
                $query->whereIn('industry_number', $request->industries);
            })
            ->when($hasIsInvestFilter, function ($query) use ($isInvestFilter) {
                // lọc theo dự án có/không có nhà đầu tư
                $query->where('is_invest', $isInvestFilter);
            })
            ->orderBy('is_pinned', 'desc')
            ->orderByRaw('CASE WHEN pin_order IS NULL THEN 999999 ELSE pin_order END ASC')
            ->orderBy('updated_at', 'desc')
            ->paginate(Project::PROJECTS_PER_PAGE)
            ->appends($request->all());

        $guestId = Auth::guard('guest')->id();
        $projects->getCollection()->transform(function ($item) use ($guestId) {
            $item->is_interested = $item->interests()
                ->where('guest_id', $guestId)
                ->exists();
            return $item;
        });

        return view('frontend.home.project', compact(
            'projects',
            'setting',
            'list_post_popular',
            'list_districts',
            'list_types',
            'list_industries',
        ));
    }

    public function industrialProjects(Request $request)
    {
        $setting = Setting::getAllSetting();
        $setting['menu_active'] = __('app.investment_products_link');
        $keyword = is_string($request->input('keyword')) ? mb_substr(trim($request->input('keyword')), 0, 100) : '';
        // Trạng thái được tick: id số hoặc 'none' (chưa có trạng thái). Bỏ mọi giá trị lạ
        $selectedStatuses = collect((array) $request->input('status', []))
            ->map(fn($v) => (string) $v)
            ->filter(fn($v) => $v === 'none' || ctype_digit($v))
            ->unique()
            ->values()
            ->all();

        $industrialProjects = IndustrialProject::with(['project:id,name'])
            ->when($keyword !== '', fn($query) => $query->smartSearch($keyword))
            ->when($request->project_id, function ($query) use ($request) {
                $query->where('project_id', $request->project_id);
            })
            ->when(!empty($selectedStatuses), function ($query) use ($selectedStatuses) {
                $ids         = array_values(array_filter($selectedStatuses, 'ctype_digit'));
                $includeNone = in_array('none', $selectedStatuses, true);

                // Hotspot bản gốc ứng với lô đất (khớp cả dự án lẫn mã lô)
                $hotspotOf = function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('hotspot')
                        ->whereColumn('hotspot.vrtour_id', 'industrial_projects.project_id')
                        ->whereColumn('hotspot.potision', 'industrial_projects.code')
                        ->where('hotspot.is_draft', 0);
                };

                $query->where(function ($q) use ($ids, $includeNone, $hotspotOf) {
                    if (!empty($ids)) {
                        $q->whereExists(function ($sub) use ($ids, $hotspotOf) {
                            $hotspotOf($sub);
                            $sub->whereIn('hotspot.investment_product_statuses_id', $ids);
                        });
                    }
                    if ($includeNone) {
                        // Chưa có trạng thái: không có hotspot bản gốc nào mang trạng thái
                        $method = !empty($ids) ? 'orWhereNotExists' : 'whereNotExists';
                        $q->{$method}(function ($sub) use ($hotspotOf) {
                            $hotspotOf($sub);
                            $sub->whereNotNull('hotspot.investment_product_statuses_id');
                        });
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(IndustrialProject::INDUSTRIAL_PROJECT_PER_PAGE)
            ->appends($request->all());

        // Nạp hotspot (bản gốc đã duyệt) cho cả trang bằng 1 câu truy vấn,
        // ghép theo cặp (vrtour_id, potision) để không nhầm giữa các dự án trùng mã lô
        $hotspots = Hotspot::with('investmentProductStatus')
            ->where('is_draft', 0)
            ->whereIn('vrtour_id', $industrialProjects->pluck('project_id')->unique())
            ->whereIn('potision', $industrialProjects->pluck('code')->unique())
            ->get()
            ->keyBy(fn($h) => $h->vrtour_id . '|' . $h->potision);

        $industrialProjects->getCollection()->each(function ($item) use ($hotspots) {
            $item->setRelation('hotspots', $hotspots->get($item->project_id . '|' . $item->code));
        });

        $projects = Project::whereIn('id', IndustrialProject::select('project_id'))->orderBy('name')->pluck('name', 'id')->toArray();
        $investmentStatuses = InvestmentProductStatus::orderBy('id')->get();
        return view('frontend.home.industrial_project', compact(
            'setting',
            'industrialProjects',
            'projects',
            'investmentStatuses',
            'selectedStatuses'
        ));
    }

    public function projectDetail(Request $request, $slug = null)
    {
        return cachedPublicHtmlResponse($request, 'pdetail_' . app()->getLocale() . '_' . md5((string) $slug), function () use ($request, $slug) {
            return $this->renderProjectDetailPage($request, $slug);
        }, 180);
    }

    private function renderProjectDetailPage(Request $request, $slug = null)
    {
        $setting = Setting::getAllSetting();
        $setting['menu_active'] = 'du-an-keu-goi-dau-tu';
        $locate = app()->getLocale();
        if($locate == 'vn'){
            $locate = 'vi';
        }
        $list_post_popular = Post::popular(Post::POSTS_TAKE)->where('status', Post::STATUS_ACTIVE)->whereNull('parent_id')->where('status_approve','approved')->where('published_at', '<=', Carbon::now())
            ->orderBy('published_at', 'desc')
            ->get();

        $availableLocales = config('app.available_locales', ['vi', 'en']);
        $project = Project::with(['type', 'industry', 'districts', 'plan', 'progress.milestones.items'])
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->where(function ($query) use ($slug, $locate, $availableLocales) {
                $query->where("slug->{$locate}", $slug);
                foreach ($availableLocales as $loc) {
                    if ($loc !== $locate) {
                        $query->orWhere("slug->{$loc}", $slug);
                    }
                }
            })->first();

        if (!$project) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'old_slugs')) {
                $redirectProject = Project::where('is_draft', false)
                    ->where('status', 'approved')
                    ->whereJsonContains('old_slugs', $slug)
                    ->first();
                if ($redirectProject) {
                    $targetSlug = $redirectProject->getTranslation('slug', $locate, false)
                        ?: $redirectProject->getTranslation('slug', 'vi', false);
                    if ($targetSlug) {
                        $redirectUrl = route('project_detail', ['slug' => $targetSlug]);
                        if ($qs = $request->getQueryString()) {
                            $redirectUrl .= '?' . $qs;
                        }
                        return redirect($redirectUrl, 301);
                    }
                }
            }
            abort(404);
        }
        $currentMonth = now()->format('Y-m');

        $viewThrottleKey = 'project_view_' . $project->id . '_' . md5((string) $request->ip());
        if (Cache::add($viewThrottleKey, 1, 30)) {
            // Nếu sang tháng mới → reset views_month
            if ($project->views_month_code !== $currentMonth) {
                $project->views_month = 0;
                $project->views_month_code = $currentMonth;
            }

            // Tăng tổng lượt xem (không cập nhật updated_at và không ghi activity log)
            $project->views_month += 1;
            $project->view_num += 1;
            Project::withoutTimestamps(fn () => $project->saveQuietly());
        }

        // Log view history if guest is logged in
        if (auth('guest')->check()) {
            \App\Models\GuestViewHistory::updateOrCreate(
                [
                    'guest_id' => auth('guest')->id(),
                    'project_id' => $project->id,
                ],
                [
                    'viewed_at' => now(),
                ]
            );
        }

        $preferential = collect(); // default empty
        $posts = collect();        // default empty

        $categoryId = Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK;

        $categoryIds = Category::where('id', $categoryId)
            ->orWhere('parent_id', $categoryId)
            ->pluck('id');

        $guestId = Auth::guard('guest')->id();
        $preferential = InvestmentGuide::whereIn('cat_id', $categoryIds)
            ->where('status', InvestmentGuide::STATUS_ACTIVE)
            ->whereNull('parent_id')
            ->where('status_approve','approved')
            ->where('published_at', '<=', Carbon::now())
            ->whereHas('projects', function ($q) use ($project) {
                $q->where('projects.id', $project->id);
            })
            ->orderBy('published_at', 'desc')
            ->get()
            ->transform(function ($item) use ($guestId) {
                $item->is_interested = $item->interests()
                    ->where('guest_id', $guestId)
                    ->exists();
                return $item;
            });

        $posts = Post::where('cat_id', Category::CATEGORY_TYPE_POST)
            ->where('status', Post::STATUS_ACTIVE)
            ->where('published_at', '<=', Carbon::now())
            ->whereNull('parent_id')
            ->where('status_approve','approved')
            ->whereHas('projects', function ($q) use ($project) {
                $q->where('projects.id', $project->id);
            })
            ->orderByDesc('published_at')
            ->get()
            ->transform(function ($item) use ($guestId) {
                $item->is_interested = $item->interests()
                    ->where('guest_id', $guestId)
                    ->exists();
                return $item;
            });
        $backUrl = url()->previous();
        $backLabel = resolve_ref_label($request->get('ref'));

        if (
            rtrim($backUrl, '/') === rtrim(url('/'), '/')
            || str_contains((string) $backUrl, '/backend')
            || empty($backLabel)
        ) {
            $backUrl = null;
            $backLabel = null;
        }

        $setting['meta_title'] = $project->name;
        $plainProjectDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($project->description ?? ''))));
        $setting['meta_description'] = $plainProjectDesc !== ''
            ? Str::limit($plainProjectDesc, 160)
            : ($project->name . ' — Cổng thông tin xúc tiến đầu tư TP. Hà Nội');
        $setting['meta_keywords'] = $setting['meta_keywords'] ?: ($project->name . ', đầu tư Hà Nội, dự án thu hút đầu tư');
        if (!empty($project->detail_image)) {
            $setting['og_image'] = $project->detail_image;
        }

        $isBookmarked = false;
        if (auth('guest')->check()) {
            $isBookmarked = \App\Models\Interest::where('guest_id', auth('guest')->id())
                ->where('interestable_id', $project->id)
                ->where('interestable_type', \App\Models\Project::class)
                ->exists();
        }

        $projectProgress = null;
        if ($project->progress && $project->progress->enabled && $project->progress->milestones->isNotEmpty()) {
            $projectProgress = $project->progress->toPublicArray($locate);
        }

        return view('frontend.home.project_detail', compact(
            'setting',
            'list_post_popular',
            'preferential',
            'posts',
            'project',
            'projectProgress',
            'backUrl',
            'backLabel',
            'isBookmarked'
        ));
    }

    protected function resolveVrtourProject(string $slug): Project
    {
        $locate = app()->getLocale();
        if ($locate == 'vn') {
            $locate = 'vi';
        }
        $availableLocales = config('app.available_locales', ['vi', 'en']);
        $project = Project::where(function ($query) use ($slug, $locate, $availableLocales) {
            $query->where("slug->{$locate}", $slug);
            foreach ($availableLocales as $loc) {
                if ($loc !== $locate) {
                    $query->orWhere("slug->{$loc}", $slug);
                }
            }
        })->first();

        if (!$project) {
            $project = Project::where('slug', $slug)->firstOrFail();
        }

        if ($project->hide_vrtour || !$project->link_vrtour) {
            abort(404);
        }

        return $project;
    }

    protected function resolveVrtourHotspot(Project $project, $hotspotParam = null)
    {
        $key = $hotspotParam ?? request()->query('hotspot');
        if ($key === null || $key === '') {
            return null;
        }

        return \App\Models\Hotspot::with('investmentProductStatus')
            ->where('vrtour_id', $project->id)
            ->where('is_draft', false)
            ->where(function ($q) use ($key) {
                if (is_numeric($key)) {
                    $q->where('id', (int) $key)->orWhere('potision', (string) $key);
                } else {
                    $q->where('potision', (string) $key);
                }
            })
            ->first();
    }

    protected function buildVrtourIframeUrl(Project $project, $activeHotspot = null, array $embedOptions = []): string
    {
        $baseUrl = trim((string) $project->link_vrtour);
        $params = [];

        if (!empty($embedOptions['autoplay'])) {
            $params['autoplay'] = '1';
        } elseif (array_key_exists('autoplay', $embedOptions) && !$embedOptions['autoplay']) {
            $params['autoplay'] = '0';
        }

        if (array_key_exists('controls', $embedOptions)) {
            $params['controls'] = $embedOptions['controls'] ? '1' : '0';
        }

        $scene = $embedOptions['scene'] ?? request()->query('scene');
        if ($scene !== null && $scene !== '') {
            $params['scene'] = $scene;
            if (is_numeric($scene)) {
                $params['media-index'] = (int) $scene;
            }
        }

        if ($activeHotspot) {
            $position = $activeHotspot->potision ?: $activeHotspot->id;
            $params['hotspot'] = $position;

            // Tham số deep-link chuẩn của 3DVista để xoay & mở đúng hotspot
            if (!isset($params['media-index']) && $project->media_index !== null && $project->media_index !== '') {
                $params['media-index'] = $project->media_index;
            }
            $params['focus-overlay-name'] = $position;
            $params['trigger-overlay-name'] = $position;
            $params['show-overlays-names'] = $position;
            $params['skip-loading'] = '1';
        }

        if (empty($params)) {
            return $baseUrl;
        }

        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        return $baseUrl . $separator . http_build_query($params);
    }

    public function showVrtour(Request $request, $slug, $hotspot = null)
    {
        $project = $this->resolveVrtourProject($slug);
        $activeHotspot = $this->resolveVrtourHotspot($project, $hotspot);

        $embedOptions = [
            'autoplay' => $request->boolean('autoplay', true),
            'controls' => $request->boolean('controls', true),
            'scene' => $request->query('scene'),
            'is_embed' => false,
        ];

        $iframeUrl = $this->buildVrtourIframeUrl($project, $activeHotspot, $embedOptions);
        $hotspots = \App\Models\Hotspot::with('investmentProductStatus')
            ->where('vrtour_id', $project->id)
            ->where('is_draft', false)
            ->orderBy('id')
            ->get();

        return view('frontend.home.vrtour_embed', compact(
            'project',
            'iframeUrl',
            'activeHotspot',
            'hotspots',
            'embedOptions'
        ));
    }

    /**
     * Module B4: Iframe Embed API cho website sở/ngành & portal đối tác
     * Hỗ trợ tham số: ?autoplay=1|0&controls=1|0&hotspot={id|code}&scene={name}
     */
    public function embedVrtour(Request $request, $slug, $hotspot = null)
    {
        $project = $this->resolveVrtourProject($slug);
        $activeHotspot = $this->resolveVrtourHotspot($project, $hotspot);

        $embedOptions = [
            'autoplay' => $request->boolean('autoplay', true),
            'controls' => $request->boolean('controls', true),
            'scene' => $request->query('scene'),
            'is_embed' => true,
        ];

        $iframeUrl = $this->buildVrtourIframeUrl($project, $activeHotspot, $embedOptions);
        $hotspots = \App\Models\Hotspot::with('investmentProductStatus')
            ->where('vrtour_id', $project->id)
            ->where('is_draft', false)
            ->orderBy('id')
            ->get();

        // Ghi nhận thống kê lượt xem kênh iframe (Module B7)
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('vrtour_distribution_logs')) {
                $activeQr = \Illuminate\Support\Facades\Schema::hasTable('vrtour_qr_codes')
                    ? \App\Models\VrtourQrCode::where('project_id', $project->id)->where('status', 'active')->latest('version')->first()
                    : null;

                \App\Models\VrtourDistributionLog::create([
                    'project_id' => $project->id,
                    'vrtour_qr_code_id' => $activeQr?->id,
                    'channel' => 'iframe',
                    'referer' => substr((string) $request->headers->get('referer', ''), 0, 500) ?: null,
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500) ?: null,
                    'created_at' => now(),
                ]);

                if ($activeQr) {
                    $activeQr->increment('embed_view_count');
                }
            }
        } catch (\Throwable $e) {
            // Không chặn hiển thị VRTour nếu ghi log gặp lỗi
        }

        return view('frontend.home.vrtour_embed', compact(
            'project',
            'iframeUrl',
            'activeHotspot',
            'hotspots',
            'embedOptions'
        ));
    }

    /**
     * Module B7: Shortlink mã QR động (/qr/{code}) — ghi nhận lượt quét QR & xử lý mã đã vô hiệu hóa
     */
    public function redirectQrShortlink(Request $request, string $code)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('vrtour_qr_codes')) {
            abort(404);
        }

        $qr = \App\Models\VrtourQrCode::with('project')->where('code', $code)->firstOrFail();

        if ($qr->status !== 'active') {
            $latestActive = $qr->project
                ? \App\Models\VrtourQrCode::where('project_id', $qr->project_id)->where('status', 'active')->latest('version')->first()
                : null;
            $fallbackUrl = $latestActive
                ? $latestActive->short_url
                : ($qr->project ? route('project_detail', ['slug' => $qr->project->slug]) : route('home_page'));

            return response()->view('frontend.home.vrtour_qr_revoked', [
                'qr' => $qr,
                'fallbackUrl' => $fallbackUrl,
            ], 410);
        }

        $qr->increment('scan_count');

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('vrtour_distribution_logs')) {
                \App\Models\VrtourDistributionLog::create([
                    'project_id' => $qr->project_id,
                    'vrtour_qr_code_id' => $qr->id,
                    'channel' => 'qr',
                    'referer' => substr((string) $request->headers->get('referer', ''), 0, 500) ?: null,
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500) ?: null,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Ignore log errors
        }

        return redirect()->to($qr->target_url);
    }

    public function account(Request $request)
    {
        $setting = Setting::getAllSetting();
        $user = Auth::guard('guest')->user();
        $industries = ProjectIndustries::all()->map(fn($industry) => [
            'id' => $industry->id,
            'name' => $industry->name,
        ])->toArray();

        $districts = District::query()
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->name,
            ])->toArray();

        $list_project_interest = collect();
        $list_post_interest = [];
        if ($user) {
            $interestQuery = $user->interests()
                ->where('interestable_type', Project::class)
                ->with([
                    'interestable' => function ($q) {
                        $q->withRelations();
                    }
                ]);

            $list_project_interest = $interestQuery->get()
                ->map(function ($item) {
                    $project = $item->interestable;
                    if ($project) {
                        $project->is_interested = true;
                        $project->name = $project->name;
                        return $project;
                    }
                    return null;
                })->filter();
            if ($request->industry) {
                $list_project_interest = $list_project_interest->filter(function ($project) use ($request) {
                    return $project->industry_number == $request->industry;
                });
            }

            if ($request->keyword) {
                $keyword = mb_strtolower($request->keyword);
                $list_project_interest = $list_project_interest->filter(function ($project) use ($keyword) {
                    return str_contains(mb_strtolower($project->name), $keyword);
                });
            }

            $list_project_interest = $list_project_interest->values();

            $list_post_interest = $user->interests()
                ->where('interestable_type', Post::class)
                ->with('interestable')
                ->get()
                ->map(function ($item) {
                    $post = $item->interestable;
                    if ($post) {
                        return [
                            'id' => $post->id,
                            'name' => $post->name,
                            'slug' => $post->slug,
                            'image' => $post->image,
                            'published_at' => $post->published_at,
                            'description' => $post->description,
                            'is_interested' => true,
                        ];
                    }
                    return null;
                })
                ->filter()
                ->toArray();
        }

        return view('frontend.home.account', compact(
            'setting',
            'user',
            'list_project_interest',
            'list_post_interest',
            'industries',
            'districts'
        ));
    }
    public function introducePotential(Request $request)
    {
        $setting = Setting::getAllSetting();
        $setting['menu_active'] = __('app.investment_guide_link');
        $setting['meta_title'] = __('app.investment_guide');
        $setting['meta_description'] = app()->getLocale() === 'en'
            ? 'Hanoi Investment Guide: investment potentials, policies, incentives, and investment procedures.'
            : 'Cẩm nang đầu tư TP. Hà Nội: giới thiệu tiềm năng, chính sách ưu đãi và quy trình thủ tục đầu tư.';
        $setting['meta_keywords'] = $setting['meta_keywords'] ?: (app()->getLocale() === 'en' ? 'Hanoi investment guide, policies, incentives' : 'cẩm nang đầu tư Hà Nội, chính sách ưu đãi đầu tư');
        $locale = app()->getLocale();
        $availableLocales = config('app.available_locales', ['vi', 'en']);

        $parentCategory = Category::where('status_approve', 'approved')
            ->where('type', Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK)
            ->where(function ($query) use ($setting, $locale, $availableLocales) {
                $slug = $setting['menu_active'];
                $query->where("slug->{$locale}", $slug);
                foreach ($availableLocales as $loc) {
                    if ($loc !== $locale) {
                        $query->orWhere("slug->{$loc}", $slug);
                    }
                }
            })
            ->firstOrFail();

        $subQuery = Category::where('parent_id', $parentCategory->id)->where('status_approve', 'approved');

        $subCategories = $subQuery->pluck('id')->toArray();

        $allCatIds = array_merge([$parentCategory->id], $subCategories);

        $selectedCatId = $request->get('cat_id');
        $catIds = ($selectedCatId && in_array($selectedCatId, $allCatIds)) ? [$selectedCatId] : $allCatIds;

        $query = InvestmentGuide::with('interests')->whereIn('cat_id', $catIds)
            ->whereNull('parent_id')
            ->where('status_approve','approved')
            ->where('published_at', '<=', Carbon::now())
            ->where('status', InvestmentGuide::STATUS_ACTIVE)
            ->orderBy('published_at', 'desc');

        if ($request->filled('keyword')) {
            $query->where('name', 'like', '%' . $request->keyword . '%');
        }

        if ($request->filled('industry_id')) {
            $industries = (array)$request->industry_id;
            $query->where(function($q) use ($industries) {
                foreach($industries as $ind) {
                    // Xử lý cả dạng chuỗi và số để đảm bảo match đúng JSON
                    $q->orWhereJsonContains('industry_id', $ind)
                      ->orWhereJsonContains('industry_id', (string)$ind)
                      ->orWhereJsonContains('industry_id', (int)$ind);
                }
            });
        }

        if ($request->filled('issuing_authority')) {
            $query->where('issuing_authority', $request->issuing_authority);
        }

        if ($request->filled('document_types')) {
            $types = (array)$request->document_types;
            $query->where(function($q) use ($types) {
                foreach($types as $type) {
                    $q->orWhereJsonContains('document_types', $type);
                }
            });
        }

        $list_investment = $query->latest()->paginate(InvestmentGuide::INVESTMENT_PER_PAGE);
        $list_investment->getCollection()->transform(function ($item) {
            $item->is_interested = $item->interests()
                ->where('guest_id', Auth::guard('guest')->id())
                ->exists();
            return $item;
        });

        $childCategories = $subQuery->pluck('name', 'id');
        $industries = \App\Models\ProjectIndustries::all();
        $docTypes = \App\Models\InvestmentGuide::DOC_TYPES;
        $authorities = \App\Models\InvestmentGuide::AUTHORITIES;

        return view(
            'frontend.home.introduce_potential',
            compact(
                'setting',
                'list_investment',
                'childCategories',
                'selectedCatId',
                'industries',
                'docTypes',
                'authorities'
            )
        );
    }

    public function contact(Request $request, Contact $contact)
    {
        if ($request->isMethod('get')) {
            $resp = cachedPublicHtmlResponse($request, 'contact_' . app()->getLocale(), function () {
                $setting = Setting::getAllSetting();
                $setting['meta_title'] = __('app.news');
                $setting['menu_active'] = __('app.contact_link');
                $submissionToken = '__PAGE_SUBMISSION_TOKEN__';
                return view('frontend.home.contact', compact('setting', 'submissionToken'));
            }, 300);

            if ($resp instanceof \Illuminate\Http\Response) {
                $resp->setContent(str_replace('__PAGE_SUBMISSION_TOKEN__', Str::uuid()->toString(), (string) $resp->getContent()));
                return $resp;
            }
            if ($resp instanceof \Illuminate\Contracts\View\View) {
                return $resp->with('submissionToken', Str::uuid()->toString());
            }
            return $resp;
        }

        $setting = Setting::getAllSetting();
        if ($request->isMethod('post')) {
            $noLinkRule = function (string $fieldLabel) {
                return function (string $attribute, mixed $value, \Closure $fail) use ($fieldLabel) {
                    if (!is_string($value) || trim($value) === '') {
                        return;
                    }

                    $hasUrl = preg_match('/(https?:\/\/|ftp:\/\/|www\.)/i', $value)
                        || preg_match('/<\s*a\b[^>]*href\s*=|<[^>]+>/i', $value)
                        || preg_match('/(?<![@\w])[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(?:com|net|org|vn|edu|gov|io|co|cc|xyz|info|biz|me|tv|top|site|online|shop|vip|club|app|dev|ai|ly|gg|ru|cn|tk|ml|ga|cf|gq|pro|link|click|store|tech|cloud)(?:\/[^\s]*)?\b/i', $value);

                    if ($hasUrl) {
                        $fail("{$fieldLabel} không được chứa đường dẫn (link) hoặc thẻ HTML.");
                    }
                };
            };

            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255', $noLinkRule('Họ tên')],
                'email' => 'required|email:rfc,dns|max:255',
                'phone' => [
                    'nullable',
                    'string',
                    'max:20',
                    'regex:/^\+?[0-9\s\-\(\)]{10,20}$/'
                ],
                'project_industry_id' => 'nullable|integer|exists:project_industries,id',
                'message' => ['required', 'string', 'max:2000', $noLinkRule('Nội dung liên hệ')],
            ], [
                'name.required' => 'Vui lòng nhập họ tên',
                'email.required' => 'Vui lòng nhập email',
                'email.email' => 'Email không hợp lệ',
                'phone.regex' => 'Số điện thoại không hợp lệ',
                'message.required' => __('app.contact_message_required'),
            ]);

            $normalizeText = static function (?string $text): string {
                return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $text)));
            };

            $normalizedEmail = mb_strtolower(trim($validated['email']));
            $normalizedPhone = preg_replace('/\D+/', '', (string) ($validated['phone'] ?? ''));
            $normalizedMessage = $normalizeText($validated['message']);

            // 1. Chặn gửi lại cùng 1 submission_token (nhấn đúp / bấm Back rồi submit lại)
            $submissionToken = trim((string) $request->input('submission_token', ''));
            if ($submissionToken !== '') {
                $tokenCacheKey = 'contact_token_used:' . sha1($submissionToken);
                if (!Cache::add($tokenCacheKey, true, 600)) {
                    return redirect()->route('contact')
                        ->with('warning', __('app.contact_duplicate_error'));
                }
            }

            // 2. Giới hạn tần suất gửi theo IP (tối đa 5 lần / 10 phút)
            $rateKey = 'contact_submit_rate:' . ($request->ip() ?: 'unknown');
            if (RateLimiter::tooManyAttempts($rateKey, 5)) {
                return redirect()->route('contact')
                    ->withInput()
                    ->with('warning', __('app.contact_rate_limit_error'));
            }

            // 3. Khóa đồng thời theo dấu vân tay (email + nội dung) để chống race-condition nhấn liên tiếp
            $fingerprint = sha1($normalizedEmail . '|' . $normalizedMessage);
            $lock = Cache::lock('contact_submit_lock:' . $fingerprint, 15);
            if (!$lock->get()) {
                return redirect()->route('contact')
                    ->withInput()
                    ->with('warning', __('app.contact_duplicate_error'));
            }

            try {
                // 4. Kiểm tra trùng lặp nội dung trong 15 phút gần nhất theo email hoặc số điện thoại
                $recentContacts = Contact::where('created_at', '>=', now()->subMinutes(15))
                    ->where(function ($q) use ($normalizedEmail, $normalizedPhone) {
                        $q->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail]);
                        if ($normalizedPhone !== '') {
                            $q->orWhere('phone', 'like', '%' . substr($normalizedPhone, -9));
                        }
                    })
                    ->latest('id')
                    ->limit(20)
                    ->get(['email', 'phone', 'message']);

                foreach ($recentContacts as $recent) {
                    $sameEmail = mb_strtolower(trim((string) $recent->email)) === $normalizedEmail;
                    $samePhone = $normalizedPhone !== '' && preg_replace('/\D+/', '', (string) $recent->phone) === $normalizedPhone;
                    if (($sameEmail || $samePhone) && $normalizeText($recent->message) === $normalizedMessage) {
                        return redirect()->route('contact')
                            ->withInput()
                            ->with('warning', __('app.contact_duplicate_error'));
                    }
                }

                $contact->fill($validated);
                $contact->save();
                $contact->load('projectIndustry');

                RateLimiter::hit($rateKey, 600);

                // Send notification to admin
                Mail::to($setting['email'] ?? config('contact.admin_email'))->queue(new ContactMail($contact));

                // Send auto-reply to user
                Mail::to($contact->email)->queue(new ContactAutoReplyMail($contact));
            } finally {
                optional($lock)->release();
            }

            return redirect()->route('contact')
                ->with('success', __('app.contact_success'));
        }

        // SEO MOZ Cấu hình SEO
        $setting['meta_title'] = __('app.news');
        $setting['menu_active'] = __('app.contact_link');
        $submissionToken = Str::uuid()->toString();

        return view('frontend.home.contact', compact('setting', 'submissionToken'));
    }

    public function search(Request $request)
    {
        $setting = Setting::getAllSetting();
        $setting['menu_active'] = 'search';
        $keyword = \App\Supports\SearchQueryParser::normalizeKeyword($request->input('keyword'));
        $locale = app()->getLocale(); // lấy ngôn ngữ hiện tại

        if ($request->ajax() && $request->filled('ajax_type')) {
            return $this->ajaxSearch($request);
        }

        $groupedResults = [];
        $perPage = 6;

        // --- 1. Posts ---
        $postPage = $request->input('post_page', 1);
        $posts = Post::with('interests')
            ->whereNull('parent_id')
            ->where('status', Post::STATUS_ACTIVE)
            ->where('status_approve', 'approved')
            ->where('published_at', '<=', now())
            ->when($keyword, function ($query, $keyword) {
                return $query->searchByName($keyword);
            })
            ->orderBy('published_at', 'desc')
            ->paginate($perPage, ['*'], 'post_page', $postPage)
            ->appends(['keyword' => $keyword]);

        if ($posts->total() > 0) {
            $posts->through(function ($post) {
                $item = $post->toArray();
                $item['slug'] = $post->slug;
                $item['name'] = $post->name;
                $item['description'] = $post->description;
                $item['type'] = 'post';
                $item['is_interested'] = $post->interests()->where('guest_id', Auth::guard('guest')->id())->exists();
                return (object) $item;
            });
            $groupedResults[__('app.news')] = $posts;
        }

        // --- 2. Projects ---
        $projectPage = $request->input('project_page', 1);
        $projects = Project::withRelations()
            ->whereNull('parent_id')
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('is_hidden')->orWhere('is_hidden', 0);
            })
            ->when($keyword, function ($query, $keyword) {
                return $query->searchByName($keyword);
            })
            ->orderBy('updated_at', 'desc')
            ->paginate($perPage, ['*'], 'project_page', $projectPage)
            ->appends(['keyword' => $keyword]);
    
        if ($projects->total() > 0) {
            $projects->through(function ($project) {
                $item = $project->toArray();
                $item['slug'] = $project->slug;
                $item['name'] = $project->name;
                $item['type'] = 'project';
                $item['districts'] = $project->districts;
                $item['unit_type_text'] = $project->unit_type_text;
                $item['is_interested'] = $project->interests()->where('guest_id', Auth::guard('guest')->id())->exists();
                return (object) $item;
            });
            $groupedResults[__('app.investment_projects')] = $projects;
        }

        // --- 3. Investment Guides ---
        $guidePage = $request->input('guide_page', 1);
        $investment_guides = InvestmentGuide::with('interests')
            ->whereNull('parent_id')
            ->where('status', InvestmentGuide::STATUS_ACTIVE)
            ->where('status_approve', 'approved')
            ->where('published_at', '<=', now())
            ->when($keyword, function ($query, $keyword) {
                return $query->searchByName($keyword);
            })
            ->orderBy('published_at', 'desc')
            ->paginate($perPage, ['*'], 'guide_page', $guidePage)
            ->appends(['keyword' => $keyword]);

        if ($investment_guides->total() > 0) {
            $investment_guides->through(function ($item) {
                $data = $item->toArray();
                $data['slug'] = $item->slug;
                $data['name'] = $item->name;
                $data['description'] = $item->description;
                $data['type'] = 'guide';
                $data['is_interested'] = $item->interests()->where('guest_id', Auth::guard('guest')->id())->exists();
                return (object) $data;
            });
            $groupedResults[__('app.investment_guide')] = $investment_guides;
        }

        $key = $keyword ?? '';

        return view('frontend.home.search', compact(
            'groupedResults',
            'key',
            'setting'
        ));
    }

    public function ajaxSuggestions(Request $request)
    {
        $keyword = $request->get('keyword');
        $cacheKey = 'ajax_suggestions_' . app()->getLocale() . '_' . md5((string) $keyword);

        $results = Cache::remember($cacheKey, 60, function () use ($keyword) {
            $query = Project::with('districts')
                ->where('status', 'approved')
                ->whereNull('parent_id')
                ->whereIn('industry_number', [6, 16]);

            if (!empty($keyword)) {
                $query->searchByName($keyword);
            }

            $projects = $query->select('id', 'name', 'slug')
                ->latest()
                ->take(10)
                ->get();

            return $projects->map(function ($project) {
                return [
                    'id'   => $project->id,
                    'name' => $project->name,
                    'slug' => route('project_detail', $project->slug),
                    'district_name' => $project->districts->pluck('name')->implode(', ')
                ];
            })->values()->all();
        });

        return response()->json($results);
    }

    protected function ajaxSearch(Request $request)
    {
        $keyword = \App\Supports\SearchQueryParser::normalizeKeyword($request->input('keyword'));
        $ajax_type = $request->input('ajax_type');
        $perPage = 6;
        $locale = app()->getLocale();
    
        // Lấy page number từ tham số phù hợp
        $page = $request->input($ajax_type . '_page', $request->input('page', 1));

        $query = match ($ajax_type) {
            'post' => Post::with('interests')
                ->whereNull('parent_id')
                ->where('status_approve', 'approved')
                ->where('published_at', '<=', Carbon::now())
                ->where('status', Post::STATUS_ACTIVE),
                
            'project' => Project::withRelations()
                ->whereNull('parent_id')
                ->where('status', 'approved'),
                
            'guide' => InvestmentGuide::with('interests')
                ->whereNull('parent_id')
                ->where('status_approve', 'approved')
                ->where('published_at', '<=', Carbon::now())
                ->where('status', InvestmentGuide::STATUS_ACTIVE),
                
            default => null,
        };

        if (!$query) {
            return response()->json(['html' => ''], 400);
        }

        $results = $query
            ->when($keyword, function ($q, $keyword) {
                return $q->searchByName($keyword);
            })
            ->orderBy($ajax_type == 'project' ? 'updated_at' : 'published_at', 'desc')
            ->paginate($perPage, ['*'], $ajax_type . '_page', $page)
            ->appends([
                'keyword' => $keyword,
                'ajax_type' => $ajax_type
            ]);
    
        // Transform results
        $results->through(function ($item) use ($ajax_type) {
            $data = $item->toArray();
            $data['slug'] = $item->slug;
            $data['name'] = $item->name;
            $data['type'] = $ajax_type;
            $data['is_interested'] = $item->interests()->where('guest_id', Auth::guard('guest')->id())->exists();

            if ($ajax_type === 'project') {
                $data['districts'] = $item->districts;
                $data['unit_type_text'] = $item->unit_type_text;
            }
            
            if ($ajax_type === 'post' || $ajax_type === 'guide') {
                $data['description'] = $item->description;
            }
    
            return (object) $data;
        });

        $html = view('frontend.home.partials.search_results_ajax', [
            'results' => $results,
            'type_name' => match ($ajax_type) {
                'post' => __('app.news'),
                'project' => __('app.investment_projects'),
                'guide' => __('app.investment_guide'),
                default => __('app.results'),
            },
        ])->render();

        return response()->json([
            'html' => $html,
            'success' => true
        ]);
    }

    public function siteMap()
    {
        $urls = [
            url('/'),
            route('projects'),
        ];

        $content = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $content .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        foreach ($urls as $url) {
            $content .= '    <url><loc>' . $url . '</loc></url>' . "\n";
        }
        
        $content .= '</urlset>';

        return response($content, 200)->header('Content-Type', 'text/xml');
    }

    /**
     * Lấy danh sách thông báo cập nhật cho cả khách vãng lai và người dùng đã đăng nhập:
     * - Dự án có cập nhật thông tin thực tế từ ActivityLog (thay đổi thông tin, đổi trạng thái chủ đầu tư, ranh giới quy hoạch, VR Tour...)
     * - Dự án có VR Tour 360° để khám phá
     * - Cẩm nang đầu tư mới đăng tải
     * - Ưu tiên các dự án người dùng đã bấm theo dõi (Interests) nếu đã đăng nhập
     */
    public function getRecentProjectUpdates(Request $request)
    {
        $reqLocale = $request->get('lang');
        if ($reqLocale && in_array($reqLocale, ['vi', 'en'])) {
            app()->setLocale($reqLocale);
        }
        $locale = app()->getLocale() === 'vn' ? 'vi' : app()->getLocale();
        Carbon::setLocale($locale);

        $guest = Auth::guard('guest')->user();
        $guestUpdatesCacheKey = 'recent_project_updates_guest_' . $locale;
        if (!$guest && Cache::has($guestUpdatesCacheKey)) {
            return response()->json(Cache::get($guestUpdatesCacheKey));
        }
        $items = collect();
        $addedProjectIds = [];
        $homeMapBaseUrl = $locale === 'en' ? url('/en') : route('home_page');
        $buildProjectDetailUrl = function ($p) use ($locale) {
            $slug = $p->getTranslation('slug', $locale, false) ?: ($p->slug ?? 'untitled');
            return $locale === 'en'
                ? url('/en/project-detail/' . $slug)
                : route('project_detail', ['slug' => $slug]);
        };

        // Chỉ lấy các dữ liệu thực sự có biến động bởi quản trị viên trong vòng 30 ngày gần đây
        $since = now()->subDays(30);
        $latestLogsByProject = $this->getMeaningfulProjectLogsSince($since);
        $recentlyChangedProjectIds = array_keys($latestLogsByProject);

        // 1. NẾU ĐÃ ĐĂNG NHẬP: Lấy thông báo theo các dự án người đó đã bấm quan tâm CÓ CẬP NHẬT THẬT TRONG 30 NGÀY
        if ($guest && !empty($recentlyChangedProjectIds)) {
            $interestedProjectIds = $guest->interests()
                ->where('interestable_type', Project::class)
                ->whereIn('interestable_id', $recentlyChangedProjectIds)
                ->pluck('interestable_id');

            if ($interestedProjectIds->isNotEmpty()) {
                $interestedProjects = Project::with(['industry', 'districts', 'progress.milestones'])
                    ->whereIn('id', $interestedProjectIds)
                    ->whereNull('parent_id')
                    ->where('is_draft', 0)
                    ->where('status', 'approved')
                    ->where('is_hidden', 0)
                    ->get()
                    ->filter(function ($p) use ($latestLogsByProject) {
                        $log = $latestLogsByProject[$p->id] ?? null;
                        $attrs = $log ? array_keys(($log->properties ? $log->properties->toArray() : [])['attributes'] ?? []) : [];
                        if (in_array('project_progress', $attrs, true) && !($p->progress && $p->progress->enabled)) {
                            return false;
                        }
                        return true;
                    })
                    ->sortByDesc(fn ($p) => optional($latestLogsByProject[$p->id] ?? null)->created_at)
                    ->take(3);

                foreach ($interestedProjects as $p) {
                    $addedProjectIds[] = $p->id;
                    $district = $p->districts->pluck('name')->first() ?? __('app.noti_hanoi_city');
                    $info = $this->resolveProjectEventInfo($p, true, $latestLogsByProject[$p->id] ?? null);
                    $hasVr = $p->canShowVrtour();
                    $vrUrl = $hasVr ? ($p->link_vrtour ?: route('show_Vrtour', ['slug' => $p->slug])) : null;
                    $detailUrl = $buildProjectDetailUrl($p);
                    $mapUrl = ($p->lat && $p->lng) ? ($homeMapBaseUrl . '?lat=' . $p->lat . '&lng=' . $p->lng . '&zoom=16&skip_intro=1&project_id=' . $p->id) : null;
                    $isVrType = str_contains(mb_strtolower($info['badge'] ?? ''), 'vr');
                    $isProgressType = !empty($info['is_progress']);
                    $targetUrl = $isProgressType ? ($detailUrl . '#tien-do') : (($isVrType && $vrUrl) ? $vrUrl : $detailUrl);
                    $detailBtnText = $isProgressType ? __('app.noti_view_progress') : (($isVrType && $vrUrl) ? __('app.noti_explore_vr') : __('app.noti_project_detail'));

                    $items->push([
                        'id' => 'interested_' . $p->id,
                        'project_id' => $p->id,
                        'type' => 'interested_project',
                        'badge_text' => $info['badge'],
                        'badge_icon' => $info['icon'],
                        'badge_color' => $info['color'],
                        'name' => $p->name,
                        'district' => $district . ($p->industry ? ' • ' . $p->industry->name : ''),
                        'summary' => $info['summary'],
                        'time_ago' => $info['time_ago'],
                        'image' => $p->banner_image ? asset($p->banner_image) : ($p->detail_image ? asset($p->detail_image) : asset('images/project-1.jpg')),
                        'detail_image' => $p->detail_image,
                        'lat' => $p->lat ? (float) $p->lat : null,
                        'lng' => $p->lng ? (float) $p->lng : null,
                        'price' => $p->price,
                        'area' => $p->area,
                        'unit' => $p->unit == 2 ? 'ha' : ($p->unit == 1 ? 'm2' : ($p->unit ?: 'ha')),
                        'is_invest' => (int)$p->is_invest,
                        'industry_number' => (int)($p->industry_number ?? $p->industry_id ?? 1),
                        'type_number' => (int)($p->type_number ?? $p->type_id ?? 1),
                        'districts' => $p->districts->pluck('name')->toArray(),
                        'has_occupancy_rate' => (bool)($p->has_occupancy_rate ?? false),
                        'occupancy_rate' => $p->occupancy_rate ?? 0,
                        'boundary' => $p->boundary,
                        'progress' => $p->progress ? $p->progress->toMapSummary($locale) : null,
                        'link_vrtour' => $hasVr ? $p->link_vrtour : null,
                        'vr_url' => $vrUrl,
                        'detail_url' => $detailUrl,
                        'map_url' => $mapUrl,
                        'url' => $targetUrl,
                        'btn_action_text' => ($p->lat && $p->lng) ? __('app.noti_view_on_map') : null,
                        'btn_detail_text' => $detailBtnText,
                    ]);
                }
            }
        }

        // 2. Dự án có cập nhật thực tế từ ActivityLog trong vòng 30 ngày gần đây
        $remainingChangedIds = array_values(array_diff($recentlyChangedProjectIds, $addedProjectIds));
        $recentProjects = !empty($remainingChangedIds)
            ? Project::with(['industry', 'districts', 'progress.milestones'])
                ->whereNull('parent_id')
                ->where('is_draft', 0)
                ->where('status', 'approved')
                ->where('is_hidden', 0)
                ->whereIn('id', $remainingChangedIds)
                ->get()
                ->filter(function ($p) use ($latestLogsByProject) {
                    $log = $latestLogsByProject[$p->id] ?? null;
                    $attrs = $log ? array_keys(($log->properties ? $log->properties->toArray() : [])['attributes'] ?? []) : [];
                    if (in_array('project_progress', $attrs, true) && !($p->progress && $p->progress->enabled)) {
                        return false;
                    }
                    return true;
                })
                ->sortByDesc(fn ($p) => optional($latestLogsByProject[$p->id] ?? null)->created_at)
                ->take(4)
            : collect();

        foreach ($recentProjects as $p) {
            $addedProjectIds[] = $p->id;
            $district = $p->districts->pluck('name')->first() ?? __('app.noti_hanoi_city');
            $info = $this->resolveProjectEventInfo($p, false, $latestLogsByProject[$p->id] ?? null);
            $hasVr = $p->canShowVrtour();
            $vrUrl = $hasVr ? ($p->link_vrtour ?: route('show_Vrtour', ['slug' => $p->slug])) : null;
            $detailUrl = $buildProjectDetailUrl($p);
            $mapUrl = ($p->lat && $p->lng) ? ($homeMapBaseUrl . '?lat=' . $p->lat . '&lng=' . $p->lng . '&zoom=16&skip_intro=1&project_id=' . $p->id) : null;
            $isVrType = str_contains(mb_strtolower($info['badge'] ?? ''), 'vr');
            $isProgressType = !empty($info['is_progress']);
            $targetUrl = $isProgressType ? ($detailUrl . '#tien-do') : (($isVrType && $vrUrl) ? $vrUrl : $detailUrl);
            $detailBtnText = $isProgressType ? __('app.noti_view_progress') : (($isVrType && $vrUrl) ? __('app.noti_explore_vr') : __('app.noti_project_detail'));

            $items->push([
                'id' => 'pj_' . $p->id,
                'project_id' => $p->id,
                'type' => 'project_info',
                'badge_text' => $info['badge'],
                'badge_icon' => $info['icon'],
                'badge_color' => $info['color'],
                'name' => $p->name,
                'district' => $district . ($p->industry ? ' • ' . $p->industry->name : ''),
                'summary' => $info['summary'],
                'time_ago' => $info['time_ago'],
                'image' => $p->banner_image ? asset($p->banner_image) : ($p->detail_image ? asset($p->detail_image) : asset('images/project-1.jpg')),
                'detail_image' => $p->detail_image,
                'lat' => $p->lat ? (float) $p->lat : null,
                'lng' => $p->lng ? (float) $p->lng : null,
                'price' => $p->price,
                'area' => $p->area,
                'unit' => $p->unit == 2 ? 'ha' : ($p->unit == 1 ? 'm2' : ($p->unit ?: 'ha')),
                'is_invest' => (int)$p->is_invest,
                'industry_number' => (int)($p->industry_number ?? $p->industry_id ?? 1),
                'type_number' => (int)($p->type_number ?? $p->type_id ?? 1),
                'districts' => $p->districts->pluck('name')->toArray(),
                'has_occupancy_rate' => (bool)($p->has_occupancy_rate ?? false),
                'occupancy_rate' => $p->occupancy_rate ?? 0,
                'boundary' => $p->boundary,
                'progress' => $p->progress ? $p->progress->toMapSummary($locale) : null,
                'link_vrtour' => $hasVr ? $p->link_vrtour : null,
                'vr_url' => $vrUrl,
                'detail_url' => $detailUrl,
                'map_url' => $mapUrl,
                'url' => $targetUrl,
                'btn_action_text' => ($p->lat && $p->lng) ? __('app.noti_view_on_map') : null,
                'btn_detail_text' => $detailBtnText,
            ]);
        }

        // 3. Dự án THỰC SỰ mới thêm hoặc mới cập nhật VR Tour 360° trong 30 ngày gần đây
        $vrChangedProjectIds = [];
        foreach ($latestLogsByProject as $pid => $log) {
            if (in_array($pid, $addedProjectIds, true)) {
                continue;
            }
            $attrs = array_keys(($log->properties ? $log->properties->toArray() : [])['attributes'] ?? []);
            if (array_intersect(['link_vrtour', 'vrtour_code', 'hide_vrtour'], $attrs)) {
                $vrChangedProjectIds[] = $pid;
            }
        }

        $vrProjects = !empty($vrChangedProjectIds)
            ? Project::with(['industry', 'districts', 'progress.milestones'])
                ->whereNull('parent_id')
                ->where('is_draft', 0)
                ->where('status', 'approved')
                ->where('is_hidden', 0)
                ->whereNotNull('link_vrtour')
                ->where('link_vrtour', '!=', '')
                ->where('hide_vrtour', 0)
                ->whereIn('id', $vrChangedProjectIds)
                ->get()
                ->filter(fn ($p) => $p->canShowVrtour())
                ->sortByDesc(fn ($p) => optional($latestLogsByProject[$p->id] ?? null)->created_at)
                ->take(2)
            : collect();

        foreach ($vrProjects as $p) {
            $addedProjectIds[] = $p->id;
            $district = $p->districts->pluck('name')->first() ?? __('app.noti_hanoi_city');
            $vrUrl = $p->link_vrtour ?: route('show_Vrtour', ['slug' => $p->slug]);
            $detailUrl = $buildProjectDetailUrl($p);
            $mapUrl = ($p->lat && $p->lng) ? ($homeMapBaseUrl . '?lat=' . $p->lat . '&lng=' . $p->lng . '&zoom=16&skip_intro=1&project_id=' . $p->id) : null;
            $vrLog = $latestLogsByProject[$p->id] ?? null;

            $items->push([
                'id' => 'vr_' . $p->id,
                'project_id' => $p->id,
                'type' => 'project_vrtour',
                'badge_text' => __('app.noti_badge_vr_new'),
                'badge_icon' => 'fa-vr-cardboard',
                'badge_color' => '#8b5cf6',
                'name' => $p->name,
                'district' => $district . ($p->industry ? ' • ' . $p->industry->name : ''),
                'summary' => __('app.noti_summary_vr_new'),
                'time_ago' => ($vrLog && $vrLog->created_at) ? $vrLog->created_at->diffForHumans() : __('app.noti_just_updated'),
                'image' => $p->banner_image ? asset($p->banner_image) : ($p->detail_image ? asset($p->detail_image) : asset('images/project-1.jpg')),
                'detail_image' => $p->detail_image,
                'lat' => $p->lat ? (float) $p->lat : null,
                'lng' => $p->lng ? (float) $p->lng : null,
                'price' => $p->price,
                'area' => $p->area,
                'unit' => $p->unit == 2 ? 'ha' : ($p->unit == 1 ? 'm2' : ($p->unit ?: 'ha')),
                'is_invest' => (int)$p->is_invest,
                'industry_number' => (int)($p->industry_number ?? $p->industry_id ?? 1),
                'type_number' => (int)($p->type_number ?? $p->type_id ?? 1),
                'districts' => $p->districts->pluck('name')->toArray(),
                'has_occupancy_rate' => (bool)($p->has_occupancy_rate ?? false),
                'occupancy_rate' => $p->occupancy_rate ?? 0,
                'boundary' => $p->boundary,
                'progress' => $p->progress ? $p->progress->toMapSummary($locale) : null,
                'link_vrtour' => $p->link_vrtour,
                'vr_url' => $vrUrl,
                'detail_url' => $detailUrl,
                'map_url' => $mapUrl,
                'url' => $vrUrl,
                'btn_action_text' => ($p->lat && $p->lng) ? __('app.noti_view_on_map') : null,
                'btn_detail_text' => __('app.noti_explore_vr'),
            ]);
        }

        // 4. Có Cẩm nang đầu tư mới đăng tải trong vòng 30 ngày gần đây
        try {
            $guides = InvestmentGuide::where('status_approve', 'approved')
                ->where('status', InvestmentGuide::STATUS_ACTIVE)
                ->whereNull('parent_id')
                ->where('created_at', '>=', $since)
                ->orderBy('created_at', 'desc')
                ->take(2)
                ->get();

            foreach ($guides as $g) {
                $guideName = $g->name;
                if (is_array($guideName)) {
                    $guideName = $guideName[$locale] ?? $guideName['vi'] ?? reset($guideName);
                }

                $items->push([
                    'id' => 'guide_' . $g->id,
                    'type' => 'investment_guide',
                    'badge_text' => __('app.noti_badge_guide_new'),
                    'badge_icon' => 'fa-book-open',
                    'badge_color' => '#10b981',
                    'name' => $guideName,
                    'district' => __('app.noti_guide_subtitle'),
                    'summary' => __('app.noti_guide_summary'),
                    'time_ago' => $g->created_at ? $g->created_at->diffForHumans() : __('app.noti_newly_published'),
                    'image' => $g->image ? asset($g->image) : asset('images/intro.png'),
                    'lat' => null,
                    'lng' => null,
                    'url' => route('investment_guide_detail', ['slug' => $g->slug ?? 'cam-nang', 'id' => $g->id]),
                    'btn_action_text' => null,
                    'btn_detail_text' => __('app.noti_read_guide'),
                ]);
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu bảng cẩm nang chưa có dữ liệu
        }

        $unique = $items->unique('id')->values()->take(10);

        $payload = [
            'is_logged_in' => $guest ? true : false,
            'guest_name' => $guest ? $guest->name : null,
            'items' => $unique
        ];

        if (!$guest) {
            Cache::put($guestUpdatesCacheKey, $payload, 180);
        }

        return response()->json($payload);
    }

    /**
     * Lấy bản ghi ActivityLog có thay đổi thực tế mới nhất của từng dự án trong khoảng thời gian chỉ định.
     * Bỏ qua log hệ thống (không có causer) và log updated rỗng / chỉ thay đổi view_num, updated_at.
     */
    private function getMeaningfulProjectLogsSince(Carbon $since): array
    {
        if (!class_exists(\Spatie\Activitylog\Models\Activity::class)) {
            return [];
        }

        $ignoredFields = ['updated_at', 'created_at', 'view_num', 'views_month', 'views_month_code'];
        $latestByProject = [];

        try {
            $logs = \Spatie\Activitylog\Models\Activity::where('subject_type', Project::class)
                ->whereNotNull('causer_id')
                ->whereIn('event', ['created', 'updated'])
                ->where('created_at', '>=', $since)
                ->orderByDesc('id')
                ->limit(300)
                ->get();

            foreach ($logs as $log) {
                $pid = (int) $log->subject_id;
                if (!$pid || isset($latestByProject[$pid])) {
                    continue;
                }

                $props = $log->properties ? $log->properties->toArray() : [];
                $attrs = $props['attributes'] ?? [];
                $old = $props['old'] ?? [];

                if ($log->event === 'created') {
                    if (!empty($attrs['is_draft']) || ($attrs['status'] ?? null) === 'draft') {
                        continue;
                    }
                    $latestByProject[$pid] = $log;
                    continue;
                }

                // event === 'updated': phải có ít nhất 1 trường thật sự thay đổi ngoài danh sách bỏ qua
                $hasMeaningfulChange = false;
                if (is_array($attrs)) {
                    foreach ($attrs as $key => $value) {
                        if (in_array($key, $ignoredFields, true)) {
                            continue;
                        }

                        if (($key === 'link_vrtour' && blank($value)) || ($key === 'hide_vrtour' && $value)) {
                            continue;
                        }

                        if (!is_array($old) || !array_key_exists($key, $old) || $old[$key] != $value) {
                            $hasMeaningfulChange = true;
                            break;
                        }
                    }
                }

                if ($hasMeaningfulChange) {
                    $latestByProject[$pid] = $log;
                }
            }
        } catch (\Exception $e) {
            return [];
        }

        return $latestByProject;
    }

    /**
     * Phân tích sự kiện cập nhật thực tế của dự án từ ActivityLog hoặc dữ liệu model
     */
    private function resolveProjectEventInfo($p, bool $isInterested = false, $latestLog = null): array
    {
        $investStatus = match((int)$p->is_invest) {
            1 => __('app.noti_status_has_investor'),
            2 => __('app.noti_status_proposed'),
            default => __('app.noti_status_attracting')
        };

        $prefix = $isInterested ? __('app.noti_interested_prefix') : '';

        if ($latestLog) {
            $props = $latestLog->properties ? $latestLog->properties->toArray() : [];
            $attrs = array_keys($props['attributes'] ?? []);
            $timeAgo = $latestLog->created_at ? $latestLog->created_at->diffForHumans() : ($p->updated_at ? $p->updated_at->diffForHumans() : __('app.noti_just_updated'));

            // 0. Cập nhật tiến độ dự án (chỉ hiển thị khi tiến độ đang được bật)
            if (in_array('project_progress', $attrs, true) && $p->progress && $p->progress->enabled) {
                return [
                    'badge' => $prefix . __('app.noti_badge_progress'),
                    'icon' => 'fa-tasks',
                    'color' => '#f59e0b',
                    'summary' => __('app.noti_summary_progress'),
                    'time_ago' => $timeAgo,
                    'is_progress' => true,
                ];
            }

            // 1. Thay đổi trạng thái chủ đầu tư
            if (in_array('is_invest', $attrs, true)) {
                return [
                    'badge' => $prefix . __('app.noti_badge_investor_status'),
                    'icon' => 'fa-user-tie',
                    'color' => '#3b82f6',
                    'summary' => __('app.noti_summary_investor_status', ['status' => $investStatus]),
                    'time_ago' => $timeAgo,
                ];
            }

            // 2. Mới thêm hoặc cập nhật VR Tour 360°
            if (array_intersect(['link_vrtour', 'vrtour_code', 'hide_vrtour'], $attrs) && $p->canShowVrtour()) {
                return [
                    'badge' => $prefix . __('app.noti_badge_vr_new'),
                    'icon' => 'fa-vr-cardboard',
                    'color' => '#8b5cf6',
                    'summary' => __('app.noti_summary_vr_new'),
                    'time_ago' => $timeAgo,
                ];
            }

            // 3. Cập nhật bản đồ, ranh giới, tuyến giao thông kết nối
            if (in_array('boundary', $attrs, true) || in_array('railway_lines', $attrs, true) || in_array('layout_id', $attrs, true)) {
                return [
                    'badge' => $prefix . __('app.noti_badge_map_planning'),
                    'icon' => 'fa-map-marked-alt',
                    'color' => '#06b6d4',
                    'summary' => __('app.noti_summary_map_planning'),
                    'time_ago' => $timeAgo,
                ];
            }

            // 4. Cập nhật hồ sơ pháp lý
            if (in_array('legal_description', $attrs, true) || in_array('legal_file', $attrs, true) || in_array('legal_access_levels', $attrs, true)) {
                return [
                    'badge' => $prefix . __('app.noti_badge_legal'),
                    'icon' => 'fa-file-certificate',
                    'color' => '#6366f1',
                    'summary' => __('app.noti_summary_legal'),
                    'time_ago' => $timeAgo,
                ];
            }

            // 5. Cập nhật thông tin chi tiết / giá / mô tả
            return [
                'badge' => $prefix . __('app.noti_badge_project_info'),
                'icon' => $isInterested ? 'fa-star' : 'fa-info-circle',
                'color' => $isInterested ? '#f59e0b' : '#10b981',
                'summary' => __('app.noti_summary_project_info'),
                'time_ago' => $timeAgo,
            ];
        }

        // Trường hợp không có log: hiển thị trung thực theo dữ liệu hiện tại của dự án
        $timeAgo = $p->updated_at ? $p->updated_at->diffForHumans() : __('app.noti_just_updated');
        $district = $p->districts->pluck('name')->first() ?? __('app.noti_hanoi_city');

        if ($isInterested) {
            return [
                'badge' => __('app.noti_badge_following'),
                'icon' => 'fa-star',
                'color' => '#f59e0b',
                'summary' => __('app.noti_summary_following', ['status' => $investStatus]),
                'time_ago' => $timeAgo,
            ];
        }

        if ($p->canShowVrtour()) {
            return [
                'badge' => __('app.noti_badge_vr_new'),
                'icon' => 'fa-vr-cardboard',
                'color' => '#8b5cf6',
                'summary' => __('app.noti_summary_vr_new'),
                'time_ago' => $timeAgo,
            ];
        }

        return [
            'badge' => __('app.noti_badge_project_prefix', ['status' => $investStatus]),
            'icon' => 'fa-city',
            'color' => '#1169ff',
            'summary' => __('app.noti_summary_key_project', ['district' => $district]),
            'time_ago' => $timeAgo,
        ];
    }
}