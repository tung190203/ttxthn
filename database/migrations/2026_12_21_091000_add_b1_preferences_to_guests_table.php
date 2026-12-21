<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            if (!Schema::hasColumn('guests', 'expected_capital')) {
                $table->string('expected_capital', 100)->nullable()->after('interested_sectors');
            }
            if (!Schema::hasColumn('guests', 'target_districts')) {
                $table->json('target_districts')->nullable()->after('expected_capital');
            }
            if (!Schema::hasColumn('guests', 'notification_preferences')) {
                $table->json('notification_preferences')->nullable()->after('target_districts');
            }
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $cols = array_filter(
                ['expected_capital', 'target_districts', 'notification_preferences'],
                fn($c) => Schema::hasColumn('guests', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
