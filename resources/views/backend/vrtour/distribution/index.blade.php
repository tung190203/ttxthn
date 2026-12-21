@extends('backend.index')

@section('title')
    Quản lý phân phối mã QR &amp; Đường nhúng VRTour
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">VrTour</li>
    <li class="breadcrumb-item active">Phân phối QR &amp; Embed</li>
@endsection

@section('content')
<section class="content">
    <div class="container-fluid">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <ul class="mb-0 pl-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        @if(!$hasTables)
            <div class="alert alert-warning">
                Chưa chạy migration bảng <code>vrtour_qr_codes</code> và <code>vrtour_distribution_logs</code>. Vui lòng chạy <code>php artisan migrate</code>.
            </div>
        @endif

        {{-- 4 KPI Thống kê phân phối --}}
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ number_format($summary['total_vrtours']) }}</h3>
                        <p>VRTour đã xuất bản</p>
                    </div>
                    <div class="icon"><i class="fas fa-vr-cardboard"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>{{ number_format($summary['active_qrs']) }}</h3>
                        <p>Mã QR đang hoạt động</p>
                    </div>
                    <div class="icon"><i class="fas fa-qrcode"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3>{{ number_format($summary['total_qr_scans']) }}</h3>
                        <p>Tổng lượt quét mã QR</p>
                    </div>
                    <div class="icon"><i class="fas fa-mobile-alt"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>{{ number_format($summary['total_iframe_views']) }}</h3>
                        <p>Tổng lượt xem nhúng Iframe</p>
                    </div>
                    <div class="icon"><i class="fas fa-code"></i></div>
                </div>
            </div>
        </div>

        {{-- Biểu đồ so sánh hiệu quả theo kênh QR vs Iframe (14 ngày gần nhất) --}}
        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-chart-bar mr-1"></i> Thống kê hiệu quả phân phối theo kênh (QR vs Iframe — 14 ngày gần nhất)
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                </div>
            </div>
            <div class="card-body">
                <div style="height: 220px;">
                    <canvas id="distributionChannelChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Bộ lọc & Danh sách VRTour phân phối --}}
        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('backend_vrtour_distribution_index') }}" class="form-inline d-flex flex-wrap" style="gap: 10px;">
                    <input type="text" name="keyword" class="form-control form-control-sm" style="min-width: 260px;"
                           value="{{ $keyword }}" placeholder="Tìm theo tên dự án / slug...">
                    <select name="qr_status" class="form-control form-control-sm">
                        <option value="all" {{ $qrStatus === 'all' ? 'selected' : '' }}>Tất cả trạng thái QR</option>
                        <option value="active" {{ $qrStatus === 'active' ? 'selected' : '' }}>Đang hoạt động</option>
                        <option value="none" {{ $qrStatus === 'none' ? 'selected' : '' }}>Chưa tạo QR</option>
                        <option value="revoked" {{ $qrStatus === 'revoked' ? 'selected' : '' }}>Đã vô hiệu hóa</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search mr-1"></i> Lọc
                    </button>
                    @if($keyword !== '' || $qrStatus !== 'all')
                        <a href="{{ route('backend_vrtour_distribution_index') }}" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
                    @endif
                </form>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="thead-light">
                        <tr style="white-space: nowrap;">
                            <th style="width: 55px;">#</th>
                            <th>Dự án / VRTour</th>
                            <th style="width: 170px;">Mã QR hiện tại</th>
                            <th style="width: 140px;">Trạng thái QR</th>
                            <th style="width: 130px;" class="text-center">Lượt quét QR</th>
                            <th style="width: 145px;" class="text-center">Lượt xem Iframe</th>
                            <th style="width: 295px;" class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $idx => $item)
                            @php
                                $proj = $item->project;
                                $activeQr = $item->active_qr;
                                $modalPayload = [
                                    'project_id' => $proj->id,
                                    'project_name' => $proj->name,
                                    'project_slug' => $proj->slug,
                                    'qr_code' => $activeQr ? $activeQr->code : null,
                                    'qr_version' => $activeQr ? $activeQr->version : null,
                                    'short_url' => $activeQr ? $activeQr->short_url : null,
                                    'embed_base_url' => $item->embed_base_url,
                                    'direct_base_url' => $item->direct_base_url,
                                    'embed_config' => $item->embed_config,
                                    'save_embed_url' => route('backend_vrtour_distribution_embed_config', $proj->id),
                                    'generate_url' => route('backend_vrtour_distribution_generate', $proj->id),
                                    'hotspots' => $item->hotspots->map(fn($h) => [
                                        'id' => $h->id,
                                        'label' => $h->tooltip ?: ($h->potision ?: ('Hotspot #' . $h->id)),
                                    ])->values(),
                                ];
                                $historyPayload = $item->qr_versions->map(fn($v) => [
                                    'id' => $v->id,
                                    'code' => $v->code,
                                    'version' => $v->version,
                                    'status' => $v->status,
                                    'scan_count' => (int) $v->scan_count,
                                    'embed_view_count' => (int) $v->embed_view_count,
                                    'short_url' => $v->short_url,
                                    'creator' => $v->creator->name ?? 'Hệ thống',
                                    'created_at' => optional($v->created_at)->format('d/m/Y H:i'),
                                    'revoker' => $v->revoker->name ?? null,
                                    'revoked_at' => optional($v->revoked_at)->format('d/m/Y H:i'),
                                    'revoked_reason' => $v->revoked_reason,
                                ])->values();
                            @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $proj->name }}</div>
                                    <div class="small text-muted">
                                        Slug: <code>{{ $proj->slug }}</code>
                                        @if($proj->hide_vrtour)
                                            <span class="badge badge-secondary ml-1">Đang ẩn VRTour</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($activeQr)
                                        <div>
                                            <span class="badge badge-primary">v{{ $activeQr->version }}</span>
                                            <code class="ml-1 font-weight-bold">{{ $activeQr->code }}</code>
                                        </div>
                                        <a href="{{ $activeQr->short_url }}" target="_blank" class="small text-primary">
                                            /qr/{{ $activeQr->code }} <i class="fas fa-external-link-alt fa-xs"></i>
                                        </a>
                                    @else
                                        <span class="text-muted small">Chưa có QR hoạt động</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->qr_status === 'active')
                                        <span class="badge badge-success">Đang hoạt động</span>
                                    @elseif($item->qr_status === 'revoked')
                                        <span class="badge badge-danger">Đã vô hiệu hóa</span>
                                    @else
                                        <span class="badge badge-secondary">Chưa tạo QR</span>
                                    @endif
                                </td>
                                <td class="text-center font-weight-bold text-primary">{{ number_format($item->qr_scans) }}</td>
                                <td class="text-center font-weight-bold text-warning">{{ number_format($item->iframe_views) }}</td>
                                <td class="text-right">
                                    @if(!$activeQr)
                                        <form method="POST" action="{{ route('backend_vrtour_distribution_generate', $proj->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-xs">
                                                <i class="fas fa-plus-circle mr-1"></i>Sinh QR
                                            </button>
                                        </form>
                                    @endif

                                    <button type="button" class="btn btn-primary btn-xs js-open-dist-modal"
                                            data-payload='@json($modalPayload)'>
                                        <i class="fas fa-qrcode mr-1"></i>QR &amp; Embed
                                    </button>

                                    @if($activeQr)
                                        <button type="button" class="btn btn-outline-danger btn-xs js-open-revoke-modal"
                                                data-action="{{ route('backend_vrtour_distribution_revoke', $activeQr->id) }}"
                                                data-code="{{ $activeQr->code }}"
                                                data-version="{{ $activeQr->version }}"
                                                data-project="{{ $proj->name }}">
                                            <i class="fas fa-ban mr-1"></i>Vô hiệu hóa
                                        </button>
                                    @endif

                                    <button type="button" class="btn btn-outline-secondary btn-xs js-open-history-modal"
                                            data-project="{{ $proj->name }}"
                                            data-history='@json($historyPayload)'>
                                        <i class="fas fa-history"></i> ({{ $item->qr_versions->count() }})
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Không có VRTour nào phù hợp bộ lọc.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

