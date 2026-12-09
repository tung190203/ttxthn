<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_milestones') && !Schema::hasColumn('project_milestones', 'is_visible')) {
            Schema::table('project_milestones', function (Blueprint $table) {
                $table->boolean('is_visible')->default(true)->after('order');
            });
        }

        // Cập nhật bộ 19 mốc mặc định theo danh mục đầu mục công việc vòng đời dự án đầu tư
        if (Schema::hasTable('progress_templates')) {
            $now = now();
            $defaults = [
                1  => ['vi' => 'Quy hoạch tỷ lệ 1/2000',                                                                    'en' => '1/2000 zoning plan'],
                2  => ['vi' => 'Công bố dự án đầu tư kinh doanh có sử dụng đất',                                            'en' => 'Announcement of land-using investment project'],
                3  => ['vi' => 'Giao nhiệm vụ chuẩn bị đầu tư',                                                             'en' => 'Assignment of investment preparation tasks'],
                4  => ['vi' => 'Hồ sơ đề nghị chấp thuận chủ trương đầu tư',                                                'en' => 'Investment policy approval dossier'],
                5  => ['vi' => 'Báo cáo nghiên cứu tiền khả thi (Pre-FS) / Báo cáo đề xuất chủ trương đầu tư',              'en' => 'Pre-feasibility study (Pre-FS) / Investment policy proposal'],
                6  => ['vi' => 'Phương án phân kỳ / dự án thành phần và quỹ đất thanh toán BT',                             'en' => 'Phasing / sub-project plan and BT payment land fund'],
                7  => ['vi' => 'Quyết định chủ trương đầu tư',                                                              'en' => 'Investment policy decision'],
                8  => ['vi' => 'Lựa chọn nhà đầu tư',                                                                       'en' => 'Investor selection'],
                9  => ['vi' => 'Giấy chứng nhận đăng ký đầu tư (GCNĐKĐT)',                                                  'en' => 'Investment Registration Certificate (IRC)'],
                10 => ['vi' => 'Quy hoạch chi tiết tỷ lệ 1/500 (hoặc quy hoạch tổng mặt bằng)',                             'en' => '1/500 detailed plan (or master site plan)'],
                11 => ['vi' => 'Báo cáo nghiên cứu khả thi (FS) / Báo cáo kinh tế - kỹ thuật (BCKTKT)',                     'en' => 'Feasibility study (FS) / Techno-economic report'],
                12 => ['vi' => 'Hợp đồng dự án',                                                                            'en' => 'Project contract'],
                13 => ['vi' => 'Phương án bồi thường, hỗ trợ, tái định cư (GPMB)',                                          'en' => 'Compensation, support and resettlement plan'],
                14 => ['vi' => 'Thu hồi đất, chuyển mục đích sử dụng đất',                                                  'en' => 'Land recovery and land-use purpose conversion'],
                15 => ['vi' => 'Quyết định giao đất / cho thuê đất',                                                        'en' => 'Land allocation / land lease decision'],
                16 => ['vi' => 'Giấy chứng nhận quyền sử dụng đất (GCNQSDĐ)',                                               'en' => 'Land Use Rights Certificate (LURC)'],
                17 => ['vi' => 'Khởi công xây dựng',                                                                        'en' => 'Construction commencement'],
                18 => ['vi' => 'Hoàn thành xây dựng',                                                                       'en' => 'Construction completion'],
                19 => ['vi' => 'Thu hút nhà đầu tư thứ cấp, cho thuê lại đất / nhà xưởng (hạ tầng KCN, KCNC, CCN)',         'en' => 'Secondary investor attraction & land/factory subleasing (IP, Hi-Tech, IC)'],
            ];

            DB::table('progress_templates')->delete();
            $rows = [];
            foreach ($defaults as $order => $name) {
                $rows[] = [
                    'name'       => json_encode($name, JSON_UNESCAPED_UNICODE),
                    'order'      => $order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('progress_templates')->insert($rows);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_milestones') && Schema::hasColumn('project_milestones', 'is_visible')) {
            Schema::table('project_milestones', function (Blueprint $table) {
                $table->dropColumn('is_visible');
            });
        }
    }
};
