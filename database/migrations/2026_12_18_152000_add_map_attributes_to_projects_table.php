<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'marker_icon')) {
                $table->string('marker_icon', 255)->nullable()->after('lng');
            }
            if (!Schema::hasColumn('projects', 'map_removed_reason')) {
                $table->text('map_removed_reason')->nullable()->after('is_hidden');
            }
            if (!Schema::hasColumn('projects', 'map_removed_by')) {
                $table->unsignedBigInteger('map_removed_by')->nullable()->index()->after('map_removed_reason');
            }
            if (!Schema::hasColumn('projects', 'map_removed_at')) {
                $table->timestamp('map_removed_at')->nullable()->after('map_removed_by');
            }
            if (!Schema::hasColumn('projects', 'map_removal_history')) {
                $table->json('map_removal_history')->nullable()->after('map_removed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $cols = array_filter(
                ['marker_icon', 'map_removed_reason', 'map_removed_by', 'map_removed_at', 'map_removal_history'],
                fn($c) => Schema::hasColumn('projects', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

