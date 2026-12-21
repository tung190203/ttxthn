<?php

namespace App\Console\Commands;

use App\Http\Controllers\Backend\KpiAlertController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckKpiThresholds extends Command
{
    protected $signature = 'kpi:check-thresholds';

    protected $description = 'Kiểm tra ngưỡng cảnh báo KPI (Vàng/Đỏ) tự động hàng ngày lúc 7h sáng và gửi email thông báo';

    public function handle(): int
    {
        if (!Schema::hasTable('kpi_definitions')) {
            return self::SUCCESS;
        }

        $controller = app(KpiAlertController::class);
        $result = $controller->evaluateAllActiveKpis(true);

        $this->info("Đã kiểm tra {$result['checked']} KPI: {$result['critical']} mức Đỏ, {$result['warning']} mức Vàng, {$result['ok']} đạt.");
        return self::SUCCESS;
    }
}
