@extends('frontend.index')

@section('content')
    <div class="page__content">

        @guest('guest') {{-- nếu chưa login bằng guard guest --}}
            <div class="container" style="padding-top: 140px; padding-bottom: 100px; min-height: 60vh;">
                <div class="alert alert-warning text-center mx-auto shadow-sm" style="max-width: 560px; padding: 24px 28px; border-radius: 12px;">
                    <div class="mb-2" style="font-size: 16px; font-weight: 600;">
                        {!! __('app.login_required') !!}
                    </div>
                </div>
            </div>
        @endguest

        @auth('guest') {{-- nếu đã login --}}
            <!-- main content-->
            <article class="banner d-block px-0">
                <img class="banner__bg" src="{{ asset('images/banner-project.jpg') }}" alt="">
            </article>
            <section class="acc-info mb-60" style="padding-bottom: 60px;">
                <div class="container">
                    <div class="acc-info__header">
                        <div class="acc-info__left">
                            <div class="acc-info__avatar">
                                <img id="avatarPreview"
                                    src="{{ optional($user)->avatar ? asset('storage/' . $user->avatar) : asset('images/avatar-placeholder.png') }}"
                                    alt="avatar" />
                            </div>
                            <label class="upload-img acc-info__upload"><i class="fal fa-camera"></i>
                                <input id="avatarInput" type="file" accept="image/png, image/jpeg" />
                            </label>
                        </div>
                        <div class="acc-info__right">
                            <div class="acc-info__name">{{$user->name ?? ''}}</div>
                            <div class="acc-info__phone">
                                <i class="fal fa-phone me-2"></i>
                                <a href="tel:{{$user->phone ?? ''}}">{{$user->phone ?? ''}}</a>
                            </div>
                        </div>
                    </div>

                    {{-- Form chỉnh sửa thông tin --}}
                    <form class="acc-info__form" action="{{route('guest_update_account')}}" method="post">
                        @csrf
                        <!-- input hidden để submit avatar -->
                        <input type="hidden" name="avatar" id="avatarHidden">

                        {{-- Hiển thị lỗi validate --}}
                        @if($errors->any())
                            <div class="alert alert-danger mb-3 position-relative">
                                <ul class="mb-0" style="list-style: none; padding-left: 0;">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close position-absolute top-0 end-0 mt-2 me-2" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif
                        @if(session('success'))
                            <div class="alert alert-success mb-3 position-relative">
                                {{ session('success') }}
                                <button type="button" class="btn-close position-absolute top-0 end-0 mt-2 me-2" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <div class="row gx-4 gy-30">
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">{{ __('app.full_name') }}</label>
                                <input class="form-control" type="text" name="name"
                                    value="{{ old('name', $user->name ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">{{ __('app.email_address') }}</label>
                                <input class="form-control" type="email" name="email"
                                    value="{{ old('email', $user->email ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">{{ __('app.phone_number') }}</label>
                                <input class="form-control" type="text" name="phone"
                                    value="{{ old('phone', $user->phone ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">CCCD / Hộ chiếu</label>
                                <input class="form-control" type="text" name="identification_number"
                                    value="{{ old('identification_number', $user->identification_number ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">{{ __('app.nationality') }}</label>
                                <select class="form-control" name="nation_id">
                                    <option value="">{{ __('app.choice_nationality') }}</option>
                                    @if(isset($nations))
                                        @foreach ($nations as $n)
                                            <option value="{{ $n->id }}" {{ old('nation_id', $user->nation_id) == $n->id ? 'selected' : '' }}>{{ $n->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">{{ __('app.address') }}</label>
                                <input class="form-control" type="text" name="address"
                                    value="{{ old('address', $user->address ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">Tên tổ chức / Doanh nghiệp</label>
                                <input class="form-control" type="text" name="organization_name"
                                    value="{{ old('organization_name', $user->organization_name ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">Mã số thuế</label>
                                <input class="form-control" type="text" name="tax_code"
                                    value="{{ old('tax_code', $user->tax_code ?? '') }}">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">{{ __('app.password') }}</label>
                                <input class="form-control" type="password" name="password" placeholder="Bỏ trống nếu không đổi">
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label">Vốn đầu tư dự kiến</label>
                                <select class="form-control" name="expected_capital">
                                    @php
                                        $capVal = old('expected_capital', $user->expected_capital ?? '');
                                        $capitalOptions = [
                                            '' => '-- Chọn quy mô vốn dự kiến --',
                                            'under_50b' => 'Dưới 50 tỷ VNĐ',
                                            '50b_200b' => '50 – 200 tỷ VNĐ',
                                            '200b_500b' => '200 – 500 tỷ VNĐ',
                                            '500b_1000b' => '500 – 1.000 tỷ VNĐ',
                                            'over_1000b' => 'Trên 1.000 tỷ VNĐ',
                                        ];
                                    @endphp
                                    @foreach($capitalOptions as $k => $lbl)
                                        <option value="{{ $k }}" {{ $capVal === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 col-xl-8">
                                <label class="form-label mb-1">Địa bàn mục tiêu</label>
                                <div class="position-relative">
                                    <div id="selected-tags-target_districts"
                                        class="form-control d-flex flex-wrap align-items-center px-2 py-2 mb-1 bg-white"
                                        onclick="toggleDropdown_target_districts()"
                                        style="min-height: 45px; cursor: pointer; gap: 5px;">
                                        <span class="text-muted small">Tìm kiếm và chọn quận/huyện/thị xã mục tiêu...</span>
                                    </div>
                                    <div id="dropdown_target_districts" class="border rounded shadow bg-white position-absolute w-100"
                                        style="z-index: 9998; display: none; max-height: 220px; overflow-y: auto;">
                                        <div class="mb-2 px-2 pt-2">
                                            <input type="text" class="form-control form-control-sm" placeholder="Tìm quận/huyện..."
                                                oninput="filterOptions_target_districts(this.value)">
                                        </div>
                                        <div id="dropdown-options-target_districts" class="px-2 pb-2 text-start">
                                            @php
                                                $selectedDistricts = old('target_districts', $user->target_districts ?? []);
                                                if (!is_array($selectedDistricts)) $selectedDistricts = [];
                                            @endphp
                                            @if(isset($districts) && count($districts) > 0)
                                                @foreach ($districts as $district)
                                                    <div class="form-check text-start d-flex align-items-center mb-1">
                                                        <input type="checkbox" class="form-check-input custom-large me-2 flex-shrink-0" name="target_districts[]"
                                                            value="{{ $district['name'] }}" id="district_{{ $district['id'] }}"
                                                            onchange="updateTags_target_districts()" style="margin-top: 0;"
                                                            {{ in_array($district['name'], $selectedDistricts) ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="district_{{ $district['id'] }}">{{ $district['name'] }}</label>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label mb-1">Lĩnh vực quan tâm</label>
                                <div class="position-relative">
                                    <div id="selected-tags-interested_sectors"
                                        class="form-control d-flex flex-wrap align-items-center px-2 py-2 mb-1 bg-white"
                                        onclick="toggleDropdown_interested_sectors()"
                                        style="min-height: 45px; cursor: pointer; gap: 5px;">
                                        <span class="text-muted small">Tìm kiếm và chọn lĩnh vực quan tâm...</span>
                                    </div>
                                    <div id="dropdown_interested_sectors" class="border rounded shadow bg-white position-absolute w-100"
                                        style="z-index: 9999; display: none; max-height: 220px; overflow-y: auto;">
                                        <div class="mb-2 px-2 pt-2">
                                            <input type="text" class="form-control form-control-sm" placeholder="Tìm kiếm..."
                                                oninput="filterOptions_interested_sectors(this.value)">
                                        </div>
                                        <div id="dropdown-options-interested_sectors" class="px-2 pb-2 text-start">
                                            @php
                                                $selectedSectors = old('interested_sectors', $user->interested_sectors ?? []);
                                                if (!is_array($selectedSectors)) $selectedSectors = [];
                                            @endphp
                                            @if(isset($industries) && count($industries) > 0)
                                                @foreach ($industries as $industry)
                                                    <div class="form-check text-start d-flex align-items-center mb-1">
                                                        <input type="checkbox" class="form-check-input custom-large me-2 flex-shrink-0" name="interested_sectors[]"
                                                            value="{{ $industry['id'] }}" id="industry_{{ $industry['id'] }}"
                                                            onchange="updateTags_interested_sectors()" style="margin-top: 0;"
                                                            {{ in_array($industry['id'], $selectedSectors) ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="industry_{{ $industry['id'] }}">{{ $industry['name'] }}</label>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Cài đặt thông báo (Email & Push Notification trình duyệt) - Module B1 --}}
                        @php
                            $notifyEmail = old('notify_email', $user->getNotificationPreference('email_enabled', true));
                            $notifyPush = old('notify_browser_push', $user->getNotificationPreference('browser_push_enabled', false));
                            $notifyProjectUpdates = old('notify_project_updates', $user->getNotificationPreference('project_updates', true));
                        @endphp
                        <div class="card border rounded-3 mt-4 shadow-sm">
                            <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <h5 class="mb-0 fw-bold text-primary" style="font-size: 16px;">
                                    <i class="fas fa-bell me-2"></i>Cài đặt thông báo (Email &amp; Push trình duyệt)
                                </h5>
                                <span id="browserPushPermissionBadge" class="badge bg-secondary">Đang kiểm tra trình duyệt...</span>
                            </div>
                            <div class="card-body">
                                <div class="row gy-3">
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="notify_email" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="notifyEmailSwitch" name="notify_email" value="1" {{ $notifyEmail ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="notifyEmailSwitch">Nhận thông báo qua Email</label>
                                            <div class="text-muted small">Gửi email khi dự án bạn quan tâm (bookmark) cập nhật pháp lý hoặc trạng thái mới.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="notify_project_updates" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="notifyProjectUpdatesSwitch" name="notify_project_updates" value="1" {{ $notifyProjectUpdates ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="notifyProjectUpdatesSwitch">Cập nhật dự án quan tâm</label>
                                            <div class="text-muted small">Hiển thị thông báo ngay trong chuông thông báo trên Cổng khi có thay đổi mới.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-12 pt-2 border-top">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                                            <div class="form-check form-switch">
                                                <input type="hidden" name="notify_browser_push" value="0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="notifyBrowserPushSwitch" name="notify_browser_push" value="1" {{ $notifyPush ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="notifyBrowserPushSwitch">Nhận thông báo đẩy trên trình duyệt (Browser Push Notification)</label>
                                                <div class="text-muted small">Hiển thị thông báo trực tiếp trên màn hình máy tính/điện thoại ngay khi có cập nhật mới.</div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" id="btnEnableBrowserPush" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-bell me-1"></i>Cấp quyền trình duyệt
                                                </button>
                                                <button type="button" id="btnTestBrowserPush" class="btn btn-outline-success btn-sm">
                                                    <i class="fas fa-paper-plane me-1"></i>Gửi thông báo thử
                                                </button>
                                            </div>
                                        </div>
                                        <div id="browserPushFeedback" class="small mt-2 text-muted"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-30">
                            <button class="button" type="submit">{{ __('app.edit') }}</button>
                        </div>
                    </form>

                    {{-- Quyền xóa tài khoản & dữ liệu cá nhân theo Nghị định 13/2023/NĐ-CP - Module B1 --}}
                    <div class="card border-danger mt-5 shadow-sm">
                        <div class="card-header bg-danger bg-opacity-10 py-3">
                            <h5 class="mb-0 fw-bold text-danger" style="font-size: 16px;">
                                <i class="fas fa-user-shield me-2"></i>Quyền xóa dữ liệu cá nhân &amp; Xóa tài khoản (Nghị định 13/2023/NĐ-CP)
                            </h5>
                        </div>
                        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div style="max-width: 720px;">
                                <p class="mb-1 text-dark">
                                    Theo <strong>Điều 16 Nghị định 13/2023/NĐ-CP</strong> về bảo vệ dữ liệu cá nhân, bạn có quyền yêu cầu xóa vĩnh viễn tài khoản và toàn bộ dữ liệu cá nhân khỏi hệ thống bất cứ lúc nào.
                                </p>
                                <p class="mb-0 text-muted small">
                                    Dữ liệu sẽ bị xóa vĩnh viễn và không thể khôi phục bao gồm: hồ sơ cá nhân, ảnh đại diện, danh sách dự án quan tâm (bookmark), lịch sử tra cứu, các phiên so sánh dự án và thông báo.
                                </p>
                            </div>
                            <button type="button" class="btn btn-outline-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#deleteAccountNd13Modal">
                                <i class="fas fa-trash-alt me-1"></i>Yêu cầu xóa tài khoản
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Modal xác nhận xóa tài khoản theo NĐ 13/2023/NĐ-CP --}}
            <div class="modal fade" id="deleteAccountNd13Modal" tabindex="-1" aria-labelledby="deleteAccountNd13Label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-danger">
                        <form action="{{ route('guest_delete_account') }}" method="POST">
                            @csrf
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title fw-bold" id="deleteAccountNd13Label">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Xác nhận xóa tài khoản (NĐ 13/2023/NĐ-CP)
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="alert alert-warning small mb-3">
                                    <strong>Lưu ý quan trọng:</strong> Toàn bộ dữ liệu cá nhân, bookmark, lịch sử xem và phiên so sánh của bạn sẽ bị xóa vĩnh viễn và <strong>không thể khôi phục</strong>.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="deleteReasonInput">Lý do xóa tài khoản (không bắt buộc)</label>
                                    <textarea class="form-control" id="deleteReasonInput" name="delete_reason" rows="2" maxlength="500" placeholder="Ví dụ: Không còn nhu cầu sử dụng, yêu cầu xóa dữ liệu cá nhân..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="confirmDeleteTextInput">
                                        Nhập chính xác cụm từ <code class="text-danger fw-bold">XOA TAI KHOAN</code> để xác nhận:
                                    </label>
                                    <input type="text" class="form-control" id="confirmDeleteTextInput" name="confirm_text" required autocomplete="off" placeholder="XOA TAI KHOAN">
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirmNd13Check" name="confirm_nd13" value="1" required>
                                    <label class="form-check-label small" for="confirmNd13Check">
                                        Tôi xác nhận thực hiện quyền xóa dữ liệu cá nhân theo Nghị định 13/2023/NĐ-CP và đồng ý xóa vĩnh viễn tài khoản này.
                                    </label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy bỏ</button>
                                <button type="submit" class="btn btn-danger btn-sm fw-bold">
                                    <i class="fas fa-trash-alt me-1"></i>Xóa vĩnh viễn tài khoản
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <section class="section section--bg-pattern">
                <div class="container">
                    <div class="features-slider">
                        <div class="features-slider__container swiper-container">
                          <div class="swiper-wrapper">
                            @php
                                $locale = app()->getLocale();
                            @endphp

                            @foreach ($setting['features'] as $item)
                                <div class="swiper-slide">
                                    <div class="counter">
                                        <div class="counter__item">
                                            <div class="counter__number">
                                                {{ $item['title'][$locale] ?? $item['title']['vi'] ?? '0' }}
                                            </div>
                                            <div class="counter__title">
                                                {{ $item['content'][$locale] ?? $item['content']['vi'] ?? '' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                          </div>
                        </div>
                      </div>
                </div>
            </section>

        @endauth
    </div>
@endsection

@push('bottom')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const avatarInput = document.getElementById('avatarInput');
        const avatarPreview = document.getElementById('avatarPreview');
        const avatarHidden = document.getElementById('avatarHidden');

        if (avatarInput) {
            avatarInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        const result = e.target.result;
                        avatarPreview.src = result;
                        avatarHidden.value = result;
                    }
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Khởi tạo hiển thị tags lĩnh vực quan tâm và địa bàn mục tiêu ngay khi load trang
        if (typeof updateTags_interested_sectors === 'function') {
            updateTags_interested_sectors();
        }
        if (typeof updateTags_target_districts === 'function') {
            updateTags_target_districts();
        }

        // Quản lý Browser Push Notification (Module B1)
        const permBadge = document.getElementById('browserPushPermissionBadge');
        const pushSwitch = document.getElementById('notifyBrowserPushSwitch');
        const btnEnablePush = document.getElementById('btnEnableBrowserPush');
        const btnTestPush = document.getElementById('btnTestBrowserPush');
        const pushFeedback = document.getElementById('browserPushFeedback');
        const prefUrl = @json(route('guest_notification_preferences'));
        const csrfToken = @json(csrf_token());

        function syncPushBadge() {
            if (!permBadge) return;
            if (!('Notification' in window)) {
                permBadge.className = 'badge bg-danger';
                permBadge.textContent = 'Trình duyệt không hỗ trợ Push';
                if (btnEnablePush) btnEnablePush.disabled = true;
                if (btnTestPush) btnTestPush.disabled = true;
                return;
            }
            const perm = Notification.permission;
            if (perm === 'granted') {
                permBadge.className = 'badge bg-success';
                permBadge.textContent = 'Trình duyệt: Đã cấp quyền';
            } else if (perm === 'denied') {
                permBadge.className = 'badge bg-danger';
                permBadge.textContent = 'Trình duyệt: Đã chặn thông báo';
            } else {
                permBadge.className = 'badge bg-warning text-dark';
                permBadge.textContent = 'Trình duyệt: Chưa cấp quyền';
            }
        }

        function savePushPrefAsync(enabled) {
            fetch(prefUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ browser_push_enabled: enabled })
            })
            .then(r => r.json())
            .then(res => {
                if (pushFeedback && res.message) {
                    pushFeedback.className = 'small mt-2 ' + (res.success ? 'text-success' : 'text-danger');
                    pushFeedback.textContent = res.message;
                }
            })
            .catch(() => {});
        }

        syncPushBadge();

        if (btnEnablePush) {
            btnEnablePush.addEventListener('click', function () {
                if (!('Notification' in window)) return;
                Notification.requestPermission().then(function (permission) {
                    syncPushBadge();
                    if (permission === 'granted') {
                        if (pushSwitch) pushSwitch.checked = true;
                        savePushPrefAsync(true);
                        new Notification('Bản đồ đầu tư Hà Nội', {
                            body: 'Bạn đã bật thành công thông báo đẩy trên trình duyệt!',
                            icon: @json(asset('images/favicon.png'))
                        });
                    } else if (permission === 'denied' && pushFeedback) {
                        pushFeedback.className = 'small mt-2 text-danger';
                        pushFeedback.textContent = 'Trình duyệt đang chặn thông báo. Vui lòng mở biểu tượng ổ khóa cạnh thanh địa chỉ để cho phép.';
                    }
                });
            });
        }

        if (pushSwitch) {
            pushSwitch.addEventListener('change', function () {
                const wantEnable = this.checked;
                if (wantEnable && ('Notification' in window) && Notification.permission === 'default') {
                    Notification.requestPermission().then(function (permission) {
                        syncPushBadge();
                        if (permission === 'granted') {
                            savePushPrefAsync(true);
                        } else {
                            pushSwitch.checked = false;
                            savePushPrefAsync(false);
                        }
                    });
                } else {
                    savePushPrefAsync(wantEnable);
                }
            });
        }

        if (btnTestPush) {
            btnTestPush.addEventListener('click', function () {
                if (!('Notification' in window)) return;
                if (Notification.permission !== 'granted') {
                    Notification.requestPermission().then(function (permission) {
                        syncPushBadge();
                        if (permission === 'granted') {
                            new Notification('Thông báo thử — Bản đồ đầu tư Hà Nội', {
                                body: 'Thông báo đẩy trên trình duyệt đang hoạt động bình thường.'
                            });
                        }
                    });
                    return;
                }
                new Notification('Thông báo thử — Bản đồ đầu tư Hà Nội', {
                    body: 'Thông báo đẩy trên trình duyệt đang hoạt động bình thường.'
                });
            });
        }
    });

    window.toggleDropdown_target_districts = function() {
        const el = document.getElementById('dropdown_target_districts');
        if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
    };

    window.updateTags_target_districts = function() {
        const checkboxes = document.querySelectorAll('#dropdown-options-target_districts .form-check input[type="checkbox"]');
        const container = document.getElementById('selected-tags-target_districts');
        if (!container) return;
        container.innerHTML = '';

        const selectedLabels = [];
        checkboxes.forEach((checkbox) => {
            if (checkbox.checked) {
                const label = document.querySelector('label[for="' + checkbox.id + '"]').innerText;
                selectedLabels.push({ value: checkbox.value, label: label });
            }
        });

        if (selectedLabels.length === 0) {
            container.innerHTML = '<span class="text-muted small">Tìm kiếm và chọn quận/huyện/thị xã mục tiêu...</span>';
        } else {
            selectedLabels.forEach(item => {
                const span = document.createElement('span');
                span.className = 'badge bg-info text-dark d-flex align-items-center px-2 py-2 rounded-pill';
                span.style.maxWidth = '100%';
                span.innerHTML = `
                    <span class="text-truncate" style="max-width: 100%;">${item.label}</span>
                    <button type="button" class="ms-2 flex-shrink-0 bg-transparent border-0 text-dark" style="font-size: 1rem; line-height: 1;"
                        onclick="removeTag_target_districts('${item.value.replace(/'/g, "\\'")}', event)">
                        &times;
                    </button>
                `;
                container.appendChild(span);
            });
        }
    };

    window.removeTag_target_districts = function(value, event) {
        event.stopPropagation();
        const checkbox = Array.from(document.querySelectorAll('#dropdown-options-target_districts .form-check input[type="checkbox"]'))
            .find(cb => cb.value === value);
        if (checkbox) {
            checkbox.checked = false;
            updateTags_target_districts();
        }
    };

    window.filterOptions_target_districts = function(keyword) {
        const lowerKeyword = keyword.toLowerCase();
        const options = document.querySelectorAll('#dropdown-options-target_districts .form-check');
        options.forEach(option => {
            const label = option.querySelector('label').innerText.toLowerCase();
            option.style.display = label.includes(lowerKeyword) ? 'block' : 'none';
        });
    };

    window.toggleDropdown_interested_sectors = function() {
        const el = document.getElementById('dropdown_interested_sectors');
        el.style.display = el.style.display === 'none' ? 'block' : 'none';
    }

    window.updateTags_interested_sectors = function() {
        const checkboxes = document.querySelectorAll('#dropdown-options-interested_sectors .form-check input[type="checkbox"]');
        const container = document.getElementById('selected-tags-interested_sectors');
        if (!container) return;
        container.innerHTML = '';

        let selectedCount = 0;
        const selectedLabels = [];

        checkboxes.forEach((checkbox) => {
            if (checkbox.checked) {
                selectedCount++;
                const label = document.querySelector('label[for="' + checkbox.id + '"]').innerText;
                selectedLabels.push({ value: checkbox.value, label: label });
            }
        });

        if (selectedCount === 0) {
            container.innerHTML = '<span class="text-muted small">Tìm kiếm và chọn lĩnh vực quan tâm...</span>';
        } else {
            selectedLabels.forEach(item => {
                const span = document.createElement('span');
                span.className = 'badge bg-primary text-white d-flex align-items-center px-2 py-2 rounded-pill';
                span.style.maxWidth = '100%';
                span.innerHTML = `
                    <span class="text-truncate" style="max-width: 100%;">${item.label}</span>
                    <button type="button" class="ms-2 flex-shrink-0 bg-transparent border-0 text-white" style="font-size: 1rem; line-height: 1;"
                        onclick="removeTag_interested_sectors('${item.value}', event)">
                        &times;
                    </button>
                `;
                container.appendChild(span);
            });
        }
    }

    window.removeTag_interested_sectors = function(value, event) {
        event.stopPropagation();
        const checkbox = Array.from(document.querySelectorAll('#dropdown-options-interested_sectors .form-check input[type="checkbox"]'))
            .find(cb => cb.value === value);
        if (checkbox) {
            checkbox.checked = false;
            updateTags_interested_sectors();
        }
    }

    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('dropdown_interested_sectors');
        const tags = document.getElementById('selected-tags-interested_sectors');
        if (dropdown && tags && !dropdown.contains(e.target) && !tags.contains(e.target)) {
            dropdown.style.display = 'none';
        }
        const distDropdown = document.getElementById('dropdown_target_districts');
        const distTags = document.getElementById('selected-tags-target_districts');
        if (distDropdown && distTags && !distDropdown.contains(e.target) && !distTags.contains(e.target)) {
            distDropdown.style.display = 'none';
        }
    });

    window.filterOptions_interested_sectors = function(keyword) {
        const lowerKeyword = keyword.toLowerCase();
        const options = document.querySelectorAll('#dropdown-options-interested_sectors .form-check');
        options.forEach(option => {
            const label = option.querySelector('label').innerText.toLowerCase();
            option.style.display = label.includes(lowerKeyword) ? 'block' : 'none';
        });
    }
</script>
@endpush
