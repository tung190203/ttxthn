<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add baseline security headers to every HTTP response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        header_remove('X-Powered-By');

        try {
            $bucket = 'portal_rpm_' . now()->format('YmdHi');
            $store = \Illuminate\Support\Facades\Cache::store('file');
            $store->put($bucket, ((int) $store->get($bucket, 0)) + 1, 600);
        } catch (\Throwable $e) {
            // ignore
        }

        $response = $next($request);

        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $isVrtourEmbed = $request->is('embed/vrtour/*')
            || $request->is('vn/embed/vrtour/*')
            || $request->is('en/embed/vrtour/*');

        $response->headers->remove('X-Powered-By');
        if (!$isVrtourEmbed) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        } else {
            $response->headers->remove('X-Frame-Options');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $isSecure = $request->isSecure() || app()->environment('production');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($isVrtourEmbed, $isSecure));

        return $response;
    }

    private function contentSecurityPolicy(bool $allowExternalFrame = false, bool $upgradeInsecure = false): string
    {
        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "script-src 'self' 'unsafe-inline' https://unpkg.com https://code.jquery.com https://cdn.jsdelivr.net https://connect.facebook.net https://cdnjs.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://unpkg.com https://fonts.googleapis.com https://cdnjs.cloudflare.com",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            "connect-src 'self' https:",
            "worker-src 'self' blob:",
            "child-src 'self' blob:",
            $allowExternalFrame
                ? "frame-src 'self' https:"
                : "frame-src 'self' https://www.facebook.com https://web.facebook.com https://momento360.com https://www.momento360.com",
            "object-src 'none'",
        ];

        if (!$allowExternalFrame) {
            $directives[] = "frame-ancestors 'self'";
        }

        if ($upgradeInsecure) {
            $directives[] = "upgrade-insecure-requests";
        }

        return implode('; ', $directives);
    }
}
