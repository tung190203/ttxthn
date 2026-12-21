<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vrtour_qr_codes')) {
            Schema::create('vrtour_qr_codes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('hotspot_id')->nullable()->index();
                $table->string('code', 32)->unique();
                $table->unsignedInteger('version')->default(1);
                $table->string('status', 20)->default('active')->index(); // active | revoked
                $table->text('target_url');
                $table->json('embed_config')->nullable();
                $table->unsignedBigInteger('scan_count')->default(0);
                $table->unsignedBigInteger('embed_view_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('revoked_by')->nullable()->index();
                $table->timestamp('revoked_at')->nullable();
                $table->string('revoked_reason', 500)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vrtour_distribution_logs')) {
            Schema::create('vrtour_distribution_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('vrtour_qr_code_id')->nullable()->index();
                $table->string('channel', 20)->index(); // qr | iframe
                $table->string('referer', 500)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vrtour_distribution_logs');
        Schema::dropIfExists('vrtour_qr_codes');
    }
};
