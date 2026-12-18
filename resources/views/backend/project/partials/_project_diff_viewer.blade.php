@php
    $projectDiffEntries = !empty($peerDraftDiffs) ? $peerDraftDiffs : [];
    if (empty($projectDiffEntries) && !empty($parentData) && !empty($draftData)) {
        $projectDiffEntries[] = [
            'id'              => $project->id,
            'is_current'      => true,
            'submitter_name'  => optional($project->submitter)->name ?: (optional($project->submitter)->email ?: 'Không xác định'),
            'submitter_email' => optional($project->submitter)->email,
            'submitted_at'    => ($project->submitted_at ?? $project->updated_at)?->format('H:i d/m/Y') ?? '',
            'approval_level'  => (int) $project->approval_level,
            'max_approval'    => (int) ($project->max_approval ?: 2),
            'edit_url'        => route('backend_project_edit', $project->id),
            'parentData'      => $parentData,
            'draftData'       => $draftData,
        ];
    }
    $hasMultipleProposals = count($projectDiffEntries) > 1;
@endphp

@if(!empty($projectDiffEntries))
    <button type="button" class="btn btn-sm fw-bold btn-warning d-inline-block ml-1" data-toggle="modal"
        data-target="#diffModal">
        <i class="fa fa-exchange-alt" aria-hidden="true"></i> Xem thay đổi
        @if($hasMultipleProposals)
            <span class="badge badge-dark ml-1">{{ count($projectDiffEntries) }} người sửa</span>
        @endif
    </button>

    <div class="modal fade" id="diffModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-exchange-alt mr-1"></i> So sánh thay đổi (Bản gốc vs Bản nháp)
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @if($hasMultipleProposals)
                        <div class="mb-3">
                            <div class="small font-weight-bold text-secondary mb-2">
                                <i class="fas fa-users mr-1"></i>
                                Có {{ count($projectDiffEntries) }} người cùng đề xuất chỉnh sửa dự án này — chọn từng người để xem thay đổi:
                            </div>
                            <ul class="nav nav-pills flex-wrap" id="projectDiffUserTabs" style="gap: 6px;">
                                @foreach($projectDiffEntries as $idx => $entry)
                                    <li class="nav-item">
                                        <button type="button"
                                            class="nav-link btn btn-sm {{ $entry['is_current'] ? 'active btn-primary' : 'btn-outline-primary' }} js-diff-user-tab"
                                            data-draft-id="{{ $entry['id'] }}">
                                            <i class="fas fa-user-edit mr-1"></i>
                                            {{ $entry['submitter_name'] }}
                                            @if(!empty($entry['submitted_at']))
                                                <small class="ml-1 opacity-75">({{ $entry['submitted_at'] }})</small>
                                            @endif
                                            @if($entry['is_current'])
                                                <span class="badge badge-light text-primary ml-1">Đang mở</span>
                                            @endif
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div id="projectDiffProposalMeta" class="alert alert-light border mb-3"></div>
                    <div id="diffViewer"></div>
                </div>
            </div>
        </div>
    </div>

    @once
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jsdiff/5.1.0/diff.min.js"></script>
        <style>
            .diff-added {
                background-color: #e6ffed;
                color: #22863a;
                text-decoration: none;
                font-weight: bold;
            }
            .diff-removed {
                background-color: #ffeef0;
                color: #cb2431;
                text-decoration: line-through;
            }
            .diff-container {
                border: 1px solid #ddd;
                margin-bottom: 20px;
                border-radius: 4px;
                overflow: hidden;
            }
            .diff-header {
                background: #f6f8fa;
                padding: 10px 12px;
                font-weight: bold;
                border-bottom: 1px solid #ddd;
            }
            .diff-col {
                white-space: pre-wrap;
                font-family: 'Courier New', Courier, monospace;
                word-break: break-word;
                font-size: 13.5px;
            }
        </style>
    @endonce

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const diffEntries = @json($projectDiffEntries);
            const currentEntry = diffEntries.find(e => e.is_current) || diffEntries[0] || null;
            let activeDraftId = currentEntry ? currentEntry.id : null;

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

            function extractPathsFromRawText(rawText) {
                if (!rawText) return [];
                const match = rawText.match(/\/(uploads|storage)\/[^\s;"']+/gi);
                return match ? [...new Set(match)] : [];
            }

            function renderImagesFromText(rawText) {
                const paths = extractPathsFromRawText(rawText);
                const images = paths.filter(p => p.match(/\.(jpg|jpeg|png|gif|webp|svg|bmp)$/i));
                if (images.length === 0) return '';
                let html = '<div class="mt-2 text-center">';
                images.forEach(src => {
                    html += `<img src="${escapeHtml(src)}" class="img-fluid rounded border shadow-sm mb-2" style="max-height: 220px; margin-right: 10px;" onerror="this.style.display='none'">`;
                });
                html += '</div>';
                return html;
            }

            function renderMainImage(url) {
                url = (url || '').trim();
                if (!/^(https?:\/\/|\/)/i.test(url)) return '';
                return `<div class="mt-2 text-center"><img src="${escapeHtml(url)}" class="img-fluid rounded border shadow-sm mb-2" style="max-height:220px" onerror="this.style.display='none'"></div>`;
            }

            function renderFilesFromText(rawText) {
                const paths = extractPathsFromRawText(rawText);
                const files = paths.filter(p => !p.match(/\.(jpg|jpeg|png|gif|webp|svg|bmp)$/i));
                if (files.length === 0) return '';
                let html = '<div class="mt-2 d-flex flex-column">';
                files.forEach(src => {
                    let decoded = src;
                    try { decoded = decodeURIComponent(src); } catch (e) {}
                    const fileName = decoded.split('/').pop();
                    html += `<a href="${escapeHtml(src)}" target="_blank" class="btn btn-xs btn-outline-secondary text-left mb-1 text-truncate" style="max-width:100%"><i class="fa fa-file mr-1"></i>${escapeHtml(fileName)}</a>`;
                });
                html += '</div>';
                return html;
            }

            function renderDiffForEntry(entry) {
                const metaBox = document.getElementById('projectDiffProposalMeta');
                const viewer = document.getElementById('diffViewer');
                if (!entry || !viewer) return;

                if (metaBox) {
                    const levelText = entry.approval_level < entry.max_approval
                        ? `Chờ duyệt cấp ${entry.approval_level + 1} / ${entry.max_approval}`
                        : `Đã qua ${entry.max_approval} cấp duyệt`;
                    const openBtn = !entry.is_current
                        ? `<a href="${escapeHtml(entry.edit_url)}" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt mr-1"></i>Mở bản đề xuất này để duyệt</a>`
                        : `<span class="badge badge-info px-2 py-1">Đang xem bản đề xuất này</span>`;

                    metaBox.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                            <div>
                                <div><i class="fas fa-user-edit text-primary mr-1"></i><strong>Người đề xuất:</strong> ${escapeHtml(entry.submitter_name)}${entry.submitter_email ? ' <span class="text-muted">(' + escapeHtml(entry.submitter_email) + ')</span>' : ''}</div>
                                <div><i class="far fa-clock text-secondary mr-1"></i><strong>Thời gian đề xuất:</strong> ${escapeHtml(entry.submitted_at || 'Không xác định')} &nbsp;·&nbsp; <strong>Trạng thái:</strong> ${escapeHtml(levelText)}</div>
                            </div>
                            <div>${openBtn}</div>
                        </div>
                    `;
                }

                const parentData = entry.parentData || {};
                const draftData = entry.draftData || {};
                const allKeys = Array.from(new Set([...Object.keys(parentData), ...Object.keys(draftData)]));

                let html = '';
                allKeys.forEach(key => {
                    const oldRaw = String(parentData[key] ?? '');
                    const newRaw = String(draftData[key] ?? '');
                    if (oldRaw === newRaw) return;

                    const oldVal = normalizeToPlainText(oldRaw);
                    const newVal = normalizeToPlainText(newRaw);
                    if (oldVal === newVal) return;

                    let leftHtml = '';
                    let rightHtml = '';

                    if (typeof Diff !== 'undefined') {
                        const parts = Diff.diffWordsWithSpace(oldVal, newVal);
                        parts.forEach(part => {
                            const escaped = escapeHtml(part.value).replace(/\n/g, '<br>');
                            if (part.added) {
                                rightHtml += `<ins class="diff-added">${escaped}</ins>`;
                            } else if (part.removed) {
                                leftHtml += `<del class="diff-removed">${escaped}</del>`;
                            } else {
                                leftHtml += `<span>${escaped}</span>`;
                                rightHtml += `<span>${escaped}</span>`;
                            }
                        });
                    } else {
                        leftHtml = escapeHtml(oldVal).replace(/\n/g, '<br>');
                        rightHtml = escapeHtml(newVal).replace(/\n/g, '<br>');
                    }

                    const isImageField = /Ảnh/i.test(key);
                    const oldExtra = isImageField ? (renderMainImage(oldRaw) || renderImagesFromText(oldRaw)) : renderFilesFromText(oldRaw);
                    const newExtra = isImageField ? (renderMainImage(newRaw) || renderImagesFromText(newRaw)) : renderFilesFromText(newRaw);

                    html += `
                        <div class="diff-container">
                            <div class="diff-header">${escapeHtml(key)}</div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr;">
                                <div class="p-3 border-right diff-col bg-light">
                                    <div class="text-muted mb-2 border-bottom pb-1"><strong><i class="fas fa-file-alt"></i> Bản gốc</strong></div>
                                    <div>${leftHtml || '<span class="text-muted font-italic">(Trống)</span>'}</div>
                                    ${oldExtra}
                                </div>
                                <div class="p-3 diff-col">
                                    <div class="text-primary mb-2 border-bottom pb-1"><strong><i class="fas fa-edit"></i> Đề xuất của ${escapeHtml(entry.submitter_name)}</strong></div>
                                    <div>${rightHtml || '<span class="text-muted font-italic">(Trống)</span>'}</div>
                                    ${newExtra}
                                </div>
                            </div>
                        </div>
                    `;
                });

                if (!html) {
                    html = '<div class="alert alert-info mb-0">Không có trường dữ liệu nào thay đổi so với bản gốc.</div>';
                }

                viewer.innerHTML = html;
            }

            function selectDraftTab(draftId) {
                activeDraftId = Number(draftId);
                document.querySelectorAll('.js-diff-user-tab').forEach(btn => {
                    const isAct = Number(btn.dataset.draftId) === activeDraftId;
                    btn.classList.toggle('active', isAct);
                    btn.classList.toggle('btn-primary', isAct);
                    btn.classList.toggle('btn-outline-primary', !isAct);
                });
                const entry = diffEntries.find(e => Number(e.id) === activeDraftId) || diffEntries[0];
                renderDiffForEntry(entry);
            }

            document.querySelectorAll('.js-diff-user-tab').forEach(btn => {
                btn.addEventListener('click', function () {
                    selectDraftTab(this.dataset.draftId);
                });
            });

            // Cho phép mở thẳng modal diff với một user cụ thể từ thanh thông báo phía trên
            window.openProjectDiffForDraft = function (draftId) {
                if (draftId) {
                    activeDraftId = Number(draftId);
                }
                $('#diffModal').modal('show');
            };

            $('#diffModal').on('show.bs.modal', function () {
                selectDraftTab(activeDraftId);
            });
        });
    </script>
@endif