{{-- Modal 1: Sinh/Tải QR (PNG/SVG) & Cấu hình đường nhúng iframe --}}
<div class="modal fade" id="distConfigModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-qrcode mr-2"></i>Phân phối QR (PNG/SVG) &amp; Nhúng iframe — <span id="dmProjectTitle"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 text-center border-right">
                        <div class="font-weight-bold mb-2">Mã QR Shortlink <span id="dmQrBadge" class="badge badge-info ml-1"></span></div>
                        <div id="dmQrPreview" class="d-inline-flex align-items-center justify-content-center p-2 border rounded bg-white mb-2" style="min-width: 196px; min-height: 196px;"></div>
                        <div class="small text-muted mb-2 text-break" id="dmShortUrlText"></div>
                        <div class="btn-group btn-group-sm mb-2">
                            <button type="button" id="dmDownloadPng" class="btn btn-outline-primary">
                                <i class="fas fa-download mr-1"></i>Tải PNG
                            </button>
                            <button type="button" id="dmDownloadSvg" class="btn btn-outline-success">
                                <i class="fas fa-vector-square mr-1"></i>Tải SVG
                            </button>
                        </div>
                        <div class="mt-1">
                            <button type="button" id="dmRegenerateQrBtn" class="btn btn-outline-warning btn-xs">
                                <i class="fas fa-sync-alt mr-1"></i>Sinh phiên bản QR mới (vô hiệu hóa bản cũ)
                            </button>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="font-weight-bold mb-2">Cấu hình tham số nhúng <code>&lt;iframe&gt;</code></div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1">Điểm đến Hotspot (tùy chọn)</label>
                            <select id="dmHotspotSelect" class="form-control form-control-sm"></select>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-6 mb-2">
                                <label class="small font-weight-bold mb-1">Chiều rộng (width)</label>
                                <input type="text" id="dmWidth" class="form-control form-control-sm" value="100%">
                            </div>
                            <div class="form-group col-6 mb-2">
                                <label class="small font-weight-bold mb-1">Chiều cao (height)</label>
                                <input type="text" id="dmHeight" class="form-control form-control-sm" value="600px">
                            </div>
                        </div>
                        <div class="d-flex mb-2" style="gap: 18px;">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="dmAutoplay" checked>
                                <label class="custom-control-label small" for="dmAutoplay">Tự động phát (autoplay)</label>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="dmControls" checked>
                                <label class="custom-control-label small" for="dmControls">Hiện thanh điều hướng</label>
                            </div>
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1">Mã nhúng HTML</label>
                            <textarea id="dmEmbedCode" class="form-control form-control-sm text-monospace" rows="4" readonly></textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <button type="button" id="dmSaveConfigBtn" class="btn btn-success btn-sm">
                                    <i class="fas fa-save mr-1"></i>Lưu cấu hình
                                </button>
                                <a id="dmPreviewEmbedLink" href="#" target="_blank" class="btn btn-outline-info btn-sm">
                                    Xem thử ↗
                                </a>
                            </div>
                            <button type="button" id="dmCopyEmbedBtn" class="btn btn-primary btn-sm">
                                <i class="fas fa-copy mr-1"></i>Sao chép mã
                            </button>
                        </div>
                        <div id="dmFeedback" class="small mt-2"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 2: Vô hiệu hóa mã QR --}}
