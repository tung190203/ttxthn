<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bi_dashboard_preferences')) {
            Schema::create('bi_dashboard_preferences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->json('widget_order')->nullable();
                $table->json('hidden_widgets')->nullable();
                $table->json('priority_kpis')->nullable();
                $table->boolean('email_digest_enabled')->default(false);
                $table->string('email_digest_frequency', 20)->default('weekly'); // daily | weekly | monthly
                $table->string('email_digest_recipient', 255)->nullable();
                $table->timestamp('last_digest_sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bi_dashboard_preferences');
    }
};
