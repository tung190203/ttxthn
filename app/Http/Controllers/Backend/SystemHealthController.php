<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\SystemHealthCheck;
use App\Models\SystemServiceLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SystemHealthController extends Controller
{
    public const SETTINGS_KEY = 'system_health_thresholds';

    public function __construct()
    {
        if (app()->runningInConsole()) {
            return;
        }

        $this->selectedMainMenu = 'bi_analytics';
        $this->selectedSubMenu('system_health');
        parent::__construct();

        $user = auth('web')->user();
        if (
            $user && !$user->isSuperAdmin()
            && !Gate::allows('bi_analytics/system_health')
            && !Gate::allows('dashboard')
            && !Gate::allows('reports')
        ) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function getThresholds(): array
    {
        $defaults = [
            'sla_target_percent' => 99.5,
            'disk_threshold_percent' => 80.0,
            'cpu_threshold_percent' => 85.0,
            'ram_threshold_percent' => 85.0,
            'api_latency_threshold_ms' => 1500,
            'errors_per_min_threshold' => 10,
            'notify_emails' => '',
        ];

        if (!Schema::hasTable('settings')) {
            return $defaults;
        }

        $row = DB::table('settings')->where('skey', self::SETTINGS_KEY)->first();
        if (!$row || empty($row->svalue)) {
            return $defaults;
        }

        $decoded = json_decode($row->svalue, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        // Trường hợp Spatie lưu dạng {"vi": "{...}"}
        if (isset($decoded['vi']) && is_string($decoded['vi'])) {
            $inner = json_decode($decoded['vi'], true);
            if (is_array($inner)) {
                $decoded = $inner;
            }
        }

        return array_merge($defaults, $decoded);
    }

    public function index(Request $request)
    {
        $hasTables = Schema::hasTable('system_health_checks') && Schema::hasTable('system_service_logs');
        $activeTab = (string) ($request->input('tab') ?: 'overview'); // overview | logs | sla
        $range = (string) ($request->input('range') ?: 'day'); // day | week | month | 90d
        $serverFilter = (string) ($request->input('server') ?? '');
        $serviceFilter = (string) ($request->input('service') ?? '');
        $severityFilter = (string) ($request->input('severity') ?? '');
        $slaMonth = (string) ($request->input('sla_month') ?: now()->format('Y-m'));

        $thresholds = $this->getThresholds();
        $latest = null;
        $servers = collect();
        $incidents = collect();
        $serviceLogs = collect();
        $chartLabels = [];
        $chartCpu = [];
        $chartRam = [];
        $chartDisk = [];
        $chartLatency = [];
        $uptimeStats = ['day' => 100.0, 'week' => 100.0, 'month' => 100.0];
        $slaReport = $this->buildMonthlySlaSummary($slaMonth, $thresholds['sla_target_percent']);

        if ($hasTables) {
            $latestCheckAt = SystemHealthCheck::max('checked_at');
            if (!$latestCheckAt || \Carbon\Carbon::parse($latestCheckAt)->lt(now()->subMinutes(5))) {
                $this->performHealthCheck(false);
            }

            $servers = SystemHealthCheck::select('server_name')
                ->distinct()
                ->orderBy('server_name')
                ->pluck('server_name');

            $latestQuery = SystemHealthCheck::orderByDesc('checked_at');
            if ($serverFilter !== '') {
                $latestQuery->where('server_name', $serverFilter);
            }
            $latest = $latestQuery->first();

            $rangeStart = match ($range) {
                'week' => now()->subDays(7),
                'month' => now()->subDays(30),
                '90d' => now()->subDays(90),
                default => now()->subHours(24),
            };

            $historyQuery = SystemHealthCheck::where('checked_at', '>=', $rangeStart)
                ->orderBy('checked_at');
            if ($serverFilter !== '') {
                $historyQuery->where('server_name', $serverFilter);
            }
            $history = $historyQuery->get();

            // Lấy tối đa ~40 điểm để biểu đồ mượt
            $step = max(1, (int) ceil($history->count() / 40));
            foreach ($history as $idx => $point) {
                if ($idx % $step !== 0 && $idx !== $history->count() - 1) {
                    continue;
                }
                $chartLabels[] = $range === 'day'
                    ? $point->checked_at->format('H:i')
                    : $point->checked_at->format('d/m H:i');
                $chartCpu[] = round($point->cpu_percent, 1);
                $chartRam[] = round($point->ram_percent, 1);
                $chartDisk[] = round($point->disk_percent, 1);
                $chartLatency[] = (int) $point->api_latency_ms;
            }

            $uptimeStats = [
                'day' => $this->computeUptimePercent(now()->subHours(24), now(), $serverFilter),
                'week' => $this->computeUptimePercent(now()->subDays(7), now(), $serverFilter),
                'month' => $this->computeUptimePercent(now()->subDays(30), now(), $serverFilter),
            ];

            $incidentQuery = SystemHealthCheck::whereIn('status', ['down', 'degraded'])
                ->where('checked_at', '>=', now()->subDays(90))
                ->orderByDesc('checked_at');
            if ($serverFilter !== '') {
                $incidentQuery->where('server_name', $serverFilter);
            }
            $incidents = $incidentQuery->limit(25)->get();

            $logQuery = SystemServiceLog::orderByDesc('logged_at');
            if ($serverFilter !== '') {
                $logQuery->where('server_name', $serverFilter);
            }
            if ($serviceFilter !== '') {
                $logQuery->where('service', $serviceFilter);
            }
            if ($severityFilter !== '') {
                $logQuery->where('severity', $severityFilter);
            }
            $serviceLogs = $logQuery->paginate(20)->withQueryString();
        }

        return view('backend.system_health.index', compact(
            'hasTables',
            'activeTab',
            'range',
            'serverFilter',
            'serviceFilter',
            'severityFilter',
            'slaMonth',
            'thresholds',
            'latest',
            'servers',
            'incidents',
            'serviceLogs',
            'chartLabels',
            'chartCpu',
            'chartRam',
            'chartDisk',
            'chartLatency',
            'uptimeStats',
            'slaReport'
        ));
    }

    public function checkNow(Request $request)
    {
        $check = $this->performHealthCheck(true);

        $statusText = match ($check->status) {
            'down' => 'GIÁN ĐOẠN (DOWN)',
            'degraded' => 'CẢNH BÁO (DEGRADED)',
            default => 'HOẠT ĐỘNG ỔN ĐỊNH (UP)',
        };

        return redirect()->route('backend_system_health_index', ['tab' => 'overview'])
            ->with('success', "Hoàn tất Health Check [{$check->server_name}]: {$statusText} — CPU {$check->cpu_percent}%, RAM {$check->ram_percent}%, Disk {$check->disk_percent}%, DB {$check->db_latency_ms}ms.");
    }

    public function saveThresholds(Request $request)
    {
        $validated = $request->validate([
            'sla_target_percent' => 'required|numeric|min:50|max:100',
            'disk_threshold_percent' => 'required|numeric|min:10|max:99',
            'cpu_threshold_percent' => 'required|numeric|min:10|max:100',
            'ram_threshold_percent' => 'required|numeric|min:10|max:100',
            'api_latency_threshold_ms' => 'required|integer|min:100|max:30000',
            'errors_per_min_threshold' => 'required|integer|min:1|max:1000',
            'notify_emails' => 'nullable|string|max:500',
        ]);

        $payload = json_encode($validated, JSON_UNESCAPED_UNICODE);

        if (Schema::hasTable('settings')) {
            $exists = DB::table('settings')->where('skey', self::SETTINGS_KEY)->exists();
            if ($exists) {
                DB::table('settings')->where('skey', self::SETTINGS_KEY)->update([
                    'svalue' => $payload,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('settings')->insert([
                    'skey' => self::SETTINGS_KEY,
                    'svalue' => $payload,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth('web')->id(),
                'action' => 'system_health_thresholds_update',
                'model_type' => Setting::class,
                'model_id' => 0,
                'ip_address' => $request->ip(),
                'description' => "Cập nhật ngưỡng cảnh báo hệ thống (SLA {$validated['sla_target_percent']}%, Disk {$validated['disk_threshold_percent']}%, CPU {$validated['cpu_threshold_percent']}%)",
            ]);
        }

        return redirect()->route('backend_system_health_index', ['tab' => 'sla'])
            ->with('success', 'Đã lưu cấu hình ngưỡng cảnh báo hệ thống & cam kết SLA.');
    }

    public function exportSlaPdf(Request $request)
    {
        $slaMonth = $request->input('sla_month', now()->format('Y-m'));
        $thresholds = $this->getThresholds();
        $slaReport = $this->buildMonthlySlaSummary($slaMonth, $thresholds['sla_target_percent']);

        $start = \Carbon\Carbon::createFromFormat('Y-m', $slaMonth)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $incidents = Schema::hasTable('system_health_checks')
            ? SystemHealthCheck::whereIn('status', ['down', 'degraded'])
                ->whereBetween('checked_at', [$start, $end])
                ->orderByDesc('checked_at')
                ->limit(50)
                ->get()
            : collect();

        $pdf = Pdf::loadView('backend.system_health.sla_pdf', [
            'slaMonth' => $slaMonth,
            'slaReport' => $slaReport,
            'thresholds' => $thresholds,
            'incidents' => $incidents,
            'generatedAt' => now()->format('d/m/Y H:i'),
            'generatedBy' => auth('web')->user()->name ?? 'Quản trị hệ thống',
        ])->setPaper('a4', 'portrait');

        return $pdf->download("bao-cao-tuan-thu-sla-{$slaMonth}.pdf");
    }

    public function exportLogsCsv(Request $request)
    {
        $filename = 'system-health-logs-' . now()->format('Ymd-His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $checks = Schema::hasTable('system_health_checks')
            ? SystemHealthCheck::where('checked_at', '>=', now()->subDays(90))
                ->orderByDesc('checked_at')
                ->limit(5000)
                ->get()
            : collect();

        $callback = function () use ($checks) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Thời điểm', 'Server', 'Trạng thái', 'CPU (%)', 'RAM (%)',
                'Disk (%)', 'Disk đã dùng (GB)', 'Tổng Disk (GB)',
                'Độ trễ API (ms)', 'Độ trễ DB (ms)', 'Request/phút', 'Hàng đợi', 'Lỗi/phút', 'Ghi chú sự cố'
            ]);
            foreach ($checks as $c) {
                fputcsv($out, [
                    $c->checked_at ? $c->checked_at->format('d/m/Y H:i:s') : '',
                    $c->server_name,
                    strtoupper($c->status),
                    $c->cpu_percent,
                    $c->ram_percent,
                    $c->disk_percent,
                    $c->disk_used_gb,
                    $c->disk_total_gb,
                    $c->api_latency_ms,
                    $c->db_latency_ms,
                    $c->requests_per_min,
                    $c->queue_pending,
                    $c->errors_per_min,
                    $c->incident_reason ?? '',
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Thực hiện kiểm tra sức khỏe toàn hệ thống, ghi log >= 90 ngày và gửi cảnh báo nếu vượt ngưỡng.
     */
    public function performHealthCheck(bool $sendAlerts = true): SystemHealthCheck
    {
        $thresholds = $this->getThresholds();
        $serverName = 'portal-web-01';

        // 1. CPU %
        $cpuPercent = $this->readCpuPercent();

        // 2. RAM %
        $ramPercent = $this->readRamPercent();

        // 3. Disk %
        $diskTotal = @disk_total_space(base_path()) ?: 0;
        $diskFree = @disk_free_space(base_path()) ?: 0;
        $diskUsed = max(0, $diskTotal - $diskFree);
        $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 2) : 0.0;
        $diskUsedGb = round($diskUsed / (1024 ** 3), 2);
        $diskTotalGb = round($diskTotal / (1024 ** 3), 2);

        // 4. Database ping + latency
        $dbStatus = 'up';
        $dbLatencyMs = 0;
        $dbError = null;
        $t0 = microtime(true);
        try {
            DB::select('SELECT 1');
            $dbLatencyMs = (int) round((microtime(true) - $t0) * 1000);
        } catch (\Throwable $e) {
            $dbStatus = 'down';
            $dbError = $e->getMessage();
            $dbLatencyMs = (int) round((microtime(true) - $t0) * 1000);
        }

        // 5. Cache + Application latency
        $tApi = microtime(true);
        $cacheOk = true;
        try {
            Cache::put('system_health_ping', now()->timestamp, 60);
            $cacheOk = Cache::get('system_health_ping') !== null;
        } catch (\Throwable $e) {
            $cacheOk = false;
        }
        $apiLatencyMs = max($dbLatencyMs, (int) round((microtime(true) - $tApi) * 1000) + $dbLatencyMs);

        // 6. Requests/min (từ visit_logs và bộ đếm request thực tế trong 5 phút gần nhất)
        $requestsPerMin = 0;
        if (Schema::hasTable('visit_logs')) {
            try {
                $cnt5m = DB::table('visit_logs')->where('created_at', '>=', now()->subMinutes(5))->count();
                if ($cnt5m > 0) {
                    $requestsPerMin = max(1, (int) round($cnt5m / 5));
                }
            } catch (\Throwable $e) {
                $requestsPerMin = 0;
            }
        }
        try {
            $rollingCount = 0;
            $currentMinCount = 0;
            for ($m = 0; $m < 5; $m++) {
                $bucket = 'portal_rpm_' . now()->subMinutes($m)->format('YmdHi');
                $val = (int) Cache::store('file')->get($bucket, 0);
                if ($m === 0) {
                    $currentMinCount = $val;
                }
                $rollingCount += $val;
            }
            if ($rollingCount > 0) {
                $avgPerMin = max(1, (int) round($rollingCount / 5));
                $requestsPerMin = max($requestsPerMin, $avgPerMin, $currentMinCount);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // 7. Queue pending
        $queuePending = 0;
        if (Schema::hasTable('jobs')) {
            try {
                $queuePending = (int) DB::table('jobs')->count();
            } catch (\Throwable $e) {
                $queuePending = 0;
            }
        }

        // 8. Errors/min (đọc nhanh 64KB cuối file laravel.log)
        $errorsPerMin = $this->countRecentLogErrors();

        // 9. Đánh giá trạng thái từng dịch vụ & tổng thể
        $reasons = [];
        $status = 'up';

        if ($dbStatus === 'down') {
            $status = 'down';
            $reasons[] = 'Cơ sở dữ liệu MySQL mất kết nối: ' . $dbError;
            $this->recordServiceLog($serverName, 'database', 'critical', 'Mất kết nối cơ sở dữ liệu MySQL', $dbError);
        }

        $diskStatus = 'up';
        if ($diskPercent >= $thresholds['disk_threshold_percent']) {
            $diskStatus = 'degraded';
            if ($status !== 'down') {
                $status = 'degraded';
            }
            $msg = "Dung lượng ổ đĩa đạt {$diskPercent}% (vượt ngưỡng {$thresholds['disk_threshold_percent']}%).";
            $reasons[] = $msg;
            $this->recordServiceLog($serverName, 'cdn_storage', $diskPercent >= 90 ? 'critical' : 'warning', $msg);
        }

        if ($cpuPercent >= $thresholds['cpu_threshold_percent']) {
            if ($status !== 'down') {
                $status = 'degraded';
            }
            $msg = "Tải CPU đạt {$cpuPercent}% (vượt ngưỡng {$thresholds['cpu_threshold_percent']}%).";
            $reasons[] = $msg;
            $this->recordServiceLog($serverName, 'web', 'warning', $msg);
        }

        if ($ramPercent >= $thresholds['ram_threshold_percent']) {
            if ($status !== 'down') {
                $status = 'degraded';
            }
            $msg = "Bộ nhớ RAM đạt {$ramPercent}% (vượt ngưỡng {$thresholds['ram_threshold_percent']}%).";
            $reasons[] = $msg;
            $this->recordServiceLog($serverName, 'web', 'warning', $msg);
        }

        if ($apiLatencyMs >= $thresholds['api_latency_threshold_ms']) {
            if ($status !== 'down') {
                $status = 'degraded';
            }
            $msg = "Độ trễ phản hồi API/DB đạt {$apiLatencyMs}ms (vượt ngưỡng {$thresholds['api_latency_threshold_ms']}ms).";
            $reasons[] = $msg;
            $this->recordServiceLog($serverName, 'web', 'warning', $msg);
        }

        if ($errorsPerMin >= $thresholds['errors_per_min_threshold']) {
            if ($status !== 'down') {
                $status = 'degraded';
            }
            $msg = "Tần suất lỗi ứng dụng đạt {$errorsPerMin} lỗi/phút (vượt ngưỡng {$thresholds['errors_per_min_threshold']}).";
            $reasons[] = $msg;
            $this->recordServiceLog($serverName, 'web', 'error', $msg);
        }

        $aiApiUrl = trim((string) (config('services.ai_chat.api_url') ?: config('services.ai_chat.base_url') ?: env('AI_CHAT_API_URL', '')));
        $aiApiKey = trim((string) (config('services.ai_chat.api_key') ?: env('AI_CHAT_API_KEY', '')));
        $aiServiceState = ['status' => 'info', 'detail' => 'Chưa cấu hình URL'];
        if ($aiApiUrl !== '') {
            $tAi = microtime(true);
            try {
                $http = \Illuminate\Support\Facades\Http::timeout(4);
                if ($aiApiKey !== '') {
                    $http = $http->withHeaders(['X-API-Key' => $aiApiKey]);
                }
                $base = rtrim($aiApiUrl, '/');
                $aiRes = $http->get($base . '/api/v1/health');
                if ($aiRes->status() === 404) {
                    $aiRes = $http->get($base . '/health');
                }
                $aiMs = (int) round((microtime(true) - $tAi) * 1000);
                $aiServiceState = $aiRes->successful()
                    ? ['status' => 'up', 'detail' => "Hoạt động ({$aiMs} ms)"]
                    : ['status' => 'degraded', 'detail' => "HTTP {$aiRes->status()} ({$aiMs} ms)"];
            } catch (\Throwable $e) {
                $aiServiceState = ['status' => 'down', 'detail' => 'Không kết nối được dịch vụ AI'];
            }
        }

        $services = [
            'web' => ['status' => $cacheOk ? 'up' : 'degraded', 'detail' => 'Web App'],
            'database' => ['status' => $dbStatus, 'detail' => "{$dbLatencyMs} ms"],
            'cdn_storage' => ['status' => $diskStatus, 'detail' => "Đã sử dụng {$diskPercent}%"],
            'ai_api' => $aiServiceState,
        ];

        $check = SystemHealthCheck::create([
            'server_name' => $serverName,
            'status' => $status,
            'cpu_percent' => $cpuPercent,
            'ram_percent' => $ramPercent,
            'disk_percent' => $diskPercent,
            'disk_used_gb' => $diskUsedGb,
            'disk_total_gb' => $diskTotalGb,
            'api_latency_ms' => $apiLatencyMs,
            'db_latency_ms' => $dbLatencyMs,
            'requests_per_min' => $requestsPerMin,
            'queue_pending' => $queuePending,
            'errors_per_min' => $errorsPerMin,
            'services_json' => $services,
            'incident_reason' => !empty($reasons) ? implode(' | ', $reasons) : null,
            'checked_at' => now(),
        ]);

        // Kiểm tra SLA tháng hiện tại
        $monthlyUptime = $this->computeUptimePercent(now()->startOfMonth(), now());
        if ($monthlyUptime < $thresholds['sla_target_percent']) {
            $slaMsg = "Uptime tháng " . now()->format('m/Y') . " giảm xuống {$monthlyUptime}%, thấp hơn cam kết SLA {$thresholds['sla_target_percent']}%.";
            $reasons[] = $slaMsg;
            $this->recordServiceLog($serverName, 'web', 'critical', $slaMsg);
        }

        // Gửi email cảnh báo (giới hạn 1 email mỗi 30 phút để tránh spam)
        if ($sendAlerts && !empty($reasons) && !empty($thresholds['notify_emails'])) {
            $throttleKey = 'system_health_alert_email_sent';
            if (!Cache::has($throttleKey)) {
                $emails = array_values(array_filter(array_map('trim', explode(',', $thresholds['notify_emails'])), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
                if (!empty($emails)) {
                    try {
                        Mail::raw(
                            "CẢNH BÁO SỨC KHỎE HỆ THỐNG & SLA — BẢN ĐỒ ĐẦU TƯ HÀ NỘI\n\n"
                            . "Server: {$serverName}\n"
                            . "Trạng thái: " . strtoupper($status) . "\n"
                            . "Thông số: CPU {$cpuPercent}% | RAM {$ramPercent}% | Disk {$diskPercent}% | DB {$dbLatencyMs}ms\n"
                            . "Uptime tháng hiện tại: {$monthlyUptime}% (Cam kết SLA: {$thresholds['sla_target_percent']}%)\n\n"
                            . "Chi tiết cảnh báo:\n- " . implode("\n- ", $reasons) . "\n\n"
                            . "Thời điểm: " . now()->format('d/m/Y H:i:s'),
                            function ($mail) use ($emails, $serverName, $status) {
                                $mail->to($emails)
                                    ->subject("[Cảnh báo hệ thống - " . strtoupper($status) . "] {$serverName}");
                            }
                        );
                        Cache::put($throttleKey, true, now()->addMinutes(30));
                    } catch (\Throwable $e) {
                        \Log::warning('System health alert email failed: ' . $e->getMessage());
                    }
                }
            }
        }

        // Dọn dữ liệu cũ hơn 95 ngày (đảm bảo lưu trữ tối thiểu 90 ngày theo HSKT)
        SystemHealthCheck::where('checked_at', '<', now()->subDays(95))->delete();
        SystemServiceLog::where('logged_at', '<', now()->subDays(95))->delete();

        return $check;
    }

    private function recordServiceLog(string $server, string $service, string $severity, string $message, ?string $context = null): void
    {
        if (!Schema::hasTable('system_service_logs')) {
            return;
        }
        SystemServiceLog::create([
            'server_name' => $server,
            'service' => $service,
            'severity' => $severity,
            'message' => $message,
            'context' => $context,
            'logged_at' => now(),
        ]);
    }

    private function readCpuPercent(): float
    {
        if (function_exists('sys_getloadavg')) {
            $load = @sys_getloadavg();
            if (is_array($load) && isset($load[0])) {
                $cores = 4;
                if (is_readable('/proc/cpuinfo')) {
                    $cpuinfo = @file_get_contents('/proc/cpuinfo');
                    if ($cpuinfo) {
                        $cnt = substr_count($cpuinfo, 'processor');
                        if ($cnt > 0) {
                            $cores = $cnt;
                        }
                    }
                }
                return round(min(100.0, max(0.0, ($load[0] / $cores) * 100)), 2);
            }
        }
        return 0.0;
    }

    private function readRamPercent(): float
    {
        // Linux production server
        if (is_readable('/proc/meminfo')) {
            $content = @file_get_contents('/proc/meminfo');
            if ($content) {
                preg_match('/MemTotal:\s+(\d+)\s+kB/', $content, $totalM);
                preg_match('/MemAvailable:\s+(\d+)\s+kB/', $content, $availM);
                if (!empty($totalM[1]) && isset($availM[1]) && (int) $totalM[1] > 0) {
                    $used = (int) $totalM[1] - (int) $availM[1];
                    return round(min(100.0, max(0.0, ($used / (int) $totalM[1]) * 100)), 2);
                }
            }
        }

        // Fallback PHP memory usage vs memory_limit (trên macOS/local)
        $limitStr = ini_get('memory_limit');
        $limitBytes = 256 * 1024 * 1024;
        if (is_string($limitStr) && preg_match('/^(\d+)([KMG]?)$/i', trim($limitStr), $m)) {
            $val = (int) $m[1];
            $unit = strtoupper($m[2]);
            $limitBytes = match ($unit) {
                'G' => $val * 1024 * 1024 * 1024,
                'M' => $val * 1024 * 1024,
                'K' => $val * 1024,
                default => max(1, $val),
            };
        }
        return round(min(100.0, (memory_get_usage(true) / max(1, $limitBytes)) * 100), 2);
    }

    private function countRecentLogErrors(): int
    {
        $logFile = storage_path('logs/laravel.log');
        if (!is_readable($logFile)) {
            return 0;
        }
        try {
            $size = filesize($logFile);
            $fp = fopen($logFile, 'rb');
            if (!$fp) {
                return 0;
            }
            $readBytes = min($size, 65536);
            if ($size > $readBytes) {
                fseek($fp, -$readBytes, SEEK_END);
            }
            $tail = fread($fp, $readBytes);
            fclose($fp);

            $cutoff = now()->subMinutes(5)->format('Y-m-d H:i:s');
            preg_match_all('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] [a-z]+\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $tail, $matches);
            $count = 0;
            foreach ($matches[1] ?? [] as $ts) {
                if ($ts >= $cutoff) {
                    $count++;
                }
            }
            return (int) round($count / 5);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function computeUptimePercent($from, $to, ?string $server = ''): float
    {
        if (!Schema::hasTable('system_health_checks')) {
            return 100.0;
        }
        $q = SystemHealthCheck::whereBetween('checked_at', [$from, $to]);
        if (!empty($server)) {
            $q->where('server_name', $server);
        }
        $total = (clone $q)->count();
        if ($total === 0) {
            return 100.0;
        }
        $down = (clone $q)->where('status', 'down')->count();
        return round((($total - $down) / $total) * 100, 2);
    }

    public function buildMonthlySlaSummary(string $slaMonth, float $slaTarget): array
    {
        try {
            $start = \Carbon\Carbon::createFromFormat('Y-m', $slaMonth)->startOfMonth();
        } catch (\Throwable $e) {
            $start = now()->startOfMonth();
        }
        $end = (clone $start)->endOfMonth();

        if (!Schema::hasTable('system_health_checks')) {
            return [
                'month_label' => $start->format('m/Y'),
                'total_checks' => 0,
                'up_checks' => 0,
                'degraded_checks' => 0,
                'down_checks' => 0,
                'uptime_percent' => 100.0,
                'sla_target' => $slaTarget,
                'is_compliant' => true,
                'est_downtime_minutes' => 0,
                'avg_cpu' => 0,
                'avg_ram' => 0,
                'avg_disk' => 0,
                'avg_latency_ms' => 0,
            ];
        }

        $stats = SystemHealthCheck::whereBetween('checked_at', [$start, $end])
            ->selectRaw('COUNT(*) as total_checks')
            ->selectRaw("SUM(CASE WHEN status = 'up' THEN 1 ELSE 0 END) as up_checks")
            ->selectRaw("SUM(CASE WHEN status = 'degraded' THEN 1 ELSE 0 END) as degraded_checks")
            ->selectRaw("SUM(CASE WHEN status = 'down' THEN 1 ELSE 0 END) as down_checks")
            ->selectRaw('AVG(cpu_percent) as avg_cpu')
            ->selectRaw('AVG(ram_percent) as avg_ram')
            ->selectRaw('AVG(disk_percent) as avg_disk')
            ->selectRaw('AVG(api_latency_ms) as avg_latency_ms')
            ->first();

        $total = (int) ($stats->total_checks ?? 0);
        $down = (int) ($stats->down_checks ?? 0);
        $uptime = $total > 0 ? round((($total - $down) / $total) * 100, 2) : 100.0;

        return [
            'month_label' => $start->format('m/Y'),
            'total_checks' => $total,
            'up_checks' => (int) ($stats->up_checks ?? 0),
            'degraded_checks' => (int) ($stats->degraded_checks ?? 0),
            'down_checks' => $down,
            'uptime_percent' => $uptime,
            'sla_target' => $slaTarget,
            'is_compliant' => $uptime >= $slaTarget,
            'est_downtime_minutes' => $down * 5,
            'avg_cpu' => round((float) ($stats->avg_cpu ?? 0), 1),
            'avg_ram' => round((float) ($stats->avg_ram ?? 0), 1),
            'avg_disk' => round((float) ($stats->avg_disk ?? 0), 1),
            'avg_latency_ms' => (int) round((float) ($stats->avg_latency_ms ?? 0)),
        ];
    }
}
