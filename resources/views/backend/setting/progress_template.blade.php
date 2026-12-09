@extends('backend.index')

@section('title')
    Bộ mốc tiến độ mặc định
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('backend_setting_general') }}">Cài đặt hệ thống</a></li>
    <li class="breadcrumb-item active">Bộ mốc tiến độ mặc định</li>
@endsection

@section('content')
<style>
    .tpl-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        background: #fff;
        margin-bottom: 8px;
    }
    .tpl-row.is-dragging {
        opacity: 0.45;
        border-style: dashed;
    }
    .tpl-drag {
        color: #94a3b8;
        cursor: grab;
    }
    .tpl-order {
        min-width: 24px;
        font-weight: 700;
        color: #475569;
    }
</style>

<section class="content">
    <div class="container-fluid">
        <div class="card card-primary card-outline">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-tasks mr-1"></i> Bộ mốc tiến độ mặc định (<span id="tplCount">0</span>/30)
                </h3>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold ml-auto" id="tplSaveBtn">
                    <i class="fas fa-save mr-1"></i> Lưu bộ mốc mặc định
                </button>
            </div>
            <div class="card-body">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Sửa bộ mốc mặc định chỉ áp dụng cho các dự án bật <strong>Tiến độ dự án</strong> sau đó, không ghi đè dữ liệu của các dự án đã cấu hình sẵn. Kéo thả để đổi thứ tự mốc.
                </div>

                <div id="tplAlert" class="alert d-none" role="alert"></div>

                <div id="tplList"></div>

                <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="tplAddBtn">
                    <i class="fas fa-plus mr-1"></i> Thêm mốc mặc định
                </button>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function() {
    const getUrl = @json(route('cms_api_progress_template_get'));
    const putUrl = @json(route('cms_api_progress_template_update'));
    const csrf   = @json(csrf_token());

    let templates = [];
    let dirty = false;

    const elList  = document.getElementById('tplList');
    const elCount = document.getElementById('tplCount');
    const elAdd   = document.getElementById('tplAddBtn');
    const elSave  = document.getElementById('tplSaveBtn');
    const elAlert = document.getElementById('tplAlert');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showAlert(type, msg) {
        if (window.toastr) {
            if (type === 'success') toastr.success(msg);
            else if (type === 'warning') toastr.warning(msg);
            else toastr.error(msg);
        }
        elAlert.className = 'alert alert-' + type;
        elAlert.textContent = msg;
    }

    window.addEventListener('beforeunload', function(e) {
        if (dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    function render() {
        elCount.textContent = templates.length;
        elAdd.disabled = templates.length >= 30;

        let html = '';
        templates.forEach((t, idx) => {
            html += `
                <div class="tpl-row" draggable="true" data-idx="${idx}">
                    <span class="tpl-drag" title="Kéo để sắp xếp"><i class="fas fa-grip-vertical"></i></span>
                    <span class="tpl-order">${idx + 1}.</span>
                    <input type="text" class="form-control form-control-sm js-tpl-vi" maxlength="120"
                        value="${escapeHtml(t.name.vi || '')}" placeholder="Tên mốc (Tiếng Việt, tối đa 120 ký tự)">
                    <input type="text" class="form-control form-control-sm js-tpl-en" maxlength="120"
                        value="${escapeHtml(t.name.en || '')}" placeholder="Milestone name (English, max 120 chars)">
                    <button type="button" class="btn btn-outline-danger btn-sm js-tpl-del" title="Xoá mốc">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            `;
        });
        elList.innerHTML = html;

        let dragFrom = null;
        elList.querySelectorAll('.tpl-row').forEach(row => {
            const idx = Number(row.dataset.idx);
            row.querySelector('.js-tpl-vi').addEventListener('input', e => {
                templates[idx].name.vi = e.target.value;
                dirty = true;
            });
            row.querySelector('.js-tpl-en').addEventListener('input', e => {
                templates[idx].name.en = e.target.value;
                dirty = true;
            });
            row.querySelector('.js-tpl-del').addEventListener('click', async () => {
                if (templates.length <= 1) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Không thể xoá',
                            text: 'Bộ mốc mặc định phải có ít nhất 1 mốc.',
                            icon: 'warning',
                            confirmButtonColor: '#2563eb',
                            confirmButtonText: 'Đã hiểu'
                        });
                    } else if (window.toastr) {
                        toastr.warning('Bộ mốc mặc định phải có ít nhất 1 mốc.');
                    }
                    return;
                }
                if (typeof Swal !== 'undefined') {
                    const res = await Swal.fire({
                        title: 'Xác nhận xoá mốc',
                        text: 'Bạn có chắc muốn xoá mốc này khỏi bộ mốc mặc định?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Đồng ý xoá',
                        cancelButtonText: 'Huỷ'
                    });
                    if (!res.isConfirmed) return;
                }
                templates.splice(idx, 1);
                dirty = true;
                render();
            });
            row.addEventListener('dragstart', e => {
                dragFrom = idx;
                row.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            row.addEventListener('dragend', () => row.classList.remove('is-dragging'));
            row.addEventListener('dragover', e => { e.preventDefault(); e.dataTransfer.dropEffect = 'move'; });
            row.addEventListener('drop', e => {
                e.preventDefault();
                const toIdx = Number(row.dataset.idx);
                if (dragFrom === null || dragFrom === toIdx) return;
                const [moved] = templates.splice(dragFrom, 1);
                templates.splice(toIdx, 0, moved);
                dirty = true;
                render();
            });
        });
    }

    elAdd.addEventListener('click', () => {
        if (templates.length >= 30) return;
        templates.push({ id: null, order: templates.length + 1, name: { vi: '', en: '' } });
        dirty = true;
        render();
    });

    elSave.addEventListener('click', async () => {
        elAlert.className = 'alert d-none';
        elSave.disabled = true;
        try {
            const res = await fetch(putUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    templates: templates.map((t, idx) => ({ order: idx + 1, name: t.name }))
                })
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                showAlert('danger', json.message || 'Không thể lưu bộ mốc mặc định.');
                return;
            }
            templates = json.templates || templates;
            dirty = false;
            render();
            showAlert('success', json.message || 'Đã lưu bộ mốc mặc định thành công.');
        } catch (err) {
            showAlert('danger', 'Lỗi kết nối khi lưu bộ mốc mặc định.');
        } finally {
            elSave.disabled = false;
        }
    });

    fetch(getUrl, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            templates = data.templates || [];
            render();
        })
        .catch(() => showAlert('danger', 'Không thể tải danh sách mốc mặc định.'));
})();
</script>
@endsection
