<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackVisits
{
    use \App\Traits\DetectsBots;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            !$request->isMethod('GET')
            || $request->ajax()
            || $request->wantsJson()
            || $request->is('api/*', '*/api/*', 'backend', 'backend/*', '*/backend', '*/backend/*', 'ckfinder/*', 'ajax-*')
        ) {
            return $next($request);
        }

        $ip = $request->ip();
        if (!$ip) {
            return $next($request);
        }

        $today = now()->toDateString();
        $cacheKey = 'visit_logged_' . md5($ip) . '_' . $today;

        try {
            if (!\Illuminate\Support\Facades\Cache::has($cacheKey)) {
                $exists = \App\Models\VisitLog::where('ip_address', $ip)
                    ->whereBetween('created_at', [$today . ' 00:00:00', $today . ' 23:59:59'])
                    ->exists();

                if (!$exists) {
                    $userAgent = $request->header('User-Agent', '');

                    \App\Models\VisitLog::create([
                        'ip_address' => $ip,
                        'user_agent' => substr($userAgent, 0, 1000),
                        'is_bot'     => $this->isBot($userAgent),
                        // Bỏ log path và visitor_id theo yêu cầu
                    ]);
                }

                \Illuminate\Support\Facades\Cache::put($cacheKey, 1, now()->endOfDay());
            }
        } catch (\Exception $e) {
            \Log::error('Failed to log visit: ' . $e->getMessage());
        }

        return $next($request);
    }

    // Removed local isBot method as it's now in DetectsBots trait
}

