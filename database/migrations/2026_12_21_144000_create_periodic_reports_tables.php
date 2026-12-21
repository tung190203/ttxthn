<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('periodic_reports')) {
            Schema::create('periodic_reports', function (Blueprint $table) {
                $table->id();
                $table->string('report_code', 60)->unique();
                $table->string('title', 255);
                $table->string('template_key', 60)->index(); // investment_summary | industry_breakdown | district_breakdown | investor_activity
                $table->string('period_type', 30)->default('month'); // month | quarter | year | custom
                $table->string('period_label', 100);
                $table->date('from_date')->nullable();
                $table->date('to_date')->nullable();
                $table->string('visibility', 30)->default('all_cms')->index(); // all_cms | managers_only | leaders_only
                $table->string('status', 30)->default('pending_sign')->index(); // pending_sign | signed
                $table->json('snapshot_data')->nullable();
                $table->string('signature_hash', 128)->nullable();
                $table->string('signer_title', 150)->nullable();
                $table->text('sign_note')->nullable();
                $table->unsignedBigInteger('signed_by')->nullable()->index();
                $table->timestamp('signed_at')->nullable();
                $table->json('sent_recipients')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('periodic_report_schedules')) {
            Schema::create('periodic_report_schedules', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('template_key', 60)->index();
                $table->string('frequency', 20)->default('monthly'); // weekly | monthly | quarterly
                $table->text('recipients'); // comma-separated emails
                $table->string('visibility', 30)->default('all_cms');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('last_run_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('periodic_report_schedules');
        Schema::dropIfExists('periodic_reports');
    }
};
