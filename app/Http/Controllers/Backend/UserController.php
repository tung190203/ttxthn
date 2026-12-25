<?php

namespace App\Http\Controllers\Backend;

use App\Libs\DataGrid;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->selectedMainMenu = 'user';
        $this->selectedSubMenu('user');

        parent::__construct();

        if (!Gate::allows('user')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $user = Auth::guard('web')->user();
        $paginate = 20;
        $activeTab = $request->get('tab', 'approved');

        $query = $this->user
            ->where('id', '<>', User::ROOT_ADMIN_ID)
            ->where('id', '<>', $user->id)
            ->visibleFor($user)
            ->orderBy('id', 'desc');

        if (!$user->isSuperAdmin()) {
            $query->where('is_super_admin', false);
        }

        $user = auth('web')->user();

        $scope = $user->getScope('user');
        if (!empty($scope)) {
            $query->whereIn('id', $scope);
        }

        $pendingCount = (clone $query)->whereIn('status_approve', ['pending', 'pending_delete'])->count();

        if ($activeTab === 'pending') {
            $query->whereIn('status_approve', ['pending', 'pending_delete']);
        } else {
            $query->whereNotIn('status_approve', ['pending', 'pending_delete']);
        }

        $users = $query->paginate($paginate);

        $route_name = 'backend_user_edit';
        $option_column_button = User::makeOptionColumnButton();

        $clsDataGrid = new DataGrid();
        $clsDataGrid->setLinkEdit($route_name);
        $clsDataGrid->addColumnLabel("name", "Name", "width='10%' nowrap", 1, '', function ($col, $val, $id, $row) {
            $html = e($row->name);
    
            // Hiển thị nhãn trạng thái
            if ($row->is_draft && $row->status_approve !== 'pending_delete') {
                $html .= " <span class='badge bg-warning'>Bản chỉnh sửa</span>";
            }
            if ($row->is_draft && $row->status_approve === 'pending_delete') {
                $html .= " <span class='badge bg-danger'>Yêu cầu xóa</span>";
            }
    
            // Hiển thị trạng thái duyệt
            if ($row->status_approve === 'pending') {
                if ($row->approval_level == 0) $html .= " <span class='badge bg-secondary'>Chờ duyệt cấp 1</span>";
                elseif ($row->approval_level == 1) $html .= " <span class='badge bg-primary'>Chờ duyệt cấp 2</span>";
            } elseif ($row->status_approve === 'pending_delete') {
                if ($row->approval_level == 0) $html .= " <span class='badge bg-secondary'>Chờ duyệt xóa cấp 1</span>";
                elseif ($row->approval_level == 1) $html .= " <span class='badge bg-primary'>Chờ duyệt xóa cấp 2</span>";
            } elseif ($row->status_approve === 'approved') {
                $html .= " <span class='badge bg-success'>Đã duyệt</span>";
            } elseif ($row->status_approve === 'rejected') {
                $html .= " <span class='badge bg-danger'>Từ chối</span>";
            }
    
            return $html;
        });
        $clsDataGrid->addColumnLabel("email", "Email", "width='15%' nowrap");
        $clsDataGrid->addColumnLabel("group_name", "Group", "nowrap");
        $clsDataGrid->addColumnDate("created_at", "Ngày tạo", "width='15%' nowrap ", 'd-m-Y');
        $clsDataGrid->addColumnButton('id', '&nbsp', $option_column_button, "width='5%' nowrap ");

        $dataGrid = $clsDataGrid->showDataGrid($users, $paginate, $users->total());

        return view('backend.user.index', compact('users', 'dataGrid', 'activeTab', 'pendingCount'));
    }

    public function edit(User $user)
    {
        $currentUser = auth('web')->user();
        if($user->exists && !Gate::allows('user/edit', $user)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
        if(!$user->exists && !Gate::allows('user/add')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
        if ($user->exists) {
            if ((int) $user->id === User::ROOT_ADMIN_ID && (int) $currentUser->id !== User::ROOT_ADMIN_ID) {
                abort(403, 'Không được phép chỉnh sửa tài khoản Root Admin.');
            }
            if ($user->is_super_admin && !$currentUser->isSuperAdmin()) {
                abort(403, 'Chỉ Quản trị tối cao mới được chỉnh sửa tài khoản Super Admin.');
            }
        }

        $option_groups = Group::makeListGroup($user->group_id);

        $parentData = [];
        $draftData = [];

        if ($user->exists && $user->is_draft && $user->main_id) {
            $parent = User::find($user->main_id);
            if ($parent) {
                $standardFields = [
                    'group_id' => 'ID Nhóm',
                    'username' => 'Tên đăng nhập',
                    'email' => 'Email',
                    'name' => 'Họ và tên',
                    'phone' => 'Số điện thoại',
                    'birthday' => 'Ngày sinh',
                    'gender' => 'Giới tính',
                    'address' => 'Địa chỉ',
                    'status' => 'Trạng thái',
                    'avatar' => 'Ảnh đại diện',
                    'is_super_admin' => 'Quyền Super Admin',
                    'is_approve' => 'Quyền duyệt bài',
                ];
                foreach ($standardFields as $field => $label) {
                    $parentData[$label] = (string) ($parent->$field ?? '');
                    $draftData[$label] = (string) ($user->$field ?? '');
                }
            }
        }

        return view('backend.user.create', compact('user', 'option_groups', 'parentData', 'draftData'));
    }

    public function save(User $user, Request $request)
    {
        $checkUser = auth('web')->user();
        if($user->exists && !Gate::allows('user/edit', $user)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
        if(!$user->exists && !Gate::allows('user/add')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        // F-01: Chặn leo thang đặc quyền & bảo vệ Root Admin / Super Admin
        if ($user->exists) {
            if ((int) $user->id === User::ROOT_ADMIN_ID && (int) $checkUser->id !== User::ROOT_ADMIN_ID) {
                abort(403, 'Không được phép chỉnh sửa tài khoản Root Admin.');
            }
            if ($user->is_super_admin && !$checkUser->isSuperAdmin()) {
                abort(403, 'Chỉ Quản trị tối cao mới được chỉnh sửa tài khoản Super Admin.');
            }
        }

        $requestedSuperAdmin = intval($request->get('is_super_admin')) === 1;
        $requestedGroupId = intval($request->get('group_id'));
        if (!$checkUser->isSuperAdmin() && ($requestedSuperAdmin || $requestedGroupId === 1)) {
            abort(403, 'Bạn không có quyền cấp quyền Super Admin hoặc nhóm Root Admin.');
        }
        if (!$checkUser->isSuperAdmin() && !$checkUser->hasPermission('group') && $requestedGroupId > 0) {
            $targetGroup = Group::find($requestedGroupId);
            if ($targetGroup && is_array($targetGroup->permission_data) && in_array('group', $targetGroup->permission_data, true)) {
                abort(403, 'Bạn không có quyền cấp nhóm vai trò cao hơn quyền hiện tại của mình.');
            }
        }

        $email = trim(strip_tags((string) $request->get('email')));
        $request->merge(['email' => $email]);

        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->exists ? $user->id : null),
            ],
        ];

        if (!$user->exists) {
            $rules['password'] = 'required|string|min:8|confirmed';
        } else {
            $rules['password'] = 'nullable|string|min:8|confirmed';
        }

        $validated = $request->validate($rules, [
            'email.unique' => 'Email đã tồn tại trong hệ thống.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        $password = trim((string) $request->get('password', ''));
        if ($password !== '' && !preg_match('/^(?=.*[A-Z])(?=.*[!@#$%^&*(),.?":{}|<>]).+$/', $password)) {
            return back()->withInput()->withErrors([
                'password' => 'Mật khẩu phải lớn hơn 8 ký tự và chứa ít nhất 1 chữ viết hoa, 1 ký tự đặc biệt',
            ]);
        }

        $wasSuperAdmin = $user->exists ? (bool) $user->is_super_admin : false;

        try {
            // F-05: Luôn UPDATE trực tiếp bản ghi hiện có khi $user->exists (không replicate/insert bản ghost .draft_<ts>)
            $targetUser = ($user->exists && $user->main_id) ? (User::find($user->main_id) ?? $user) : $user;
            $isNew = !$targetUser->exists;

            $targetUser->name = trim(strip_tags((string) $request->get('name')));
            $targetUser->email = $email;
            $targetUser->phone = trim(strip_tags((string) $request->get('phone', '')));
            $targetUser->avatar = trim(strip_tags((string) $request->get('avatar', '')));

            if ($password !== '') {
                $targetUser->password = Hash::make($password);
            }

            $canDirectManage = $checkUser->isSuperAdmin() || $checkUser->hasPermission('group');

            if ($canDirectManage) {
                $targetUser->is_super_admin = ($checkUser->isSuperAdmin() && $requestedSuperAdmin) ? 1 : 0;
                $targetUser->is_approve = intval($request->get('is_approve'));
                $targetUser->group_id = $requestedGroupId;
                $targetUser->approval_level = 2;
                $targetUser->max_approval = 2;
                $targetUser->status_approve = 'approved';
                $targetUser->is_draft = false;
                $targetUser->main_id = null;
                if ($isNew) {
                    $targetUser->status = User::STATUS_ACTIVE;
                }
            } else {
                $targetUser->is_super_admin = 0;
                $targetUser->is_approve = intval($request->get('is_approve'));
                $targetUser->group_id = $requestedGroupId;
                if ($isNew) {
                    $targetUser->approval_level = $checkUser->is_approve ? 1 : 0;
                    $targetUser->max_approval = 2;
                    $targetUser->is_draft = false;
                    $targetUser->status_approve = 'pending';
                    $targetUser->status = User::STATUS_INACTIVE;
                }
            }

            $targetUser->save();

            // Dọn các bản nháp cũ nếu có
            if ($checkUser->isSuperAdmin() && !$isNew) {
                $drafts = User::where('main_id', $targetUser->id)->get();
                foreach ($drafts as $draft) {
                    $this->removeUserFromScope($draft->id);
                    $draft->delete();
                }
            }

            if ($isNew && Gate::allows('user/add')) {
                $this->addUserToScope($checkUser, $targetUser->id);
            }

            // Audit log khi tạo mới hoặc cấp quyền Super Admin
            if ((!$wasSuperAdmin && (bool) $targetUser->is_super_admin) || ($isNew && (bool) $targetUser->is_super_admin)) {
                Log::warning('SECURITY_ALERT: Super Admin privilege granted/created', [
                    'actor_id' => $checkUser->id,
                    'actor_email' => $checkUser->email,
                    'target_id' => $targetUser->id,
                    'target_email' => $targetUser->email,
                    'ip' => $request->ip(),
                ]);
                try {
                    AuditLog::create([
                        'user_id' => $checkUser->id,
                        'action' => 'super_admin_privilege_change',
                        'model_type' => User::class,
                        'model_id' => $targetUser->id,
                        'changes' => ['is_super_admin' => true, 'group_id' => $targetUser->group_id],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                } catch (\Throwable $e) {
                    // ignore audit log failure
                }
            }

            return redirect()
                ->route('backend_user_edit', $targetUser)
                ->with('success', 'Lưu dữ liệu thành công ' . (
                    $checkUser->isSuperAdmin() ? '(Đã duyệt)' : ($checkUser->is_approve ? '(Chờ duyệt cấp 2)' : '')
                ));
        } catch (\Exception $ex) {
            return back()->withInput()->withErrors(['error' => $ex->getMessage()]);
        }
    }

    public function approve(User $user)
    {
        $checkUser = auth('web')->user();

        if (!($checkUser->is_super_admin || $checkUser->is_approve)) {
            abort(403, 'Bạn không có quyền duyệt dự án.');
        }

        if ($checkUser->is_super_admin) {
            if ($user->status_approve === 'pending_delete') {
                $parent = User::find($user->main_id);
                $user->delete();
                if ($parent) {
                    $parent->delete();
                    $this->removeUserFromScope($parent->id);
                }
                return redirect()->route('backend_user')->with('success', 'Đã duyệt yêu cầu xóa người dùng');
            }

            $user->approval_level = $user->max_approval;
            $user->status_approve = 'approved';
            $user->is_draft = false;

            if ($user->main_id) {
                $parent = User::find($user->main_id);
                if ($parent) {
                    $draftData = $user->toArray();

                    if (isset($draftData['email']) && preg_match('/^(.+)\.draft_\d+$/', $draftData['email'], $matches)) {
                        $draftData['email'] = $matches[1];
                    }
                    $this->removeUserFromScope($user->id);
                    $user->delete();

                    $parent->fill($draftData);

                    $parent->main_id = null;
                    $parent->is_draft = false;
                    $parent->status_approve = 'approved';
                    $parent->approval_level = $parent->max_approval;
                    $parent->save();

                    $user = $parent;
                }
            } else {
                if (preg_match('/^(.+)\.draft_\d+$/', $user->email, $matches)) {
                    $user->email = $matches[1];
                }
                $user->save();
            }
        } elseif ($checkUser->is_approve) {
            if ($user->approval_level < 1) {
                $user->approval_level = 1;
                if ($user->status_approve !== 'pending_delete') {
                    $user->status_approve = 'pending';
                }
            }
            $user->save();
        }

        return redirect()
            ->route('backend_user_edit', ['user' => $user->id])
            ->with('success', 'Duyệt người dùng thành công ' . ($checkUser->is_super_admin ? '(Đã duyệt)' : '(Chờ duyệt cấp 2)'));
    }
    public function reject(User $user)
    {
        $checkUser = auth('web')->user();

        if (!($checkUser->is_super_admin || $checkUser->is_approve)) {
            abort(403, 'Bạn không có quyền từ chối duyệt user.');
        }
        // $user->delete();
        $user->status_approve = 'rejected';
        $user->save();

        return redirect()
            ->route('backend_user')
            ->with('success', 'Từ chối duyệt user thành công');
    }

    public function delete(Request $request, $id)
    {
        if (!Gate::allows('user/delete')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        if (Auth::id() == $id || $id == User::ROOT_ADMIN_ID) {
            abort(403);
        }

        $targetUser = User::find($id);
        if (!$targetUser) {
            return redirect()->to(route('backend_user'))->with('error', 'User không tồn tại');
        }

        $user = auth('web')->user();

        if ($targetUser->is_super_admin && !$user->isSuperAdmin()) {
            abort(403, 'Chỉ Quản trị tối cao mới được xóa tài khoản Super Admin.');
        }

        if ($user->is_super_admin || $user->hasPermission('group')) {
            if ($targetUser->is_draft) {
                 $targetUser->delete();
                 return redirect()->to(route('backend_user'))->with('success', 'Xóa bản nháp thành công');
            }
            $this->user->destroy($id);
            $this->removeUserFromScope($id);
            return redirect()->to(route('backend_user'))->with('success', 'Xóa user thành công');
        } else {
            if ($targetUser->status_approve === 'pending' || $targetUser->status_approve === 'rejected') {
                $targetUser->delete();
                return redirect()->to(route('backend_user'))->with('success', 'Xóa user/bản nháp thành công');
            } else {
                $draft = $targetUser->draft;
                if ($draft) {
                    $draft->status_approve = 'pending_delete';
                    $draft->approval_level = $user->is_approve ? 1 : 0;
                    $draft->save();
                } else {
                    $draft = $targetUser->replicate();
                    $draft->main_id = $targetUser->id;
                    $draft->is_draft = true;
                    $draft->status_approve = 'pending_delete';
                    $draft->approval_level = $user->is_approve ? 1 : 0;
                    $draft->email = $draft->email . '.draft_' . time();
                    $draft->save();
                    
                    $this->addUserToScope($user, $draft->id);
                }
                return redirect()->to(route('backend_user'))->with('success', 'Yêu cầu xóa user đã được gửi để duyệt');
            }
        }
    }
    protected function addUserToScope($user, $userId)
    {
        $group = Group::find($user->group_id);
        if (!$group) return;

        $scopeData = $group->scope_data ?? [];
        $resource = 'user';

        // Nếu scope đang rỗng (= toàn quyền xem/sửa tất cả user) thì KHÔNG thêm ID vào,
        // tránh biến full-scope thành chỉ quản lý được đúng 1 user vừa tạo!
        if (empty($scopeData[$resource]) || !is_array($scopeData[$resource])) {
            return;
        }

        if (!in_array((string)$userId, $scopeData[$resource])) {
            $scopeData[$resource][] = (string)$userId;
            $group->scope_data = $scopeData;
            $group->save();
        }
    }

    protected function removeUserFromScope($userId)
    {
        $groups = Group::whereJsonContains('scope_data->user', (string)$userId)->get();

        foreach ($groups as $group) {
            $scopeData = $group->scope_data ?? [];
    
            if (!isset($scopeData['user']) || !is_array($scopeData['user'])) {
                continue;
            }

            if (empty($scopeData['user'])) {
                continue;
            }

            $scopeData['user'] = array_values(array_filter(
                $scopeData['user'],
                fn($id) => (string)$id !== (string)$userId
            ));
    
            $group->scope_data = $scopeData;
            $group->save();
        }
    }
}

