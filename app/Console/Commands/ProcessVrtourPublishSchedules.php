<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\VrtourPublishSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ProcessVrtourPublishSchedules extends Command
{
    protected $signature = 'vrtour:process-publish-schedules';

    protected $description = 'Tự động xuất bản các VRTour đã đến lịch hẹn xuất bản';

    public function handle(): int
    {
        if (!Schema::hasTable('vrtour_publish_schedules')) {
            return self::SUCCESS;
        }

        $dueSchedules = VrtourPublishSchedule::with('project')
            ->where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($dueSchedules as $schedule) {
            if ($schedule->project && $schedule->project->hide_vrtour) {
                $schedule->project->update(['hide_vrtour' => 0]);
            }

            $schedule->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $schedule->created_by,
                'action' => 'vrtour_schedule_auto_publish',
                'model_type' => VrtourPublishSchedule::class,
                'model_id' => $schedule->id,
                'changes' => [
                    'project_id' => $schedule->project_id,
                    'scheduled_at' => optional($schedule->scheduled_at)->toIso8601String(),
                    'published_at' => now()->toIso8601String(),
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'artisan:vrtour:process-publish-schedules',
            ]);

            $this->info("Đã tự động xuất bản lịch VRTour #{$schedule->id} (Dự án #{$schedule->project_id})");
        }

        return self::SUCCESS;
    }
}
