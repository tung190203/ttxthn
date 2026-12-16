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
    .js-item-content {
        resize: none;
        overflow: hidden;
        line-height: 1.45;
        min-height: 31px;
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
     data-is-draft="{{ $project->is_draft ? '1' : '0' }}"
     data-get-url="{{ route('cms_api_project_progress_show', $project->id) }}"
     data-put-url="{{ route('cms_api_project_progress_update', $project->id) }}"
     data-logs-url="{{ route('cms_api_project_progress_logs', $project->id) }}"
     data-csrf="{{ csrf_token() }}">

    {{-- Thanh tiêu đề & công tắc bật/tắt + nút Lịch sử chỉnh sửa --}}
    <div class="cms-prog-topbar">
        <div class="cms-prog-switch-wrap">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="cmsProgEnabled">
                <label class="custom-control-label font-weight-bold" for="cmsProgEnabled">Hiển thị tiến độ</label>
            </div>
            <span class="text-muted small" id="cmsProgMeta"></span>
        </div>

        <div class="d-flex align-items-center" style="gap: 10px;">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="cmsProgLogsBtn" data-toggle="modal" data-target="#cmsProgLogsModal">
                <i class="fas fa-history mr-1"></i> Lịch sử chỉnh sửa
            </button>
            <span class="badge badge-light border text-secondary px-2 py-1" style="font-size: 12px;">
                <i class="fas fa-language mr-1"></i> Nhập liệu song ngữ (Việt | Anh)
            </span>
        </div>
    </div>

    <div id="cmsProgAlert" class="alert d-none" role="alert"></div>

    {{-- Thuyết minh tiến độ dự án (song song 2 cột Việt | Anh) --}}
    <div class="form-row mb-3">
        <div class="col-md-6 mb-2 mb-md-0">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="cmsProgNoteVi" class="font-weight-bold mb-0">
                    Thuyết minh tiến độ dự án (Tiếng Việt)
                </label>
                <small class="text-muted"><span id="cmsProgNoteCountVi">0</span> / 3.000</small>
            </div>
            <textarea id="cmsProgNoteVi" class="form-control" rows="3" maxlength="3000"
                placeholder="Nhập tóm tắt tình hình triển khai dự án (Tiếng Việt)..."></textarea>
        </div>
        <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="cmsProgNoteEn" class="font-weight-bold mb-0">
                    Thuyết minh tiến độ dự án (Tiếng Anh)
                </label>
                <small class="text-muted"><span id="cmsProgNoteCountEn">0</span> / 3.000</small>
            </div>
            <textarea id="cmsProgNoteEn" class="form-control" rows="3" maxlength="3000"
                placeholder="Enter project progress summary (English)..."></textarea>
        </div>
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

{{-- Modal lịch sử chỉnh sửa tiến độ triển khai --}}
<div class="modal fade" id="cmsProgLogsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-history mr-1 text-primary"></i> Lịch sử chỉnh sửa tiến độ dự án
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="cmsProgLogsBody">
                <div class="text-center text-muted py-4">
                    <i class="fas fa-spinner fa-spin mr-1"></i> Đang tải lịch sử chỉnh sửa...
                </div>
            </div>
        </div>
    </div>
</div>

@once
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jsdiff/5.1.0/diff.min.js"></script>
    <style>
        .cms-prog-diff-added { background-color: #e6ffed; color: #22863a; text-decoration: none; font-weight: bold; }
        .cms-prog-diff-removed { background-color: #ffeef0; color: #cb2431; text-decoration: line-through; }
        .cms-prog-diff-box { border: 1px solid #ddd; margin-bottom: 14px; border-radius: 4px; overflow: hidden; }
        .cms-prog-diff-header { background: #f6f8fa; padding: 8px 12px; font-weight: 700; border-bottom: 1px solid #ddd; font-size: 13px; }
        .cms-prog-diff-col { white-space: pre-wrap; font-family: 'Courier New', Courier, monospace; word-break: break-word; font-size: 13px; }
    </style>
@endonce

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function() {
    const root = document.getElementById('cmsProgressRoot');
    if (!root) return;

    const getUrl  = root.dataset.getUrl;
    const putUrl  = root.dataset.putUrl;
    const logsUrl = root.dataset.logsUrl;
    const isDraft = root.dataset.isDraft === '1';
    const csrf    = root.dataset.csrf;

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

    const elEnabled     = document.getElementById('cmsProgEnabled');
    const elMeta        = document.getElementById('cmsProgMeta');
    const elAlert       = document.getElementById('cmsProgAlert');
    const elNoteVi      = document.getElementById('cmsProgNoteVi');
    const elNoteCountVi = document.getElementById('cmsProgNoteCountVi');
    const elNoteEn      = document.getElementById('cmsProgNoteEn');
    const elNoteCountEn = document.getElementById('cmsProgNoteCountEn');
    const elList         = document.getElementById('cmsProgMilestoneList');
    const elCount        = document.getElementById('cmsProgCount');
    const elVisibleCount = document.getElementById('cmsProgVisibleCount');
    const elCheckAll     = document.getElementById('cmsProgCheckAllBtn');
    const elUncheckAll   = document.getElementById('cmsProgUncheckAllBtn');
    const elEditor       = document.getElementById('cmsProgEditorPane');
    const elAddMs     = document.getElementById('cmsProgAddMilestoneBtn');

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
        const valVi = state.note.vi || '';
        const valEn = state.note.en || '';
        elNoteVi.value = valVi;
        elNoteCountVi.textContent = valVi.length;
        elNoteEn.value = valEn;
        elNoteCountEn.textContent = valEn.length;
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
        const nameVi = m.name.vi || '';
        const nameEn = m.name.en || '';

        let itemsHtml = '';
        if (!m.items || m.items.length === 0) {
            itemsHtml = '<div class="text-muted small font-italic mb-2">Chưa có nội dung con nào cho mốc này.</div>';
        } else {
            m.items.forEach((item, iIdx) => {
                const cVi = item.content.vi || '';
                const cEn = item.content.en || '';
                itemsHtml += `
                    <div class="cms-prog-item-row" data-item-idx="${iIdx}">
                        <div class="form-row align-items-start mb-2">
                            <div class="col-md-6 mb-1 mb-md-0">
                                <small class="text-muted d-block mb-1 font-weight-bold">Tiếng Việt</small>
                                <textarea rows="1" class="form-control form-control-sm js-item-content js-item-content-vi"
                                    maxlength="3000"
                                    placeholder="Nội dung con (Tiếng Việt, tối đa 500 chữ)...">${escapeHtml(cVi)}</textarea>
                            </div>
                            <div class="col-md-5 mb-1 mb-md-0">
                                <small class="text-muted d-block mb-1 font-weight-bold">Tiếng Anh</small>
                                <textarea rows="1" class="form-control form-control-sm js-item-content js-item-content-en"
                                    maxlength="3000"
                                    placeholder="Sub-item content (English, max 500 words)...">${escapeHtml(cEn)}</textarea>
                            </div>
                            <div class="col-md-1 text-right pt-md-4">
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

            <div class="form-row mb-3">
                <div class="col-md-6 mb-2 mb-md-0">
                    <div class="d-flex justify-content-between">
                        <label class="font-weight-bold mb-1">Tên mốc (Tiếng Việt) <span class="text-danger">*</span></label>
                        <small class="text-muted"><span id="cmsProgMsNameCountVi">${nameVi.length}</span> / 120</small>
                    </div>
                    <input type="text" id="cmsProgMsNameVi" class="form-control" maxlength="120"
                        value="${escapeHtml(nameVi)}" placeholder="Nhập tên mốc (Tiếng Việt)...">
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between">
                        <label class="font-weight-bold mb-1">Tên mốc (Tiếng Anh)</label>
                        <small class="text-muted"><span id="cmsProgMsNameCountEn">${nameEn.length}</span> / 120</small>
                    </div>
                    <input type="text" id="cmsProgMsNameEn" class="form-control" maxlength="120"
                        value="${escapeHtml(nameEn)}" placeholder="Enter milestone name (English)...">
                </div>
            </div>

            <div class="form-group mb-2">
                <label class="font-weight-bold d-block mb-1">Trạng thái mốc</label>
                <div class="cms-prog-status-btns" id="cmsProgMsStatusGroup">
                    <button type="button" class="cms-prog-status-btn ${m.status === 'done' ? 'is-selected' : ''}" data-status="done">Hoàn thành</button>
                    <button type="button" class="cms-prog-status-btn ${m.status === 'doing' ? 'is-selected' : ''}" data-status="doing">Đang triển khai</button>
                    <button type="button" class="cms-prog-status-btn ${m.status === 'todo' ? 'is-selected' : ''}" data-status="todo">Chưa bắt đầu</button>
                </div>
            </div>

            <hr class="my-3">

            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong style="font-size: 13.5px;">Nội dung con (Việt | Anh)</strong>
                <button type="button" class="btn btn-outline-primary btn-sm" id="cmsProgAddItemBtn">
                    <i class="fas fa-plus mr-1"></i> Thêm nội dung
                </button>
            </div>

            <div id="cmsProgItemsContainer">${itemsHtml}</div>
        `;

        // Bind milestone editor events
        const nameInputVi = document.getElementById('cmsProgMsNameVi');
        const nameCountVi = document.getElementById('cmsProgMsNameCountVi');
        nameInputVi.addEventListener('input', () => {
            m.name.vi = nameInputVi.value;
            nameCountVi.textContent = nameInputVi.value.length;
            markDirty();
            renderMilestoneList();
        });

        const nameInputEn = document.getElementById('cmsProgMsNameEn');
        const nameCountEn = document.getElementById('cmsProgMsNameCountEn');
        nameInputEn.addEventListener('input', () => {
            m.name.en = nameInputEn.value;
            nameCountEn.textContent = nameInputEn.value.length;
            markDirty();
        });

        document.querySelectorAll('#cmsProgMsStatusGroup .cms-prog-status-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                m.status = btn.dataset.status;
                markDirty();
                renderMilestoneList();
                renderEditor();
            });
        });

        function autoResizeTextarea(el) {
            if (!el) return;
            el.style.height = 'auto';
            el.style.height = Math.max(31, el.scrollHeight) + 'px';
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
            const contentViEl = row.querySelector('.js-item-content-vi');
            const contentEnEl = row.querySelector('.js-item-content-en');
            autoResizeTextarea(contentViEl);
            autoResizeTextarea(contentEnEl);
            contentViEl.addEventListener('input', e => {
                item.content.vi = e.target.value;
                autoResizeTextarea(e.target);
                markDirty();
            });
            contentEnEl.addEventListener('input', e => {
                item.content.en = e.target.value;
                autoResizeTextarea(e.target);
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

    elNoteVi.addEventListener('input', () => {
        state.note.vi = elNoteVi.value;
        elNoteCountVi.textContent = elNoteVi.value.length;
        markDirty();
    });

    elNoteEn.addEventListener('input', () => {
        state.note.en = elNoteEn.value;
        elNoteCountEn.textContent = elNoteEn.value.length;
        markDirty();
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

    // Validate & build payload để gửi kèm khi bấm nút "Cập nhật" hoặc "Duyệt" thống nhất
    function validateAndBuildPayload() {
        clearAlert();

        if (!state.loaded || !state.dirty) {
            return { valid: true, hasChanges: false, payload: null };
        }

        const visibleMilestones = state.milestones.filter(m => m.is_visible !== false);
        if (state.enabled && visibleMilestones.length === 0) {
            showAlert('danger', 'Vui lòng tích chọn ít nhất 1 mốc hiển thị khi bật tiến độ dự án.');
            return { valid: false, hasChanges: true, payload: null };
        }

        const timeRegex = /^(0[1-9]|1[0-2])\/\d{4}$/;
        for (let i = 0; i < state.milestones.length; i++) {
            const m = state.milestones[i];
            if (!m.name || !m.name.vi || !m.name.vi.trim()) {
                state.selectedIndex = i;
                renderNote();
                renderMilestoneList();
                renderEditor();
                showAlert('danger', 'Tên mốc thứ ' + (i + 1) + ' (Tiếng Việt) không được để trống.');
                document.getElementById('cmsProgMsNameVi')?.focus();
                return { valid: false, hasChanges: true, payload: null };
            }

            const items = Array.isArray(m.items) ? m.items : [];
            for (let j = 0; j < items.length; j++) {
                const it = items[j];
                const contentVi = (it.content && typeof it.content === 'object') ? (it.content.vi || '') : (it.content || '');
                if (!String(contentVi).trim()) {
                    state.selectedIndex = i;
                    renderNote();
                    renderMilestoneList();
                    renderEditor();
                    showAlert('danger', 'Nội dung con thứ ' + (j + 1) + ' của mốc "' + m.name.vi.trim() + '" không được để trống.');
                    return { valid: false, hasChanges: true, payload: null };
                }
                const tl = String(it.time_label || '').trim();
                if (tl !== '' && !timeRegex.test(tl)) {
                    state.selectedIndex = i;
                    renderNote();
                    renderMilestoneList();
                    renderEditor();
                    showAlert('danger', 'Thời gian ở mốc "' + m.name.vi.trim() + '" phải theo định dạng MM/YYYY (ví dụ 12/2026).');
                    return { valid: false, hasChanges: true, payload: null };
                }
            }
        }

        return {
            valid: true,
            hasChanges: true,
            payload: {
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
            }
        };
    }

    window.cmsProjectProgress = {
        isLoaded: () => state.loaded,
        isDirty: () => state.dirty,
        clearDirty: () => { state.dirty = false; },
        validateAndBuildPayload
    };

    function applyOldPayloadIfPresent() {
        const oldInput = document.getElementById('projectProgressPayloadInput');
        if (!oldInput || !oldInput.value) return false;
        try {
            const parsed = JSON.parse(oldInput.value);
            if (!parsed || typeof parsed !== 'object') return false;
            state.enabled = !!parsed.enabled;
            state.note = parsed.note || { vi: '', en: '' };
            if (parsed.updated_at !== undefined) {
                state.updated_at = parsed.updated_at;
            }
            if (Array.isArray(parsed.milestones)) {
                state.milestones = parsed.milestones;
            }
            state.dirty = true;
            return true;
        } catch (e) {
            return false;
        }
    }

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

            if (!force) {
                applyOldPayloadIfPresent();
            }

            elEnabled.checked = state.enabled;
            renderMeta();
            renderNote();
            renderMilestoneList();
            renderEditor();
        } catch (err) {
            showAlert('danger', 'Không thể tải dữ liệu tiến độ dự án.');
        }
    }

    // Lịch sử chỉnh sửa tiến độ (modal + diff chi tiết)
    const logsBody = document.getElementById('cmsProgLogsBody');

    function renderSideBySideDiff(oldStr, newStr) {
        const oldVal = String(oldStr ?? '');
        const newVal = String(newStr ?? '');
        let leftHtml = '';
        let rightHtml = '';

        if (typeof Diff !== 'undefined') {
            const parts = Diff.diffWordsWithSpace(oldVal, newVal);
            parts.forEach(part => {
                const escaped = escapeHtml(part.value).replace(/\n/g, '<br>');
                if (part.added) {
                    rightHtml += `<ins class="cms-prog-diff-added">${escaped}</ins>`;
                } else if (part.removed) {
                    leftHtml += `<del class="cms-prog-diff-removed">${escaped}</del>`;
                } else {
                    leftHtml += `<span>${escaped}</span>`;
                    rightHtml += `<span>${escaped}</span>`;
                }
            });
        } else {
            leftHtml = escapeHtml(oldVal).replace(/\n/g, '<br>');
            rightHtml = escapeHtml(newVal).replace(/\n/g, '<br>');
        }

        return `
            <div style="display: grid; grid-template-columns: 1fr 1fr;">
                <div class="p-3 border-right cms-prog-diff-col bg-light">
                    <div class="text-muted mb-2 border-bottom pb-1"><strong><i class="fas fa-file-alt"></i> Giá trị cũ</strong></div>
                    <div>${leftHtml || '<span class="text-muted font-italic">(Trống)</span>'}</div>
                </div>
                <div class="p-3 cms-prog-diff-col">
                    <div class="text-primary mb-2 border-bottom pb-1"><strong><i class="fas fa-edit"></i> Giá trị mới</strong></div>
                    <div>${rightHtml || '<span class="text-muted font-italic">(Trống)</span>'}</div>
                </div>
            </div>
        `;
    }

    async function loadProgressLogs() {
        if (!logsUrl || !logsBody) return;
        logsBody.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Đang tải lịch sử chỉnh sửa...</div>';
        try {
            const res = await fetch(logsUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Load logs failed');
            const json = await res.json();
            const logs = Array.isArray(json.logs) ? json.logs : [];

            if (logs.length === 0) {
                logsBody.innerHTML = '<div class="text-center text-muted py-4">Chưa có lịch sử chỉnh sửa tiến độ nào.</div>';
                return;
            }

            let html = '<div class="accordion" id="cmsProgLogsAccordion">';
            logs.forEach((log, idx) => {
                const collapseId = 'cmsProgLogItem-' + log.id;
                const badge = log.is_draft_log
                    ? '<span class="badge badge-warning ml-2">Bản nháp chờ duyệt</span>'
                    : '<span class="badge badge-success ml-2">Bản chính</span>';
                const hasChanges = Array.isArray(log.changes) && log.changes.length > 0;

                let changesHtml = '';
                if (hasChanges) {
                    log.changes.forEach(ch => {
                        changesHtml += `
                            <div class="cms-prog-diff-box">
                                <div class="cms-prog-diff-header">${escapeHtml(ch.field)}</div>
                                ${renderSideBySideDiff(ch.old, ch.new)}
                            </div>
                        `;
                    });
                } else {
                    changesHtml = '<div class="text-muted small font-italic">Không có chi tiết thay đổi trường dữ liệu (bản ghi cũ).</div>';
                }

                html += `
                    <div class="card mb-2 border">
                        <div class="card-header py-2 px-3 bg-white d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                            <div>
                                <span class="font-weight-bold text-dark">${escapeHtml(log.causer_name)}</span>
                                <span class="text-muted small ml-2"><i class="far fa-clock mr-1"></i>${escapeHtml(log.created_at)}</span>
                                ${badge}
                                <div class="small text-secondary mt-1">${escapeHtml(log.summary)}</div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-warning" data-toggle="collapse" data-target="#${collapseId}" aria-expanded="${idx === 0 ? 'true' : 'false'}">
                                <i class="fas fa-exchange-alt mr-1"></i> Xem thay đổi (${log.changes ? log.changes.length : 0})
                            </button>
                        </div>
                        <div id="${collapseId}" class="collapse ${idx === 0 ? 'show' : ''}" data-parent="#cmsProgLogsAccordion">
                            <div class="card-body p-3 bg-light">
                                ${changesHtml}
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            logsBody.innerHTML = html;
        } catch (err) {
            logsBody.innerHTML = '<div class="alert alert-danger mb-0">Không thể tải lịch sử chỉnh sửa tiến độ.</div>';
        }
    }

    $('#cmsProgLogsModal').on('show.bs.modal', function() {
        loadProgressLogs();
    });

    // Nạp dữ liệu khi mở tab Tiến độ dự án
    $('a[href="#project-tab-progress"]').on('shown.bs.tab', function() {
        loadData(false);
    });
    const oldActiveTab = document.getElementById('projectActiveTabInput')?.value;
    const hasOldProgress = !!(document.getElementById('projectProgressPayloadInput')?.value);
    if (window.location.hash === '#project-tab-progress' || oldActiveTab === '#project-tab-progress') {
        $('a[href="#project-tab-progress"]').tab('show');
        loadData(false);
    } else if (hasOldProgress) {
        loadData(false);
    }
})();
</script>
