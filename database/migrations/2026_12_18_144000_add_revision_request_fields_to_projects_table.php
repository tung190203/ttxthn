<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'revision_note')) {
                $table->text('revision_note')->nullable()->after('submitted_at');
            }
            if (!Schema::hasColumn('projects', 'rejected_by')) {
                $table->unsignedBigInteger('rejected_by')->nullable()->index()->after('revision_note');
            }
            if (!Schema::hasColumn('projects', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
            if (!Schema::hasColumn('projects', 'revision_history')) {
                $table->json('revision_history')->nullable()->after('rejected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $cols = array_filter(
                ['revision_note', 'rejected_by', 'rejected_at', 'revision_history'],
                fn($c) => Schema::hasColumn('projects', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
