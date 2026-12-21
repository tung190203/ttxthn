<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\LegalDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckExpiringLegalDocuments extends Command
{
    protected $signature = 'legal:check-expiring';

    protected $description = 'Kiểm tra văn bản pháp lý hết hiệu lực và cảnh báo văn bản sắp hết hiệu lực trong 30 ngày';

    public function handle(): int
    {
        if (!Schema::hasTable('legal_documents')) {
            return self::SUCCESS;
        }

        // 1. Tự chuyển trạng thái sang Hết hiệu lực nếu đã qua expired_date
        $expiredDocs = LegalDocument::where('status', 'active')
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<', now()->toDateString())
            ->get();

        foreach ($expiredDocs as $doc) {
            // Loại văn bản hết hiệu lực khỏi kho tri thức AI Chatbot
            if (!empty($doc->ai_doc_id)) {
                try {
                    app(\App\Services\AiChatService::class)->deleteKnowledgeDoc((string) $doc->ai_doc_id);
                } catch (\Throwable $e) {
                    // Ghi nhận tiếp tục đánh dấu hết hiệu lực
                }
            }

            $doc->update([
                'status' => 'expired',
                'ai_doc_id' => null,
                'ai_sync_status' => 'removed',
                'ai_sync_error' => null,
            ]);
            AuditLog::create([
                'user_id' => null,
                'action' => 'legal_doc_auto_expired',
                'model_type' => LegalDocument::class,
                'model_id' => $doc->id,
                'changes' => [
                    'doc_number' => $doc->doc_number,
                    'expired_date' => optional($doc->expired_date)->toDateString(),
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'artisan:legal:check-expiring',
            ]);
            $this->info("Đã tự đánh dấu hết hiệu lực văn bản: {$doc->doc_number}");
        }

        // 2. Đếm văn bản sắp hết hiệu lực trong 30 ngày tới
        $expiringCount = LegalDocument::where('status', 'active')
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '>=', now()->toDateString())
            ->whereDate('expired_date', '<=', now()->addDays(30)->toDateString())
            ->count();

        $this->info("Số văn bản sắp hết hiệu lực trong 30 ngày tới: {$expiringCount}");
        return self::SUCCESS;
    }
}
