<?php

namespace App\Console\Commands;

use App\Models\BiDashboardPreference;
use App\Models\Guest;
use App\Models\Interest;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendBiDashboardDigest extends Command
{
    protected $signature = 'bi:send-dashboard-digest';

    protected $description = 'Gửi email tóm tắt Dashboard BI định kỳ (hàng ngày/tuần/tháng) theo lịch cá nhân của Lãnh đạo/Quản lý';

    public function handle(): int
    {
        if (!Schema::hasTable('bi_dashboard_preferences')) {
            return self::SUCCESS;
        }

        $prefs = BiDashboardPreference::with('user')
            ->where('email_digest_enabled', true)
            ->get();

        if ($prefs->isEmpty()) {
            return self::SUCCESS;
        }

        $totalProjects = Project::whereNull('parent_id')
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->count();
        $totalCapital = (float) Project::whereNull('parent_id')
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->sum('price');
        $totalInvestors = Guest::count();
        $totalBookmarks = Interest::count();

        foreach ($prefs as $pref) {
            $email = $pref->email_digest_recipient ?: ($pref->user->email ?? null);
            if (!$email) {
                continue;
            }

            $due = false;
            $last = $pref->last_digest_sent_at;
            if (!$last) {
                $due = true;
            } elseif ($pref->email_digest_frequency === 'daily' && $last->diffInHours(now()) >= 23) {
                $due = true;
            } elseif ($pref->email_digest_frequency === 'weekly' && $last->diffInDays(now()) >= 7) {
                $due = true;
            } elseif ($pref->email_digest_frequency === 'monthly' && $last->diffInDays(now()) >= 28) {
                $due = true;
            }

            if (!$due) {
                continue;
            }

            $body = "BÁO CÁO TÓM TẮT DASHBOARD BI - BẢN ĐỒ ĐẦU TƯ HÀ NỘI\n"
                . "Thời điểm tổng hợp: " . now()->format('H:i d/m/Y') . "\n"
                . "-----------------------------------------\n"
                . "- Tổng dự án thu hút đầu tư: " . number_format($totalProjects) . "\n"
                . "- Tổng quy mô vốn dự kiến: " . number_format($totalCapital, 0, ',', '.') . " tỷ VNĐ\n"
                . "- Tổng nhà đầu tư đăng ký: " . number_format($totalInvestors) . "\n"
                . "- Tổng lượt quan tâm / Bookmark: " . number_format($totalBookmarks) . "\n"
                . "-----------------------------------------\n"
                . "Xem chi tiết tại: " . url('/backend/bi-dashboard');

            try {
                Mail::raw($body, function ($message) use ($email) {
                    $message->to($email)->subject('[Bản đồ đầu tư Hà Nội] Tóm tắt Dashboard BI định kỳ - ' . now()->format('d/m/Y'));
                });
                $pref->update(['last_digest_sent_at' => now()]);
                $this->info("Đã gửi tóm tắt BI tới {$email}");
            } catch (\Throwable $e) {
                $this->error("Lỗi gửi mail tới {$email}: " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
