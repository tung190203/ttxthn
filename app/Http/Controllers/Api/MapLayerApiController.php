<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MapLayer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;

class MapLayerApiController extends Controller
{
    /**
     * Danh sách layer công khai đang hoạt động (có cache, đảm bảo phản ánh < 60s)
     */
    public function index()
    {
        $json = Cache::remember('public_map_layers_json', 300, function () {
            $layers = MapLayer::active()
                ->ordered()
                ->select([
                    'id',
                    'name',
                    'type',
                    'url_endpoint',
                    'file_path',
                    'description',
                    'display_order',
                    'layer_options'
                ])
                ->get();

            return json_encode([
                'status' => 'success',
                'data' => $layers,
            ], JSON_UNESCAPED_UNICODE);
        });

        try {
            $staticPath = public_path('cache-gis/layers.json');
            if (!File::exists($staticPath) && is_string($json) && $json !== '') {
                File::ensureDirectoryExists(dirname($staticPath));
                $tmp = $staticPath . '.tmp_' . uniqid('', true);
                if (@file_put_contents($tmp, $json) !== false) {
                    @rename($tmp, $staticPath);
                }
            }
        } catch (\Throwable $e) {
            // ignore static mirror write error
        }

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'public, max-age=60',
        ]);
    }

    private function simplifyCoords(array $pts, float $tolerance): array
    {
        $n = count($pts);
        if ($n <= 4 || $tolerance <= 0) {
            return $pts;
        }
        $stack = [[0, $n - 1]];
        $keep = array_fill(0, $n, false);
        $keep[0] = true;
        $keep[$n - 1] = true;
        $tolSq = $tolerance * $tolerance;

        while (!empty($stack)) {
            [$s, $e] = array_pop($stack);
            $maxD = 0.0;
            $idx = $s;
            $x1 = $pts[$s][0];
            $y1 = $pts[$s][1];
            $x2 = $pts[$e][0];
            $y2 = $pts[$e][1];
            $dx = $x2 - $x1;
            $dy = $y2 - $y1;
            $lenSq = $dx * $dx + $dy * $dy;

            for ($i = $s + 1; $i < $e; $i++) {
                $px = $pts[$i][0];
                $py = $pts[$i][1];
                if ($lenSq == 0.0) {
                    $d = ($px - $x1) ** 2 + ($py - $y1) ** 2;
                } else {
                    $t = max(0.0, min(1.0, (($px - $x1) * $dx + ($py - $y1) * $dy) / $lenSq));
                    $d = ($px - ($x1 + $t * $dx)) ** 2 + ($py - ($y1 + $t * $dy)) ** 2;
                }
                if ($d > $maxD) {
                    $maxD = $d;
                    $idx = $i;
                }
            }

            if ($maxD > $tolSq) {
                $keep[$idx] = true;
                $stack[] = [$s, $idx];
                $stack[] = [$idx, $e];
            }
        }

        $out = [];
        for ($i = 0; $i < $n; $i++) {
            if ($keep[$i]) {
                $out[] = $pts[$i];
            }
        }
        return $out;
    }

    private function syncStaticGisMirror(string $cacheFile, string $publicName): void
    {
        try {
            $dir = public_path('cache-gis');
            File::ensureDirectoryExists($dir);
            $pubJson = $dir . '/' . $publicName . '.json';
            $pubGz = $pubJson . '.gz';
            $cacheMtime = File::lastModified($cacheFile);

            if (!File::exists($pubJson) || File::lastModified($pubJson) < $cacheMtime) {
                $tmp = $pubJson . '.tmp_' . uniqid('', true);
                if (@copy($cacheFile, $tmp)) {
                    @rename($tmp, $pubJson);
                }
            }

            $srcGz = $cacheFile . '.gz';
            if (File::exists($srcGz) && (!File::exists($pubGz) || File::lastModified($pubGz) < File::lastModified($srcGz))) {
                $tmpGz = $pubGz . '.tmp_' . uniqid('', true);
                if (@copy($srcGz, $tmpGz)) {
                    @rename($tmpGz, $pubGz);
                }
            }
        } catch (\Throwable $e) {
            // ignore static mirror error
        }
    }

    private function serveCachedGeoJson(Request $request, string $cacheFile)
    {
        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
            'Vary' => 'Accept-Encoding',
        ];

        $acceptEncoding = strtolower((string) $request->header('Accept-Encoding', ''));
        $gzFile = $cacheFile . '.gz';
        if (str_contains($acceptEncoding, 'gzip') && function_exists('gzencode')) {
            if (!File::exists($gzFile) || File::lastModified($gzFile) < File::lastModified($cacheFile)) {
                $raw = @file_get_contents($cacheFile);
                if (is_string($raw) && $raw !== '') {
                    $gz = gzencode($raw, 9);
                    if ($gz !== false) {
                        $tmpGz = $gzFile . '.tmp_' . uniqid('', true);
                        if (@file_put_contents($tmpGz, $gz) !== false) {
                            @rename($tmpGz, $gzFile);
                        }
                    }
                }
            }

            if (File::exists($gzFile) && File::size($gzFile) > 0) {
                $headers['Content-Encoding'] = 'gzip';
                return response()->file($gzFile, $headers);
            }
        }

        return response()->file($cacheFile, $headers);
    }

    /**
     * Endpoint cung cấp dữ liệu GeoJSON cho Ranh giới hành chính Thủ đô Hà Nội
     */
    public function getBoundaryGeoJson(?Request $request = null)
    {
        $request = $request ?? request();
        $sourcePath = public_path('js/boundaries.js');
        $cacheFile = storage_path('framework/cache/layer_geojson_boundary_v3.json');

        if (File::exists($cacheFile) && File::exists($sourcePath)) {
            $cacheMtime = File::lastModified($cacheFile);
            if ($cacheMtime >= File::lastModified($sourcePath) && (time() - $cacheMtime) < 86400) {
                $resp = $this->serveCachedGeoJson($request, $cacheFile);
                $this->syncStaticGisMirror($cacheFile, 'boundary');
                return $resp;
            }
        }

        $geoJson = ['type' => 'FeatureCollection', 'features' => []];
        if (File::exists($sourcePath)) {
            $content = File::get($sourcePath);
            if (preg_match('/let boundaries\s*=\s*(\{[\s\S]*\});?/', $content, $matches)) {
                $jsonStr = preg_replace('/,\s*([\]\}])/', '$1', $matches[1]);
                $boundaries = json_decode($jsonStr, true);

                if (is_array($boundaries)) {
                    $features = [];
                    foreach ($boundaries as $name => $coords) {
                        $polyCoords = [];
                        foreach ($coords as $pt) {
                            if (is_array($pt) && count($pt) >= 2) {
                                $polyCoords[] = [round((float)$pt[1], 5), round((float)$pt[0], 5)];
                            }
                        }
                        $polyCoords = $this->simplifyCoords($polyCoords, 0.000005);
                        if (!empty($polyCoords) && $polyCoords[0] !== end($polyCoords)) {
                            $polyCoords[] = $polyCoords[0];
                        }

                        $features[] = [
                            'type' => 'Feature',
                            'properties' => [
                                'name' => $name,
                                'type' => 'boundary',
                            ],
                            'geometry' => [
                                'type' => 'Polygon',
                                'coordinates' => [$polyCoords]
                            ]
                        ];
                    }

                    $geoJson = [
                        'type' => 'FeatureCollection',
                        'features' => $features
                    ];
                }
            }
        }

        $encoded = json_encode($geoJson, JSON_UNESCAPED_UNICODE);
        if ($encoded !== false) {
            File::ensureDirectoryExists(dirname($cacheFile));
            $tmp = $cacheFile . '.tmp_' . uniqid('', true);
            if (@file_put_contents($tmp, $encoded) !== false) {
                @rename($tmp, $cacheFile);
                $resp = $this->serveCachedGeoJson($request, $cacheFile);
                $this->syncStaticGisMirror($cacheFile, 'boundary');
                return $resp;
            }
            return response($encoded, 200, ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
        }

        return response()->json($geoJson);
    }

    /**
     * Endpoint cung cấp dữ liệu GeoJSON cho Tuyến đường sắt đô thị Hà Nội
     */
    public function getRailwayGeoJson(?Request $request = null)
    {
        $request = $request ?? request();
        $sourcePath = public_path('js/railways/railways.js');
        $cacheFile = storage_path('framework/cache/layer_geojson_railway_v2.json');

        if (File::exists($cacheFile) && File::exists($sourcePath)) {
            $cacheMtime = File::lastModified($cacheFile);
            if ($cacheMtime >= File::lastModified($sourcePath) && (time() - $cacheMtime) < 86400) {
                $resp = $this->serveCachedGeoJson($request, $cacheFile);
                $this->syncStaticGisMirror($cacheFile, 'railway');
                return $resp;
            }
        }

        $geoJson = ['type' => 'FeatureCollection', 'features' => []];
        if (File::exists($sourcePath)) {
            $content = File::get($sourcePath);
            if (preg_match('/const railways\s*=\s*(\{[\s\S]*\});?/', $content, $matches)) {
                $jsonStr = preg_replace('/,\s*([\]\}])/', '$1', $matches[1]);
                $railways = json_decode($jsonStr, true);

                if (is_array($railways)) {
                    $features = [];
                    foreach ($railways as $name => $lineData) {
                        $rawCoords = $lineData['coords'] ?? [];
                        $lines = [];

                        if (isset($rawCoords[0]) && is_array($rawCoords[0])) {
                            if (isset($rawCoords[0][0]) && is_array($rawCoords[0][0])) {
                                foreach ($rawCoords as $subLine) {
                                    $subPts = [];
                                    foreach ($subLine as $pt) {
                                        if (is_array($pt) && count($pt) >= 2) {
                                            $subPts[] = [round((float)$pt[1], 6), round((float)$pt[0], 6)];
                                        }
                                    }
                                    if (!empty($subPts)) {
                                        $lines[] = $subPts;
                                    }
                                }
                                $geometry = [
                                    'type' => 'MultiLineString',
                                    'coordinates' => $lines
                                ];
                            } else {
                                $linePts = [];
                                foreach ($rawCoords as $pt) {
                                    if (is_array($pt) && count($pt) >= 2) {
                                        $linePts[] = [round((float)$pt[1], 6), round((float)$pt[0], 6)];
                                    }
                                }
                                $geometry = [
                                    'type' => 'LineString',
                                    'coordinates' => $linePts
                                ];
                            }
                        } else {
                            continue;
                        }

                        $features[] = [
                            'type' => 'Feature',
                            'properties' => [
                                'name' => $name,
                                'color' => $lineData['color'] ?? '#0000FF',
                                'type' => 'railway',
                            ],
                            'geometry' => $geometry
                        ];
                    }

                    $geoJson = [
                        'type' => 'FeatureCollection',
                        'features' => $features
                    ];
                }
            }
        }

        $encoded = json_encode($geoJson, JSON_UNESCAPED_UNICODE);
        if ($encoded !== false) {
            File::ensureDirectoryExists(dirname($cacheFile));
            $tmp = $cacheFile . '.tmp_' . uniqid('', true);
            if (@file_put_contents($tmp, $encoded) !== false) {
                @rename($tmp, $cacheFile);
                $resp = $this->serveCachedGeoJson($request, $cacheFile);
                $this->syncStaticGisMirror($cacheFile, 'railway');
                return $resp;
            }
            return response($encoded, 200, ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
        }

        return response()->json($geoJson);
    }

    /**
     * API kiểm tra kết nối nguồn dữ liệu (Test Connection)
     * Đáp ứng yêu cầu spec:
     * - Trước khi lưu, hệ thống tự gọi thử tới URL endpoint để kiểm tra kết nối.
     * - Kết quả trả về: Thành công (số feature hoặc số tile mẫu lấy được) hoặc Lỗi (mã lỗi và không cho lưu).
     */
    public function testConnection(Request $request)
    {
        if (!auth('web')->check()) {
            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => 'Yêu cầu đăng nhập tài khoản quản trị.'
            ], 401);
        }

        if (!Gate::allows('backend_access')) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN',
                'message' => 'Bạn không có quyền thực hiện thao tác này.'
            ], 403);
        }

        $url = trim((string) $request->input('url_endpoint', ''));
        $type = (string) $request->input('type', 'GeoJSON');

        $result = \App\Services\MapLayerService::testConnection($url, $type);
        $status = $result['success'] ? 200 : (in_array($result['code'], ['EMPTY_URL', 'INVALID_URL', 'BLOCKED_URL'], true) ? 422 : 400);

        return response()->json($result, $status);
    }
}
