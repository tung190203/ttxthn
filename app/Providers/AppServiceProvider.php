<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use App\Models\Nation;
use App\Models\ProjectIndustries;
use App\Models\Project;
use App\Models\Post;
use App\Models\InvestmentGuide;
use App\Models\Category;
use App\Models\Hotspot;
use App\Models\Menu;
use App\Models\Panorama;
use App\Models\Popup;
use App\Models\SkinApproval;
use App\Models\User;
use App\Observers\ProjectObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(Request $request): void
    {
        Project::observe(ProjectObserver::class);
        
        Paginator::useBootstrapFour();

        // Chỉ log hành động của người dùng, bỏ qua system (không có causer) và các bản ghi updated rỗng
        \Spatie\Activitylog\Models\Activity::creating(function (\Spatie\Activitylog\Models\Activity $activity) {
            if (!$activity->causer_id) {
                return false;
            }

            if ($activity->event === 'updated') {
                $properties = $activity->properties ?? collect();
                $attributes = $properties->get('attributes', []);
                $old = $properties->get('old', []);
                $otherProps = $properties->except(['attributes', 'old']);

                $meaningfulChanges = collect(is_array($attributes) ? $attributes : [])
                    ->except(['updated_at', 'created_at'])
                    ->filter(function ($value, $key) use ($old) {
                        if (!is_array($old) || !array_key_exists($key, $old)) {
                            return true;
                        }

                        return $old[$key] != $value;
                    });

                if ($meaningfulChanges->isEmpty() && $otherProps->isEmpty()) {
                    return false;
                }
            }
        });

        //Set route local
        $firstSegment = $request->segment(1);
        $availableLocales = config('app.available_locales');
        if (in_array($firstSegment, $availableLocales)) {
            $locale = $firstSegment;
        } else {
            $locale = config('app.fallback_locale');
        }

        App::setLocale($locale);

        $locale = $locale == config('app.fallback_locale') ? '' : $locale;
        // Tự động thêm prefix locale cho tất cả route
        Route::macro('localized', function ($callback) use ($availableLocales, $locale) {
            Route::group(['prefix' => $locale], function () use ($callback) {
                $callback();
            })->where(['locale' => implode('|', $availableLocales)]);
        });

        // View Composers to prevent memory exhaustion by loading models only when needed
        View::composer(['frontend.index', 'backend.guest.create'], function ($view) {
            $nations = \Illuminate\Support\Facades\Cache::remember('composer_nations_list', 600, function () {
                return Nation::query()
                    ->orderByRaw("CASE WHEN LOWER(name) LIKE '%việt nam%' OR LOWER(name) LIKE '%vietnam%' THEN 0 ELSE 1 END")
                    ->orderBy('name', 'asc')
                    ->get();
            });
            $projectIndustries = \Illuminate\Support\Facades\Cache::remember('composer_project_industries_' . app()->getLocale(), 600, function () {
                return ProjectIndustries::orderBy('id', 'asc')->get();
            });
            $view->with('nations', $nations);
            $view->with('project_industries', $projectIndustries);
        });

        View::composer(['frontend.home.contact'], function ($view) {
            $view->with('project_industries', ProjectIndustries::withOther()->orderBy('id', 'asc')->get());
        });

        // Group create/edit needs these global lists for permissions mapping
        View::composer(['backend.group.create'], function ($view) {
            $view->with('projects', Project::orderBy('created_at', 'desc')->where('status', 'approved')->get());
            $view->with('posts', Post::orderBy('created_at', 'desc')->where('status_approve', 'approved')->get());
            $view->with('investment_guides', InvestmentGuide::orderBy('created_at', 'desc')->where('status_approve', 'approved')->get());
            $view->with('category', Category::where('status_approve','approved')->get());
            $view->with('menus', Menu::where('status_approve','approved')->get());
            $view->with('popups', Popup::where('status_approve','approved')->get());
            $view->with('users', User::where('status_approve', 'approved')
                ->where('id', '<>', auth('web')->id())
                ->when(auth('web')->check() && !auth('web')->user()->is_super_admin, function($query) {
                    $query->where('is_super_admin', false);
                })->get());
        });

        // Sidebar View Composer (cache ngắn 30s/user để tránh chạy 10+ query nặng mỗi lần chuyển trang CMS)
        View::composer('backend.blocks.sidebar', function ($view) {
            $user = auth('web')->user();
            if (!$user) return;

            $pendingCounts = \Illuminate\Support\Facades\Cache::remember('cms_sidebar_pending_' . $user->id, 30, function () use ($user) {
                $approvalCount = Project::whereHas('panoramas', function ($q) {
                    $q->where('status', 'pending');
                })->orWhereHas('hotspots', function ($q) {
                    $q->where('status', 'pending');
                })->orWhereHas('skinApprovals', function ($q) {
                    $q->where('status', 'pending');
                })->orWhereHas('hotspotPositions', fn($q) => $q->where('status', 'pending'))->count();

                $contactPendingCount = 0;
                try {
                    $contactPendingCount = \App\Models\Contact::where('is_processed', false)->count();
                } catch (\Throwable $e) {
                    $contactPendingCount = 0;
                }

                return [
                    'approval' => $approvalCount,
                    'vr_tour' => $approvalCount,
                    'project' => Project::visibleFor($user)->whereIn('status', ['pending', 'pending_delete'])->count(),
                    'post' => Post::visibleFor($user)->whereIn('status_approve', ['pending', 'pending_delete'])->count(),
                    'category' => Category::visibleFor($user)->whereIn('status_approve', ['pending', 'pending_delete'])->count(),
                    'user' => User::visibleFor($user)->whereIn('status_approve', ['pending', 'pending_delete'])->count(),
                    'popup' => Popup::visibleFor($user)->whereIn('status_approve', ['pending', 'pending_delete'])->count(),
                    'menu' => Menu::visibleFor($user)->whereIn('status_approve', ['pending', 'pending_delete'])->count(),
                    'investment_guide' => InvestmentGuide::visibleFor($user)->whereIn('status_approve', ['pending', 'pending_delete'])->count(),
                    'contact' => $contactPendingCount,
                ];
            });

            $view->with('pendingCounts', $pendingCounts);
        });

        // Notifications Event Listeners
        $notifyModels = [
            'project' => Project::class,
            'post' => Post::class,
            'category' => Category::class,
            'user' => User::class,
            'popup' => Popup::class,
            'menu' => Menu::class,
            'investment_guide' => InvestmentGuide::class,
            'content' => Panorama::class,
            'hotspot' => Hotspot::class,
            'skin' => SkinApproval::class,
        ];

        foreach ($notifyModels as $module => $class) {
            $class::saved(function ($model) use ($module) {
                // Prevent duplicate notifications during the same request if needed
                // But for now, rely on isDirty
                $statusField = $module === 'project' ? 'status' : 'status_approve';
                
                // Only trigger if status changed to pending/pending_delete
                if ($model->isDirty($statusField) || $model->wasRecentlyCreated) {
                    $status = $model->{$statusField};
                    if (in_array($status, ['pending', 'pending_delete', 'approved'])) {
                        
                        $moduleNames = [
                            'project' => 'Dự án',
                            'post' => 'Tin tức',
                            'category' => 'Danh mục',
                            'user' => 'Người dùng',
                            'popup' => 'Popup',
                            'menu' => 'Menu',
                            'investment_guide' => 'Cẩm nang đầu tư',
                            'content' => 'Nội dung toàn cảnh',
                            'hotspot' => 'Nội dung lô đất',
                            'skin' => 'Nội dung popup',
                        ];
                        $moduleNameVn = $moduleNames[$module] ?? $module;

                        $itemName = $model->name
                            ?? $model->title
                            ?? optional($model->project)->name
                            ?? 'Không tên';

                        if (is_array($itemName)) {
                            $itemName = $itemName['vi'] ?? reset($itemName);
                        }
                        
                        $url = route("backend_{$module}_edit", $model->id, false);

                        if (in_array($status, ['pending', 'pending_delete'])) {
                            $action = $status === 'pending' ? 'chờ duyệt' : 'yêu cầu xóa';
                            $message = "Có <b>{$moduleNameVn}</b> mới đang {$action}: " . \Illuminate\Support\Str::limit($itemName, 60);
                            
                            User::notifyApprovers($module, $message, $url);
                        } elseif ($status === 'approved') {
                            $message = "<b>{$moduleNameVn}</b> của bạn đã được duyệt: " . \Illuminate\Support\Str::limit($itemName, 60);
                            
                            User::notifyCreator($model, $module, $message, $url);
                        }
                    }
                }
            });
        }
    }
}