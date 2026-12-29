<?php

use App\Models\Project;

function getDataVrtour($_url)
{
    if (is_string($_url) && str_starts_with($_url, '/')) {
        $_url = url($_url);
    }
    $ch             = curl_init();
    curl_setopt($ch, CURLOPT_URL, $_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response       = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

function createFile($folder, $file)
{
    // Tạo thư mục
    if (!Illuminate\Support\Facades\File::exists(public_path($folder))) {
        Illuminate\Support\Facades\File::makeDirectory(public_path($folder), 0755, true);
    }
    // Tạo file
    if (!Illuminate\Support\Facades\File::exists(public_path($folder.'/'.$file))) {
        Illuminate\Support\Facades\File::put(public_path($folder.'/'.$file), '');
    }
    return "Đã tạo file thành công!";
}

function formatDecimalByLocale($value, ?string $locale = null, int $fractionDigits = 2): string
{
    $locale = $locale ?: app()->getLocale();
    $formatterLocale = match ($locale) {
        'vn', 'vi' => 'vi_VN',
        'en' => 'en_US',
        default => $locale,
    };

    if (class_exists(\NumberFormatter::class)) {
        $formatter = new \NumberFormatter($formatterLocale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $fractionDigits);

        return $formatter->format($value ?? 0);
    }

    $decimalSeparator = str_starts_with($formatterLocale, 'en') ? '.' : ',';
    $thousandSeparator = str_starts_with($formatterLocale, 'en') ? ',' : '.';

    return number_format((float) ($value ?? 0), $fractionDigits, $decimalSeparator, $thousandSeparator);
}

if (!function_exists('formatPriceByLocale')) {
    function formatPriceByLocale($value, ?string $locale = null): string
    {
        $numeric = (float) ($value ?? 0);
        $formattedNormalized = rtrim(rtrim(number_format($numeric, 2, '.', ''), '0'), '.');
        $fractionDigits = str_contains($formattedNormalized, '.')
            ? strlen(explode('.', $formattedNormalized)[1])
            : 0;

        return formatDecimalByLocale($numeric, $locale, $fractionDigits);
    }
}

if (!function_exists('cachedPublicHtmlResponse')) {
    /**
     * Stale-while-revalidate full-HTML cache for public guest GET pages.
     * Preserves per-session CSRF tokens, skips logged-in guests/AJAX/query/flash states,
     * and prevents cache stampede during long endurance load tests.
     */
    function cachedPublicHtmlResponse(\Illuminate\Http\Request $request, string $cacheName, callable $renderCallback, int $ttl = 180)
    {
        $eligible = $request->isMethod('GET')
            && !$request->ajax()
            && !$request->query()
            && !\Illuminate\Support\Facades\Auth::guard('guest')->check()
            && !session()->has('errors')
            && !session()->has('success')
            && !session()->has('error')
            && !session()->has('status');

        if (!$eligible) {
            return $renderCallback();
        }

        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $cacheName);
        $cacheFile = storage_path('framework/cache/page_html_' . $safeKey . '.html');
        $lockKey = 'lock_page_html_' . $safeKey;

        if (is_file($cacheFile) && filesize($cacheFile) > 2048) {
            $age = time() - (int) @filemtime($cacheFile);
            if ($age < $ttl || !\Illuminate\Support\Facades\Cache::add($lockKey, 1, 30)) {
                $cachedHtml = @file_get_contents($cacheFile);
                if (is_string($cachedHtml) && $cachedHtml !== '') {
                    $csrf = csrf_token();
                    if (is_string($csrf) && $csrf !== '') {
                        $cachedHtml = str_replace('__PAGE_CSRF_PH__', $csrf, $cachedHtml);
                    }
                    return response($cachedHtml, 200, ['Content-Type' => 'text/html; charset=utf-8']);
                }
            }
        }

        $result = $renderCallback();

        if ($result instanceof \Illuminate\Contracts\View\View) {
            $html = $result->render();
            try {
                $csrf = csrf_token();
                $toStore = (is_string($csrf) && strlen($csrf) >= 16)
                    ? str_replace($csrf, '__PAGE_CSRF_PH__', $html)
                    : $html;
                @mkdir(dirname($cacheFile), 0775, true);
                $tmp = $cacheFile . '.tmp_' . uniqid('', true);
                if (@file_put_contents($tmp, $toStore) !== false) {
                    @rename($tmp, $cacheFile);
                }
            } catch (\Throwable $e) {
                // ignore cache write error
            }
            return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        return $result;
    }
}

if (!function_exists('primary_url')) {
    function primary_url(string $path = ''): string
    {
        $base = (!app()->runningInConsole() && request())
            ? rtrim((string) request()->getSchemeAndHttpHost(), '/')
            : rtrim((string) (config('app.url') ?: config('app.primary_url', 'https://dautuhanoi.hanoi.gov.vn')), '/');
        if ($path === '' || $path === '/') {
            return $base;
        }

        if (preg_match('#^https?://#i', $path)) {
            $parsed = parse_url($path);
            $relative = ($parsed['path'] ?? '')
                . (isset($parsed['query']) ? '?' . $parsed['query'] : '')
                . (isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '');
            return $base . '/' . ltrim($relative, '/');
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('localize_portal_url')) {
    /**
     * Convert internal portal URLs (e.g. https://dautuhanoi.hanoi.gov.vn/vrtour360/...)
     * to a domain-independent relative path (/vrtour360/...) so links always follow
     * the current environment's domain automatically. External URLs are kept intact.
     */
    function localize_portal_url(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return $url;
        }

        $trimmed = trim($url);
        if (!preg_match('#^https?://#i', $trimmed)) {
            return $trimmed;
        }

        $parsed = parse_url($trimmed);
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $portalHosts = [
            'dautuhanoi.hanoi.gov.vn',
            'www.dautuhanoi.hanoi.gov.vn',
            'test.hanoiinvestment.com',
            'www.test.hanoiinvestment.com',
        ];

        if (!in_array($host, $portalHosts, true)) {
            return $trimmed;
        }

        $path = '/' . ltrim((string) ($parsed['path'] ?? ''), '/');
        $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        $fragment = isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '';

        return $path . $query . $fragment;
    }
}

if (!function_exists('resolve_ref_label')) {
    function resolve_ref_label(?string $ref): ?string
    {
        if (!$ref) {
            return null;
        }

        $map = [
            'du-an-dau-tu'    => 'app.investment_projects',
            'tin-tuc'         => 'app.news',
            'cam-nang-dau-tu' => 'app.investment_guide',
        ];

        if (isset($map[$ref])) {
            return __($map[$ref]);
        }

        if (preg_match('/^du-an-(\d+)$/', $ref, $m)) {
            $project = \App\Models\Project::withoutGlobalScopes()->find((int) $m[1]);
            return $project ? $project->name : __('app.investment_projects');
        }

        if (\Illuminate\Support\Facades\Lang::has($ref)) {
            return __($ref);
        }

        return $ref;
    }
}