<div class="modal fade" id="revokeQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="revokeQrForm" method="POST" action="">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-ban mr-1"></i> Vô hiệu hóa mã QR</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        Bạn đang vô hiệu hóa mã QR <strong id="rkCodeText" class="text-danger"></strong> của dự án <strong id="rkProjectText"></strong>.
                        Người dùng quét mã QR cũ sẽ nhận thông báo mã đã hết hiệu lực.
                    </p>
                    <div class="form-group">
                        <label class="font-weight-bold">Lý do vô hiệu hóa <span class="text-danger">*</span></label>
                        <textarea name="revoked_reason" rows="3" class="form-control" required minlength="3" maxlength="500"
                                  placeholder="VD: VRTour đã cập nhật cảnh mới / thay đổi danh sách lô đất..."></textarea>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="rkRegenerateCheck" name="regenerate" value="1" checked>
                        <label class="custom-control-label" for="rkRegenerateCheck">
                            Tự động sinh mã QR phiên bản mới ngay sau khi vô hiệu hóa
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger btn-sm font-weight-bold">Xác nhận vô hiệu hóa</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 3: Lịch sử phiên bản QR --}}
<div class="modal fade" id="qrHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-history mr-1"></i> Lịch sử phiên bản QR — <span id="qhProjectTitle"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Phiên bản</th>
                                <th>Mã QR</th>
                                <th>Trạng thái</th>
                                <th class="text-center">Quét QR</th>
                                <th>Người tạo / Ngày tạo</th>
                                <th>Thông tin vô hiệu hóa</th>
                            </tr>
                        </thead>
                        <tbody id="qhTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
