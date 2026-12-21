<?php

namespace App\Console\Commands;

use App\Http\Controllers\Backend\PeriodicReportController;
use App\Models\PeriodicReport;
use App\Models\PeriodicReportSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RunScheduledPeriodicReports extends Command
{
    protected $signature = 'reports:run-scheduled';

    protected $description = 'Tự động tạo và gửi email báo cáo định kỳ theo lịch đã cấu hình';

    public function handle(): int
    {
        if (!Schema::hasTable('periodic_report_schedules') || !Schema::hasTable('periodic_reports')) {
            return self::SUCCESS;
        }

        $schedules = PeriodicReportSchedule::where('is_active', true)->get();
        if ($schedules->isEmpty()) {
            return self::SUCCESS;
        }

        $controller = app(PeriodicReportController::class);

        foreach ($schedules as $sched) {
            $due = false;
            $last = $sched->last_run_at;
            if (!$last) {
                $due = true;
            } elseif ($sched->frequency === 'weekly' && $last->diffInDays(now()) >= 7) {
                $due = true;
            } elseif ($sched->frequency === 'monthly' && $last->diffInDays(now()) >= 28) {
                $due = true;
            } elseif ($sched->frequency === 'quarterly' && $last->diffInDays(now()) >= 88) {
                $due = true;
            }

            if (!$due) {
                continue;
            }

            $periodType = match ($sched->frequency) {
                'weekly' => 'month',
                'quarterly' => 'quarter',
                default => 'month',
            };
            [$fromDate, $toDate, $periodLabel] = $controller->resolvePeriodDates($periodType);
            $snapshot = $controller->buildReportSnapshot($sched->template_key, $fromDate, $toDate);

            $emails = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $sched->recipients) ?: []), fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));

            $report = PeriodicReport::create([
                'report_code' => 'BC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'title' => $sched->name . ' (' . $periodLabel . ')',
                'template_key' => $sched->template_key,
                'period_type' => $periodType,
                'period_label' => $periodLabel,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'visibility' => $sched->visibility ?: 'all_cms',
                'status' => 'pending_sign',
                'snapshot_data' => $snapshot,
                'sent_recipients' => $emails,
                'created_by' => $sched->created_by,
            ]);

            foreach ($emails as $email) {
                try {
                    $body = "BÁO CÁO ĐỊNH KỲ TỰ ĐỘNG - BẢN ĐỒ ĐẦU TƯ HÀ NỘI\n"
                        . "Mã báo cáo: {$report->report_code}\n"
                        . "Tiêu đề: {$report->title}\n"
                        . "Kỳ báo cáo: {$report->period_label}\n"
                        . "Xem & tải báo cáo tại: " . url('/backend/periodic-reports');

                    Mail::raw($body, function ($m) use ($email, $report) {
                        $m->to($email)->subject("[Báo cáo định kỳ] {$report->title}");
                    });
                } catch (\Throwable $e) {
                    $this->error("Lỗi gửi báo cáo tới {$email}: " . $e->getMessage());
                }
            }

            $sched->update(['last_run_at' => now()]);
            $this->info("Đã tạo & gửi báo cáo tự động {$report->report_code}");
        }

        return self::SUCCESS;
    }
}
