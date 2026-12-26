<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vrtour_hotspot_positions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vrtour_id');
            $table->string('panorama_id', 100);
            // label audio kết nối với model panorama thông qua vrotur_id và label_audio
            $table->string('label_audio', 100)->default('toancanh');
            $table->json('approved_data')->nullable();   // [overlay_id => yaw, pitch, enabled]
            $table->json('draft_data')->nullable();      // chỉ các hotspot có thay đổi
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('approval_level')->default(0);
            $table->unsignedInteger('revision')->default(0);
            $table->unsignedBigInteger('user_id');
            $table->string('reject_reason', 1000)->nullable();
            $table->timestamps();
            $table->unique(['vrtour_id', 'panorama_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vrtour_hotspot_positions');
    }
};