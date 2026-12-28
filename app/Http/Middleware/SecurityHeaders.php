<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Cache;

class SecurityHeaders
{
    /**
     * Add baseline security headers to every HTTP response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        header_remove('X-Powered-By');

        if (mt_rand(1, 10) === 1) {
            try {
                $bucket = 'portal_rpm_' . now()->format('YmdHi');
                $store = Cache::store('file');
                $store->put($bucket, ((int) $store->get($bucket, 0)) + 10, 600);
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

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

        $isCmsOrCkfinder = $request->is('ckfinder/*', 'backend', 'backend/*', '*/backend', '*/backend/*');

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (!$isCmsOrCkfinder && str_contains(strtolower($contentType), 'text/html') && method_exists($response, 'getContent')) {
            $html = $response->getContent();
            if (is_string($html) && $html !== '') {
                $response->setContent($this->injectCspNonceCached($html, $nonce));
            }
        }

        $isSecure = $request->isSecure() || app()->environment('production');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce, $isVrtourEmbed, $isSecure, $isCmsOrCkfinder));

        return $response;
    }

    private function contentSecurityPolicy(string $nonce, bool $allowExternalFrame = false, bool $upgradeInsecure = false, bool $allowCmsEval = false): string
    {
        $scriptSrc = $allowCmsEval
            ? "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://unpkg.com https://code.jquery.com https://cdn.jsdelivr.net https://connect.facebook.net https://cdnjs.cloudflare.com"
            : "script-src 'self' 'nonce-{$nonce}' https://unpkg.com https://code.jquery.com https://cdn.jsdelivr.net https://connect.facebook.net https://cdnjs.cloudflare.com";

        $styleSrc = $allowCmsEval
            ? "style-src 'self' 'unsafe-inline' https://unpkg.com https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com"
            : "style-src 'self' 'nonce-{$nonce}' https://unpkg.com https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com";

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            $scriptSrc,
            $styleSrc,
            "img-src 'self' data: blob: https:",
            "media-src 'self' data: blob: https:",
            "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            "connect-src 'self' https:",
            "worker-src 'self' blob:",
            "child-src 'self' blob:",
            $allowExternalFrame
                ? "frame-src 'self' blob: https:"
                : "frame-src 'self' blob: https://www.facebook.com https://web.facebook.com https://momento360.com https://www.momento360.com",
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

    /**
     * Cache HTML sau khi đã biến đổi CSP (dùng placeholder cho nonce và CSRF token)
     * để tránh chạy regex nặng lặp lại trên HTML lớn (11k+ DOM nodes) ở mỗi request.
     */
    private function injectCspNonceCached(string $html, string $nonce): string
    {
        if (strlen($html) < 4096) {
            return $this->injectCspNonceAndStyles($html, $nonce);
        }

        $csrf = null;
        try {
            if (function_exists('csrf_token')) {
                $token = csrf_token();
                if (is_string($token) && strlen($token) >= 16) {
                    $csrf = $token;
                }
            }
        } catch (\Throwable $e) {
            $csrf = null;
        }

        $normalized = $csrf !== null ? str_replace($csrf, '__CSP_CSRF_PH__', $html) : $html;
        $cacheKey = 'csp_html_tpl_' . md5($normalized);
        $escapedNonce = htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8');

        try {
            $store = Cache::store('file');
            $template = $store->get($cacheKey);
            if (!is_string($template) || $template === '') {
                $template = $this->injectCspNonceAndStyles($normalized, '__CSP_NONCE_PH__');
                $store->put($cacheKey, $template, 120);
            }
            $result = str_replace('__CSP_NONCE_PH__', $escapedNonce, $template);
            return $csrf !== null ? str_replace('__CSP_CSRF_PH__', $csrf, $result) : $result;
        } catch (\Throwable $e) {
            return $this->injectCspNonceAndStyles($html, $nonce);
        }
    }

