<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;

class Group extends Model
{
    protected $casts = [
        'permission_data' => 'array',
        'scope_data' => 'array',
    ];

    public static function makeListGroup($selected_id = ''): string
    {
        $currentUser = auth('web')->user();
        $isSuperAdmin = $currentUser && $currentUser->isSuperAdmin();
        $canManageGroup = $isSuperAdmin || ($currentUser && $currentUser->hasPermission('group'));

        $query = Group::orderBy('name');
        if (!$isSuperAdmin) {
            // Không cho user thường chọn nhóm Root Admin (id=1)
            $query->where('id', '<>', 1);
        }

        $groups = $query->get(['id', 'name', 'permission_data']);
        $html = '';

        foreach ($groups as $group) {
            // Không cho gán nhóm có quyền cao hơn (nhóm có quyền 'group') nếu người tạo không có quyền 'group'
            if (!$canManageGroup && is_array($group->permission_data) && in_array('group', $group->permission_data, true)) {
                continue;
            }
            $selected = ($group->id == $selected_id) ? 'selected' : '';
            $html .= "<option value=\"{$group->id}\" {$selected}>" . e($group->name) . "</option>";
        }
        return $html;
    }

    public static function makeOptionColumnButton(): array
    {
        $options = [];

        foreach (['edit', 'delete'] as $action) {
            if (Gate::allows('group/' . $action)) {
                $options[$action] = [
                    'route' => 'backend_group_' . $action,
                ];
            }
        }

        return $options;
    }
}
