@extends('backend.index')

@section('title')
    Phân tích đầu tư (BI)
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">Báo cáo &amp; BI</li>
    <li class="breadcrumb-item active">Phân tích đầu tư (BI)</li>
@endsection

@section('content')
<section class="content">
    <div class="container-fluid">
        {{-- Cảnh báo dữ liệu chưa đồng bộ > 24 giờ --}}
        @if($isStale24h)
            <div class="alert alert-warning py-2 mb-3 d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Cảnh báo đồng bộ dữ liệu:</strong> Dữ liệu tổng hợp chưa có cập nhật mới trong hơn <strong>24 giờ</strong> (cập nhật gần nhất: {{ optional($lastSyncCarbon)->format('H:i d/m/Y') }}).
                </div>
            </div>
        @endif

        {{-- Thanh bộ lọc đa điều kiện & Tác vụ --}}
        <div class="card card-outline card-primary mb-3">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <select id="biPeriodFilter" class="form-control form-control-sm" style="width: 140px;">
                            <option value="all" selected>Toàn thời gian</option>
                            <option value="month">Tháng này</option>
                            <option value="quarter">Quý này</option>
                            <option value="year">Năm nay</option>
                        </select>
                        <select id="biIndustryFilter" class="form-control form-control-sm" style="width: 185px;">
                            <option value="all">-- Tất cả lĩnh vực --</option>
                            @foreach($industries as $ind)
                                <option value="{{ $ind->id }}">{{ $ind->name }}</option>
                            @endforeach
                        </select>
                        <select id="biDistrictFilter" class="form-control form-control-sm" style="width: 175px;">
                            <option value="all">-- Tất cả địa bàn --</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist->id }}">{{ $dist->name }}</option>
                            @endforeach
                        </select>
                        <select id="biStatusFilter" class="form-control form-control-sm" style="width: 170px;">
                            <option value="all">-- Trạng thái đầu tư --</option>
                            <option value="calling">Kêu gọi đầu tư</option>
                            <option value="invested">Đã có chủ đầu tư</option>
                            <option value="proposed">Dự kiến đề xuất</option>
                        </select>
                        <select id="biCompareMode" class="form-control form-control-sm" style="width: 165px;">
                            <option value="year" selected>So sánh theo năm (12T)</option>
                            <option value="quarter">So sánh theo quý (4Q)</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <button type="button" id="btnBiCustomize" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#biPersonalizeModal">
                            <i class="fas fa-sliders-h mr-1"></i>Tùy chỉnh &amp; Lịch email
                        </button>
                        <a id="btnBiExportPdf" href="{{ route('backend_bi_dashboard_export_pdf') }}" class="btn btn-danger btn-sm font-weight-bold">
                            <i class="fas fa-file-pdf mr-1"></i>Xuất PDF
                        </a>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap mt-2 pt-2 border-top small text-muted">
                    <div>
                        <i class="fas fa-shield-alt text-primary mr-1"></i>Phạm vi dữ liệu: <strong>{{ $scopeLabel }}</strong>
                        <span class="ml-3"><i class="fas fa-mouse-pointer text-info mr-1"></i>Nhấp trực tiếp vào cột/miếng biểu đồ để xem danh sách dự án chi tiết (Drill-down).</span>
                    </div>
                    <div>
                        <i class="far fa-clock mr-1"></i>Cập nhật dữ liệu gần nhất:
                        <strong id="biLastUpdatedText">{{ $lastSyncCarbon ? $lastSyncCarbon->format('H:i d/m/Y') : 'Chưa có' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Khu vực Widgets có thể kéo-thả sắp xếp theo bố cục cá nhân --}}
        @php
            $widgetOrder = ($preference && is_array($preference->widget_order) && count($preference->widget_order))
                ? $preference->widget_order
                : \App\Models\BiDashboardPreference::DEFAULT_WIDGET_ORDER;
            $hiddenWidgets = ($preference && is_array($preference->hidden_widgets)) ? $preference->hidden_widgets : [];
        @endphp

        <div id="biWidgetsContainer" class="row">
            @foreach($widgetOrder as $widgetKey)
                @if($widgetKey === 'kpi_cards')
                    <div class="col-12 bi-widget-item {{ in_array('kpi_cards', $hiddenWidgets, true) ? 'd-none' : '' }}" data-widget="kpi_cards">
                        <div class="row">
                            <div class="col-lg-2 col-md-4 col-6">
                                <div class="small-box bg-primary">
                                    <div class="inner">
                                        <h3 id="kpiTotalProjects">0</h3>
                                        <p class="mb-0">Tổng dự án đầu tư</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-project-diagram"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4 col-6">
                                <div class="small-box bg-info">
                                    <div class="inner">
                                        <h3 id="kpiTotalCapital">0</h3>
                                        <p class="mb-0">Tổng vốn (tỷ VNĐ)</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-coins"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4 col-6">
                                <div class="small-box bg-danger">
                                    <div class="inner">
                                        <h3 id="kpiCallingProjects">0</h3>
                                        <p class="mb-0">Kêu gọi đầu tư</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-bullhorn"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4 col-6">
                                <div class="small-box bg-success">
                                    <div class="inner">
                                        <h3 id="kpiInvestedProjects">0</h3>
                                        <p class="mb-0">Đã có chủ đầu tư</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-handshake"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4 col-6">
                                <div class="small-box bg-warning">
                                    <div class="inner">
                                        <h3 id="kpiTotalInvestors">0</h3>
                                        <p class="mb-0">Nhà đầu tư đăng ký</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-users"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4 col-6">
                                <div class="small-box bg-secondary">
                                    <div class="inner">
                                        <h3 id="kpiTotalBookmarks">0</h3>
                                        <p class="mb-0">Lượt quan tâm / Lưu</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-bookmark"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($widgetKey === 'period_compare')
                    <div class="col-lg-12 bi-widget-item {{ in_array('period_compare', $hiddenWidgets, true) ? 'd-none' : '' }}" data-widget="period_compare">
                        <div class="card">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-grip-vertical text-muted mr-2 bi-drag-handle" style="cursor:grab;"></i>
                                    So sánh hiệu suất giữa các kỳ (Chồng lớp Năm / Quý)
                                </h3>
                            </div>
                            <div class="card-body">
                                <div style="height: 240px;">
                                    <canvas id="biPeriodCompareChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($widgetKey === 'industry_chart')
                    <div class="col-lg-6 bi-widget-item {{ in_array('industry_chart', $hiddenWidgets, true) ? 'd-none' : '' }}" data-widget="industry_chart">
                        <div class="card">
                            <div class="card-header py-2">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-grip-vertical text-muted mr-2 bi-drag-handle" style="cursor:grab;"></i>
                                    Phân bổ dự án theo Lĩnh vực
                                </h3>
                            </div>
                            <div class="card-body">
                                <div style="height: 270px;">
                                    <canvas id="biIndustryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($widgetKey === 'district_chart')
                    <div class="col-lg-6 bi-widget-item {{ in_array('district_chart', $hiddenWidgets, true) ? 'd-none' : '' }}" data-widget="district_chart">
                        <div class="card">
                            <div class="card-header py-2">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-grip-vertical text-muted mr-2 bi-drag-handle" style="cursor:grab;"></i>
                                    Phân bổ dự án theo Địa bàn Top 12
                                </h3>
                            </div>
                            <div class="card-body">
                                <div style="height: 270px;">
                                    <canvas id="biDistrictChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($widgetKey === 'capital_chart')
                    <div class="col-lg-12 bi-widget-item {{ in_array('capital_chart', $hiddenWidgets, true) ? 'd-none' : '' }}" data-widget="capital_chart">
                        <div class="card">
                            <div class="card-header py-2">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-grip-vertical text-muted mr-2 bi-drag-handle" style="cursor:grab;"></i>
                                    Cơ cấu dự án theo Quy mô vốn đầu tư
                                </h3>
                            </div>
                            <div class="card-body">
                                <div style="height: 250px;">
                                    <canvas id="biCapitalChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>

