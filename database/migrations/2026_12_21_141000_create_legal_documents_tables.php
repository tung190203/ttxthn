<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('legal_documents')) {
            Schema::create('legal_documents', function (Blueprint $table) {
                $table->id();
                $table->string('doc_number', 120)->index();
                $table->string('title', 500);
                $table->string('slug', 255)->unique();
                $table->string('level', 30)->default('city')->index(); // central | city | sector
                $table->string('doc_type', 50)->default('decision')->index(); // law | decree | circular | decision | resolution | directive | other
                $table->string('issuing_agency', 255)->nullable();
                $table->date('issued_date')->nullable();
                $table->date('effective_date')->nullable();
                $table->date('expired_date')->nullable()->index();
                $table->string('status', 30)->default('active')->index(); // active | expired
                $table->unsignedBigInteger('replaced_by_id')->nullable()->index();
                $table->string('download_permission', 30)->default('public')->index(); // public | logged_in | internal
                $table->text('summary')->nullable();
                $table->longText('extracted_text')->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('file_ext', 20)->nullable();
                $table->unsignedBigInteger('view_count')->default(0);
                $table->unsignedBigInteger('download_count')->default(0);
                $table->unsignedInteger('version_number')->default(1);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('legal_document_versions')) {
            Schema::create('legal_document_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('legal_document_id')->index();
                $table->unsignedInteger('version_number')->default(1);
                $table->string('change_note', 500)->nullable();
                $table->json('snapshot')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_document_versions');
        Schema::dropIfExists('legal_documents');
    }
};
