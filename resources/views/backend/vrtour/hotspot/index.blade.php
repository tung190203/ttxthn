@extends('backend.index')

@section('title')
    Quản lý hotspot
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item active">Hotspot</li>
@endsection

@section('content')
    <hr class="mt-0">
    <section class="content">
        <div class="container-fluid">
            {{-- Banner cảnh báo tự động khi tỷ lệ đất trống vượt ngưỡng --}}
            <div id="vacancyAlertBanner" class="alert alert-danger d-none mb-3 py-2" role="alert">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                    <div>
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>Cảnh báo:</strong> Có <strong id="vacancyAlertCountText">0</strong> dự án có tỷ lệ đất trống vượt ngưỡng (<strong><span id="vacancyAlertThresholdText">{{ $vacancyThreshold ?? 40 }}</span>%</strong>).
                    </div>
                    <button type="button" id="btnFilterOnlyAlerts" class="btn btn-light btn-xs text-danger font-weight-bold">
                        <i class="fas fa-filter mr-1"></i>Lọc danh sách cảnh báo
                    </button>
                </div>
            </div>

            {{-- Card Thống kê & So sánh tỷ lệ lấp đầy giữa các kỳ --}}
            <div class="card card-outline card-info mb-3" id="occupancyOverviewCard">
                <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-chart-line mr-1"></i> Tỷ lệ lấp đầy &amp; So sánh giữa các kỳ
                    </h3>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <select id="occPeriodSelect" class="form-control form-control-sm" style="width: 155px;">
                            <option value="month" selected>Theo tháng (6 tháng)</option>
                            <option value="quarter">Theo quý (4 quý)</option>
                        </select>
                        <div class="input-group input-group-sm" style="width: 235px;">
                            <div class="input-group-prepend">
                                <span class="input-group-text">Ngưỡng trống (%)</span>
                            </div>
                            <input type="number" id="vacancyThresholdInput" class="form-control" min="1" max="100" step="1" value="{{ $vacancyThreshold ?? 40 }}">
                            <div class="input-group-append">
                                <button type="button" id="btnSaveVacancyThreshold" class="btn btn-info">Lưu</button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <div class="small font-weight-bold text-muted mb-2">Biểu đồ so sánh tỷ lệ lấp đầy vs đất trống giữa các kỳ</div>
                            <div style="height: 230px;">
                                <canvas id="occupancyPeriodChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 6px;">
                                <div class="small font-weight-bold text-muted">
                                    Tổng hợp tỷ lệ lấp đầy theo KCN / VRTour (<span id="occProjectCountBadge">0</span>)
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <input type="text" id="occProjectSearchInput" class="form-control form-control-sm" style="width: 155px; height: 26px; font-size: 12px;" placeholder="Tìm KCN / dự án...">
                                    <div class="custom-control custom-checkbox mb-0">
                                        <input type="checkbox" class="custom-control-input" id="occOnlyAlertCheck">
                                        <label class="custom-control-label small" for="occOnlyAlertCheck">Chỉ cảnh báo</label>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive" style="max-height: 230px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover mb-0">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                                        <tr style="white-space: nowrap;">
                                            <th>KCN / Dự án</th>
                                            <th class="text-center">Tổng lô</th>
                                            <th class="text-center">Đã lấp đầy</th>
                                            <th class="text-center">Còn trống</th>
                                            <th class="text-center">Lấp đầy (%)</th>
                                            <th class="text-center">Cảnh báo</th>
                                        </tr>
                                    </thead>
                                    <tbody id="occupancyProjectTableBody">
                                        <tr><td colspan="6" class="text-center text-muted py-3">Đang tải thống kê...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">

                        {{-- Bên trái: bộ lọc --}}
                        <form action="" method="GET" class="form-filter-top-index d-flex flex-wrap ">
                            <div class="mr-2" style="min-width:220px">
                                <x-forms.select2 name="slt_vrtour" id="slt_vrtour" :options="$vrtour"
                                    placeholder="-- Chọn dự án --" :selected="old('slt_vrtour')" />
                            </div>
                            <div class="mr-2" style="min-width:160px">
                                <select class="form-control" id="slt_vrtour_type" style="height: 38px">
                                    {{-- <option value="0">-- Hotspot chính --</option> --}}
                                    <option value="2">-- Lô đất --</option>
                                    {{-- <option value="1">-- Toàn bộ --</option> --}}
                                </select>
                            </div>
                            <div class="mr-2" style="min-width:200px">
                                <select class="form-control" id="slt_status" style="height: 38px">
                                    <option value="">-- Tất cả trạng thái --</option>
                                    @foreach ($investmentStatuses as $status)
                                        <option value="{{ $status->id }}">{{ $status->name }}</option>
                                    @endforeach
                                    <option value="none">Chưa có trạng thái</option>
                                </select>
                            </div>
                            @if (auth()->user()->is_super_admin)
                                <button type="button" class="btn btn-danger btn-sm" id="btn_reset"
                                    style="display:none; height: 38px;">Reset</button>
                            @endif
                            <button type="button" class="btn btn-success btn-sm ml-2" id="btn_export"
                                style="display:none; height: 38px;">
                                <i class="fas fa-file-excel"></i> Xuất Excel
                            </button>
                        </form>

                        {{-- Bên phải: chú thích lô đất --}}
                        <div class="d-flex flex-wrap align-items-center ml-auto">
                            <span class="font-weight-bold mr-3">
                                <i class="fas fa-info-circle text-info"></i> Chú thích lô đất:
                            </span>
                            @foreach ($investmentStatuses as $status)
                                <span class="d-inline-flex align-items-center ml-3">
                                    <span class="d-inline-block mr-2"
                                        style="width:16px;height:16px;border-radius:3px;background-color: {{ $status->color_code }}"></span>
                                    {{ $status->name }}
                                </span>
                            @endforeach
                        </div>

                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div id="bulkBar" class="d-none mb-3">
                        <div class="alert alert-info d-flex flex-wrap align-items-center mb-0">
                            <span class="mr-3">Đã chọn <strong id="bulkCount">0</strong> lô</span>
                            <select class="form-control mr-2" id="bulk_status" style="width:220px; height:38px">
                                <option value="">-- Chọn trạng thái mới --</option>
                                @foreach ($investmentStatuses as $status)
                                    <option value="{{ $status->id }}">{{ $status->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary btn-sm mr-2" id="btn_bulk_apply"
                                style="height:38px">
                                Áp dụng
                            </button>
                            <button type="button" class="btn btn-primary btn-sm mr-2" style="height:38px"
                                id="btn_bulk_clear">Bỏ chọn</button>
                        </div>
                    </div>
                    <div id="bulkResult" class="alert alert-warning d-none"></div>
                    <div id="messageBox" class="alert alert-warning text-center" style="display: none;"></div>
                    <div class="card" id="listCard" style="display: none;">
                        <div class="card-body table-responsive p-0">

                            <table class="table table-hover table-grid-admin text-center">
                                <thead id="tableHeader" style="display: none;">
                                    <tr>
                                        <th style="width:3%" class="grid_header"><input type="checkbox" id="chk_all"></th>
                                        <th style="width:3%" class="grid_header">STT</th>
                                        <th style="width:15%" class="grid_header">Ảnh</th>
                                        <th style="width:10%" class="grid_header">Vị trí</th>
                                        <th style="width:10%" class="grid_header">Trạng thái</th>
                                        <th style="width:10%" class="grid_header">Tình trạng lô đất</th>
                                        <th style="width:10%" class="grid_header">Giá gốc</th>
                                        <th style="width:10%" class="grid_header">Giá thuê</th>
                                        <th style="width:10%" class="grid_header">Giá bán</th>
                                        <th style="width:10%" class="grid_header">Liên hệ</th>
                                        <th style="width:5%" class="grid_header1">Hiển thị</th>
                                        <th style="width:10%" class="grid_header1"></th>
                                    </tr>
                                </thead>
                                <tbody id="dataGrid">
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer d-flex justify-content-end" id="pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('backend_vrtour_hotspot_export') }}" method="POST" id="exportForm">
                    @csrf
                    <input type="hidden" name="vrtour_id" id="exp_vrtour_id">
                    <input type="hidden" name="type" id="exp_type">
                    <input type="hidden" name="status" id="exp_status">

                    <div class="modal-header">
                        <h5 class="modal-title">Chọn trường cần xuất</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="custom-control custom-checkbox mb-2 border-bottom pb-2">
                            <input type="checkbox" class="custom-control-input" id="exp_all">
                            <label class="custom-control-label font-weight-bold" for="exp_all">Chọn tất cả</label>
                        </div>
                        @foreach (\App\Exports\HotspotExport::FIELDS as $key => $label)
                            <div class="custom-control custom-checkbox mb-1">
                                <input type="checkbox" class="custom-control-input exp-field"
                                    id="exp_{{ $key }}" name="fields[]" value="{{ $key }}"
                                    @checked(in_array($key, \App\Exports\HotspotExport::DEFAULT_FIELDS))>
                                <label class="custom-control-label"
                                    for="exp_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-download"></i> Xuất file
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        var lastUrl = null;

        function getParam(name, url = null) {
            let params;
            if (url) {
                // Nếu truyền url cụ thể
                params = new URL(url).searchParams;
            } else {
                // Nếu không truyền thì lấy từ window.location
                params = new URLSearchParams(window.location.search);
            }
            return params.get(name);
        }
        if (getParam("vrtour") != null && getParam("type") != null) {
            $('#slt_vrtour').val(getParam("vrtour")).change();
            $('#slt_vrtour_type').val(getParam("type")).change();
            renderTable(false);
        }

        $(document).on('click', '#btn_reset', function() {
            if (confirm("Bạn có chắc chắn muốn reset toàn bộ Hotspot của dự án này không?")) {
                renderTable(true, true);
            }
        });

        $('#slt_vrtour').on('change', function() {
            renderTable();
        });

        $('#slt_vrtour_type').on('change', function() {
            renderTable();
        });

        function fetchHotspots(url, notify = false) {
            lastUrl = url;
            $.ajax({
                url: url,
                type: "GET",
                success: function(response) {
                    if (response.success) {
                        $('#listCard').show();
                        $('#tableHeader').show();
                        $('#messageBox').hide();
                        $('#dataGrid').html(response.data);
                        $('#pagination').html(response.pagination);
                        updateBulkBar();
                        $('#btn_export').show();
                        if (notify) {
                            toastr["success"]('Lấy dữ liệu thành công', 'Success');
                        }
                        if (response.notice) toastr.warning(response.notice);
                    } else {
                        $('#listCard').hide();
                        $('#tableHeader').hide();
                        $('#dataGrid').html('');
                        $('#pagination').html('');
                        $('#btn_export').hide();
                        $('#messageBox').text(response.message).show();
                        toastr["warning"](response.message, 'Warning');
                    }
                    $('#btn_reset').show();
                },
                error: function() {
                    $('#listCard').hide();
                    $('#btn_reset').hide();
                    $('#dataGrid').html('');
                    $('#pagination').html('');
                    $('#btn_export').hide();
                    toastr["error"]('Có lỗi xảy ra ! Vui lòng thử lại', 'Error');
                }
            });
        }

        function renderTable(notify = true, reset = false) {
            var vrtour = $('#slt_vrtour').val();
            var type = $('#slt_vrtour_type').val();
            var status = $('#slt_status').val();
            if (vrtour && vrtour != 'all') {
                fetchHotspots(
                    assetUrl + 'vrtour/hotspot/get-hotspot/' + vrtour +
                    '?type=' + type +
                    '&status=' + encodeURIComponent(status) +
                    '&reset=' + reset,
                    notify
                );
            } else {
                $('#listCard').hide();
                $('#messageBox').hide();
                $('#btn_reset').hide();
                $('#dataGrid').html('');
                $('#pagination').html('');
                $('#btn_export').hide();
            }
        }

        $('#slt_status').on('change', function() {
            renderTable();
        });

        // Bấm số trang: gọi lại AJAX bằng chính link của paginator
        $(document).on('click', '#pagination a', function(e) {
            e.preventDefault();
            fetchHotspots($(this).attr('href'), false);
        });


        function updateBulkBar() {
            var n = $('.chk-row:checked').length;
            var selectable = $('.chk-row:not(:disabled)').length;
            $('#bulkCount').text(n);
            $('#bulkBar').toggleClass('d-none', n === 0);
            $('#chk_all').prop('checked', n > 0 && n === selectable);
        }

        $(document).on('change', '.chk-row', updateBulkBar);

        $(document).on('change', '#chk_all', function() {
            $('.chk-row:not(:disabled)').prop('checked', this.checked);
            updateBulkBar();
        });

        $('#btn_bulk_clear').on('click', function() {
            $('.chk-row, #chk_all').prop('checked', false);
            updateBulkBar();
        });

        function showBulkResult(res) {
            var $box = $('#bulkResult').empty();
            if (!res.skipped || !res.skipped.length) {
                $box.addClass('d-none');
                return;
            }
            var $ul = $('<ul class="mb-0 pl-3"></ul>');
            res.skipped.forEach(function(s) {
                $ul.append($('<li></li>').text((s.position ? s.position + ': ' : '') + s.reason));
            });
            $box.append($('<strong></strong>').text('Các mục bị bỏ qua:'), $ul).removeClass('d-none');
        }

        $('#btn_bulk_apply').on('click', function() {
            var ids = $('.chk-row:checked').map(function() {
                return this.value;
            }).get();
            var statusId = $('#bulk_status').val();
            if (!statusId) {
                toastr['warning']('Vui lòng chọn trạng thái mới', 'Warning');
                return;
            }
            var statusName = $('#bulk_status option:selected').text();
            if (!confirm('Đổi ' + ids.length + ' lô đất sang trạng thái "' + statusName + '"?')) {
                return;
            }

            var $btn = $(this).prop('disabled', true);
            $.ajax({
                url: assetUrl + 'vrtour/hotspot/bulk-status',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    vrtour_id: $('#slt_vrtour').val(),
                    ids: ids,
                    status_id: statusId
                },
                success: function(res) {
                    var clean = res.success && (!res.skipped || !res.skipped.length);
                    toastr[clean ? 'success' : 'warning'](res.message, clean ? 'Success' : 'Warning');
                    showBulkResult(res);
                    if (res.notice) toastr.warning(res.notice);
                    if (res.success) {
                        if (lastUrl) {
                            fetchHotspots(lastUrl.replace('reset=true', 'reset=false'), false);
                        } else {
                            renderTable(false);
                        }
                        loadOccupancyStats();
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ||
                        'Có lỗi xảy ra ! Vui lòng thử lại';
                    toastr['error'](msg, 'Error');
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

        // xuất excel
        $('#btn_export').on('click', function() {
            $('#exportModal').modal('show');
        });

        // Lấy đúng bộ lọc đang chọn lúc mở popup
        $('#exportModal').on('show.bs.modal', function() {
            $('#exp_vrtour_id').val($('#slt_vrtour').val());
            $('#exp_type').val($('#slt_vrtour_type').val());
            $('#exp_status').val($('#slt_status').val());
            syncExportAll();
        });

        function syncExportAll() {
            var total = $('.exp-field').length;
            $('#exp_all').prop('checked', $('.exp-field:checked').length === total);
        }

        $('#exp_all').on('change', function() {
            $('.exp-field').prop('checked', this.checked);
        });
        $(document).on('change', '.exp-field', syncExportAll);

        $('#exportForm').on('submit', function(e) {
            if (!$('.exp-field:checked').length) {
                e.preventDefault();
                toastr['warning']('Vui lòng chọn ít nhất một trường cần xuất', 'Warning');
                return;
            }
            // Form tải file nên trang không đổi, chỉ đóng popup
            setTimeout(function() {
                $('#exportModal').modal('hide');
            }, 300);
        });

        // === Biểu đồ so sánh tỷ lệ lấp đầy theo kỳ & Cảnh báo đất trống vượt ngưỡng ===
        var occStatsUrl = @json(route('backend_vrtour_hotspot_occupancy_stats', [], false));
        var occThresholdUrl = @json(route('backend_vrtour_hotspot_vacancy_threshold', [], false));
        var occChart = null;
        var occAllProjects = [];

        function renderOccupancyProjectTable() {
            var kw = ($('#occProjectSearchInput').val() || '').trim().toLowerCase();
            var onlyAlert = $('#occOnlyAlertCheck').is(':checked');
            var list = (occAllProjects || []).filter(function(p) {
                if (onlyAlert && !p.is_alert) return false;
                if (kw && String(p.name || '').toLowerCase().indexOf(kw) === -1) return false;
                return true;
            });

            $('#occProjectCountBadge').text(list.length);
            var tbody = $('#occupancyProjectTableBody');
            if (list.length === 0) {
                tbody.html('<tr><td colspan="6" class="text-center text-muted py-3">Không có KCN / dự án nào phù hợp.</td></tr>');
                return;
            }
            tbody.html(list.map(function(p) {
                var statusBadge = p.is_alert
                    ? '<span class="badge badge-danger"><i class="fas fa-exclamation-circle mr-1"></i>Trống ' + p.vacancy_rate + '%</span>'
                    : '<span class="badge badge-success">Ổn định</span>';
                return '<tr class="js-occ-pick-project" data-id="' + p.id + '" style="cursor:pointer;" title="Nhấp để xem danh sách lô đất của dự án này">' +
                    '<td class="text-left font-weight-bold">' + p.name + '</td>' +
                    '<td class="text-center">' + p.total + '</td>' +
                    '<td class="text-center text-success font-weight-bold">' + p.occupied + '</td>' +
                    '<td class="text-center text-danger font-weight-bold">' + p.vacant + '</td>' +
                    '<td class="text-center">' +
                        '<div class="progress progress-xs mb-1"><div class="progress-bar bg-success" style="width:' + p.occupancy_rate + '%"></div></div>' +
                        '<small class="font-weight-bold">' + p.occupancy_rate + '%</small>' +
                    '</td>' +
                    '<td class="text-center">' + statusBadge + '</td>' +
                '</tr>';
            }).join(''));
        }

        function ensureChartJs(cb) {
            if (typeof Chart !== 'undefined') { cb(); return; }
            var s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js';
            s.onload = cb;
            document.head.appendChild(s);
        }

        function loadOccupancyStats() {
            var period = $('#occPeriodSelect').val() || 'month';
            var vrtourId = $('#slt_vrtour').val() || '';
            $.getJSON(occStatsUrl, { period: period, vrtour_id: vrtourId }, function(res) {
                if (!res || !res.success) return;

                // 1. Banner cảnh báo vượt ngưỡng trống (chỉ hiện số lượng gọn, không liệt kê tên dài)
                $('#vacancyAlertThresholdText').text(res.threshold);
                $('#vacancyThresholdInput').val(res.threshold);
                if (res.alerts && res.alerts.length > 0) {
                    $('#vacancyAlertCountText').text(res.alerts.length);
                    $('#vacancyAlertBanner').removeClass('d-none');
                } else {
                    $('#vacancyAlertBanner').addClass('d-none');
                }

                // 2. Bảng tổng hợp KCN/VRTour (có tìm kiếm + lọc Chỉ cảnh báo + cuộn sticky header)
                occAllProjects = res.projects || [];
                renderOccupancyProjectTable();

                // 3. Biểu đồ so sánh tỷ lệ lấp đầy giữa các kỳ
                ensureChartJs(function() {
                    var canvas = document.getElementById('occupancyPeriodChart');
                    if (!canvas) return;
                    if (occChart) { occChart.destroy(); occChart = null; }
                    var labels = (res.periods || []).map(function(x) { return x.label; });
                    var occData = (res.periods || []).map(function(x) { return x.occupancy_rate; });
                    var vacData = (res.periods || []).map(function(x) { return x.vacancy_rate; });
                    var thresholdLine = labels.map(function() { return res.threshold; });

                    occChart = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [
                                {
                                    label: 'Tỷ lệ lấp đầy (%)',
                                    data: occData,
                                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                                    borderRadius: 4
                                },
                                {
                                    label: 'Tỷ lệ đất trống (%)',
                                    data: vacData,
                                    backgroundColor: 'rgba(239, 68, 68, 0.78)',
                                    borderRadius: 4
                                },
                                {
                                    type: 'line',
                                    label: 'Ngưỡng cảnh báo trống (' + res.threshold + '%)',
                                    data: thresholdLine,
                                    borderColor: '#f59e0b',
                                    borderDash: [6, 4],
                                    borderWidth: 2,
                                    pointRadius: 0,
                                    fill: false
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: { beginAtZero: true, max: 100, ticks: { callback: function(v) { return v + '%'; } } }
                            }
                        }
                    });
                });
            });
        }

        $('#occPeriodSelect, #slt_vrtour').on('change', loadOccupancyStats);
        $('#occProjectSearchInput').on('input', renderOccupancyProjectTable);
        $('#occOnlyAlertCheck').on('change', renderOccupancyProjectTable);
        $('#btnFilterOnlyAlerts').on('click', function() {
            $('#occOnlyAlertCheck').prop('checked', true);
            renderOccupancyProjectTable();
        });
        $(document).on('click', '.js-occ-pick-project', function() {
            var pid = $(this).attr('data-id');
            if (pid && $('#slt_vrtour').val() != pid) {
                $('#slt_vrtour').val(pid).trigger('change');
            }
        });
        $('#btnSaveVacancyThreshold').on('click', function() {
            var val = parseFloat($('#vacancyThresholdInput').val());
            if (isNaN(val) || val < 1 || val > 100) {
                toastr['warning']('Ngưỡng cảnh báo cần nằm trong khoảng 1 – 100%', 'Warning');
                return;
            }
            $.ajax({
                url: occThresholdUrl,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}', threshold: val },
                success: function(r) {
                    toastr['success'](r.message || 'Đã lưu ngưỡng cảnh báo.', 'Success');
                    loadOccupancyStats();
                },
                error: function() {
                    toastr['error']('Không thể lưu ngưỡng cảnh báo.', 'Error');
                }
            });
        });

        loadOccupancyStats();
    </script>
@endsection
