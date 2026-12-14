<?php

use App\Models\Project;

function getDataVrtour($_url)
{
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

if (!function_exists('primary_url')) {
    function primary_url(string $path = ''): string
    {
        $base = rtrim((string) config('app.primary_url', 'https://dautuhanoi.hanoi.gov.vn'), '/');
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
