<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Guest;
use App\Models\Interest;
use App\Models\PeriodicReport;
use App\Models\PeriodicReportSchedule;
use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PeriodicReportController extends Controller
{
    public function __construct()
    {
        if (app()->runningInConsole()) {
            return;
        }

        $this->selectedMainMenu = 'bi_analytics';
        $this->selectedSubMenu('periodic_reports');
        parent::__construct();

        $user = auth('web')->user();
        if ($user && !$user->isSuperAdmin() && !Gate::allows('bi_analytics/periodic_reports')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $hasTables = Schema::hasTable('periodic_reports') && Schema::hasTable('periodic_report_schedules');
        $activeTab = $request->input('tab', 'library'); // create | library | schedules
        $statusFilter = $request->input('status', 'all');
        $user = auth('web')->user();

        $reports = collect();
        $schedules = collect();

        if ($hasTables) {
            $q = PeriodicReport::with(['creator:id,name', 'signer:id,name'])->orderByDesc('created_at');

            // Phân quyền xem/tải theo vai trò
            if ($user && !$user->isSuperAdmin()) {
                if ($user->is_approve) {
                    $q->whereIn('visibility', ['all_cms', 'managers_only']);
                } else {
                    $q->where('visibility', 'all_cms');
                }
            }

            if (in_array($statusFilter, ['pending_sign', 'signed'], true)) {
                $q->where('status', $statusFilter);
            }

            $reports = $q->paginate(12)->withQueryString();
            $schedules = PeriodicReportSchedule::with('creator:id,name')->orderByDesc('created_at')->get();
        }

        return view('backend.periodic_report.index', compact(
            'reports',
            'schedules',
            'activeTab',
            'statusFilter',
            'hasTables'
        ));
    }

    public function resolvePeriodDates(string $periodType, ?string $customFrom = null, ?string $customTo = null): array
    {
        if ($periodType === 'custom' && $customFrom && $customTo) {
            $from = \Carbon\Carbon::parse($customFrom)->startOfDay();
            $to = \Carbon\Carbon::parse($customTo)->endOfDay();
            return [$from, $to, $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y')];
        }
        if ($periodType === 'quarter') {
            $from = now()->startOfQuarter();
            $to = now()->endOfQuarter();
            $q = (int) ceil(now()->month / 3);
            return [$from, $to, "Quý {$q}/" . now()->year];
        }
        if ($periodType === 'year') {
            $from = now()->startOfYear();
            $to = now()->endOfYear();
            return [$from, $to, 'Năm ' . now()->year];
        }
        if ($periodType === 'all') {
            return [null, null, 'Toàn thời gian'];
        }
        $from = now()->startOfMonth();
        $to = now()->endOfMonth();
        return [$from, $to, 'Tháng ' . now()->format('m/Y')];
    }

    public function buildReportSnapshot(string $templateKey, $fromDate = null, $toDate = null): array
    {
        $projectQuery = Project::with(['industry', 'districts'])
            ->whereNull('parent_id')
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('is_hidden')->orWhere('is_hidden', 0);
            });

        if ($fromDate && $toDate) {
            $projectQuery->whereBetween('created_at', [$fromDate, $toDate]);
        }

        $projects = $projectQuery->get();

        if ($templateKey === 'industry_breakdown') {
            $grouped = [];
            foreach ($projects as $p) {
                $name = $p->industry->name ?? 'Chưa phân ngành';
                if (!isset($grouped[$name])) {
                    $grouped[$name] = ['label' => $name, 'total' => 0, 'calling' => 0, 'invested' => 0, 'capital' => 0.0];
                }
                $grouped[$name]['total']++;
                if (in_array((int) $p->is_invest, [0, 3], true)) $grouped[$name]['calling']++;
                if ((int) $p->is_invest === 1) $grouped[$name]['invested']++;
                $grouped[$name]['capital'] += is_numeric($p->price) ? (float) $p->price : 0.0;
            }
            usort($grouped, fn($a, $b) => $b['total'] <=> $a['total']);
            return [
                'columns' => ['Lĩnh vực / Ngành', 'Tổng dự án', 'Kêu gọi đầu tư', 'Đã có CĐT', 'Tổng vốn (tỷ VNĐ)'],
                'rows' => array_map(fn($r) => [
                    $r['label'],
                    $r['total'],
                    $r['calling'],
                    $r['invested'],
                    number_format($r['capital'], 0, ',', '.'),
                ], $grouped),
                'summary' => [
                    'Tổng số ngành' => count($grouped),
                    'Tổng dự án' => $projects->count(),
                ],
            ];
        }

        if ($templateKey === 'district_breakdown') {
            $grouped = [];
            foreach ($projects as $p) {
                $names = $p->districts->pluck('name')->all();
                if (empty($names)) $names = ['Chưa gắn địa bàn'];
                foreach ($names as $dn) {
                    if (!isset($grouped[$dn])) {
                        $grouped[$dn] = ['label' => $dn, 'total' => 0, 'calling' => 0, 'invested' => 0, 'capital' => 0.0];
                    }
                    $grouped[$dn]['total']++;
                    if (in_array((int) $p->is_invest, [0, 3], true)) $grouped[$dn]['calling']++;
                    if ((int) $p->is_invest === 1) $grouped[$dn]['invested']++;
                    $grouped[$dn]['capital'] += is_numeric($p->price) ? (float) $p->price : 0.0;
                }
            }
            usort($grouped, fn($a, $b) => $b['total'] <=> $a['total']);
            return [
                'columns' => ['Quận / Huyện / Thị xã', 'Tổng dự án', 'Kêu gọi đầu tư', 'Đã có CĐT', 'Tổng vốn (tỷ VNĐ)'],
                'rows' => array_map(fn($r) => [
                    $r['label'],
                    $r['total'],
                    $r['calling'],
                    $r['invested'],
                    number_format($r['capital'], 0, ',', '.'),
                ], $grouped),
                'summary' => [
                    'Tổng địa bàn' => count($grouped),
                    'Tổng dự án' => $projects->count(),
                ],
            ];
        }

        if ($templateKey === 'investor_activity') {
            $guestQ = Guest::query();
            $interestQ = Interest::with('interestable')->where('interestable_type', Project::class);
            if ($fromDate && $toDate) {
                $guestQ->whereBetween('created_at', [$fromDate, $toDate]);
                $interestQ->whereBetween('created_at', [$fromDate, $toDate]);
            }
            $guestsCount = $guestQ->count();
            $interests = $interestQ->get();
            $byProj = [];
            foreach ($interests as $it) {
                $pName = $it->interestable->name ?? ('Dự án #' . $it->interestable_id);
                $byProj[$pName] = ($byProj[$pName] ?? 0) + 1;
            }
            arsort($byProj);
            $rows = [];
            foreach (array_slice($byProj, 0, 30, true) as $pName => $cnt) {
                $rows[] = [$pName, $cnt];
            }
            return [
                'columns' => ['Dự án được Nhà đầu tư quan tâm', 'Số lượt lưu / quan tâm'],
                'rows' => $rows,
                'summary' => [
                    'Nhà đầu tư đăng ký trong kỳ' => $guestsCount,
                    'Tổng lượt quan tâm dự án' => $interests->count(),
                ],
            ];
        }

        // Mặc định: investment_summary
        $totalCapital = (float) $projects->sum(fn($p) => is_numeric($p->price) ? (float) $p->price : 0);
        $calling = $projects->filter(fn($p) => in_array((int) $p->is_invest, [0, 3], true))->count();
        $invested = $projects->filter(fn($p) => (int) $p->is_invest === 1)->count();
        $proposed = $projects->filter(fn($p) => (int) $p->is_invest === 2)->count();

        $rows = $projects->sortByDesc('price')->take(50)->map(function ($p) {
            $st = match ((int) $p->is_invest) {
                1 => 'Đã có chủ đầu tư',
                2 => 'Dự kiến đề xuất',
                default => 'Kêu gọi đầu tư',
            };
            return [
                $p->name,
                $p->industry->name ?? '—',
                $p->districts->pluck('name')->implode(', ') ?: '—',
                is_numeric($p->price) && (float) $p->price > 0 ? number_format((float) $p->price, 0, ',', '.') : '—',
                $st,
            ];
        })->values()->all();

        return [
            'columns' => ['Tên dự án', 'Lĩnh vực', 'Địa bàn', 'Quy mô vốn (tỷ)', 'Trạng thái'],
            'rows' => $rows,
            'summary' => [
                'Tổng dự án' => $projects->count(),
                'Tổng vốn (tỷ VNĐ)' => number_format($totalCapital, 0, ',', '.'),
                'Kêu gọi đầu tư' => $calling,
                'Đã có CĐT' => $invested,
                'Dự kiến đề xuất' => $proposed,
            ],
        ];
    }

    public function preview(Request $request)
    {
        $templateKey = $request->input('template_key', 'investment_summary');
        $periodType = $request->input('period_type', 'all');
        [$fromDate, $toDate, $periodLabel] = $this->resolvePeriodDates(
            $periodType,
            $request->input('from_date'),
            $request->input('to_date')
        );

        $snapshot = $this->buildReportSnapshot($templateKey, $fromDate, $toDate);

        return response()->json([
            'success' => true,
            'period_label' => $periodLabel,
            'template_label' => PeriodicReport::TEMPLATES[$templateKey] ?? $templateKey,
            'snapshot' => $snapshot,
        ]);
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'template_key' => 'required|in:investment_summary,industry_breakdown,district_breakdown,investor_activity',
            'period_type' => 'required|in:all,month,quarter,year,custom',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'visibility' => 'required|in:all_cms,managers_only,leaders_only',
            'send_emails' => 'nullable|string|max:1000',
        ]);

        $user = auth('web')->user();
        [$fromDate, $toDate, $periodLabel] = $this->resolvePeriodDates(
            $validated['period_type'],
            $validated['from_date'] ?? null,
            $validated['to_date'] ?? null
        );
        $snapshot = $this->buildReportSnapshot($validated['template_key'], $fromDate, $toDate);

        $emails = array_values(array_filter(
            array_map('trim', preg_split('/[,;\s]+/', (string) ($validated['send_emails'] ?? '')) ?: []),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)
        ));

        $report = PeriodicReport::create([
            'report_code' => 'BC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
            'title' => trim($validated['title']),
            'template_key' => $validated['template_key'],
            'period_type' => $validated['period_type'],
            'period_label' => $periodLabel,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'visibility' => $validated['visibility'],
            'status' => 'pending_sign',
            'snapshot_data' => $snapshot,
            'sent_recipients' => $emails,
            'created_by' => $user?->id,
        ]);

        foreach ($emails as $email) {
            try {
                Mail::raw(
                    "Báo cáo định kỳ {$report->report_code}: {$report->title} ({$report->period_label})\nXem tại: " . url('/backend/periodic-reports'),
                    fn($m) => $m->to($email)->subject("[Báo cáo định kỳ] {$report->title}")
                );
            } catch (\Throwable $e) {
                // Ignore mail errors in local dev
            }
        }

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'periodic_report_create',
            'model_type' => PeriodicReport::class,
            'model_id' => $report->id,
            'changes' => [
                'report_code' => $report->report_code,
                'template_key' => $report->template_key,
                'period_label' => $report->period_label,
                'recipients' => $emails,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('backend_periodic_reports_index', ['tab' => 'library'])
            ->with('success', "Đã tạo báo cáo {$report->report_code} thành công và lưu vào thư viện.");
    }

    /**
     * Lãnh đạo ký duyệt điện tử báo cáo (tạo mã xác thực SHA-256)
     */
    public function sign(Request $request, PeriodicReport $report)
    {
        $user = auth('web')->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->is_approve)) {
            abort(403, 'Chỉ Lãnh đạo / Quản trị có quyền ký duyệt điện tử báo cáo.');
        }

        $validated = $request->validate([
            'signer_title' => 'required|string|max:150',
            'sign_note' => 'nullable|string|max:1000',
        ], [
            'signer_title.required' => 'Vui lòng nhập chức danh người ký duyệt.',
        ]);

        $signedAt = now();
        $signaturePayload = json_encode([
            'report_code' => $report->report_code,
            'snapshot' => $report->snapshot_data,
            'signer_id' => $user->id,
            'signed_at' => $signedAt->toIso8601String(),
        ]);
        $hash = hash('sha256', (string) $signaturePayload);

        $report->update([
            'status' => 'signed',
            'signature_hash' => $hash,
            'signer_title' => trim($validated['signer_title']),
            'sign_note' => trim((string) ($validated['sign_note'] ?? '')) ?: null,
            'signed_by' => $user->id,
            'signed_at' => $signedAt,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'periodic_report_sign',
            'model_type' => PeriodicReport::class,
            'model_id' => $report->id,
            'changes' => [
                'report_code' => $report->report_code,
                'signer_title' => $report->signer_title,
                'signature_hash' => $hash,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('backend_periodic_reports_index', ['tab' => 'library'])
            ->with('success', "Đã ký duyệt điện tử báo cáo {$report->report_code} (Mã xác thực: " . substr($hash, 0, 12) . '...).');
    }

    protected function authorizeReportAccess(PeriodicReport $report): void
    {
        $user = auth('web')->user();
        if (!$user || $user->isSuperAdmin()) {
            return;
        }
        if ($report->visibility === 'leaders_only') {
            abort(403, 'Báo cáo này chỉ dành cho Lãnh đạo / Super Admin.');
        }
        if ($report->visibility === 'managers_only' && !$user->is_approve) {
            abort(403, 'Báo cáo này chỉ dành cho Cán bộ quản lý & Lãnh đạo.');
        }
    }

    public function downloadPdf(PeriodicReport $report)
    {
        $this->authorizeReportAccess($report);
        $report->loadMissing(['creator:id,name', 'signer:id,name']);

        $cacheDir = storage_path('framework/cache/pdf_periodic');
        $version = ($report->updated_at?->timestamp ?? 0) . '_' . ($report->signed_at?->timestamp ?? 0);
        $cacheFile = $cacheDir . '/report_' . $report->id . '_' . $version . '.pdf';
        $downloadName = $report->report_code . '.pdf';

        if (\Illuminate\Support\Facades\File::exists($cacheFile) && \Illuminate\Support\Facades\File::size($cacheFile) > 0) {
            return response()->download($cacheFile, $downloadName, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $pdf = Pdf::loadView('backend.periodic_report.pdf', [
            'report' => $report,
        ])->setPaper('a4', 'landscape');

        $binary = $pdf->output();
        try {
            \Illuminate\Support\Facades\File::ensureDirectoryExists($cacheDir);
            $tmpFile = $cacheDir . '/tmp_' . uniqid('', true) . '.pdf';
            if (file_put_contents($tmpFile, $binary) !== false) {
                @rename($tmpFile, $cacheFile);
            }
        } catch (\Throwable $e) {
            // fallback: vẫn trả PDF bình thường nếu không ghi được cache
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Content-Length' => strlen($binary),
        ]);
    }

    public function downloadExcel(PeriodicReport $report)
    {
        $this->authorizeReportAccess($report);
        $snapshot = $report->snapshot_data ?? ['columns' => [], 'rows' => []];
        $filename = $report->report_code . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($report, $snapshot) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['TRUNG TÂM XÚC TIẾN ĐẦU TƯ, THƯƠNG MẠI, DU LỊCH TP. HÀ NỘI']);
            fputcsv($out, ['Báo cáo:', $report->title]);
            fputcsv($out, ['Mã báo cáo:', $report->report_code, 'Kỳ báo cáo:', $report->period_label]);
            fputcsv($out, ['Trạng thái:', $report->status === 'signed' ? 'Đã ký duyệt điện tử (' . ($report->signer->name ?? '') . ')' : 'Chờ ký duyệt']);
            fputcsv($out, []);
            if (!empty($snapshot['columns'])) {
                fputcsv($out, $snapshot['columns']);
            }
            foreach (($snapshot['rows'] ?? []) as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function delete(Request $request, PeriodicReport $report)
    {
        $code = $report->report_code;
        $report->delete();
        return redirect()->route('backend_periodic_reports_index', ['tab' => 'library'])
            ->with('success', "Đã xóa báo cáo {$code}.");
    }

    public function storeSchedule(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'template_key' => 'required|in:investment_summary,industry_breakdown,district_breakdown,investor_activity',
            'frequency' => 'required|in:weekly,monthly,quarterly',
            'recipients' => 'required|string|max:1000',
            'visibility' => 'required|in:all_cms,managers_only,leaders_only',
        ]);

        PeriodicReportSchedule::create([
            'name' => trim($validated['name']),
            'template_key' => $validated['template_key'],
            'frequency' => $validated['frequency'],
            'recipients' => trim($validated['recipients']),
            'visibility' => $validated['visibility'],
            'is_active' => true,
            'created_by' => auth('web')->id(),
        ]);

        return redirect()->route('backend_periodic_reports_index', ['tab' => 'schedules'])
            ->with('success', 'Đã tạo lịch xuất & gửi báo cáo tự động định kỳ.');
    }

    public function toggleSchedule(PeriodicReportSchedule $schedule)
    {
        $schedule->update(['is_active' => !$schedule->is_active]);
        return redirect()->route('backend_periodic_reports_index', ['tab' => 'schedules'])
            ->with('success', 'Đã cập nhật trạng thái lịch báo cáo tự động.');
    }

    public function deleteSchedule(PeriodicReportSchedule $schedule)
    {
        $schedule->delete();
        return redirect()->route('backend_periodic_reports_index', ['tab' => 'schedules'])
            ->with('success', 'Đã xóa lịch báo cáo tự động.');
    }
}
