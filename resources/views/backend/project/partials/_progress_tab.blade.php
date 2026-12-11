<style>
    .cms-prog-wrap {
        font-size: 14px;
        color: #1e293b;
    }
    .cms-prog-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding-bottom: 14px;
        margin-bottom: 16px;
        border-bottom: 1px solid #e2e8f0;
    }
    .cms-prog-switch-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .cms-prog-lang-group .btn.active {
        background: #2563eb;
        color: #fff;
        border-color: #2563eb;
    }
    .cms-prog-grid {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 991.98px) {
        .cms-prog-grid {
            grid-template-columns: 1fr;
        }
    }
    .cms-prog-list-card,
    .cms-prog-editor-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px;
    }
    .cms-prog-ms-item {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 40px;
        padding: 8px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        margin-bottom: 8px;
        background: #fff;
        cursor: pointer;
        position: relative;
        overflow: hidden;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .cms-prog-ms-item:hover {
        background: #f8fafc;
    }
    .cms-prog-ms-item.is-active {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .cms-prog-ms-item.is-hidden-ms {
        opacity: 0.52;
        background: #f8fafc;
    }
    .cms-prog-ms-item.is-hidden-ms .cms-prog-ms-name {
        color: #64748b;
    }
    .cms-prog-ms-checkbox {
        width: 16px;
        height: 16px;
        cursor: pointer;
        flex-shrink: 0;
        accent-color: #2563eb;
    }
    .cms-prog-ms-item.is-dragging {
        opacity: 0.45;
        border-style: dashed;
    }
    .cms-prog-drag-handle {
        color: #94a3b8;
        cursor: grab;
        padding: 0 2px;
    }
    .cms-prog-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        flex-shrink: 0;
        display: inline-block;
    }
    .cms-prog-dot--done { background: #16A34A; }
    .cms-prog-dot--doing { background: #F59E0B; }
    .cms-prog-dot--todo { background: #ffffff; border: 2px solid #94A3B8; }
    .cms-prog-ms-order {
        font-weight: 700;
        color: #64748b;
        min-width: 18px;
        font-size: 13px;
    }
    .cms-prog-ms-name {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-weight: 500;
    }
    .cms-prog-ms-count {
        font-size: 11px;
        color: #64748b;
        background: #f1f5f9;
        padding: 2px 7px;
        border-radius: 999px;
        white-space: nowrap;
        transition: opacity 0.18s ease, transform 0.18s ease;
    }
    .cms-prog-ms-del {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%) translateX(28px);
        opacity: 0;
        pointer-events: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border: none;
        border-radius: 6px;
        background: #fee2e2;
        color: #dc2626;
        cursor: pointer;
        padding: 0;
        transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease, background-color 0.15s ease;
    }
    .cms-prog-ms-del:hover {
        background: #fecaca;
    }
    .cms-prog-ms-item:hover .cms-prog-ms-count,
    .cms-prog-ms-item.is-deleting .cms-prog-ms-count {
        opacity: 0;
        transform: translateX(-8px);
    }
    .cms-prog-ms-item:hover .cms-prog-ms-del,
    .cms-prog-ms-item.is-deleting .cms-prog-ms-del {
        transform: translateY(-50%) translateX(0);
        opacity: 1;
        pointer-events: auto;
    }
    .cms-prog-status-btns {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .cms-prog-status-btn {
        border-radius: 6px;
        padding: 6px 14px;
        font-size: 13px;
        font-weight: 600;
        border: 1.5px solid #cbd5e1;
        background: #fff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cms-prog-status-btn[data-status="done"].is-selected {
        background: #16A34A;
        border-color: #16A34A;
        color: #fff;
    }
    .cms-prog-status-btn[data-status="doing"].is-selected {
        background: #F59E0B;
        border-color: #F59E0B;
        color: #fff;
    }
    .cms-prog-status-btn[data-status="todo"].is-selected {
        background: #64748B;
        border-color: #64748B;
        color: #fff;
    }
    .cms-prog-exp-box {
        background: #FFFBEB;
        border: 1.5px solid #F59E0B;
        border-radius: 8px;
        padding: 12px 14px;
        margin-top: 14px;
    }
    .cms-prog-exp-box.is-error {
        border-color: #DC2626 !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.18);
    }
    .cms-prog-item-row {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .cms-prog-mini-status {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #475569;
        border-radius: 4px;
        padding: 3px 9px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .cms-prog-mini-status[data-status="done"].is-selected {
        background: #16A34A;
        border-color: #16A34A;
        color: #fff;
    }
    .cms-prog-mini-status[data-status="doing"].is-selected {
        background: #F59E0B;
        border-color: #F59E0B;
        color: #fff;
    }
    .cms-prog-mini-status[data-status="todo"].is-selected {
        background: #64748B;
        border-color: #64748B;
        color: #fff;
    }
</style>

<div class="cms-prog-wrap" id="cmsProgressRoot"
     data-project-id="{{ $project->id }}"
     data-get-url="{{ route('cms_api_project_progress_show', $project->id) }}"
     data-put-url="{{ route('cms_api_project_progress_update', $project->id) }}"
     data-csrf="{{ csrf_token() }}">

    {{-- Thanh tiêu đề & công tắc bật/tắt + nút Lưu & xuất bản --}}
    <div class="cms-prog-topbar">
        <div class="cms-prog-switch-wrap">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="cmsProgEnabled">
                <label class="custom-control-label font-weight-bold" for="cmsProgEnabled">Hiển thị tiến độ</label>
            </div>
            <span class="text-muted small" id="cmsProgMeta"></span>
        </div>

        <div class="d-flex align-items-center" style="gap: 10px;">
            <div class="btn-group btn-group-sm cms-prog-lang-group" role="group">
                <button type="button" class="btn btn-outline-secondary active" data-prog-lang="vi">Tiếng Việt</button>
                <button type="button" class="btn btn-outline-secondary" data-prog-lang="en">Tiếng Anh</button>
            </div>
            @php
                $isProgressSuperAdmin = auth('web')->check() && auth('web')->user()->is_super_admin;
            @endphp
            <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="cmsProgSaveBtn">
                <i class="fas fa-save mr-1"></i> {{ $isProgressSuperAdmin ? 'Lưu & xuất bản' : 'Lưu & gửi duyệt' }}
            </button>
        </div>
    </div>

    <div id="cmsProgAlert" class="alert d-none" role="alert"></div>

    {{-- Thuyết minh tiến độ dự án --}}
    <div class="form-group mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="cmsProgNote" class="font-weight-bold mb-0">
                Thuyết minh tiến độ dự án (<span class="cms-prog-lang-label">VI</span>)
            </label>
            <small class="text-muted"><span id="cmsProgNoteCount">0</span> / 3.000</small>
        </div>
        <textarea id="cmsProgNote" class="form-control" rows="3" maxlength="3000"
            placeholder="Nhập tóm tắt tình hình triển khai dự án (văn bản thuần, có thể xuống dòng)..."></textarea>
    </div>

    {{-- Bố cục 2 cột: Danh sách mốc (trái) & Sửa mốc (phải) --}}
    <div class="cms-prog-grid">
        <div class="cms-prog-list-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong style="font-size: 13.5px;">Danh sách mốc (<span id="cmsProgVisibleCount">0</span>/<span id="cmsProgCount">0</span> hiện)</strong>
                <small class="text-muted">Tích chọn để hiển thị</small>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <button type="button" class="btn btn-link btn-sm p-0 mr-2" id="cmsProgCheckAllBtn" style="font-size:12px;">Chọn tất cả</button>
                    <button type="button" class="btn btn-link btn-sm p-0 text-secondary" id="cmsProgUncheckAllBtn" style="font-size:12px;">Bỏ chọn hết</button>
                </div>
                <small class="text-muted" style="font-size:11.5px;">Kéo thả sắp xếp</small>
            </div>
            <div id="cmsProgMilestoneList" style="max-height: 540px; overflow-y: auto; padding-right: 2px;"></div>
            <button type="button" class="btn btn-outline-primary btn-sm btn-block mt-2" id="cmsProgAddMilestoneBtn">
                <i class="fas fa-plus mr-1"></i> Thêm mốc
            </button>
        </div>

        <div class="cms-prog-editor-card" id="cmsProgEditorPane">
            <div class="text-muted text-center py-4">
                Bật công tắc <strong>Hiển thị tiến độ</strong> hoặc bấm <strong>+ Thêm mốc</strong> để bắt đầu cấu hình tiến độ dự án.
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function() {
    const root = document.getElementById('cmsProgressRoot');
    if (!root) return;

    const getUrl = root.dataset.getUrl;
    const putUrl = root.dataset.putUrl;
    const csrf   = root.dataset.csrf;

    const state = {
        loaded: false,
        dirty: false,
        lang: 'vi',
        enabled: false,
        note: { vi: '', en: '' },
        updated_at: null,
        published_at: null,
        updater_name: null,
        milestones: [],
        default_templates: [],
        selectedIndex: 0
    };

    const elEnabled   = document.getElementById('cmsProgEnabled');
    const elMeta      = document.getElementById('cmsProgMeta');
    const elAlert     = document.getElementById('cmsProgAlert');
    const elNote      = document.getElementById('cmsProgNote');
    const elNoteCount = document.getElementById('cmsProgNoteCount');
    const elList         = document.getElementById('cmsProgMilestoneList');
    const elCount        = document.getElementById('cmsProgCount');
    const elVisibleCount = document.getElementById('cmsProgVisibleCount');
    const elCheckAll     = document.getElementById('cmsProgCheckAllBtn');
    const elUncheckAll   = document.getElementById('cmsProgUncheckAllBtn');
    const elEditor       = document.getElementById('cmsProgEditorPane');
    const elAddMs     = document.getElementById('cmsProgAddMilestoneBtn');
    const elSaveBtn   = document.getElementById('cmsProgSaveBtn');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showAlert(type, message, withReloadBtn = false) {
        if (window.toastr && !withReloadBtn) {
            if (type === 'success') toastr.success(message);
            else if (type === 'warning') toastr.warning(message);
            else toastr.error(message);
        }
        elAlert.className = 'alert alert-' + type;
        elAlert.innerHTML = escapeHtml(message) + (withReloadBtn
            ? ' <button type="button" class="btn btn-sm btn-outline-dark ml-2" id="cmsProgReloadBtn">Tải lại dữ liệu mới</button>'
            : '');
        if (withReloadBtn) {
            const btn = document.getElementById('cmsProgReloadBtn');
            if (btn) btn.addEventListener('click', () => loadData(true));
        }
    }

    async function confirmAction(title, text, confirmText = 'Đồng ý xoá') {
        if (typeof Swal !== 'undefined') {
            const res = await Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
                cancelButtonText: 'Huỷ'
            });
            return !!res.isConfirmed;
        }
        return false;
    }

    function notifyWarning(title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Đã hiểu'
            });
        } else if (window.toastr) {
            toastr.warning(text);
        }
    }

    function clearAlert() {
        elAlert.className = 'alert d-none';
        elAlert.innerHTML = '';
    }

    function markDirty() {
        state.dirty = true;
    }

    window.addEventListener('beforeunload', function(e) {
        if (state.dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    function formatDateTime(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '';
        const pad = n => String(n).padStart(2, '0');
        return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    function renderMeta() {
        if (state.published_at) {
            elMeta.textContent = 'Xuất bản: ' + formatDateTime(state.published_at) + (state.updater_name ? ' · ' + state.updater_name : '');
        } else {
            elMeta.textContent = 'Chưa xuất bản';
        }
    }

    function renderNote() {
        const val = state.note[state.lang] || '';
        elNote.value = val;
        elNoteCount.textContent = val.length;
        root.querySelectorAll('.cms-prog-lang-label').forEach(el => {
            el.textContent = state.lang.toUpperCase();
        });
    }

    function renderMilestoneList() {
        const visibleCount = state.milestones.filter(m => m.is_visible !== false).length;
        elCount.textContent = state.milestones.length;
        if (elVisibleCount) elVisibleCount.textContent = visibleCount;
        elAddMs.disabled = state.milestones.length >= 30;

        if (state.milestones.length === 0) {
            elList.innerHTML = '<div class="text-muted small py-2 text-center">Chưa có mốc tiến độ nào.</div>';
            return;
        }

        let html = '';
        state.milestones.forEach((m, idx) => {
            const isVis = m.is_visible !== false;
            const nameText = (m.name[state.lang] || m.name.vi || '(Chưa đặt tên)');
            const activeCls = idx === state.selectedIndex ? 'is-active' : '';
            const hiddenCls = isVis ? '' : 'is-hidden-ms';
            const itemCount = Array.isArray(m.items) ? m.items.length : 0;
            html += `
                <div class="cms-prog-ms-item ${activeCls} ${hiddenCls}" draggable="true" data-idx="${idx}">
                    <span class="cms-prog-drag-handle" title="Kéo để đổi thứ tự"><i class="fas fa-grip-vertical"></i></span>
                    <input type="checkbox" class="cms-prog-ms-checkbox js-ms-visible" data-idx="${idx}" ${isVis ? 'checked' : ''} title="Tích để hiển thị mốc này ngoài trang dự án & bản đồ">
                    <span class="cms-prog-dot cms-prog-dot--${m.status || 'todo'}"></span>
                    <span class="cms-prog-ms-order">${idx + 1}.</span>
                    <span class="cms-prog-ms-name" title="${escapeHtml(nameText)}">${escapeHtml(nameText)}</span>
                    <span class="cms-prog-ms-count">${itemCount} mục</span>
                    <button type="button" class="cms-prog-ms-del js-ms-delete" data-idx="${idx}" title="Xoá mốc này">
                        <i class="fas fa-trash-alt" style="font-size: 12px;"></i>
                    </button>
                </div>
            `;
        });
        elList.innerHTML = html;

        // Bind checkbox toggle (không trigger click chọn dòng)
        elList.querySelectorAll('.js-ms-visible').forEach(cb => {
            cb.addEventListener('click', e => e.stopPropagation());
            cb.addEventListener('change', e => {
                const idx = Number(cb.dataset.idx);
                state.milestones[idx].is_visible = cb.checked;
                if (cb.checked && !state.enabled) {
                    state.enabled = true;
                    elEnabled.checked = true;
                }
                markDirty();
                renderMilestoneList();
                if (state.selectedIndex === idx) renderEditor();
            });
        });

        // Bind icon xoá mốc khi hover trên thẻ cột trái
        elList.querySelectorAll('.js-ms-delete').forEach(btn => {
            btn.addEventListener('click', async e => {
                e.stopPropagation();
                const idx = Number(btn.dataset.idx);
                const row = btn.closest('.cms-prog-ms-item');
                const m = state.milestones[idx];
                if (row) row.classList.add('is-deleting');
                if (state.milestones.length <= 1) {
                    notifyWarning(
                        'Không thể xoá mốc cuối cùng',
                        'Nếu muốn ẩn tiến độ dự án, hãy tắt công tắc "Hiển thị tiến độ" ở đầu tab.'
                    );
                    if (row) row.classList.remove('is-deleting');
                    return;
                }
                const ok = await confirmAction(
                    'Xác nhận xoá mốc',
                    'Bạn có chắc muốn xoá mốc "' + (m.name.vi || ('Mốc ' + (idx + 1))) + '" không?'
                );
                if (row) row.classList.remove('is-deleting');
                if (!ok) return;
                state.milestones.splice(idx, 1);
                if (state.selectedIndex >= state.milestones.length) {
                    state.selectedIndex = state.milestones.length - 1;
                }
                markDirty();
                renderMilestoneList();
                renderEditor();
            });
        });

        // Bind click & HTML5 drag-drop
        let dragFromIdx = null;
        elList.querySelectorAll('.cms-prog-ms-item').forEach(row => {
            const idx = Number(row.dataset.idx);
            row.addEventListener('click', () => {
                state.selectedIndex = idx;
                elList.querySelectorAll('.cms-prog-ms-item').forEach(r => {
                    r.classList.toggle('is-active', Number(r.dataset.idx) === idx);
                });
                renderEditor();
            });
            row.addEventListener('dragstart', e => {
                dragFromIdx = idx;
                row.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            row.addEventListener('dragend', () => {
                row.classList.remove('is-dragging');
            });
            row.addEventListener('dragover', e => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
            });
            row.addEventListener('drop', e => {
                e.preventDefault();
                const toIdx = Number(row.dataset.idx);
                if (dragFromIdx === null || dragFromIdx === toIdx) return;
                const [moved] = state.milestones.splice(dragFromIdx, 1);
                state.milestones.splice(toIdx, 0, moved);
                if (state.selectedIndex === dragFromIdx) {
                    state.selectedIndex = toIdx;
                } else if (dragFromIdx < state.selectedIndex && toIdx >= state.selectedIndex) {
                    state.selectedIndex--;
                } else if (dragFromIdx > state.selectedIndex && toIdx <= state.selectedIndex) {
                    state.selectedIndex++;
                }
                markDirty();
                renderMilestoneList();
                renderEditor();
            });
        });
    }

    function renderEditor(highlightExpError = false) {
        if (state.milestones.length === 0) {
            elEditor.innerHTML = '<div class="text-muted text-center py-4">Bật công tắc <strong>Hiển thị tiến độ</strong> hoặc bấm <strong>+ Thêm mốc</strong> để bắt đầu cấu hình tiến độ dự án.</div>';
            return;
        }
        if (state.selectedIndex < 0 || state.selectedIndex >= state.milestones.length) {
            state.selectedIndex = 0;
        }

        const idx = state.selectedIndex;
        const m = state.milestones[idx];
        const lang = state.lang;
        const langUpper = lang.toUpperCase();
        const nameVal = m.name[lang] || '';
        const expVal = m.explanation[lang] || '';
        const isDoing = m.status === 'doing';

        let itemsHtml = '';
        if (!m.items || m.items.length === 0) {
            itemsHtml = '<div class="text-muted small font-italic mb-2">Chưa có nội dung con nào cho mốc này.</div>';
        } else {
            m.items.forEach((item, iIdx) => {
                const cVal = item.content[lang] || '';
                itemsHtml += `
                    <div class="cms-prog-item-row" data-item-idx="${iIdx}">
                        <div class="form-row align-items-center mb-2">
                            <div class="col-md-8 mb-1 mb-md-0">
                                <input type="text" class="form-control form-control-sm js-item-content"
                                    maxlength="500" value="${escapeHtml(cVal)}"
                                    placeholder="Nội dung con (${langUpper}, tối đa 500 ký tự)...">
                            </div>
                            <div class="col-md-3 mb-1 mb-md-0">
                                <input type="text" class="form-control form-control-sm js-item-time"
                                    maxlength="7" value="${escapeHtml(item.time_label || '')}"
                                    placeholder="MM/YYYY">
                            </div>
                            <div class="col-md-1 text-right">
                                <button type="button" class="btn btn-outline-danger btn-sm js-item-delete" title="Xoá nội dung này">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <small class="text-muted mr-1">Trạng thái:</small>
                            <button type="button" class="cms-prog-mini-status ${item.status === 'done' ? 'is-selected' : ''}" data-status="done">Hoàn thành</button>
                            <button type="button" class="cms-prog-mini-status ${item.status === 'doing' ? 'is-selected' : ''}" data-status="doing">Đang triển khai</button>
                            <button type="button" class="cms-prog-mini-status ${item.status === 'todo' ? 'is-selected' : ''}" data-status="todo">Chưa bắt đầu</button>
                        </div>
                    </div>
                `;
            });
        }

        elEditor.innerHTML = `
            <div class="mb-3">
                <h6 class="font-weight-bold mb-0">Sửa Mốc ${idx + 1}</h6>
            </div>

            <div class="form-group">
                <div class="d-flex justify-content-between">
                    <label class="font-weight-bold mb-1">Tên mốc (${langUpper}) ${lang === 'vi' ? '<span class="text-danger">*</span>' : ''}</label>
                    <small class="text-muted"><span id="cmsProgMsNameCount">${nameVal.length}</span> / 120</small>
                </div>
                <input type="text" id="cmsProgMsName" class="form-control" maxlength="120"
                    value="${escapeHtml(nameVal)}" placeholder="Nhập tên mốc (tối đa 120 ký tự)...">
            </div>

            <div class="form-group mb-2">
                <label class="font-weight-bold d-block mb-1">Trạng thái mốc</label>
                <div class="cms-prog-status-btns" id="cmsProgMsStatusGroup">
                    <button type="button" class="cms-prog-status-btn ${m.status === 'done' ? 'is-selected' : ''}" data-status="done">Hoàn thành</button>
                    <button type="button" class="cms-prog-status-btn ${m.status === 'doing' ? 'is-selected' : ''}" data-status="doing">Đang triển khai</button>
                    <button type="button" class="cms-prog-status-btn ${m.status === 'todo' ? 'is-selected' : ''}" data-status="todo">Chưa bắt đầu</button>
                </div>
            </div>

            <div class="cms-prog-exp-box ${isDoing ? '' : 'd-none'} ${highlightExpError ? 'is-error' : ''}" id="cmsProgExpBox">
                <div class="d-flex justify-content-between">
                    <label class="font-weight-bold mb-1" style="color: #B45309;">
                        Giải trình đang làm gì (${langUpper}) ${lang === 'vi' ? '<span class="text-danger">*</span>' : ''}
                    </label>
                    <small class="text-muted"><span id="cmsProgMsExpCount">${expVal.length}</span> / 300</small>
                </div>
                <textarea id="cmsProgMsExp" class="form-control" rows="2" maxlength="300"
                    placeholder="Ghi ngắn gọn việc đang triển khai hoặc khó khăn và hướng xử lý (bắt buộc khi chọn Đang triển khai)...">${escapeHtml(expVal)}</textarea>
            </div>

            <hr class="my-3">

            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong style="font-size: 13.5px;">Nội dung con</strong>
                <button type="button" class="btn btn-outline-primary btn-sm" id="cmsProgAddItemBtn">
                    <i class="fas fa-plus mr-1"></i> Thêm nội dung
                </button>
            </div>

            <div id="cmsProgItemsContainer">${itemsHtml}</div>
        `;

        // Bind milestone editor events
        const nameInput = document.getElementById('cmsProgMsName');
        const nameCount = document.getElementById('cmsProgMsNameCount');
        nameInput.addEventListener('input', () => {
            m.name[lang] = nameInput.value;
            nameCount.textContent = nameInput.value.length;
            markDirty();
            renderMilestoneList();
        });

        document.querySelectorAll('#cmsProgMsStatusGroup .cms-prog-status-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                m.status = btn.dataset.status;
                if (m.status === 'doing') {
                    m.explanation = m.explanation || { vi: '', en: '' };
                    if (!m.explanation.vi || !m.explanation.vi.trim()) {
                        m.explanation.vi = 'Đang triển khai';
                    }
                    if (!m.explanation.en || !m.explanation.en.trim()) {
                        m.explanation.en = 'In progress';
                    }
                }
                markDirty();
                renderMilestoneList();
                renderEditor();
            });
        });

        const expInput = document.getElementById('cmsProgMsExp');
        const expCount = document.getElementById('cmsProgMsExpCount');
        const expBox   = document.getElementById('cmsProgExpBox');
        if (expInput) {
            expInput.addEventListener('input', () => {
                m.explanation[lang] = expInput.value;
                expCount.textContent = expInput.value.length;
                expBox.classList.remove('is-error');
                markDirty();
            });
        }

        document.getElementById('cmsProgAddItemBtn').addEventListener('click', () => {
            m.items.push({
                id: null,
                order: m.items.length + 1,
                content: { vi: '', en: '' },
                time_label: '',
                status: 'todo'
            });
            markDirty();
            renderMilestoneList();
            renderEditor();
        });

        // Bind item events
        document.querySelectorAll('#cmsProgItemsContainer .cms-prog-item-row').forEach(row => {
            const iIdx = Number(row.dataset.itemIdx);
            const item = m.items[iIdx];
            row.querySelector('.js-item-content').addEventListener('input', e => {
                item.content[lang] = e.target.value;
                markDirty();
            });
            row.querySelector('.js-item-time').addEventListener('input', e => {
                item.time_label = e.target.value;
                markDirty();
            });
            row.querySelector('.js-item-delete').addEventListener('click', async () => {
                const ok = await confirmAction(
                    'Xác nhận xoá nội dung',
                    'Bạn có chắc muốn xoá nội dung con này không?'
                );
                if (!ok) return;
                m.items.splice(iIdx, 1);
                markDirty();
                renderMilestoneList();
                renderEditor();
            });
            row.querySelectorAll('.cms-prog-mini-status').forEach(btn => {
                btn.addEventListener('click', () => {
                    item.status = btn.dataset.status;
                    markDirty();
                    renderEditor();
                });
            });
        });
    }

    // Bật/tắt công tắc "Hiển thị tiến độ"
    elEnabled.addEventListener('change', () => {
        state.enabled = elEnabled.checked;
        if (state.enabled && state.milestones.length === 0 && state.default_templates.length > 0) {
            state.milestones = state.default_templates.map((t, idx) => ({
                id: null,
                order: idx + 1,
                is_visible: false, // Mặc định chưa tích: biên tập viên tích mốc nào thì mốc đó mới hiển thị
                name: { vi: t.name?.vi || '', en: t.name?.en || '' },
                status: 'todo',
                explanation: { vi: '', en: '' },
                items: []
            }));
            state.selectedIndex = 0;
        }
        markDirty();
        renderMilestoneList();
        renderEditor();
    });

    if (elCheckAll) {
        elCheckAll.addEventListener('click', () => {
            state.milestones.forEach(m => { m.is_visible = true; });
            markDirty();
            renderMilestoneList();
            renderEditor();
        });
    }
    if (elUncheckAll) {
        elUncheckAll.addEventListener('click', () => {
            state.milestones.forEach(m => { m.is_visible = false; });
            markDirty();
            renderMilestoneList();
            renderEditor();
        });
    }

    elNote.addEventListener('input', () => {
        state.note[state.lang] = elNote.value;
        elNoteCount.textContent = elNote.value.length;
        markDirty();
    });

    root.querySelectorAll('[data-prog-lang]').forEach(btn => {
        btn.addEventListener('click', () => {
            state.lang = btn.dataset.progLang;
            root.querySelectorAll('[data-prog-lang]').forEach(b => b.classList.toggle('active', b === btn));
            renderNote();
            renderMilestoneList();
            renderEditor();
        });
    });

    elAddMs.addEventListener('click', () => {
        if (state.milestones.length >= 30) return;
        state.milestones.push({
            id: null,
            order: state.milestones.length + 1,
            is_visible: true,
            name: { vi: 'Mốc mới ' + (state.milestones.length + 1), en: '' },
            status: 'todo',
            explanation: { vi: '', en: '' },
            items: []
        });
        state.selectedIndex = state.milestones.length - 1;
        markDirty();
        renderMilestoneList();
        renderEditor();
    });

    // Lưu & xuất bản
    elSaveBtn.addEventListener('click', async () => {
        clearAlert();

        const visibleMilestones = state.milestones.filter(m => m.is_visible !== false);
        if (state.enabled && visibleMilestones.length === 0) {
            showAlert('danger', 'Vui lòng tích chọn ít nhất 1 mốc hiển thị khi bật tiến độ dự án.');
            return;
        }

        // Client validation: mốc đang hiển thị & ở trạng thái doing phải có giải trình (VI)
        for (let i = 0; i < state.milestones.length; i++) {
            const m = state.milestones[i];
            const isVis = m.is_visible !== false;
            if (!m.name.vi || !m.name.vi.trim()) {
                state.selectedIndex = i;
                state.lang = 'vi';
                root.querySelectorAll('[data-prog-lang]').forEach(b => b.classList.toggle('active', b.dataset.progLang === 'vi'));
                renderNote();
                renderMilestoneList();
                renderEditor();
                showAlert('danger', 'Tên mốc thứ ' + (i + 1) + ' (Tiếng Việt) không được để trống.');
                document.getElementById('cmsProgMsName')?.focus();
                return;
            }
            if (isVis && m.status === 'doing' && (!m.explanation.vi || !m.explanation.vi.trim())) {
                state.selectedIndex = i;
                state.lang = 'vi';
                root.querySelectorAll('[data-prog-lang]').forEach(b => b.classList.toggle('active', b.dataset.progLang === 'vi'));
                renderNote();
                renderMilestoneList();
                renderEditor(true);
                showAlert('danger', 'Mốc "' + m.name.vi + '" đang triển khai bắt buộc phải nhập giải trình đang làm gì.');
                const expEl = document.getElementById('cmsProgMsExp');
                if (expEl) {
                    expEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    expEl.focus();
                }
                return;
            }
        }

        elSaveBtn.disabled = true;
        const oldHtml = elSaveBtn.innerHTML;
        elSaveBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Đang lưu...';

        try {
            const res = await fetch(putUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    enabled: state.enabled,
                    note: state.note,
                    updated_at: state.updated_at,
                    milestones: state.milestones.map((m, idx) => ({
                        order: idx + 1,
                        is_visible: m.is_visible !== false,
                        name: m.name,
                        status: m.status,
                        explanation: m.explanation,
                        items: (m.items || []).map((it, iIdx) => ({
                            order: iIdx + 1,
                            content: it.content,
                            time_label: it.time_label,
                            status: it.status
                        }))
                    }))
                })
            });

            const json = await res.json().catch(() => ({}));
            if (res.status === 409) {
                showAlert('warning', json.message || 'Dữ liệu vừa được cập nhật bởi người khác, tải lại để xem.', true);
                return;
            }
            if (!res.ok) {
                if (typeof json.milestone_index === 'number') {
                    state.selectedIndex = json.milestone_index;
                    renderMilestoneList();
                    renderEditor(json.field === 'explanation');
                }
                showAlert('danger', json.message || 'Không thể lưu tiến độ dự án. Vui lòng kiểm tra lại.');
                return;
            }

            const data = json.data || {};
            state.enabled      = !!data.enabled;
            state.note         = data.note || { vi: '', en: '' };
            state.updated_at   = data.updated_at || null;
            state.published_at = data.published_at || null;
            state.updater_name = data.updater_name || null;
            state.milestones   = data.milestones || [];
            state.dirty        = false;

            elEnabled.checked = state.enabled;
            renderMeta();
            renderNote();
            renderMilestoneList();
            renderEditor();
            showAlert('success', json.message || 'Đã lưu tiến độ dự án thành công.');

            if (json.redirect_url) {
                setTimeout(() => {
                    window.location.href = json.redirect_url;
                }, 900);
            }
        } catch (err) {
            showAlert('danger', 'Lỗi kết nối khi lưu tiến độ dự án.');
        } finally {
            elSaveBtn.disabled = false;
            elSaveBtn.innerHTML = oldHtml;
        }
    });

    async function loadData(force = false) {
        if (state.loaded && !force) return;
        clearAlert();
        try {
            const res = await fetch(getUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Load failed');
            const data = await res.json();
            state.loaded            = true;
            state.dirty             = false;
            state.enabled           = !!data.enabled;
            state.note              = data.note || { vi: '', en: '' };
            state.updated_at        = data.updated_at || null;
            state.published_at      = data.published_at || null;
            state.updater_name      = data.updater_name || null;
            state.default_templates = data.default_templates || [];
            state.milestones        = (Array.isArray(data.milestones) && data.milestones.length > 0)
                ? data.milestones
                : state.default_templates.map((t, idx) => ({
                    id: null,
                    order: idx + 1,
                    is_visible: false,
                    name: { vi: t.name?.vi || '', en: t.name?.en || '' },
                    status: 'todo',
                    explanation: { vi: '', en: '' },
                    items: []
                }));
            state.selectedIndex     = 0;

            elEnabled.checked = state.enabled;
            renderMeta();
            renderNote();
            renderMilestoneList();
            renderEditor();
        } catch (err) {
            showAlert('danger', 'Không thể tải dữ liệu tiến độ dự án.');
        }
    }

    // Nạp dữ liệu khi mở tab Tiến độ dự án
    $('a[href="#project-tab-progress"]').on('shown.bs.tab', function() {
        loadData(false);
    });
    if (window.location.hash === '#project-tab-progress') {
        $('a[href="#project-tab-progress"]').tab('show');
        loadData(false);
    }
})();
</script>
