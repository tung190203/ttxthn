<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('posts')) {
            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'name')) {
                $table->text('name')->change();
            }
            if (Schema::hasColumn('posts', 'slug')) {
                $table->text('slug')->change();
            }
            if (Schema::hasColumn('posts', 'meta_title')) {
                $table->text('meta_title')->nullable()->change();
            }
            if (Schema::hasColumn('posts', 'meta_keywords')) {
                $table->text('meta_keywords')->nullable()->change();
            }
            if (Schema::hasColumn('posts', 'meta_description')) {
                $table->text('meta_description')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('posts')) {
            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'name')) {
                $table->string('name', 255)->change();
            }
            if (Schema::hasColumn('posts', 'slug')) {
                $table->string('slug', 255)->change();
            }
        });
    }
};
