<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vrtour_publish_schedules')) {
            Schema::create('vrtour_publish_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->index();
                $table->timestamp('scheduled_at')->index();
                $table->string('status', 30)->default('scheduled')->index(); // scheduled | published | postponed | cancelled
                $table->text('note')->nullable();
                $table->text('postpone_reason')->nullable();
                $table->unsignedBigInteger('postponed_by')->nullable()->index();
                $table->timestamp('postponed_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vrtour_publish_schedules');
    }
};
