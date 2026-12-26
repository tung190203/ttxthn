(function () {
    const root = document.getElementById('chatbot-v2-root');
    if (!root) return;

    const TAB = root.dataset.tab;
    const CAN_MANAGER = root.dataset.canManager === '1';
    const CAN_LEADER = root.dataset.canLeader === '1';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function esc(s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function fmtVN(iso) {
        if (!iso) return '—';
        try {
            const raw = String(iso).trim();
            const isoStr = (raw.includes(' ') && !raw.includes('T')) ? raw.replace(' ', 'T') : raw;
            const normalized = /(Z|[+-]\d{2}:?\d{2})$/i.test(isoStr) ? isoStr : (isoStr + 'Z');
            const d = new Date(normalized);
            if (isNaN(d.getTime())) return raw;
            return d.toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' });
        } catch (e) {
            return String(iso);
        }
    }

    function notifyOk(msg) {
        if (window.toastr) toastr.success(msg);
        else alert(msg);
    }

    function notifyErr(msg) {
        if (window.toastr) toastr.error(msg);
        else alert(msg);
    }

    async function api(url, opts = {}) {
        const headers = Object.assign({ 'X-CSRF-TOKEN': CSRF }, opts.headers || {});
        if (opts.json !== undefined) {
            headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(opts.json);
            delete opts.json;
        }
        const res = await fetch(url, Object.assign({}, opts, { headers }));
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            throw new Error(data.detail || data.message || data.error || ('HTTP ' + res.status));
        }
        return data;
    }

    // =========================================================================
    // 1. PAGE SCENARIOS (4.11 + 4.16 draft)
    // =========================================================================
    if (TAB === 'page_scenarios') {
        async function loadScenarios() {
            const box = document.getElementById('v2-scenarios-container');
            box.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
            try {
                const res = await api('/backend/chatbot-admin/page-scenarios');
                const items = res.items || [];
                if (!items.length) {
                    box.innerHTML = '<div class="text-muted">Không có dữ liệu kịch bản.</div>';
                    return;
                }
                const pageLabels = { home: 'Trang chủ', project: 'Trang chi tiết dự án', vrtour: 'VR Tour 360°' };
                let html = '<div class="row">';
                items.forEach((it, idx) => {
                    const qText = Array.isArray(it.questions) ? it.questions.join('\n') : '';
                    html += `
                    <div class="col-lg-6 mb-4">
                        <div class="card border h-100">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                                <span class="font-weight-bold">${esc(pageLabels[it.page] || it.page)} — <span class="badge badge-primary text-uppercase">${esc(it.language)}</span></span>
                                <button class="btn btn-xs btn-outline-secondary v2-sc-reset" data-page="${esc(it.page)}" data-lang="${esc(it.language)}"><i class="fas fa-undo mr-1"></i>Mặc định</button>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="small font-weight-bold">Lời chào (≤1000 ký tự)</label>
                                    <textarea class="form-control form-control-sm v2-sc-greeting" data-idx="${idx}" rows="3" maxlength="1000">${esc(it.greeting || '')}</textarea>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Câu gợi ý (mỗi dòng 1 câu, tối đa 6 câu × 140 ký tự)</label>
                                    <textarea class="form-control form-control-sm v2-sc-questions" data-idx="${idx}" rows="4">${esc(qText)}</textarea>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="small font-weight-bold">Chỉ dẫn phạm vi (scope, ≤1000 ký tự)</label>
                                    <textarea class="form-control form-control-sm v2-sc-scope" data-idx="${idx}" rows="2" maxlength="1000">${esc(it.scope || '')}</textarea>
                                </div>
                                <div class="d-flex flex-wrap mt-2" style="gap:6px;">
                                    <button class="btn btn-sm btn-primary v2-sc-save" data-idx="${idx}" data-page="${esc(it.page)}" data-lang="${esc(it.language)}"><i class="fas fa-save mr-1"></i>Lưu áp dụng</button>
                                    <button class="btn btn-sm btn-outline-warning v2-sc-draft" data-idx="${idx}" data-page="${esc(it.page)}" data-lang="${esc(it.language)}"><i class="fas fa-flask mr-1"></i>Lưu nháp (Sandbox)</button>
                                </div>
                            </div>
                        </div>
                    </div>`;
                });
                html += '</div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-sc-save').forEach(btn => {
                    btn.onclick = async () => {
                        const i = btn.dataset.idx;
                        const payload = collectScenarioPayload(i);
                        btn.disabled = true;
                        try {
                            await api(`/backend/chatbot-admin/page-scenarios/${btn.dataset.page}/${btn.dataset.lang}`, { method: 'PUT', json: payload });
                            notifyOk('Đã lưu kịch bản theo trang (hiệu lực trong ≤60s).');
                        } catch (e) { notifyErr(e.message); }
                        btn.disabled = false;
                    };
                });
                box.querySelectorAll('.v2-sc-draft').forEach(btn => {
                    btn.onclick = async () => {
                        const i = btn.dataset.idx;
                        const payload = collectScenarioPayload(i);
                        btn.disabled = true;
                        try {
                            await api('/backend/chatbot-admin/config-drafts', {
                                method: 'PUT',
                                json: { scope: 'page_scenario', target: `${btn.dataset.page}/${btn.dataset.lang}`, value: payload }
                            });
                            notifyOk('Đã lưu bản nháp kịch bản (hiệu lực với sandbox trong ≤15s).');
                        } catch (e) { notifyErr(e.message); }
                        btn.disabled = false;
                    };
                });
                box.querySelectorAll('.v2-sc-reset').forEach(btn => {
                    btn.onclick = async () => {
                        if (!confirm('Khôi phục kịch bản này về mặc định?')) return;
                        try {
                            await api(`/backend/chatbot-admin/page-scenarios/${btn.dataset.page}/${btn.dataset.lang}/reset`, { method: 'POST' });
                            notifyOk('Đã khôi phục mặc định.');
                            loadScenarios();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
            } catch (e) {
                box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        function collectScenarioPayload(idx) {
            const greeting = document.querySelector(`.v2-sc-greeting[data-idx="${idx}"]`)?.value || '';
            const qRaw = document.querySelector(`.v2-sc-questions[data-idx="${idx}"]`)?.value || '';
            const scope = document.querySelector(`.v2-sc-scope[data-idx="${idx}"]`)?.value || '';
            const questions = qRaw.split('\n').map(s => s.trim()).filter(Boolean);
            return { greeting, questions, scope };
        }

        document.getElementById('v2-reload-scenarios')?.addEventListener('click', loadScenarios);
        loadScenarios();
    }

    // =========================================================================
    // 2. QUALITY MONITORING & IMPROVEMENTS (4.13)
    // =========================================================================
    if (TAB === 'quality') {
        async function loadQualityAll() {
            await Promise.all([loadQualityReport(), loadQualityReview(), loadImprovements()]);
        }

        async function loadQualityReport() {
            const box = document.getElementById('v2-quality-metrics');
            const month = document.getElementById('v2-quality-month').value;
            const scope = document.getElementById('v2-quality-scope').value;
            box.innerHTML = '<div class="spinner-border text-primary"></div>';
            try {
                const res = await api(`/backend/chatbot-admin/quality/report?month=${encodeURIComponent(month)}&scope=${encodeURIComponent(scope)}`);
                const m = res.metrics || {};
                const fb = m.feedback || {};
                const lat = m.latency_ms || {};
                const cards = [
                    { label: 'Phiên / Câu hỏi', val: `${m.sessions || 0} / ${m.questions || 0}`, cls: 'bg-info' },
                    { label: 'Đánh giá hữu ích', val: `${fb.helpful_pct ?? 0}% (${fb.helpful || 0}/${fb.total || 0})`, cls: 'bg-success' },
                    { label: 'Cần rà soát', val: `${m.need_review || 0} câu`, cls: 'bg-warning' },
                    { label: 'Độ trễ P50 / P95', val: `${lat.p50 ?? 0}ms / ${lat.p95 ?? 0}ms`, cls: 'bg-primary' },
                ];
                let html = '<div class="row">';
                cards.forEach(c => {
                    html += `<div class="col-md-3 col-6 mb-2"><div class="small-box ${c.cls} mb-0"><div class="inner"><h4 class="mb-1">${esc(c.val)}</h4><p class="mb-0 small">${esc(c.label)}</p></div></div></div>`;
                });
                html += '</div>';
                const details = [
                    ['Chưa có dữ liệu', m.no_data],
                    ['Đánh giá tiêu cực', m.negative_feedback],
                    ['Bị chặn (Blacklist)', m.blocked],
                    ['Lỗi AI', m.error],
                    ['Không tra cứu (no_tool)', m.no_tool],
                    ['Chuyển model dự phòng', m.model_fallback],
                ];
                html += '<div class="d-flex flex-wrap mt-2" style="gap:8px;">';
                details.forEach(([lbl, obj]) => {
                    const cnt = obj?.count ?? 0;
                    const pct = obj?.pct ?? 0;
                    html += `<span class="badge badge-light border p-2">${esc(lbl)}: <strong>${cnt}</strong> (${pct}%)</span>`;
                });
                html += '</div>';
                box.innerHTML = html;
            } catch (e) {
                box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        async function loadQualityReview() {
            const box = document.getElementById('v2-quality-review-table');
            const month = document.getElementById('v2-quality-month').value;
            const scope = document.getElementById('v2-quality-scope').value;
            const reason = document.getElementById('v2-quality-reason').value;
            box.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
            try {
                const qs = new URLSearchParams({ month, scope, page_size: 30 });
                if (reason) qs.set('reason', reason);
                const res = await api(`/backend/chatbot-admin/quality/review?${qs.toString()}`);
                const items = res.items || [];
                if (!items.length) {
                    box.innerHTML = '<div class="text-muted text-center py-3">Không có câu trả lời nào cần rà soát trong kỳ này.</div>';
                    return;
                }
                let html = '<div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>Thời gian</th><th>Câu hỏi &amp; Trả lời</th><th>Lý do</th><th>Hành động</th></tr></thead><tbody>';
                items.forEach(it => {
                    const reasons = (it.reasons || []).map(r => `<span class="badge badge-warning mr-1">${esc(r)}</span>`).join('');
                    const impBtn = it.improvement
                        ? `<span class="badge badge-info">Đã thêm (#${it.improvement.id} - ${esc(it.improvement.status)})</span>`
                        : `<button class="btn btn-xs btn-outline-danger v2-add-imp" data-mid="${esc(it.message_id)}"><i class="fas fa-flag mr-1"></i>Cần cải thiện</button>`;
                    html += `<tr>
                        <td class="small text-nowrap">${fmtVN(it.created_at)}</td>
                        <td class="small">
                            <div><strong>Hỏi:</strong> ${esc(it.question)}</div>
                            <div class="text-muted mt-1"><strong>Đáp:</strong> ${esc(it.answer)}</div>
                            ${it.comment ? `<div class="text-danger mt-1"><strong>Góp ý:</strong> ${esc(it.comment)}</div>` : ''}
                        </td>
                        <td>${reasons}</td>
                        <td class="text-nowrap">${impBtn}</td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-add-imp').forEach(btn => {
                    btn.onclick = async () => {
                        const note = prompt('Nhập ghi chú cần cải thiện (tùy chọn):', '');
                        if (note === null) return;
                        try {
                            await api('/backend/chatbot-admin/quality/improvements', {
                                method: 'POST',
                                json: { message_id: btn.dataset.mid, note }
                            });
                            notifyOk('Đã thêm vào danh sách cần cải thiện.');
                            loadQualityReview();
                            loadImprovements();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
            } catch (e) {
                box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        async function loadImprovements() {
            const box = document.getElementById('v2-quality-improvements-table');
            const st = document.getElementById('v2-imp-status').value;
            box.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
            try {
                const qs = new URLSearchParams({ page_size: 50 });
                if (st) qs.set('status', st);
                const res = await api(`/backend/chatbot-admin/quality/improvements?${qs.toString()}`);
                const items = res.items || [];
                if (!items.length) {
                    box.innerHTML = '<div class="text-muted text-center py-3">Danh sách cần cải thiện đang trống.</div>';
                    return;
                }
                let html = '<div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>#</th><th>Câu hỏi &amp; Trả lời</th><th>Ghi chú</th><th>Trạng thái</th><th>Người tạo</th><th>Thao tác</th></tr></thead><tbody>';
                items.forEach(it => {
                    const nextStatus = it.status === 'done' ? 'open' : 'done';
                    html += `<tr>
                        <td>#${it.id}</td>
                        <td class="small"><div><strong>Hỏi:</strong> ${esc(it.question)}</div><div class="text-muted">${esc((it.answer || '').slice(0, 260))}</div></td>
                        <td class="small">${esc(it.note || '—')}</td>
                        <td><span class="badge ${it.status === 'done' ? 'badge-success' : 'badge-warning'}">${esc(it.status)}</span></td>
                        <td class="small">${esc(it.created_by_name || '—')}<br><span class="text-muted">${fmtVN(it.created_at)}</span></td>
                        <td class="text-nowrap">
                            <button class="btn btn-xs btn-outline-success v2-imp-toggle" data-id="${it.id}" data-next="${nextStatus}">${nextStatus === 'done' ? 'Đánh dấu xong' : 'Mở lại'}</button>
                            <button class="btn btn-xs btn-outline-danger v2-imp-del" data-id="${it.id}"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-imp-toggle').forEach(btn => {
                    btn.onclick = async () => {
                        try {
                            await api(`/backend/chatbot-admin/quality/improvements/${btn.dataset.id}`, {
                                method: 'PATCH',
                                json: { status: btn.dataset.next }
                            });
                            notifyOk('Đã cập nhật trạng thái.');
                            loadImprovements();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
                box.querySelectorAll('.v2-imp-del').forEach(btn => {
                    btn.onclick = async () => {
                        if (!confirm('Xóa mục này khỏi danh sách cần cải thiện?')) return;
                        try {
                            await api(`/backend/chatbot-admin/quality/improvements/${btn.dataset.id}`, { method: 'DELETE' });
                            notifyOk('Đã xóa.');
                            loadImprovements();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
            } catch (e) {
                box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        document.getElementById('v2-quality-reload')?.addEventListener('click', loadQualityAll);
        document.getElementById('v2-quality-review-filter')?.addEventListener('click', loadQualityReview);
        document.getElementById('v2-imp-reload')?.addEventListener('click', loadImprovements);
        loadQualityAll();
    }

    // =========================================================================
    // 3. WEEKLY REPORTS (4.14)
    // =========================================================================
    if (TAB === 'weekly_reports') {
        async function loadWeeklySettings() {
            try {
                const res = await api('/backend/chatbot-admin/reports/weekly/settings');
                document.getElementById('v2-weekly-enabled').checked = !!res.enabled;
                document.getElementById('v2-weekly-recipients').value = (res.recipients || []).join('\n');
            } catch (e) { notifyErr(e.message); }
        }

        document.getElementById('v2-weekly-save')?.addEventListener('click', async function () {
            const enabled = document.getElementById('v2-weekly-enabled').checked;
            const recipients = document.getElementById('v2-weekly-recipients').value.split('\n').map(s => s.trim()).filter(Boolean);
            try {
                await api('/backend/chatbot-admin/reports/weekly/settings', { method: 'PUT', json: { enabled, recipients } });
                notifyOk('Đã lưu cấu hình báo cáo tuần.');
            } catch (e) { notifyErr(e.message); }
        });

        async function loadWeeklyPreview(useAi) {
            const box = document.getElementById('v2-weekly-preview-box');
            const dateTo = document.getElementById('v2-weekly-dateto').value;
            box.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div> Đang tạo bản xem trước...';
            try {
                const qs = new URLSearchParams({ ai: useAi ? 'true' : 'false' });
                if (dateTo) qs.set('date_to', dateTo);
                const res = await api(`/backend/chatbot-admin/reports/weekly?${qs.toString()}`);
                box.innerHTML = `
                    <div class="alert alert-light border mb-2"><strong>Tóm tắt (${res.summary_by_ai ? 'AI viết' : 'Theo mẫu'}):</strong><div class="mt-1">${esc(res.summary || '')}</div></div>
                    <pre class="bg-light p-3 border rounded small" style="white-space:pre-wrap;max-height:420px;overflow:auto;">${esc(res.text || JSON.stringify(res, null, 2))}</pre>
                `;
            } catch (e) {
                box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        document.getElementById('v2-weekly-preview-noai')?.addEventListener('click', () => loadWeeklyPreview(false));
        document.getElementById('v2-weekly-preview-ai')?.addEventListener('click', () => loadWeeklyPreview(true));
        document.getElementById('v2-weekly-send-now')?.addEventListener('click', async () => {
            if (!confirm('Gửi email báo cáo tuần ngay tới danh sách người nhận?')) return;
            const dateTo = document.getElementById('v2-weekly-dateto').value;
            try {
                const qs = dateTo ? `?date_to=${encodeURIComponent(dateTo)}` : '';
                const res = await api(`/backend/chatbot-admin/reports/weekly/send${qs}`, { method: 'POST' });
                notifyOk(res.message || 'Đã gửi báo cáo tuần.');
            } catch (e) { notifyErr(e.message); }
        });

        loadWeeklySettings();
    }

    // =========================================================================
    // 4. CITATIONS STATS (4.6)
    // =========================================================================
    if (TAB === 'citations') {
        async function loadCitations() {
            const box = document.getElementById('v2-citations-container');
            const df = document.getElementById('v2-cit-from').value;
            const dt = document.getElementById('v2-cit-to').value;
            box.innerHTML = '<div class="spinner-border text-primary"></div>';
            try {
                const qs = new URLSearchParams({ date_from: df, date_to: dt, limit: 20 });
                const res = await api(`/backend/chatbot-admin/stats/citations?${qs.toString()}`);
                let html = `
                    <div class="row mb-3">
                        <div class="col-md-4"><div class="small-box bg-info mb-0"><div class="inner"><h4>${res.total_answers || 0}</h4><p class="mb-0">Tổng câu trả lời</p></div></div></div>
                        <div class="col-md-4"><div class="small-box bg-success mb-0"><div class="inner"><h4>${res.answers_with_citations || 0}</h4><p class="mb-0">Câu có dẫn nguồn</p></div></div></div>
                        <div class="col-md-4"><div class="small-box bg-primary mb-0"><div class="inner"><h4>${res.distinct_sources || 0}</h4><p class="mb-0">Số nguồn khác nhau</p></div></div></div>
                    </div>
                `;
                const renderList = (title, arr) => {
                    let s = `<div class="col-lg-6 mb-3"><div class="card border h-100"><div class="card-header bg-light font-weight-bold py-2">${title} (${(arr || []).length})</div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr><th>Nguồn</th><th>Loại</th><th class="text-right">Lượt</th></tr></thead><tbody>`;
                    if (!arr || !arr.length) s += '<tr><td colspan="3" class="text-center text-muted py-3">Không có dữ liệu</td></tr>';
                    (arr || []).forEach(it => {
                        const name = it.url ? `<a href="${esc(it.url)}" target="_blank">${esc(it.title || it.url)}</a>` : esc(it.title || it.doc_id || '—');
                        s += `<tr><td class="small">${name}</td><td><span class="badge badge-light border">${esc(it.source_type || '—')}</span></td><td class="text-right font-weight-bold">${it.count ?? 0}</td></tr>`;
                    });
                    return s + '</tbody></table></div></div></div>';
                };
                html += '<div class="row">' + renderList('Trích dẫn nhiều nhất', res.top) + renderList('Trích dẫn ít nhất', res.least_cited) + '</div>';
                html += '<div class="row">';
                html += `<div class="col-lg-6 mb-3"><div class="card border h-100"><div class="card-header bg-light font-weight-bold py-2">Tài liệu nội bộ chưa từng được trích (${(res.never_cited_docs || []).length})</div><div class="card-body small">${(res.never_cited_docs || []).map(d => `<div>• ${esc(d.title || d.doc_id || d)}</div>`).join('') || '<span class="text-muted">Không có</span>'}</div></div></div>`;
                html += `<div class="col-lg-6 mb-3"><div class="card border h-100"><div class="card-header bg-light font-weight-bold py-2">Dự án chưa từng được trích (${res.never_cited_projects_total ?? (res.never_cited_projects || []).length})</div><div class="card-body small" style="max-height:240px;overflow:auto;">${(res.never_cited_projects || []).map(p => `<div>• ${esc(p.name || p.title || p)}</div>`).join('') || '<span class="text-muted">Không có</span>'}</div></div></div>`;
                html += '</div>';
                box.innerHTML = html;
            } catch (e) {
                box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        document.getElementById('v2-cit-reload')?.addEventListener('click', loadCitations);
        loadCitations();
    }

    // =========================================================================
    // 5. MODEL CYCLE: ROLLOUT (4.15) & EVALS (4.17)
    // =========================================================================
    if (TAB === 'model_cycle') {
        async function loadRollout() {
            try {
                const res = await api('/backend/chatbot-admin/rollout');
                document.getElementById('v2-rollout-candidate').value = res.candidate || '';
                document.getElementById('v2-rollout-percent').value = res.percent ?? 0;
                const appr = res.approval ? `Trạng thái duyệt gần nhất: <strong>${esc(res.approval.status)}</strong> (#${res.approval.id})` : 'Chưa gửi yêu cầu duyệt';
                document.getElementById('v2-rollout-info').innerHTML = `
                    <div>Model chính: <span class="badge badge-primary">${esc(res.primary_model || '—')}</span> • Dự phòng: <code>${esc((res.fallback_models || []).join(', '))}</code></div>
                    <div class="mt-1">Ứng viên: <strong>${esc(res.candidate || 'Chưa đặt')}</strong> (${res.percent ?? 0}%) • ${appr}</div>
                `;
            } catch (e) {
                document.getElementById('v2-rollout-info').innerHTML = `<span class="text-danger">${esc(e.message)}</span>`;
            }
            loadApprovals();
            loadRolloutCompare();
        }

        async function loadApprovals() {
            const box = document.getElementById('v2-rollout-approvals-table');
            try {
                const res = await api('/backend/chatbot-admin/rollout/approvals?page_size=20');
                const items = res.items || [];
                if (!items.length) { box.innerHTML = '<div class="text-muted small">Chưa có yêu cầu duyệt nào.</div>'; return; }
                let html = '<div class="table-responsive"><table class="table table-bordered table-sm small"><thead><tr><th>#</th><th>Model</th><th>Eval Run</th><th>Trạng thái</th><th>Quản lý (Cấp 1)</th><th>Lãnh đạo (Cấp 2)</th><th>Thao tác duyệt</th></tr></thead><tbody>';
                items.forEach(a => {
                    let actions = '—';
                    if (a.status === 'pending_manager' && CAN_MANAGER) {
                        actions = `<button class="btn btn-xs btn-success v2-appr-btn mr-1" data-id="${a.id}" data-level="manager" data-ok="1">Duyệt (QL)</button>
                                   <button class="btn btn-xs btn-danger v2-appr-btn" data-id="${a.id}" data-level="manager" data-ok="0">Từ chối</button>`;
                    } else if (a.status === 'pending_leader' && CAN_LEADER) {
                        actions = `<button class="btn btn-xs btn-success v2-appr-btn mr-1" data-id="${a.id}" data-level="leader" data-ok="1">Duyệt (LĐ)</button>
                                   <button class="btn btn-xs btn-danger v2-appr-btn" data-id="${a.id}" data-level="leader" data-ok="0">Từ chối</button>`;
                    }
                    const ev = a.eval_result ? `${a.eval_result.passed}/${a.eval_result.total} (Judge: ${a.eval_result.avg_judge})` : `#${a.eval_run_id}`;
                    html += `<tr>
                        <td>#${a.id}</td>
                        <td><strong>${esc(a.model)}</strong><br><span class="text-muted">${esc(a.requested_by || '')}</span></td>
                        <td>#${a.eval_run_id} • ${esc(ev)}</td>
                        <td><span class="badge badge-info">${esc(a.status)}</span></td>
                        <td>${a.manager ? `${esc(a.manager.name)}<br>${fmtVN(a.manager.at)}` : '—'}</td>
                        <td>${a.leader ? `${esc(a.leader.name)}<br>${fmtVN(a.leader.at)}` : '—'}</td>
                        <td class="text-nowrap">${actions}</td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-appr-btn').forEach(btn => {
                    btn.onclick = async () => {
                        const approve = btn.dataset.ok === '1';
                        const note = prompt(approve ? 'Ghi chú phê duyệt (tùy chọn):' : 'Nhập lý do từ chối (bắt buộc):', '');
                        if (note === null) return;
                        try {
                            await api(`/backend/chatbot-admin/rollout/approvals/${btn.dataset.id}/decision`, {
                                method: 'POST',
                                json: { level: btn.dataset.level, approve, note }
                            });
                            notifyOk(approve ? 'Đã phê duyệt thành công.' : 'Đã từ chối yêu cầu.');
                            loadRollout();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
            } catch (e) { box.innerHTML = `<div class="text-danger small">${esc(e.message)}</div>`; }
        }

        async function loadRolloutCompare() {
            const box = document.getElementById('v2-rollout-compare-table');
            try {
                const res = await api('/backend/chatbot-admin/rollout/compare');
                box.innerHTML = `<pre class="bg-light p-2 border rounded small" style="max-height:240px;overflow:auto;">${esc(JSON.stringify(res, null, 2))}</pre>`;
            } catch (e) { box.innerHTML = `<div class="text-muted small">${esc(e.message)}</div>`; }
        }

        document.getElementById('v2-rollout-save')?.addEventListener('click', async () => {
            const candidate = (document.getElementById('v2-rollout-candidate').value || '').trim();
            const percent = parseInt(document.getElementById('v2-rollout-percent').value, 10) || 0;
            try {
                await api('/backend/chatbot-admin/rollout', { method: 'PUT', json: { candidate_model: candidate || null, percent } });
                notifyOk('Đã lưu cấu hình triển khai model.');
                loadRollout();
            } catch (e) { notifyErr(e.message); }
        });

        document.getElementById('v2-rollout-rollback')?.addEventListener('click', async () => {
            if (!confirm('Quay lui ngay về 0% (toàn bộ phiên về model chính)?')) return;
            try {
                await api('/backend/chatbot-admin/rollout/rollback', { method: 'POST' });
                notifyOk('Đã quay lui về 0%.');
                loadRollout();
            } catch (e) { notifyErr(e.message); }
        });

        document.getElementById('v2-approval-submit')?.addEventListener('click', async () => {
            const evalId = parseInt(document.getElementById('v2-approval-eval-id').value, 10);
            const note = (document.getElementById('v2-approval-note').value || '').trim();
            if (!evalId) { notifyErr('Vui lòng nhập eval_run_id.'); return; }
            try {
                await api('/backend/chatbot-admin/rollout/approvals', { method: 'POST', json: { eval_run_id: evalId, note } });
                notifyOk('Đã gửi yêu cầu duyệt 2 cấp.');
                loadRollout();
            } catch (e) { notifyErr(e.message); }
        });

        // 4.17 Evals
        async function loadEvals() {
            const box = document.getElementById('v2-eval-runs-table');
            try {
                const [runsRes, setRes] = await Promise.all([
                    api('/backend/chatbot-admin/evals/runs?page_size=20'),
                    api('/backend/chatbot-admin/evals/settings').catch(() => ({}))
                ]);
                if (setRes && typeof setRes.nightly_enabled === 'boolean') {
                    document.getElementById('v2-eval-nightly').checked = setRes.nightly_enabled;
                }
                const items = runsRes.items || [];
                if (!items.length) { box.innerHTML = '<div class="text-muted small">Chưa có lần chạy đánh giá nào.</div>'; return; }
                let html = '<div class="table-responsive"><table class="table table-bordered table-sm small"><thead><tr><th>ID</th><th>Model</th><th>Trạng thái</th><th>Đạt / Tổng</th><th>Điểm Judge</th><th>P95 (ms)</th><th>Chi phí</th><th>Thời gian</th><th>Chi tiết</th></tr></thead><tbody>';
                items.forEach(r => {
                    const s = r.summary || {};
                    html += `<tr>
                        <td><strong>#${r.id}</strong></td>
                        <td>${esc(r.model || '—')}</td>
                        <td><span class="badge ${r.status === 'completed' ? 'badge-success' : (r.status === 'failed' ? 'badge-danger' : 'badge-warning')}">${esc(r.status)}</span></td>
                        <td>${s.hard_check_pass_count ?? r.done ?? '—'} / ${s.total ?? r.total ?? '—'}</td>
                        <td>${s.avg_judge_overall ?? '—'}</td>
                        <td>${s.latency?.p95_ms ?? '—'}</td>
                        <td>$${Number(s.cost_usd || 0).toFixed(4)}</td>
                        <td>${r.started_at ? fmtVN(r.started_at) + (r.finished_at ? '<br><small class="text-muted">Xong: ' + fmtVN(r.finished_at) + '</small>' : '') : fmtVN(r.finished_at || r.created_at)}</td>
                        <td class="text-nowrap"><button class="btn btn-xs btn-outline-primary v2-eval-detail-btn" data-id="${r.id}"><i class="fas fa-eye mr-1"></i>Xem câu</button></td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-eval-detail-btn').forEach(btn => {
                    btn.onclick = () => openEvalRunDetail(btn.dataset.id);
                });
            } catch (e) { box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`; }
        }

        let currentEvalCases = [];

        function renderEvalCasesTable(filter) {
            const box = document.getElementById('v2-eval-modal-cases');
            const list = currentEvalCases.filter(c => {
                if (filter === 'passed') return !!c.passed;
                if (filter === 'failed') return !c.passed;
                return true;
            });
            if (!list.length) {
                box.innerHTML = '<div class="text-center text-muted py-3">Không có câu nào khớp bộ lọc.</div>';
                return;
            }
            let html = '<table class="table table-bordered table-sm small"><thead><tr><th>#</th><th>Nhóm</th><th>Câu hỏi &amp; Trả lời</th><th>Kết quả</th><th>Judge / Thời gian</th></tr></thead><tbody>';
            list.forEach(c => {
                html += `<tr>
                    <td>${esc(c.id)}</td>
                    <td><span class="badge badge-light border">${esc(c.group || '—')}</span></td>
                    <td>
                        <div><strong>Hỏi:</strong> ${esc(c.message)}</div>
                        <div class="text-muted mt-1"><strong>Đáp:</strong> ${esc(c.response)}</div>
                        ${c.check_detail ? `<div class="text-danger mt-1"><strong>Ghi chú:</strong> ${esc(c.check_detail)}</div>` : ''}
                    </td>
                    <td class="text-nowrap"><span class="badge ${c.passed ? 'badge-success' : 'badge-danger'}">${c.passed ? 'Đạt' : 'Chưa đạt'}</span></td>
                    <td class="text-nowrap">${c.judge_overall ?? '—'}/100<br>${c.response_time_ms ?? '—'}ms<br>$${Number(c.cost_usd || 0).toFixed(4)}</td>
                </tr>`;
            });
            html += '</tbody></table>';
            box.innerHTML = html;
        }

        async function openEvalRunDetail(runId) {
            document.getElementById('v2-eval-modal-title').textContent = `Chi tiết lần chạy đánh giá #${runId}`;
            document.getElementById('v2-eval-modal-summary').textContent = 'Đang tải...';
            document.getElementById('v2-eval-modal-cases').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
            document.getElementById('v2-eval-case-filter').value = 'all';
            $('#v2EvalDetailModal').modal('show');
            try {
                const res = await api(`/backend/chatbot-admin/evals/runs/${encodeURIComponent(runId)}`);
                const s = res.summary || {};
                document.getElementById('v2-eval-modal-summary').innerHTML =
                    `Model: <strong>${esc(res.model || '—')}</strong> • Đạt: <strong>${s.hard_check_pass_count ?? '—'}/${s.total ?? '—'}</strong> • Judge TB: <strong>${s.avg_judge_overall ?? '—'}</strong> • Chi phí: <strong>$${Number(s.cost_usd || 0).toFixed(4)}</strong>`;
                currentEvalCases = Array.isArray(res.cases) ? res.cases : [];
                renderEvalCasesTable('all');
            } catch (e) {
                document.getElementById('v2-eval-modal-cases').innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
            }
        }

        document.getElementById('v2-eval-case-filter')?.addEventListener('change', function () {
            renderEvalCasesTable(this.value);
        });

        document.getElementById('v2-eval-start')?.addEventListener('click', async () => {
            if (!confirm('Bắt đầu chạy bộ 100 câu hỏi chuẩn (mất ~10–15 phút, tốn phí AI)?')) return;
            const model = (document.getElementById('v2-eval-model').value || '').trim();
            try {
                await api('/backend/chatbot-admin/evals/runs', { method: 'POST', json: model ? { model } : {} });
                notifyOk('Đã khởi chạy đánh giá 100 câu hỏi chuẩn.');
                loadEvals();
            } catch (e) { notifyErr(e.message); }
        });
        document.getElementById('v2-eval-reload')?.addEventListener('click', loadEvals);
        document.getElementById('v2-eval-nightly')?.addEventListener('change', async function () {
            try {
                await api('/backend/chatbot-admin/evals/settings', { method: 'PUT', json: { nightly_enabled: this.checked } });
                notifyOk('Đã cập nhật lịch chạy đêm 01:00.');
            } catch (e) { notifyErr(e.message); }
        });
        document.getElementById('v2-eval-compare-btn')?.addEventListener('click', async () => {
            const base = document.getElementById('v2-eval-base').value;
            const cand = document.getElementById('v2-eval-cand').value;
            if (!base || !cand) { notifyErr('Nhập đủ 2 ID lần chạy để so sánh.'); return; }
            const box = document.getElementById('v2-eval-compare-result');
            box.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div>';
            try {
                const res = await api(`/backend/chatbot-admin/evals/compare?base=${encodeURIComponent(base)}&candidate=${encodeURIComponent(cand)}`);
                box.innerHTML = `<pre class="bg-light p-2 border rounded small" style="max-height:300px;overflow:auto;">${esc(JSON.stringify(res, null, 2))}</pre>`;
            } catch (e) { box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`; }
        });

        loadRollout();
        loadEvals();
    }

    // =========================================================================
    // 6. PROCEDURES KNOWLEDGE BASE (4.18)
    // =========================================================================
    if (TAB === 'procedures') {
        async function loadProcStatus() {
            const box = document.getElementById('v2-proc-status');
            try {
                const s = await api('/backend/chatbot-admin/procedures/status');
                box.innerHTML = `
                    <div class="row">
                        <div class="col-md-3 col-6"><div class="small-box bg-info mb-0"><div class="inner"><h4>${s.procedure_count ?? 0}</h4><p class="mb-0">Tổng thủ tục</p></div></div></div>
                        <div class="col-md-3 col-6"><div class="small-box bg-success mb-0"><div class="inner"><h4>${s.verified_by_center ?? 0}</h4><p class="mb-0">Trung tâm đã duyệt</p></div></div></div>
                        <div class="col-md-3 col-6"><div class="small-box bg-warning mb-0"><div class="inner"><h4>${s.missing_documents ?? 0}</h4><p class="mb-0">Còn thiếu hồ sơ</p></div></div></div>
                        <div class="col-md-3 col-6"><div class="small-box bg-danger mb-0"><div class="inner"><h4>${s.missing_steps ?? 0}</h4><p class="mb-0">Còn thiếu các bước</p></div></div></div>
                    </div>
                    <div class="small text-muted mt-2 text-left">Nguồn: <strong>${esc(s.source || '—')}</strong> • Lần tải lên gần nhất: ${fmtVN(s.last_upload)}</div>
                `;
            } catch (e) { box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`; }
        }

        async function uploadProc(dryRun) {
            const fileInput = document.getElementById('v2-proc-file');
            if (!fileInput || !fileInput.files || !fileInput.files[0]) {
                notifyErr('Vui lòng chọn file Excel (.xlsx).');
                return;
            }
            const fd = new FormData();
            fd.append('file', fileInput.files[0]);
            const preview = document.getElementById('v2-proc-preview');
            preview.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div> Đang xử lý file...';
            try {
                const res = await api(`/backend/chatbot-admin/procedures/import?dry_run=${dryRun ? 'true' : 'false'}`, {
                    method: 'POST',
                    body: fd
                });
                let html = `<div class="alert ${dryRun ? 'alert-info' : 'alert-success'} py-2 small">
                    <strong>${dryRun ? 'Kết quả xem trước (Dry-run):' : 'Đã áp dụng thành công!'}</strong>
                    Thêm mới: <strong>${res.added ?? 0}</strong> • Cập nhật: <strong>${res.updated ?? 0}</strong> • Giữ nguyên: <strong>${res.unchanged ?? 0}</strong> • Bỏ qua: <strong>${(res.skipped || []).length}</strong> • Tổng sau gộp: <strong>${res.total ?? 0}</strong>
                </div>`;
                if (Array.isArray(res.changes) && res.changes.length) {
                    html += '<div class="table-responsive" style="max-height:280px;overflow:auto;"><table class="table table-bordered table-sm small bg-white"><thead><tr><th>Dòng</th><th>Mã</th><th>Tên thủ tục</th><th>Hành động</th><th>Trường đổi</th></tr></thead><tbody>';
                    res.changes.forEach(c => {
                        html += `<tr><td>${c.row}</td><td><code>${esc(c.id)}</code></td><td>${esc(c.name)}</td><td><span class="badge badge-primary">${esc(c.action)}</span></td><td>${esc((c.fields || []).join(', '))}</td></tr>`;
                    });
                    html += '</tbody></table></div>';
                }
                preview.innerHTML = html;
                if (dryRun) {
                    document.getElementById('v2-proc-apply').disabled = false;
                } else {
                    document.getElementById('v2-proc-apply').disabled = true;
                    notifyOk('Đã cập nhật kho thủ tục hành chính AI.');
                    loadProcStatus();
                }
            } catch (e) {
                preview.innerHTML = `<div class="alert alert-danger small">${esc(e.message)}</div>`;
            }
        }

        document.getElementById('v2-proc-file')?.addEventListener('change', () => {
            document.getElementById('v2-proc-apply').disabled = true;
        });
        document.getElementById('v2-proc-dryrun')?.addEventListener('click', () => uploadProc(true));
        document.getElementById('v2-proc-apply')?.addEventListener('click', () => {
            if (confirm('Áp dụng file Excel này vào kho thủ tục hành chính AI ngay? (Không có nút hoàn tác)')) {
                uploadProc(false);
            }
        });

        loadProcStatus();
    }

    // =========================================================================
    // 7. CONFIG HISTORY & DRAFTS (4.12 & 4.16)
    // =========================================================================
    if (TAB === 'config_history') {
        async function loadHistory() {
            const box = document.getElementById('v2-ch-table');
            const scope = document.getElementById('v2-ch-scope').value;
            box.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
            try {
                const qs = new URLSearchParams({ page_size: 50 });
                if (scope) qs.set('scope', scope);
                const res = await api(`/backend/chatbot-admin/config-history?${qs.toString()}`);
                const items = res.items || [];
                if (!items.length) { box.innerHTML = '<div class="text-muted text-center py-3">Chưa có lịch sử thay đổi.</div>'; return; }
                let html = '<div class="table-responsive"><table class="table table-bordered table-sm small"><thead><tr><th>Thời gian</th><th>Người sửa</th><th>Phạm vi / Mục tiêu</th><th>Hành động</th><th>Trước → Sau</th><th>Khôi phục</th></tr></thead><tbody>';
                items.forEach(it => {
                    const canRestore = it.scope !== 'knowledge';
                    html += `<tr>
                        <td class="text-nowrap">${fmtVN(it.created_at)}</td>
                        <td>${esc(it.changed_by_name || it.changed_by || '—')}</td>
                        <td><span class="badge badge-light border">${esc(it.scope)}</span><br><code>${esc(it.target)}</code></td>
                        <td><span class="badge badge-info">${esc(it.action)}</span></td>
                        <td style="max-width:340px;word-break:break-word;">
                            <div class="text-muted"><strong>Trước:</strong> ${esc(JSON.stringify(it.old_value))}</div>
                            <div><strong>Sau:</strong> ${esc(JSON.stringify(it.new_value))}</div>
                        </td>
                        <td class="text-nowrap">${canRestore ? `<button class="btn btn-xs btn-outline-warning v2-restore-btn" data-id="${it.id}"><i class="fas fa-undo mr-1"></i>Hoàn tác</button>` : '—'}</td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-restore-btn').forEach(btn => {
                    btn.onclick = async () => {
                        if (!confirm('Khôi phục về giá trị trước thay đổi này?')) return;
                        try {
                            await api(`/backend/chatbot-admin/config-history/${btn.dataset.id}/restore`, { method: 'POST', json: { version: 'before' } });
                            notifyOk('Đã khôi phục cấu hình.');
                            loadHistory();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
            } catch (e) { box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`; }
        }

        async function loadDrafts() {
            const box = document.getElementById('v2-drafts-table');
            try {
                const res = await api('/backend/chatbot-admin/config-drafts');
                const items = res.items || [];
                if (!items.length) { box.innerHTML = '<div class="text-muted text-center py-3">Không có bản nháp nào đang chờ.</div>'; return; }
                let html = '<div class="table-responsive"><table class="table table-bordered table-sm small"><thead><tr><th>Phạm vi / Mục tiêu</th><th>Đang áp dụng</th><th>Bản nháp (Sandbox)</th><th>Cập nhật</th><th>Thao tác</th></tr></thead><tbody>';
                items.forEach(d => {
                    html += `<tr>
                        <td><span class="badge badge-warning">${esc(d.scope)}</span><br><code>${esc(d.target)}</code></td>
                        <td style="max-width:260px;word-break:break-word;">${esc(JSON.stringify(d.current))}</td>
                        <td style="max-width:260px;word-break:break-word;">${esc(JSON.stringify(d.draft))}</td>
                        <td class="text-nowrap">${esc(d.updated_by || '—')}<br>${fmtVN(d.updated_at)}</td>
                        <td class="text-nowrap">
                            <button class="btn btn-xs btn-success v2-draft-apply mr-1" data-scope="${esc(d.scope)}" data-target="${esc(d.target)}">Áp dụng</button>
                            <button class="btn btn-xs btn-outline-danger v2-draft-del" data-scope="${esc(d.scope)}" data-target="${esc(d.target)}">Xóa</button>
                        </td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                box.innerHTML = html;

                box.querySelectorAll('.v2-draft-apply').forEach(btn => {
                    btn.onclick = async () => {
                        if (!confirm('Áp dụng bản nháp này cho người dùng thật?')) return;
                        try {
                            await api('/backend/chatbot-admin/config-drafts/apply', {
                                method: 'POST',
                                json: { items: [{ scope: btn.dataset.scope, target: btn.dataset.target }] }
                            });
                            notifyOk('Đã áp dụng bản nháp.');
                            loadDrafts();
                            loadHistory();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
                box.querySelectorAll('.v2-draft-del').forEach(btn => {
                    btn.onclick = async () => {
                        if (!confirm('Xóa bản nháp này?')) return;
                        try {
                            await api(`/backend/chatbot-admin/config-drafts?scope=${encodeURIComponent(btn.dataset.scope)}&target=${encodeURIComponent(btn.dataset.target)}`, { method: 'DELETE' });
                            notifyOk('Đã xóa bản nháp.');
                            loadDrafts();
                        } catch (e) { notifyErr(e.message); }
                    };
                });
            } catch (e) { box.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`; }
        }

        document.getElementById('v2-ch-reload')?.addEventListener('click', loadHistory);
        document.getElementById('v2-drafts-apply-all')?.addEventListener('click', async () => {
            if (!confirm('Áp dụng TẤT CẢ bản nháp hiện có cho người dùng thật?')) return;
            try {
                await api('/backend/chatbot-admin/config-drafts/apply', { method: 'POST', json: {} });
                notifyOk('Đã áp dụng tất cả bản nháp.');
                loadDrafts();
                loadHistory();
            } catch (e) { notifyErr(e.message); }
        });

        loadHistory();
        loadDrafts();
    }

    // =========================================================================
    // 8. ALERT EMAILS (4.10)
    // =========================================================================
    if (TAB === 'alert_emails') {
        async function loadAlerts() {
            try {
                const res = await api('/backend/chatbot-admin/alert-emails');
                document.getElementById('v2-alert-env').textContent = (res.env_recipients || []).join(', ') || '(Không có)';
                document.getElementById('v2-alert-custom').value = (res.custom_recipients || []).join('\n');
                document.getElementById('v2-alert-effective').textContent = (res.effective || []).join(', ') || '(Chưa có người nhận)';
            } catch (e) { notifyErr(e.message); }
        }

        document.getElementById('v2-alert-save')?.addEventListener('click', async () => {
            const emails = document.getElementById('v2-alert-custom').value.split('\n').map(s => s.trim()).filter(Boolean);
            try {
                await api('/backend/chatbot-admin/alert-emails', { method: 'PUT', json: { emails } });
                notifyOk('Đã lưu danh sách email cảnh báo.');
                loadAlerts();
            } catch (e) { notifyErr(e.message); }
        });

        document.getElementById('v2-alert-test')?.addEventListener('click', async () => {
            try {
                const res = await api('/backend/chatbot-admin/alert-emails/test', { method: 'POST' });
                if (res.sent) notifyOk(res.message || 'Đã gửi email test.');
                else notifyErr(res.message || 'Chưa gửi được email test (máy test có thể đang tắt SMTP).');
            } catch (e) { notifyErr(e.message); }
        });

        loadAlerts();
    }
})();
