<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Guest;
use App\Models\Hotspot;
use App\Models\Interest;
use App\Models\KpiAlertLog;
use App\Models\KpiDefinition;
use App\Models\LegalDocument;
use App\Models\MapLayer;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KpiAlertController extends Controller
{
    public function __construct()
    {
        if (app()->runningInConsole()) {
            return;
        }

        $this->selectedMainMenu = 'bi_analytics';
        $this->selectedSubMenu('kpi_alerts');
        parent::__construct();

        $user = auth('web')->user();
        if (
            $user && !$user->isSuperAdmin()
            && !Gate::allows('bi_analytics/kpi_alerts')
            && !Gate::allows('dashboard')
            && !Gate::allows('reports')
        ) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $hasTables = Schema::hasTable('kpi_definitions') && Schema::hasTable('kpi_alert_logs');
        $activeTab = $request->input('tab', 'config'); // config | history
        $periodFilter = $request->input('period', '');
        $severityFilter = $request->input('severity', '');
        $kpiFilter = $request->input('kpi_id', '');

        $kpis = collect();
        $periods = collect();
        $logs = collect();
        $allKpisForSelect = collect();
        $summary = ['total' => 0, 'ok' => 0, 'warning' => 0, 'critical' => 0];
        $chartLabels = [];
        $chartWarning = [];
        $chartCritical = [];

        if ($hasTables) {
            $periods = KpiDefinition::select('period_label')
                ->distinct()
                ->orderByDesc('period_label')
                ->pluck('period_label');

            $kpiQuery = KpiDefinition::with('creator:id,name')->orderByDesc('id');
            if ($periodFilter !== '') {
                $kpiQuery->where('period_label', $periodFilter);
            }
            $kpis = $kpiQuery->get();

            $activeKpis = $kpis->where('is_active', true);
            $summary = [
                'total' => $activeKpis->count(),
                'ok' => $activeKpis->where('last_status', 'ok')->count(),
                'warning' => $activeKpis->where('last_status', 'warning')->count(),
                'critical' => $activeKpis->where('last_status', 'critical')->count(),
            ];

            $allKpisForSelect = KpiDefinition::orderBy('name')->get(['id', 'code', 'name', 'period_label']);

            $logQuery = KpiAlertLog::with('kpi:id,code,name,unit,direction')->orderByDesc('checked_at');
            if (in_array($severityFilter, ['warning', 'critical'], true)) {
                $logQuery->where('severity', $severityFilter);
            }
            if ($kpiFilter !== '') {
                $logQuery->where('kpi_definition_id', (int) $kpiFilter);
            }
            $logs = $logQuery->paginate(15)->withQueryString();

            // Biểu đồ xu hướng vi phạm 14 ngày gần nhất
            $startDate = now()->subDays(13)->startOfDay();
            $dailyCounts = KpiAlertLog::select(
                    DB::raw('DATE(checked_at) as alert_date'),
                    'severity',
                    DB::raw('COUNT(*) as total')
                )
                ->where('checked_at', '>=', $startDate)
                ->groupBy('alert_date', 'severity')
                ->get();

            for ($i = 13; $i >= 0; $i--) {
                $d = now()->subDays($i);
                $dateKey = $d->format('Y-m-d');
                $chartLabels[] = $d->format('d/m');
                $chartWarning[] = (int) ($dailyCounts->first(fn ($r) => $r->alert_date === $dateKey && $r->severity === 'warning')->total ?? 0);
                $chartCritical[] = (int) ($dailyCounts->first(fn ($r) => $r->alert_date === $dateKey && $r->severity === 'critical')->total ?? 0);
            }
        }

        // Tính sẵn giá trị trực tiếp của từng nguồn dữ liệu để hiển thị tham khảo khi tạo KPI
        $liveMetrics = [];
        foreach (array_keys(KpiDefinition::METRIC_SOURCES) as $src) {
            $liveMetrics[$src] = $this->measureMetric($src);
        }

        return view('backend.kpi_alert.index', compact(
            'hasTables',
            'activeTab',
            'periodFilter',
            'severityFilter',
            'kpiFilter',
            'kpis',
            'periods',
            'logs',
            'allKpisForSelect',
            'summary',
            'chartLabels',
            'chartWarning',
            'chartCritical',
            'liveMetrics'
        ));
    }

    public function save(Request $request, ?KpiDefinition $kpi = null)
    {
        $isEdit = $kpi && $kpi->exists;

        $validated = $request->validate([
            'code' => 'required|string|max:60',
            'name' => 'required|string|max:255',
            'period_label' => 'required|string|max:50',
            'metric_source' => 'required|in:' . implode(',', array_keys(KpiDefinition::METRIC_SOURCES)),
            'formula_desc' => 'nullable|string|max:500',
            'unit' => 'required|string|max:40',
            'direction' => 'required|in:below,above',
            'target_value' => 'nullable|numeric',
            'warning_threshold' => 'required|numeric',
            'critical_threshold' => 'required|numeric',
            'notify_emails' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ], [
            'code.required' => 'Vui lòng nhập mã KPI.',
            'name.required' => 'Vui lòng nhập tên chỉ số KPI.',
            'period_label.required' => 'Vui lòng nhập kỳ áp dụng (VD: Quý 4/2026 hoặc Năm 2026).',
            'warning_threshold.required' => 'Vui lòng nhập ngưỡng cảnh báo mức Vàng.',
            'critical_threshold.required' => 'Vui lòng nhập ngưỡng cảnh báo mức Đỏ.',
        ]);

        // Kiểm tra logic ngưỡng Vàng / Đỏ phù hợp hướng cảnh báo
        $warn = (float) $validated['warning_threshold'];
        $crit = (float) $validated['critical_threshold'];
        if ($validated['direction'] === 'below' && $crit > $warn) {
            return back()->withInput()->withErrors([
                'critical_threshold' => 'Với hướng cảnh báo THẤP HƠN ngưỡng, ngưỡng Đỏ phải nhỏ hơn hoặc bằng ngưỡng Vàng.',
            ]);
        }
        if ($validated['direction'] === 'above' && $crit < $warn) {
            return back()->withInput()->withErrors([
                'critical_threshold' => 'Với hướng cảnh báo CAO HƠN ngưỡng, ngưỡng Đỏ phải lớn hơn hoặc bằng ngưỡng Vàng.',
            ]);
        }

        // Kiểm tra trùng mã trong cùng kỳ
        $dupQuery = KpiDefinition::where('code', $validated['code'])
            ->where('period_label', $validated['period_label']);
        if ($isEdit) {
            $dupQuery->where('id', '!=', $kpi->id);
        }
        if ($dupQuery->exists()) {
            return back()->withInput()->withErrors([
                'code' => 'Mã KPI này đã tồn tại trong kỳ ' . $validated['period_label'] . '.',
            ]);
        }

        if (!$isEdit) {
            $kpi = new KpiDefinition();
            $kpi->created_by = auth('web')->id();
        }

        $kpi->fill([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'period_label' => trim($validated['period_label']),
            'metric_source' => $validated['metric_source'],
            'formula_desc' => $validated['formula_desc'] ?? null,
            'unit' => trim($validated['unit']),
            'direction' => $validated['direction'],
            'target_value' => $validated['target_value'] !== null && $validated['target_value'] !== '' ? (float) $validated['target_value'] : null,
            'warning_threshold' => $warn,
            'critical_threshold' => $crit,
            'notify_emails' => $validated['notify_emails'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);
        $kpi->save();

        // Đánh giá ngay giá trị hiện tại khi lưu (không gửi email ngay, ghi log nếu vi phạm)
        if ($kpi->is_active) {
            $this->evaluateSingleKpi($kpi, false, true);
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth('web')->id(),
                'action' => $isEdit ? 'kpi_update' : 'kpi_create',
                'model_type' => KpiDefinition::class,
                'model_id' => $kpi->id,
                'ip_address' => $request->ip(),
                'description' => ($isEdit ? 'Cập nhật' : 'Tạo mới') . " KPI [{$kpi->code}] {$kpi->name} ({$kpi->period_label})",
            ]);
        }

        return redirect()->route('backend_kpi_alerts_index', ['period' => $kpi->period_label])
            ->with('success', ($isEdit ? 'Đã cập nhật' : 'Đã thêm mới') . " KPI \"{$kpi->name}\" và tự động đo lường giá trị hiện tại.");
    }

    public function checkNow(Request $request)
    {
        $result = $this->evaluateAllActiveKpis(true);

        return redirect()->route('backend_kpi_alerts_index', ['tab' => 'config'])
            ->with('success', "Đã kiểm tra {$result['checked']} KPI đang hoạt động: {$result['ok']} đạt chuẩn, {$result['warning']} mức Vàng, {$result['critical']} mức Đỏ.");
    }

    public function clonePeriod(Request $request)
    {
        $validated = $request->validate([
            'source_period' => 'required|string|max:50',
            'target_period' => 'required|string|max:50|different:source_period',
        ], [
            'source_period.required' => 'Vui lòng chọn kỳ nguồn.',
            'target_period.required' => 'Vui lòng nhập tên kỳ mới.',
            'target_period.different' => 'Kỳ mới phải khác kỳ nguồn.',
        ]);

        $sourceKpis = KpiDefinition::where('period_label', $validated['source_period'])->get();
        if ($sourceKpis->isEmpty()) {
            return back()->withErrors(['source_period' => 'Không tìm thấy cấu hình KPI nào ở kỳ nguồn đã chọn.']);
        }

        $cloned = 0;
        $skipped = 0;
        $targetPeriod = trim($validated['target_period']);

        foreach ($sourceKpis as $src) {
            $exists = KpiDefinition::where('code', $src->code)
                ->where('period_label', $targetPeriod)
                ->exists();
            if ($exists) {
                $skipped++;
                continue;
            }

            $copy = $src->replicate(['last_value', 'last_status', 'last_checked_at']);
            $copy->period_label = $targetPeriod;
            $copy->last_status = 'ok';
            $copy->created_by = auth('web')->id();
            $copy->save();

            if ($copy->is_active) {
                $this->evaluateSingleKpi($copy, false, false);
            }
            $cloned++;
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth('web')->id(),
                'action' => 'kpi_clone_period',
                'model_type' => KpiDefinition::class,
                'model_id' => 0,
                'ip_address' => $request->ip(),
                'description' => "Nhân bản {$cloned} KPI từ kỳ {$validated['source_period']} sang kỳ {$targetPeriod}",
            ]);
        }

        $msg = "Đã nhân bản {$cloned} KPI từ kỳ \"{$validated['source_period']}\" sang kỳ \"{$targetPeriod}\".";
        if ($skipped > 0) {
            $msg .= " (Bỏ qua {$skipped} mã KPI đã tồn tại ở kỳ mới.)";
        }

        return redirect()->route('backend_kpi_alerts_index', ['period' => $targetPeriod])
            ->with('success', $msg);
    }

    public function delete(Request $request, KpiDefinition $kpi)
    {
        $label = "[{$kpi->code}] {$kpi->name} ({$kpi->period_label})";
        $kpiId = $kpi->id;
        $kpi->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth('web')->id(),
                'action' => 'kpi_delete',
                'model_type' => KpiDefinition::class,
                'model_id' => $kpiId,
                'ip_address' => $request->ip(),
                'description' => "Xóa cấu hình KPI {$label}",
            ]);
        }

        return back()->with('success', "Đã xóa cấu hình KPI {$label}.");
    }

    /**
     * Tính toán giá trị trực tiếp từ CSDL cho từng nguồn dữ liệu KPI.
     */
    public function measureMetric(string $source): float
    {
        $baseProject = function () {
            return Project::whereNull('parent_id')
                ->where('is_draft', false)
                ->where('status', 'approved')
                ->where(function ($q) {
                    $q->whereNull('is_hidden')->orWhere('is_hidden', 0);
                });
        };

        switch ($source) {
            case 'projects_total':
                return (float) $baseProject()->count();

            case 'projects_calling':
                return (float) $baseProject()->whereIn('is_invest', [0, 3])->count();

            case 'projects_invested':
                return (float) $baseProject()->where('is_invest', 1)->count();

            case 'capital_total_billion':
                $sum = (float) $baseProject()->sum(DB::raw('CAST(NULLIF(price, "") AS DECIMAL(18,2))'));
                return round($sum, 2);

            case 'investors_new_30d':
                return (float) Guest::where('created_at', '>=', now()->subDays(30))->count();

            case 'bookmarks_30d':
                if (!Schema::hasTable('interests')) {
                    return 0.0;
                }
                return (float) Interest::where('created_at', '>=', now()->subDays(30))->count();

            case 'lot_vacancy_rate':
                if (!Schema::hasTable('hotspot')) {
                    return 0.0;
                }
                $totalLots = Hotspot::where('type', 2)->where('is_draft', 0)->count();
                if ($totalLots === 0) {
                    return 0.0;
                }
                $vacantLots = Hotspot::where('type', 2)
                    ->where('is_draft', 0)
                    ->where(function ($q) {
                        $q->whereNull('investment_product_statuses_id')
                          ->orWhere('investment_product_statuses_id', 1);
                    })
                    ->count();
                return round(($vacantLots / $totalLots) * 100, 1);

            case 'legal_expiring_30d':
                if (!Schema::hasTable('legal_documents')) {
                    return 0.0;
                }
                return (float) LegalDocument::where('status', 'effective')
                    ->whereNotNull('expired_date')
                    ->whereBetween('expired_date', [now()->startOfDay(), now()->addDays(30)->endOfDay()])
                    ->count();

            case 'map_layers_error':
                if (!Schema::hasTable('map_layers')) {
                    return 0.0;
                }
                return (float) MapLayer::where('is_active', true)
                    ->where('last_status', 'error')
                    ->count();

            default:
                return 0.0;
        }
    }

    /**
     * Đánh giá toàn bộ KPI đang kích hoạt (dùng cho Cron 7h sáng & nút Kiểm tra ngay).
     */
    public function evaluateAllActiveKpis(bool $sendEmail = false): array
    {
        $kpis = KpiDefinition::where('is_active', true)->get();
        $summary = ['checked' => 0, 'ok' => 0, 'warning' => 0, 'critical' => 0];

        foreach ($kpis as $kpi) {
            $status = $this->evaluateSingleKpi($kpi, $sendEmail, true);
            $summary['checked']++;
            $summary[$status] = ($summary[$status] ?? 0) + 1;
        }

        return $summary;
    }

    public function evaluateSingleKpi(KpiDefinition $kpi, bool $sendEmail = false, bool $logViolation = true): string
    {
        $value = $this->measureMetric($kpi->metric_source);
        $status = 'ok';
        $hitThreshold = null;

        if ($kpi->direction === 'below') {
            if ($value <= $kpi->critical_threshold) {
                $status = 'critical';
                $hitThreshold = $kpi->critical_threshold;
            } elseif ($value <= $kpi->warning_threshold) {
                $status = 'warning';
                $hitThreshold = $kpi->warning_threshold;
            }
        } else {
            if ($value >= $kpi->critical_threshold) {
                $status = 'critical';
                $hitThreshold = $kpi->critical_threshold;
            } elseif ($value >= $kpi->warning_threshold) {
                $status = 'warning';
                $hitThreshold = $kpi->warning_threshold;
            }
        }

        $kpi->last_value = $value;
        $kpi->last_status = $status;
        $kpi->last_checked_at = now();
        $kpi->save();

        if ($logViolation && in_array($status, ['warning', 'critical'], true)) {
            $levelLabel = $status === 'critical' ? 'Mức ĐỎ (Nghiêm trọng)' : 'Mức VÀNG (Cảnh báo)';
            $cmpLabel = $kpi->direction === 'below' ? 'thấp hơn/bằng' : 'cao hơn/bằng';
            $message = "Chỉ số [{$kpi->code}] {$kpi->name} ({$kpi->period_label}) đạt {$value} {$kpi->unit}, {$cmpLabel} ngưỡng {$levelLabel} ({$hitThreshold} {$kpi->unit}).";

            $notifiedList = null;
            if ($sendEmail && !empty($kpi->notify_emails)) {
                $emails = array_values(array_filter(array_map('trim', explode(',', $kpi->notify_emails)), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
                if (!empty($emails)) {
                    try {
                        Mail::raw(
                            "CẢNH BÁO NGƯỠNG KPI — BẢN ĐỒ ĐẦU TƯ HÀ NỘI\n\n"
                            . "{$message}\n"
                            . "Nguồn dữ liệu: {$kpi->metric_label}\n"
                            . "Thời điểm kiểm tra: " . now()->format('d/m/Y H:i') . "\n\n"
                            . "Vui lòng đăng nhập CMS mục Báo cáo & BI → Cấu hình KPI & Cảnh báo để xem chi tiết.",
                            function ($mail) use ($emails, $kpi, $levelLabel) {
                                $mail->to($emails)
                                    ->subject("[Cảnh báo KPI - {$levelLabel}] {$kpi->name} ({$kpi->period_label})");
                            }
                        );
                        $notifiedList = implode(', ', $emails);
                    } catch (\Throwable $e) {
                        \Log::warning('KPI alert email failed: ' . $e->getMessage());
                    }
                }
            }

            KpiAlertLog::create([
                'kpi_definition_id' => $kpi->id,
                'period_label' => $kpi->period_label,
                'measured_value' => $value,
                'threshold_value' => $hitThreshold,
                'severity' => $status,
                'message' => $message,
                'notified_emails' => $notifiedList,
                'checked_at' => now(),
            ]);
        }

        return $status;
    }
}
