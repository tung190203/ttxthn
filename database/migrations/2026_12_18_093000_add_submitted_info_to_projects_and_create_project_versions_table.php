<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                if (!Schema::hasColumn('projects', 'submitted_by')) {
                    $table->unsignedBigInteger('submitted_by')->nullable()->after('parent_id')->index();
                }
                if (!Schema::hasColumn('projects', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable()->after('submitted_by');
                }
            });
        }

        if (!Schema::hasTable('project_versions')) {
            Schema::create('project_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedInteger('version_number');
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('proposed_by')->nullable()->index();
                $table->string('action', 50)->default('updated');
                $table->string('summary', 500)->nullable();
                $table->longText('snapshot');
                $table->timestamps();

                $table->index(['project_id', 'version_number']);
                $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_versions');

        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                if (Schema::hasColumn('projects', 'submitted_at')) {
                    $table->dropColumn('submitted_at');
                }
                if (Schema::hasColumn('projects', 'submitted_by')) {
                    $table->dropColumn('submitted_by');
                }
            });
        }
    }
};
