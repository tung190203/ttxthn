<?php

namespace App\Console\Commands;

use App\Http\Controllers\Backend\SystemHealthController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class RunSystemHealthCheck extends Command
{
    protected $signature = 'system:health-check';

    protected $description = 'Kiểm tra sức khỏe hệ thống (CPU, RAM, Disk, DB, API), kiểm tra SLA và lưu lịch sử >= 90 ngày';

    public function handle(): int
    {
        if (!Schema::hasTable('system_health_checks')) {
            return self::SUCCESS;
        }

        $controller = app(SystemHealthController::class);
        $check = $controller->performHealthCheck(true);

        $this->info(sprintf(
            'Health check [%s] status=%s CPU=%.1f%% RAM=%.1f%% Disk=%.1f%% DB=%dms',
            $check->server_name,
            $check->status,
            $check->cpu_percent,
            $check->ram_percent,
            $check->disk_percent,
            $check->db_latency_ms
        ));

        return self::SUCCESS;
    }
}
