<?php

use Database\Seeders\RolePermissionSyncSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Đồng bộ 4 nhóm vai trò chuẩn + 2 nhóm kiểm thử hiện có (#6, #7, #8, #17)
        if (Schema::hasTable('groups')) {
            (new RolePermissionSyncSeeder())->run();
        }

        // 2. Xác thực email cho các tài khoản Nhà đầu tư đã ở trạng thái 'active' nhưng thiếu email_verified_at (#16)
        if (Schema::hasTable('guests') && Schema::hasColumn('guests', 'email_verified_at')) {
            DB::table('guests')
                ->where('status', 'active')
                ->whereNull('email_verified_at')
                ->update([
                    'email_verified_at' => now(),
                    'verification_token' => null,
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ]);
        }

        // 3. Loại bỏ các quốc gia/vùng lãnh thổ không còn tồn tại khỏi danh sách quốc tịch (#22)
        if (Schema::hasTable('nations')) {
            $obsoleteKeywords = [
                'Nam Tư',
                'Yugoslavia',
                'Cộng hòa Dân chủ Đức',
                'German Democratic Republic',
                'Hiệp ước Nam Cực',
                'Antarctic',
                'Liên Xô',
                'Tiệp Khắc',
                'Czechoslovakia',
            ];

            foreach ($obsoleteKeywords as $kw) {
                $ids = DB::table('nations')->where('name', 'like', "%{$kw}%")->pluck('id');
                if ($ids->isNotEmpty()) {
                    // Chỉ xóa nếu không có guest nào đang tham chiếu tới
                    $usedIds = Schema::hasTable('guests')
                        ? DB::table('guests')->whereIn('nation_id', $ids)->pluck('nation_id')->all()
                        : [];
                    $deletable = $ids->diff($usedIds);
                    if ($deletable->isNotEmpty()) {
                        DB::table('nations')->whereIn('id', $deletable)->delete();
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Data sync migration — no destructive rollback
    }
};