{{-- Modal 1: Drill-down danh sách dự án chi tiết --}}
<div class="modal fade" id="biDrilldownModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-search-plus mr-1"></i> Chi tiết dự án: <span id="biDrilldownTitle"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-0" style="max-height: 70vh; overflow-y: auto;">
                <table class="table table-sm table-bordered table-hover mb-0">
                    <thead class="thead-light" style="position: sticky; top: 0;">
                        <tr style="white-space: nowrap;">
                            <th style="width: 45px;" class="text-center">#</th>
                            <th>Tên dự án</th>
                            <th>Lĩnh vực</th>
                            <th>Địa bàn</th>
                            <th class="text-right">Quy mô vốn</th>
                            <th class="text-right">Diện tích</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="biDrilldownBody"></tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <span class="mr-auto small text-muted" id="biDrilldownCount"></span>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal 2: Tùy chỉnh bố cục cá nhân & Đặt lịch gửi email tóm tắt --}}
<div class="modal fade" id="biPersonalizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white py-2">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-sliders-h mr-1"></i> Cài đặt Dashboard BI cá nhân</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="font-weight-bold mb-2">Hiển thị các Widget (có thể kéo biểu tượng <i class="fas fa-grip-vertical"></i> trên trang để đổi vị trí)</div>
                @php
                    $widgetLabels = [
                        'kpi_cards' => '6 Thẻ KPI tổng quan',
                        'period_compare' => 'Biểu đồ so sánh chồng lớp theo kỳ',
                        'industry_chart' => 'Biểu đồ phân bổ theo Lĩnh vực',
                        'district_chart' => 'Biểu đồ phân bổ theo Địa bàn',
                        'capital_chart' => 'Biểu đồ cơ cấu Quy mô vốn',
                    ];
                @endphp
                @foreach($widgetLabels as $wk => $wl)
                    <div class="custom-control custom-switch mb-1">
                        <input type="checkbox" class="custom-control-input js-widget-toggle" id="wt_{{ $wk }}" value="{{ $wk }}"
                               {{ !in_array($wk, $hiddenWidgets, true) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="wt_{{ $wk }}">{{ $wl }}</label>
                    </div>
                @endforeach

                <hr>
                <div class="font-weight-bold mb-2"><i class="fas fa-envelope-open-text mr-1 text-primary"></i>Đặt lịch nhận Email tóm tắt tự động</div>
                <div class="custom-control custom-switch mb-2">
                    <input type="checkbox" class="custom-control-input" id="biDigestEnabled"
                           {{ ($preference && $preference->email_digest_enabled) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="biDigestEnabled">Bật gửi email tóm tắt Dashboard định kỳ</label>
                </div>
                <div class="form-row">
                    <div class="form-group col-5 mb-2">
                        <label class="small font-weight-bold">Tần suất gửi</label>
                        <select id="biDigestFreq" class="form-control form-control-sm">
                            <option value="daily" {{ ($preference->email_digest_frequency ?? 'weekly') === 'daily' ? 'selected' : '' }}>Hàng ngày (7h30)</option>
                            <option value="weekly" {{ ($preference->email_digest_frequency ?? 'weekly') === 'weekly' ? 'selected' : '' }}>Hàng tuần</option>
                            <option value="monthly" {{ ($preference->email_digest_frequency ?? 'weekly') === 'monthly' ? 'selected' : '' }}>Hàng tháng</option>
                        </select>
                    </div>
                    <div class="form-group col-7 mb-2">
                        <label class="small font-weight-bold">Email nhận báo cáo</label>
                        <input type="email" id="biDigestRecipient" class="form-control form-control-sm"
                               value="{{ $preference->email_digest_recipient ?? auth('web')->user()->email }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Đóng</button>
                <button type="button" id="btnSaveBiPrefs" class="btn btn-primary btn-sm font-weight-bold">Lưu cấu hình</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
(function () {
    const dataUrl = @json(route('backend_bi_dashboard_data', [], false));
    const drilldownUrl = @json(route('backend_bi_dashboard_drilldown', [], false));
    const prefUrl = @json(route('backend_bi_dashboard_preferences', [], false));
    const pdfBaseUrl = @json(route('backend_bi_dashboard_export_pdf', [], false));
    const csrfToken = @json(csrf_token());

    let charts = {};
    let lastPayload = null;

    function getFilterParams() {
        return {
            period: $('#biPeriodFilter').val(),
            industry_id: $('#biIndustryFilter').val(),
            district_id: $('#biDistrictFilter').val(),
            invest_status: $('#biStatusFilter').val(),
            compare_mode: $('#biCompareMode').val(),
        };
    }

    function updatePdfHref() {
        const qs = new URLSearchParams(getFilterParams()).toString();
        $('#btnBiExportPdf').attr('href', pdfBaseUrl + '?' + qs);
    }

    function fmtNum(n) {
        return Number(n || 0).toLocaleString('vi-VN');
    }

    function openDrilldown(dimension, key, title) {
        $('#biDrilldownTitle').text(title);
        $('#biDrilldownBody').html('<tr><td colspan="7" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Đang tải danh sách dự án...</td></tr>');
        $('#biDrilldownCount').text('');
        $('#biDrilldownModal').modal('show');

        const params = Object.assign({}, getFilterParams(), { dimension: dimension, key: key });
        $.getJSON(drilldownUrl, params, function (res) {
            if (!res || !res.success || !res.items || res.items.length === 0) {
                $('#biDrilldownBody').html('<tr><td colspan="7" class="text-center py-4 text-muted">Không có dự án nào trong nhóm này.</td></tr>');
                $('#biDrilldownCount').text('0 dự án');
                return;
            }
            $('#biDrilldownCount').text('Hiển thị ' + res.total + ' dự án');
            $('#biDrilldownBody').html(res.items.map((p, i) => `
                <tr>
                    <td class="text-center">${i + 1}</td>
                    <td class="font-weight-bold">${p.name}</td>
                    <td>${p.industry}</td>
                    <td>${p.districts}</td>
                    <td class="text-right font-weight-bold text-primary">${p.price}</td>
                    <td class="text-right">${p.area}</td>
                    <td class="text-right" style="white-space:nowrap;">
                        ${p.public_url ? `<a href="${p.public_url}" target="_blank" class="btn btn-outline-info btn-xs">Xem</a>` : ''}
                        <a href="${p.edit_url}" target="_blank" class="btn btn-outline-primary btn-xs">Sửa</a>
                    </td>
                </tr>
            `).join(''));
        });
    }

    function renderCharts(d) {
        // 1. KPIs
        $('#kpiTotalProjects').text(fmtNum(d.kpis.total_projects));
        $('#kpiTotalCapital').text(fmtNum(d.kpis.total_capital));
        $('#kpiCallingProjects').text(fmtNum(d.kpis.calling_projects));
        $('#kpiInvestedProjects').text(fmtNum(d.kpis.invested_projects));
        $('#kpiTotalInvestors').text(fmtNum(d.kpis.total_investors));
        $('#kpiTotalBookmarks').text(fmtNum(d.kpis.total_bookmarks));

        // 2. Period overlay comparison
        const cEl = document.getElementById('biPeriodCompareChart');
        if (cEl) {
            if (charts.compare) charts.compare.destroy();
            charts.compare = new Chart(cEl.getContext('2d'), {
                type: 'line',
                data: {
                    labels: d.period_compare.labels,
                    datasets: [
                        {
                            label: d.period_compare.current_label,
                            data: d.period_compare.current,
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.14)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: d.period_compare.prev_label,
                            data: d.period_compare.prev,
                            borderColor: '#94a3b8',
                            borderDash: [5, 5],
                            backgroundColor: 'transparent',
                            tension: 0.3
                        }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }

        // 3. Industry chart (with Drill-down)
        const iEl = document.getElementById('biIndustryChart');
        if (iEl) {
            if (charts.industry) charts.industry.destroy();
            const indList = d.by_industry || [];
            charts.industry = new Chart(iEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: indList.map(x => x.label),
                    datasets: [{ label: 'Số dự án', data: indList.map(x => x.count), backgroundColor: 'rgba(37, 99, 235, 0.82)', borderRadius: 4 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: function (evt, els) {
                        if (!els.length) return;
                        const row = indList[els[0].index];
                        if (row) openDrilldown('industry', row.id, 'Lĩnh vực: ' + row.label);
                    },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        // 4. District chart (with Drill-down)
        const dEl = document.getElementById('biDistrictChart');
        if (dEl) {
            if (charts.district) charts.district.destroy();
            const distList = d.by_district || [];
            charts.district = new Chart(dEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: distList.map(x => x.label),
                    datasets: [{ label: 'Số dự án', data: distList.map(x => x.count), backgroundColor: 'rgba(16, 185, 129, 0.85)', borderRadius: 4 }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: function (evt, els) {
                        if (!els.length) return;
                        const row = distList[els[0].index];
                        if (row) openDrilldown('district', row.id, 'Địa bàn: ' + row.label);
                    },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        // 5. Capital scale chart (with Drill-down)
        const capEl = document.getElementById('biCapitalChart');
        if (capEl) {
            if (charts.capital) charts.capital.destroy();
            const capList = d.by_capital || [];
            charts.capital = new Chart(capEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: capList.map(x => x.label),
                    datasets: [{
                        data: capList.map(x => x.count),
                        backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#94a3b8']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right' } },
                    onClick: function (evt, els) {
                        if (!els.length) return;
                        const row = capList[els[0].index];
                        if (row) openDrilldown('capital', row.key, 'Quy mô vốn: ' + row.label);
                    }
                }
            });
        }
    }

    function loadBiData() {
        updatePdfHref();
        $.getJSON(dataUrl, getFilterParams(), function (res) {
            if (res && res.success) {
                lastPayload = res.data;
                renderCharts(res.data);
            }
        });
    }

    $('#biPeriodFilter, #biIndustryFilter, #biDistrictFilter, #biStatusFilter, #biCompareMode').on('change', loadBiData);

    // Kéo-thả sắp xếp bố cục widget cá nhân
    const widgetsContainer = document.getElementById('biWidgetsContainer');
    if (widgetsContainer && typeof Sortable !== 'undefined') {
        Sortable.create(widgetsContainer, {
            handle: '.bi-drag-handle',
            animation: 150,
            onEnd: function () {
                const order = Array.from(widgetsContainer.querySelectorAll('.bi-widget-item')).map(el => el.getAttribute('data-widget'));
                fetch(prefUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ widget_order: order })
                });
            }
        });
    }

    // Lưu tùy chỉnh widget & lịch email
    $('#btnSaveBiPrefs').on('click', function () {
        const hidden = [];
        $('.js-widget-toggle').each(function () {
            const key = $(this).val();
            const show = $(this).is(':checked');
            $(`.bi-widget-item[data-widget="${key}"]`).toggleClass('d-none', !show);
            if (!show) hidden.push(key);
        });
        const order = Array.from(document.querySelectorAll('#biWidgetsContainer .bi-widget-item')).map(el => el.getAttribute('data-widget'));

        fetch(prefUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({
                widget_order: order,
                hidden_widgets: hidden,
                email_digest_enabled: $('#biDigestEnabled').is(':checked') ? 1 : 0,
                email_digest_frequency: $('#biDigestFreq').val(),
                email_digest_recipient: $('#biDigestRecipient').val()
            })
        })
        .then(r => r.json())
        .then(res => {
            if (typeof toastr !== 'undefined') toastr.success(res.message || 'Đã lưu cấu hình.');
            $('#biPersonalizeModal').modal('hide');
        });
    });

    loadBiData();
})();
</script>
@endsection
