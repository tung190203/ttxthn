@if($project->exists && !empty($mainProject))
    <div class="modal fade" id="projectVersionHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-history text-primary mr-1"></i>
                        Lịch sử phiên bản dự án (Backup & Khôi phục)
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Hệ thống tự động lưu lại lịch sử các phiên bản (tối đa {{ \App\Services\ProjectVersionService::MAX_VERSIONS }} phiên bản gần nhất, bao gồm cả thông tin chi tiết, khu vực và tiến độ triển khai) để có thể đối chiếu và khôi phục khi cần.
                    </div>
                    <div id="projectVersionsBody">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-spinner fa-spin mr-1"></i> Đang tải lịch sử phiên bản...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="projectVersionRestoreForm" method="post" action="" class="d-none">
        @csrf
    </form>

    @once
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jsdiff/5.1.0/diff.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @endonce

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const versionsUrl = @json(route('backend_project_versions', $mainProject->id));
            const csrfToken = @json(csrf_token());
            const isSuperAdmin = @json((bool) (auth('web')->check() && auth('web')->user()->is_super_admin));
            const bodyEl = document.getElementById('projectVersionsBody');
            const restoreForm = document.getElementById('projectVersionRestoreForm');

            function escapeHtml(s) {
                return String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function normalizeToPlainText(val) {
                let str = String(val ?? '');
                if (!str) return '';
                if (/<[a-z\/][^>]*>|&[a-z0-9#]+;/i.test(str)) {
                    str = str.replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/gi, '');
                    str = str.replace(/<br\s*\/?>/gi, '\n');
                    str = str.replace(/<\/(p|div|li|tr|h[1-6]|blockquote)>/gi, '\n');
                    str = str.replace(/<li\b[^>]*>/gi, '• ');
                    str = str.replace(/<[^>]+>/g, '');
                    const doc = new DOMParser().parseFromString(str, 'text/html');
                    str = doc.documentElement.textContent || '';
                }
                return str
                    .replace(/\u00A0/g, ' ')
                    .replace(/\r\n|\r/g, '\n')
                    .split('\n')
                    .map(line => line.replace(/[ \t]+/g, ' ').trim())
                    .join('\n')
                    .replace(/\n{3,}/g, '\n\n')
                    .trim();
            }

            function renderSideBySideDiff(oldStr, newStr) {
                const oldVal = normalizeToPlainText(oldStr);
                const newVal = normalizeToPlainText(newStr);
                let leftHtml = '';
                let rightHtml = '';

                if (typeof Diff !== 'undefined') {
                    const parts = Diff.diffWordsWithSpace(oldVal, newVal);
                    parts.forEach(part => {
                        const escaped = escapeHtml(part.value).replace(/\n/g, '<br>');
                        if (part.added) {
                            rightHtml += `<ins style="background:#e6ffed;color:#22863a;text-decoration:none;font-weight:bold;">${escaped}</ins>`;
                        } else if (part.removed) {
                            leftHtml += `<del style="background:#ffeef0;color:#cb2431;text-decoration:line-through;">${escaped}</del>`;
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
                        <div class="p-2 border-right bg-light" style="white-space:pre-wrap;font-family:monospace;font-size:12.5px;word-break:break-word;">
                            <div class="text-muted mb-1 border-bottom pb-1"><strong>Phiên bản này</strong></div>
                            <div>${leftHtml || '<span class="text-muted font-italic">(Trống)</span>'}</div>
                        </div>
                        <div class="p-2 bg-white" style="white-space:pre-wrap;font-family:monospace;font-size:12.5px;word-break:break-word;">
                            <div class="text-primary mb-1 border-bottom pb-1"><strong>Bản hiện tại</strong></div>
                            <div>${rightHtml || '<span class="text-muted font-italic">(Trống)</span>'}</div>
                        </div>
                    </div>
                `;
            }

            async function loadVersions() {
                if (!bodyEl) return;
                bodyEl.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Đang tải lịch sử phiên bản...</div>';

                try {
                    const res = await fetch(versionsUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('Load failed');
                    const json = await res.json();
                    const versions = Array.isArray(json.versions) ? json.versions : [];

                    if (versions.length === 0) {
                        bodyEl.innerHTML = '<div class="text-center text-muted py-4">Chưa có phiên bản lịch sử nào được lưu. Phiên bản đầu tiên sẽ tự động được ghi lại ở lần cập nhật hoặc duyệt tiếp theo.</div>';
                        return;
                    }

                    let html = '';
                    versions.forEach(v => {
                        const diffBoxId = 'versionDiffBox-' + v.id;
                        const latestBadge = v.is_latest ? '<span class="badge badge-success ml-1">Mới nhất</span>' : '';
                        const proposerHtml = v.proposer_name
                            ? `<span class="ml-2 text-info"><i class="fas fa-user-edit mr-1"></i>Đề xuất bởi: <strong>${escapeHtml(v.proposer_name)}</strong></span>`
                            : '';
                        const restoreBtn = isSuperAdmin
                            ? `<button type="button" class="btn btn-xs btn-outline-danger js-version-restore" data-version-number="${v.version_number}" data-restore-url="${escapeHtml(v.restore_url)}"><i class="fas fa-undo mr-1"></i>Khôi phục v${v.version_number}</button>`
                            : '';
                        const deleteBtn = isSuperAdmin
                            ? `<button type="button" class="btn btn-xs btn-outline-secondary text-danger js-version-delete" data-version-number="${v.version_number}" data-delete-url="${escapeHtml(v.delete_url)}" title="Xoá phiên bản này"><i class="fas fa-trash-alt"></i></button>`
                            : '';

                        html += `
                            <div class="card mb-2 border">
                                <div class="card-header py-2 px-3 bg-white d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                                    <div>
                                        <span class="badge badge-primary mr-1" style="font-size: 12.5px;">v${v.version_number}</span>
                                        <span class="badge badge-light border text-dark mr-1">${escapeHtml(v.action_label)}</span>
                                        ${latestBadge}
                                        <span class="text-muted small ml-2"><i class="far fa-clock mr-1"></i>${escapeHtml(v.created_at)}</span>
                                        <div class="small text-secondary mt-1">
                                            <strong>${escapeHtml(v.summary)}</strong>
                                            <span class="ml-2"><i class="fas fa-user-check mr-1"></i>Thực hiện: ${escapeHtml(v.creator_name)}</span>
                                            ${proposerHtml}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap: 6px;">
                                        <button type="button" class="btn btn-xs btn-outline-primary js-version-diff" data-diff-url="${escapeHtml(v.diff_url)}" data-target="#${diffBoxId}">
                                            <i class="fas fa-exchange-alt mr-1"></i>So sánh với bản hiện tại
                                        </button>
                                        ${restoreBtn}
                                        ${deleteBtn}
                                    </div>
                                </div>
                                <div id="${diffBoxId}" class="collapse">
                                    <div class="card-body p-3 bg-light js-version-diff-content"></div>
                                </div>
                            </div>
                        `;
                    });

                    bodyEl.innerHTML = html;

                    // Bind diff buttons
                    bodyEl.querySelectorAll('.js-version-diff').forEach(btn => {
                        btn.addEventListener('click', async function () {
                            const targetEl = document.querySelector(this.dataset.target);
                            if (!targetEl) return;
                            const contentEl = targetEl.querySelector('.js-version-diff-content');
                            $(targetEl).collapse('toggle');

                            if (targetEl.dataset.loaded === '1') return;
                            contentEl.innerHTML = '<div class="text-center text-muted py-2"><i class="fas fa-spinner fa-spin mr-1"></i>Đang tải khác biệt...</div>';

                            try {
                                const r = await fetch(this.dataset.diffUrl, { headers: { 'Accept': 'application/json' } });
                                if (!r.ok) throw new Error('Diff failed');
                                const d = await r.json();
                                const oldObj = d.old || {};
                                const newObj = d.new || {};
                                const keys = Array.from(new Set([...Object.keys(oldObj), ...Object.keys(newObj)]));

                                if (keys.length === 0) {
                                    contentEl.innerHTML = '<div class="alert alert-success mb-0 py-2 small">Phiên bản này hoàn toàn giống với bản hiện tại.</div>';
                                } else {
                                    let diffHtml = '';
                                    keys.forEach(k => {
                                        diffHtml += `
                                            <div class="border rounded mb-2 overflow-hidden">
                                                <div class="px-2 py-1 bg-white border-bottom font-weight-bold small">${escapeHtml(k)}</div>
                                                ${renderSideBySideDiff(oldObj[k] ?? '', newObj[k] ?? '')}
                                            </div>
                                        `;
                                    });
                                    contentEl.innerHTML = diffHtml;
                                }
                                targetEl.dataset.loaded = '1';
                            } catch (err) {
                                contentEl.innerHTML = '<div class="alert alert-danger mb-0 py-2 small">Không thể tải dữ liệu so sánh.</div>';
                            }
                        });
                    });

                    // Bind restore buttons
                    bodyEl.querySelectorAll('.js-version-restore').forEach(btn => {
                        btn.addEventListener('click', async function () {
                            const verNum = this.dataset.versionNumber;
                            const url = this.dataset.restoreUrl;

                            let confirmed = false;
                            if (typeof Swal !== 'undefined') {
                                const r = await Swal.fire({
                                    title: `Khôi phục về phiên bản v${verNum}?`,
                                    text: 'Bản hiện tại sẽ được tự động sao lưu thành một phiên bản mới trước khi khôi phục toàn bộ thông tin dự án và tiến độ triển khai.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonColor: '#dc3545',
                                    cancelButtonColor: '#6c757d',
                                    confirmButtonText: `Đồng ý khôi phục v${verNum}`,
                                    cancelButtonText: 'Huỷ'
                                });
                                confirmed = !!r.isConfirmed;
                            } else {
                                confirmed = window.confirm(`Khôi phục dự án về phiên bản v${verNum}?`);
                            }

                            if (!confirmed) return;
                            if (window.cmsProjectProgress) {
                                window.cmsProjectProgress.clearDirty();
                            }
                            restoreForm.action = url;
                            restoreForm.submit();
                        });
                    });

                    // Bind delete buttons
                    bodyEl.querySelectorAll('.js-version-delete').forEach(btn => {
                        btn.addEventListener('click', async function () {
                            const verNum = this.dataset.versionNumber;
                            const url = this.dataset.deleteUrl;

                            let confirmed = false;
                            if (typeof Swal !== 'undefined') {
                                const r = await Swal.fire({
                                    title: `Xoá phiên bản v${verNum}?`,
                                    text: 'Phiên bản này sẽ bị xoá khỏi lịch sử và không thể khôi phục lại. Dữ liệu hiện tại của dự án không bị ảnh hưởng.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonColor: '#dc3545',
                                    cancelButtonColor: '#6c757d',
                                    confirmButtonText: `Xoá v${verNum}`,
                                    cancelButtonText: 'Huỷ'
                                });
                                confirmed = !!r.isConfirmed;
                            } else {
                                confirmed = window.confirm(`Xoá phiên bản v${verNum} khỏi lịch sử?`);
                            }

                            if (!confirmed) return;

                            try {
                                const resp = await fetch(url, {
                                    method: 'DELETE',
                                    headers: {
                                        'X-CSRF-TOKEN': csrfToken,
                                        'Accept': 'application/json'
                                    }
                                });
                                const json = await resp.json().catch(() => ({}));
                                if (!resp.ok) {
                                    if (window.toastr) toastr.error(json.message || 'Không thể xoá phiên bản.');
                                    return;
                                }
                                if (window.toastr) toastr.success(json.message || `Đã xoá phiên bản v${verNum}.`);
                                const badge = document.getElementById('projectVersionCountBadge');
                                if (badge && typeof json.remaining_count === 'number') {
                                    badge.textContent = json.remaining_count;
                                    badge.classList.toggle('d-none', json.remaining_count <= 0);
                                }
                                loadVersions();
                            } catch (err) {
                                if (window.toastr) toastr.error('Lỗi kết nối khi xoá phiên bản.');
                            }
                        });
                    });
                } catch (err) {
                    bodyEl.innerHTML = '<div class="alert alert-danger mb-0">Không thể tải lịch sử phiên bản dự án.</div>';
                }
            }

            $('#projectVersionHistoryModal').on('show.bs.modal', function () {
                loadVersions();
            });
        });
    </script>
@endif