<script>
(function () {
    const csrfToken = @json(csrf_token());
    const dailyTrend = @json($dailyTrend);

    // 1. Biểu đồ hiệu quả theo kênh QR vs Iframe
    const chartEl = document.getElementById('distributionChannelChart');
    if (chartEl && typeof Chart !== 'undefined') {
        new Chart(chartEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: dailyTrend.map(d => d.label),
                datasets: [
                    {
                        label: 'Lượt quét mã QR',
                        data: dailyTrend.map(d => d.qr),
                        backgroundColor: 'rgba(37, 99, 235, 0.8)',
                        borderRadius: 4
                    },
                    {
                        label: 'Lượt xem nhúng Iframe',
                        data: dailyTrend.map(d => d.iframe),
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }

    // 2. Modal QR (PNG/SVG) & Embed Config
    let currentPayload = null;
    let currentQrSvg = '';

    function buildQrCode(url) {
        const preview = document.getElementById('dmQrPreview');
        if (!preview || typeof qrcode === 'undefined') return;
        const qr = qrcode(0, 'M');
        qr.addData(url);
        qr.make();
        currentQrSvg = qr.createSvgTag({ cellSize: 5, margin: 4, scalable: true });
        preview.innerHTML = currentQrSvg;
        const svgEl = preview.querySelector('svg');
        if (svgEl) {
            svgEl.setAttribute('width', '180');
            svgEl.setAttribute('height', '180');
            svgEl.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            currentQrSvg = svgEl.outerHTML;
        }
    }

    function updateModalOutputs() {
        if (!currentPayload) return;
        const hsId = document.getElementById('dmHotspotSelect').value;
        const w = document.getElementById('dmWidth').value.trim() || '100%';
        const h = document.getElementById('dmHeight').value.trim() || '600px';
        const auto = document.getElementById('dmAutoplay').checked ? '1' : '0';
        const ctrl = document.getElementById('dmControls').checked ? '1' : '0';

        const qs = new URLSearchParams({ autoplay: auto, controls: ctrl }).toString();
        const embedUrl = (hsId ? (currentPayload.embed_base_url + '/hotspot/' + encodeURIComponent(hsId)) : currentPayload.embed_base_url) + '?' + qs;
        const qrUrl = currentPayload.short_url || (hsId ? (currentPayload.direct_base_url + '/hotspot/' + encodeURIComponent(hsId)) : currentPayload.direct_base_url);

        document.getElementById('dmShortUrlText').textContent = qrUrl;
        document.getElementById('dmEmbedCode').value = `<iframe src="${embedUrl}" width="${w}" height="${h}" style="border:0;border-radius:8px;" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; xr-spatial-tracking"></iframe>`;
        document.getElementById('dmPreviewEmbedLink').href = embedUrl;
        buildQrCode(qrUrl);
    }

    $(document).on('click', '.js-open-dist-modal', function () {
        currentPayload = $(this).data('payload');
        if (typeof currentPayload === 'string') currentPayload = JSON.parse(currentPayload);

        document.getElementById('dmProjectTitle').textContent = currentPayload.project_name || '';
        document.getElementById('dmQrBadge').textContent = currentPayload.qr_code
            ? ('v' + currentPayload.qr_version + ' • ' + currentPayload.qr_code)
            : 'Chưa cấp shortlink';

        const hsSelect = document.getElementById('dmHotspotSelect');
        hsSelect.innerHTML = '<option value="">Toàn cảnh VRTour</option>' +
            (currentPayload.hotspots || []).map(h => `<option value="${h.id}">${h.label}</option>`).join('');

        const cfg = currentPayload.embed_config || {};
        hsSelect.value = cfg.hotspot_id ? String(cfg.hotspot_id) : '';
        document.getElementById('dmWidth').value = cfg.width || '100%';
        document.getElementById('dmHeight').value = cfg.height || '600px';
        document.getElementById('dmAutoplay').checked = cfg.autoplay !== false;
        document.getElementById('dmControls').checked = cfg.controls !== false;
        document.getElementById('dmFeedback').textContent = '';

        updateModalOutputs();
        $('#distConfigModal').modal('show');
    });

    ['dmHotspotSelect', 'dmWidth', 'dmHeight', 'dmAutoplay', 'dmControls'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', updateModalOutputs);
        if (el.tagName === 'INPUT' && el.type === 'text') el.addEventListener('input', updateModalOutputs);
    });

    document.getElementById('dmDownloadSvg').addEventListener('click', function () {
        if (!currentQrSvg || !currentPayload) return;
        const blob = new Blob([currentQrSvg], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `qr-${currentPayload.project_slug || 'vrtour'}.svg`;
        a.click();
        URL.revokeObjectURL(url);
    });

    document.getElementById('dmDownloadPng').addEventListener('click', function () {
        if (!currentQrSvg || !currentPayload) return;
        const img = new Image();
        const svgBlob = new Blob([currentQrSvg], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(svgBlob);
        img.onload = function () {
            const canvas = document.createElement('canvas');
            canvas.width = 512;
            canvas.height = 512;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, 512, 512);
            ctx.drawImage(img, 0, 0, 512, 512);
            URL.revokeObjectURL(url);
            const a = document.createElement('a');
            a.href = canvas.toDataURL('image/png');
            a.download = `qr-${currentPayload.project_slug || 'vrtour'}.png`;
            a.click();
        };
        img.src = url;
    });

    document.getElementById('dmCopyEmbedBtn').addEventListener('click', function () {
        const code = document.getElementById('dmEmbedCode').value;
        navigator.clipboard.writeText(code).then(() => {
            const fb = document.getElementById('dmFeedback');
            fb.className = 'small mt-2 text-success';
            fb.textContent = 'Đã sao chép mã nhúng iframe vào clipboard!';
        });
    });

    document.getElementById('dmSaveConfigBtn').addEventListener('click', function () {
        if (!currentPayload) return;
        const body = {
            width: document.getElementById('dmWidth').value.trim() || '100%',
            height: document.getElementById('dmHeight').value.trim() || '600px',
            autoplay: document.getElementById('dmAutoplay').checked ? 1 : 0,
            controls: document.getElementById('dmControls').checked ? 1 : 0,
            hotspot_id: document.getElementById('dmHotspotSelect').value || null
        };
        fetch(currentPayload.save_embed_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(body)
        })
        .then(r => r.json())
        .then(res => {
            const fb = document.getElementById('dmFeedback');
            fb.className = 'small mt-2 ' + (res.success ? 'text-success' : 'text-danger');
            fb.textContent = res.message || 'Đã lưu cấu hình.';
            if (res.short_url) {
                currentPayload.short_url = res.short_url;
                currentPayload.qr_code = res.qr.code;
                currentPayload.qr_version = res.qr.version;
                document.getElementById('dmQrBadge').textContent = 'v' + res.qr.version + ' • ' + res.qr.code;
                updateModalOutputs();
            }
        });
    });

    document.getElementById('dmRegenerateQrBtn').addEventListener('click', function () {
        if (!currentPayload) return;
        if (!confirm('Tạo phiên bản QR mới sẽ vô hiệu hóa mã QR cũ của dự án này. Tiếp tục?')) return;
        const body = {
            width: document.getElementById('dmWidth').value.trim() || '100%',
            height: document.getElementById('dmHeight').value.trim() || '600px',
            autoplay: document.getElementById('dmAutoplay').checked ? 1 : 0,
            controls: document.getElementById('dmControls').checked ? 1 : 0,
            hotspot_id: document.getElementById('dmHotspotSelect').value || null,
            reason: 'Cập nhật phiên bản QR mới từ CMS Phân phối'
        };
        fetch(currentPayload.generate_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(body)
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                window.location.reload();
            }
        });
    });

    // 3. Modal Vô hiệu hóa QR
    $(document).on('click', '.js-open-revoke-modal', function () {
        document.getElementById('revokeQrForm').action = $(this).data('action');
        document.getElementById('rkCodeText').textContent = $(this).data('code') + ' (v' + $(this).data('version') + ')';
        document.getElementById('rkProjectText').textContent = $(this).data('project');
        $('#revokeQrModal').modal('show');
    });

    // 4. Modal Lịch sử phiên bản QR
    $(document).on('click', '.js-open-history-modal', function () {
        const projectName = $(this).data('project');
        let list = $(this).data('history');
        if (typeof list === 'string') list = JSON.parse(list);

        document.getElementById('qhProjectTitle').textContent = projectName || '';
        const tbody = document.getElementById('qhTableBody');
        if (!list || list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">Chưa có lịch sử phiên bản QR nào.</td></tr>';
        } else {
            tbody.innerHTML = list.map(v => `
                <tr>
                    <td><span class="badge badge-info">v${v.version}</span></td>
                    <td><code>${v.code}</code></td>
                    <td>${v.status === 'active'
                        ? '<span class="badge badge-success">Đang hoạt động</span>'
                        : '<span class="badge badge-danger">Đã vô hiệu hóa</span>'}</td>
                    <td class="text-center font-weight-bold">${v.scan_count}</td>
                    <td><div class="small">${v.creator}</div><div class="text-muted small">${v.created_at || ''}</div></td>
                    <td>${v.status === 'revoked'
                        ? `<div class="small text-danger">${v.revoked_reason || 'Đã vô hiệu hóa'}</div><div class="text-muted small">${v.revoker || ''} • ${v.revoked_at || ''}</div>`
                        : '<span class="text-muted small">—</span>'}</td>
                </tr>
            `).join('');
        }
        $('#qrHistoryModal').modal('show');
    });
})();
</script>
@endsection
