<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('legal_documents', 'ocr_warning')) {
                $table->string('ocr_warning', 500)->nullable()->after('extracted_text');
            }
            if (!Schema::hasColumn('legal_documents', 'ai_doc_id')) {
                $table->string('ai_doc_id', 120)->nullable()->index()->after('ocr_warning');
            }
            if (!Schema::hasColumn('legal_documents', 'ai_sync_status')) {
                $table->string('ai_sync_status', 30)->default('pending')->index()->after('ai_doc_id');
            }
            if (!Schema::hasColumn('legal_documents', 'ai_synced_at')) {
                $table->timestamp('ai_synced_at')->nullable()->after('ai_sync_status');
            }
            if (!Schema::hasColumn('legal_documents', 'ai_sync_error')) {
                $table->text('ai_sync_error')->nullable()->after('ai_synced_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            $cols = array_filter(
                ['ocr_warning', 'ai_doc_id', 'ai_sync_status', 'ai_synced_at', 'ai_sync_error'],
                fn($c) => Schema::hasColumn('legal_documents', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
