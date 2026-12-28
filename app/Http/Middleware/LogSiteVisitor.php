<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogSiteVisitor
{
    use \App\Traits\DetectsBots;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            // Chỉ đếm các request GET
            if (!$request->isMethod('GET')) {
                return $response;
            }

            // Bỏ qua các request AJAX, JSON, API, hoặc trang quản trị
            if (
                $request->ajax()
                || $request->wantsJson()
                || $request->is('api/*', '*/api/*', 'backend', 'backend/*', '*/backend', '*/backend/*', 'ckfinder/*', 'ajax-*')
            ) {
                return $response;
            }

            // Bỏ qua nếu là Bot
            $userAgent = $request->header('User-Agent', '');
            if ($this->isBot($userAgent)) {
                return $response;
            }

            $ip = $request->ip();
            if ($ip) {
                $date = now()->toDateString();
                $ipHash = md5($ip);
                $idCacheKey = "site_visitor_id_{$ipHash}_{$date}";
                $visitorId = \Illuminate\Support\Facades\Cache::remember(
                    $idCacheKey,
                    now()->endOfDay(),
                    function () use ($ip, $date) {
                        $visitor = \App\Models\SiteVisitor::firstOrCreate(
                            ['ip_address' => $ip, 'visit_date' => $date],
                            ['hits' => 0]
                        );
                        return $visitor->id;
                    }
                );

                // Giảm tranh chấp row-lock MySQL khi cùng 1 IP gửi nhiều request đồng thời
                if ($visitorId && \Illuminate\Support\Facades\Cache::add("site_visitor_hit_{$ipHash}_{$date}", 1, 5)) {
                    \DB::table('site_visitors')
                        ->where('id', $visitorId)
                        ->increment('hits');
                }
            }
        } catch (\Exception $e) {
            // Silently fail if database is not available or other issues
        }

        return $response;
    }

    // Removed local isBot method as it's now in DetectsBots trait
}

