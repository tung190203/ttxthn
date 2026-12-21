<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kpi_definitions')) {
            Schema::create('kpi_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->index();
                $table->string('name', 255);
                $table->string('period_label', 60)->default('2026')->index();
                $table->string('metric_source', 60)->index();
                $table->string('formula_desc', 500)->nullable();
                $table->string('unit', 50)->default('dự án');
                $table->string('direction', 20)->default('below'); // below (cảnh báo khi < ngưỡng) | above (cảnh báo khi > ngưỡng)
                $table->decimal('target_value', 14, 2)->default(0);
                $table->decimal('warning_threshold', 14, 2)->default(0); // Mức Vàng
                $table->decimal('critical_threshold', 14, 2)->default(0); // Mức Đỏ
                $table->text('notify_emails')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->decimal('last_value', 14, 2)->nullable();
                $table->string('last_status', 20)->default('ok')->index(); // ok | warning | critical
                $table->timestamp('last_checked_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kpi_alert_logs')) {
            Schema::create('kpi_alert_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kpi_definition_id')->index();
                $table->string('period_label', 60)->nullable();
                $table->decimal('measured_value', 14, 2);
                $table->decimal('threshold_value', 14, 2);
                $table->string('severity', 20)->index(); // warning (Vàng) | critical (Đỏ)
                $table->string('message', 500);
                $table->text('notified_emails')->nullable();
                $table->timestamp('checked_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_alert_logs');
        Schema::dropIfExists('kpi_definitions');
    }
};
