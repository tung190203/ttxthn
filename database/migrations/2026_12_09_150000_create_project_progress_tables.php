<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('progress_templates')) {
            Schema::create('progress_templates', function (Blueprint $table) {
                $table->id();
                $table->json('name');
                $table->unsignedInteger('order')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('project_progress')) {
            Schema::create('project_progress', function (Blueprint $table) {
                $table->unsignedBigInteger('project_id')->primary();
                $table->boolean('enabled')->default(false);
                $table->json('note')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->foreign('project_id')
                    ->references('id')
                    ->on('projects')
                    ->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('project_milestones')) {
            Schema::create('project_milestones', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->unsignedInteger('order')->default(1);
                $table->json('name');
                $table->string('status', 16)->default('todo'); // done | doing | todo
                $table->json('explanation')->nullable();
                $table->timestamps();

                $table->index(['project_id', 'order']);
                $table->foreign('project_id')
                    ->references('id')
                    ->on('projects')
                    ->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('milestone_items')) {
            Schema::create('milestone_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('milestone_id');
                $table->unsignedInteger('order')->default(1);
                $table->json('content');
                $table->string('time_label', 20)->nullable(); // MM/YYYY
                $table->string('status', 16)->default('todo'); // done | doing | todo
                $table->timestamps();

                $table->index(['milestone_id', 'order']);
                $table->foreign('milestone_id')
                    ->references('id')
                    ->on('project_milestones')
                    ->onDelete('cascade');
            });
        }

        // Khởi tạo bộ 10 mốc mặc định (mục 2.4) nếu bảng chưa có dữ liệu
        if (DB::table('progress_templates')->count() === 0) {
            $now = now();
            $defaults = [
                1  => ['vi' => 'Phê duyệt chủ trương',           'en' => 'Investment policy approval'],
                2  => ['vi' => 'Quyết định kêu gọi đầu tư',       'en' => 'Investment attraction decision'],
                3  => ['vi' => 'Phê duyệt quy hoạch 1:2000',      'en' => '1:2000 zoning plan approval'],
                4  => ['vi' => 'Quyết định lựa chọn nhà đầu tư',  'en' => 'Investor selection decision'],
                5  => ['vi' => 'Phê duyệt quy hoạch 1:500',       'en' => '1:500 detailed plan approval'],
                6  => ['vi' => 'Giải phóng mặt bằng',             'en' => 'Site clearance'],
                7  => ['vi' => 'Phương án kỹ thuật',              'en' => 'Technical design'],
                8  => ['vi' => 'Giám sát triển khai',             'en' => 'Implementation supervision'],
                9  => ['vi' => 'Báo cáo nghiệm thu',              'en' => 'Acceptance report'],
                10 => ['vi' => 'Tất toán dự án',                  'en' => 'Project finalization'],
            ];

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
        Schema::dropIfExists('milestone_items');
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('project_progress');
        Schema::dropIfExists('progress_templates');
    }
};