    /**
     * Inject per-request CSP nonce into <script>/<style> tags, hoist static inline style attributes
     * into a nonce-authorized stylesheet, and hoist inline on* event attributes into a nonce-authorized
     * script so neither 'unsafe-inline' nor 'unsafe-eval' is needed in CSP.
     */
    private function injectCspNonceAndStyles(string $html, string $nonce): string
    {
        $styleMap = [];
        $nextStyleId = 1;
        $hasCspHide = false;
        $handlerMap = [];
        $nextHandlerId = 1;
        $usedEvents = [];
        $escapedNonce = htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8');

        $pattern = '/(<script\b[^>]*>)(.*?)(<\/script>)|(<style\b[^>]*>)(.*?)(<\/style>)|(<textarea\b[^>]*>.*?<\/textarea>)|(<!--.*?-->)|(<[a-zA-Z][a-zA-Z0-9:-]*(?:\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*)?\s*\/?>)/is';

        $transformed = preg_replace_callback($pattern, function (array $m) use ($escapedNonce, &$styleMap, &$nextStyleId, &$hasCspHide, &$handlerMap, &$nextHandlerId, &$usedEvents) {
            // 1. script tag
            if (!empty($m[1])) {
                $open = $m[1];
                if (!preg_match('/\bnonce\s*=/i', $open)) {
                    $open = preg_replace('/^<script\b/i', '<script nonce="' . $escapedNonce . '"', $open, 1);
                }
                return $open . $m[2] . $m[3];
            }

            // 2. style tag
            if (!empty($m[4])) {
                $open = $m[4];
                if (!preg_match('/\bnonce\s*=/i', $open)) {
                    $open = preg_replace('/^<style\b/i', '<style nonce="' . $escapedNonce . '"', $open, 1);
                }
                return $open . $m[5] . $m[6];
            }

            // 3. textarea tag or HTML comments: leave untouched
            if (!empty($m[7]) || !empty($m[8])) {
                return $m[0];
            }

            // 4. Normal HTML opening tag: hoist static style and inline on* handlers
            $tag = $m[9] ?? $m[0];

            if (preg_match('/\sstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag)) {
                $tag = preg_replace_callback('/\sstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', function (array $sm) use (&$styleMap, &$nextStyleId, &$hasCspHide) {
                    $rawCss = html_entity_decode($sm[1] !== '' ? $sm[1] : ($sm[2] ?? ''), ENT_QUOTES, 'UTF-8');
                    $css = trim($rawCss);
                    if ($css === '') {
                        return '';
                    }

                    $attrs = '';
                    // Separate display:none (without !important) so JS .show()/.fadeIn()/style.display="" restores flex/grid rows cleanly
                    if (preg_match('/(?:^|;)\s*display\s*:\s*none\s*(?:;|$)/i', $css) && !preg_match('/display\s*:\s*none\s*!important/i', $css)) {
                        $hasCspHide = true;
                        $attrs .= ' data-csp-hide="1"';
                        $css = trim((string) preg_replace('/(?:^|;)\s*display\s*:\s*none\s*(?=;|$)/i', '', $css), " \t\n\r\0\x0B;");
                    }

                    if ($css !== '') {
                        if (!isset($styleMap[$css])) {
                            $styleMap[$css] = $nextStyleId++;
                        }
                        $attrs .= ' data-csp-s="' . $styleMap[$css] . '"';
                    }

                    return $attrs;
                }, $tag, 1) ?? $tag;
            }

            if (preg_match('/\shref\s*=\s*(?:"javascript:\s*(?:void\(0\)|;?)\s*"|\'javascript:\s*(?:void\(0\)|;?)\s*\')/i', $tag)) {
                $tag = preg_replace('/\shref\s*=\s*(?:"javascript:\s*(?:void\(0\)|;?)\s*"|\'javascript:\s*(?:void\(0\)|;?)\s*\')/i', ' href="#!"', $tag) ?? $tag;
            }

            if (preg_match('/\son(click|change|submit|input|ended|focus|blur|keydown|keyup|mouseover|mouseout|error)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag)) {
                $tag = preg_replace_callback('/\son(click|change|submit|input|ended|focus|blur|keydown|keyup|mouseover|mouseout|error)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', function (array $em) use (&$handlerMap, &$nextHandlerId, &$usedEvents) {
                    $ev = strtolower($em[1]);
                    $rawJs = html_entity_decode($em[2] !== '' ? $em[2] : ($em[3] ?? ''), ENT_QUOTES, 'UTF-8');
                    $js = trim($rawJs);
                    if ($js === '') {
                        return '';
                    }
                    $key = $ev . '::' . $js;
                    if (!isset($handlerMap[$key])) {
                        $handlerMap[$key] = ['id' => $nextHandlerId++, 'js' => $js];
                    }
                    $usedEvents[$ev] = true;
                    return ' data-csp-on-' . $ev . '="' . $handlerMap[$key]['id'] . '"';
                }, $tag) ?? $tag;
            }

            return $tag;
        }, $html);

        if ($transformed === null) {
            return $html;
        }

        if (!empty($styleMap) || $hasCspHide) {
            $rules = [];
            if ($hasCspHide) {
                $rules[] = '[data-csp-hide]{display:none;}';
            }
            foreach ($styleMap as $css => $id) {
                $rules[] = 'html [data-csp-s="' . $id . '"][data-csp-s="' . $id . '"]{' . $css . '}';
            }
            $styleBlock = '<style nonce="' . $escapedNonce . '">' . implode('', $rules) . '</style>';

            if (stripos($transformed, '</head>') !== false) {
                $transformed = preg_replace('/<\/head>/i', $styleBlock . "\n</head>", $transformed, 1) ?? ($transformed . $styleBlock);
            } else {
                $transformed = $styleBlock . $transformed;
            }
        }

        $bootScripts = [];
        if ($hasCspHide) {
            $bootScripts[] = 'document.querySelectorAll("[data-csp-hide]").forEach(function(el){el.style.display="none";el.removeAttribute("data-csp-hide");});';
        }
        if (!empty($handlerMap)) {
            $entries = [];
            foreach ($handlerMap as $info) {
                $safeJs = preg_replace('/<\/script/i', '<\/script', $info['js']);
                $entries[] = $info['id'] . ':function(event){' . $safeJs . '}';
            }
            $eventsJson = json_encode(array_keys($usedEvents));
            $bootScripts[] = 'var H={' . implode(',', $entries) . '};'
                . $eventsJson . '.forEach(function(ev){var cap=(ev==="ended"||ev==="focus"||ev==="blur"||ev==="error");'
                . 'document.addEventListener(ev,function(e){var t=e.target;var el=cap?t:(t&&t.closest?t.closest("[data-csp-on-"+ev+"]"):null);'
                . 'if(!el||!el.getAttribute)return;var id=el.getAttribute("data-csp-on-"+ev);'
                . 'if(id&&H[id]){var r=H[id].call(el,e);if(r===false)e.preventDefault();}},cap);});';
        }

        if (!empty($bootScripts)) {
            $scriptBlock = '<script nonce="' . $escapedNonce . '">(function(){' . implode('', $bootScripts) . '})();</script>';

            if (stripos($transformed, '</body>') !== false) {
                $transformed = preg_replace('/<\/body>/i', $scriptBlock . "\n</body>", $transformed, 1) ?? ($transformed . $scriptBlock);
            } else {
                $transformed .= $scriptBlock;
            }
        }

        return $transformed;
    }
}