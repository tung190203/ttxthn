<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_health_checks')) {
            Schema::create('system_health_checks', function (Blueprint $table) {
                $table->id();
                $table->string('server_name', 80)->default('web-primary');
                $table->string('status', 20)->default('up'); // up | degraded | down
                $table->decimal('cpu_percent', 5, 2)->default(0);
                $table->decimal('ram_percent', 5, 2)->default(0);
                $table->decimal('disk_percent', 5, 2)->default(0);
                $table->decimal('disk_used_gb', 8, 2)->default(0);
                $table->decimal('disk_total_gb', 8, 2)->default(0);
                $table->unsignedInteger('api_latency_ms')->default(0);
                $table->unsignedInteger('db_latency_ms')->default(0);
                $table->unsignedInteger('requests_per_min')->default(0);
                $table->unsignedInteger('queue_pending')->default(0);
                $table->unsignedInteger('errors_per_min')->default(0);
                $table->json('services_json')->nullable();
                $table->text('incident_reason')->nullable();
                $table->timestamp('checked_at')->useCurrent();

                $table->index(['server_name', 'checked_at']);
                $table->index(['status', 'checked_at']);
            });
        }

        if (!Schema::hasTable('system_service_logs')) {
            Schema::create('system_service_logs', function (Blueprint $table) {
                $table->id();
                $table->string('server_name', 80)->default('web-primary');
                $table->string('service', 30)->default('web'); // web | database | ai_api | cdn_storage
                $table->string('severity', 20)->default('warning'); // info | warning | error | critical
                $table->text('message');
                $table->text('context')->nullable();
                $table->timestamp('logged_at')->useCurrent();

                $table->index(['service', 'severity', 'logged_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_service_logs');
        Schema::dropIfExists('system_health_checks');
    }
};
