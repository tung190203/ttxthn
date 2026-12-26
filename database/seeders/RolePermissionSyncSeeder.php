<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class RolePermissionSyncSeeder extends Seeder
{
    public function run(): void
    {
        $btvPermissions = [
            'backend_access',
            'dashboard',
            'category',
            'post', 'post/add', 'post/edit', 'post/clone', 'post/import',
            'investment_guide', 'investment_guide/add', 'investment_guide/edit', 'investment_guide/clone', 'investment_guide/import',
            'legal_document', 'legal_document/add', 'legal_document/edit',
            'project', 'project/add', 'project/edit', 'project/clone',
            'vr_tour', 'vr_tour/hotspot', 'vr_tour/content', 'vr_tour/skin', 'vr_tour/history', 'vr_tour/distribution',
            'map', 'map/map_layer',
            'file_manager',
            'chatbot_management', 'chatbot_management/knowledge',
        ];

        $qlPermissions = [
            'backend_access',
            'dashboard',
            'category', 'category/add', 'category/edit', 'category/delete',
            'post', 'post/add', 'post/edit', 'post/delete', 'post/clone', 'post/import',
            'investment_guide', 'investment_guide/add', 'investment_guide/edit', 'investment_guide/delete', 'investment_guide/clone', 'investment_guide/import',
            'legal_document', 'legal_document/add', 'legal_document/edit', 'legal_document/delete',
            'project', 'project/add', 'project/edit', 'project/delete', 'project/clone',
            'popup', 'popup/add', 'popup/edit',
            'menu', 'menu/add', 'menu/edit',
            'vr_tour', 'vr_tour/approval', 'vr_tour/hotspot', 'vr_tour/content', 'vr_tour/skin', 'vr_tour/history', 'vr_tour/distribution',
            'map', 'map/map_layer', 'map/map_monitor',
            'bi_analytics', 'bi_analytics/bi_dashboard', 'bi_analytics/periodic_reports', 'bi_analytics/kpi_alerts',
            'reports',
            'contact', 'contact/edit',
            'guest', 'guest/edit',
            'file_manager',
            'chatbot_management', 'chatbot_management/overview', 'chatbot_management/sessions', 'chatbot_management/knowledge',
            'chatbot_management/page_scenarios', 'chatbot_management/quality', 'chatbot_management/weekly_reports',
            'chatbot_management/citations', 'chatbot_management/model_cycle', 'chatbot_management/procedures',
            'chatbot_management/config_history', 'chatbot_management/alert_emails',
        ];

        $ldPermissions = [
            'backend_access',
            'dashboard',
            'project', 'project/edit',
            'post',
            'investment_guide',
            'legal_document',
            'vr_tour', 'vr_tour/approval', 'vr_tour/history',
            'bi_analytics', 'bi_analytics/bi_dashboard', 'bi_analytics/periodic_reports', 'bi_analytics/kpi_alerts',
            'reports',
            'map', 'map/map_layer', 'map/map_monitor',
            'chatbot_management', 'chatbot_management/overview', 'chatbot_management/sessions',
            'chatbot_management/quality', 'chatbot_management/weekly_reports', 'chatbot_management/citations',
            'chatbot_management/model_cycle',
        ];

        $qthtPermissions = $this->getAllPermissionKeys();

        // 1. Tạo hoặc cập nhật 4 nhóm vai trò chuẩn theo ma trận HDSD
        $canonicalRoles = [
            'Biên tập viên (BTV)' => $btvPermissions,
            'Cán bộ quản lý (QL)' => $qlPermissions,
            'Lãnh đạo (LĐ)' => $ldPermissions,
            'Quản trị hệ thống (QTHT)' => $qthtPermissions,
        ];

        foreach ($canonicalRoles as $name => $perms) {
            $group = Group::where('name', $name)->first();
            if (!$group) {
                $group = new Group();
                $group->name = $name;
            }
            $group->permission_data = array_values(array_unique($perms));
            // Đảm bảo nhóm có quyền quản trị nhóm vai trò không bị kẹt scope_data['user'] cục bộ
            if (in_array('group', $perms, true)) {
                $scopeData = is_array($group->scope_data) ? $group->scope_data : [];
                $scopeData['user'] = [];
                $group->scope_data = $scopeData;
            }
            $group->save();
        }

        // 2. Đồng bộ quyền cho các nhóm hiện có trên bản kiểm thử (Content -> BTV, Quản lý dự án TTXT -> QL)
        $legacyMap = [
            'Content' => $btvPermissions,
            'Quản lý dự án TTXT' => $qlPermissions,
        ];

        foreach ($legacyMap as $legacyName => $perms) {
            $group = Group::where('name', $legacyName)->first();
            if ($group) {
                $group->permission_data = array_values(array_unique($perms));
                $group->save();
            }
        }
    }

    private function getAllPermissionKeys(): array
    {
        $keys = [];
        foreach (config('permission', []) as $parentKey => $cfg) {
            $keys[] = $parentKey;
            if (!empty($cfg['items']) && is_array($cfg['items'])) {
                foreach (array_keys($cfg['items']) as $childKey) {
                    $keys[] = $parentKey . '/' . $childKey;
                }
            }
        }
        return array_values(array_unique($keys));
    }
}
