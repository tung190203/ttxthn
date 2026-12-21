@extends('backend.index')

@section('title')
    Cấu hình KPI &amp; Cảnh báo ngưỡng
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">Báo cáo &amp; BI</li>
    <li class="breadcrumb-item active">Cấu hình KPI &amp; Cảnh báo</li>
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

        {{-- Tổng quan nhanh trạng thái KPI --}}
        <div class="row mb-3">
            <div class="col-md-3 col-sm-6">
                <div class="info-box shadow-sm mb-2">
                    <span class="info-box-icon bg-info"><i class="fas fa-bullseye"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">KPI đang giám sát</span>
                        <span class="info-box-number">{{ $summary['total'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="info-box shadow-sm mb-2">
                    <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Đạt chuẩn (Ổn định)</span>
                        <span class="info-box-number text-success">{{ $summary['ok'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="info-box shadow-sm mb-2">
                    <span class="info-box-icon bg-warning"><i class="fas fa-exclamation-triangle text-white"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Cảnh báo (Mức Vàng)</span>
                        <span class="info-box-number text-warning">{{ $summary['warning'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="info-box shadow-sm mb-2">
                    <span class="info-box-icon bg-danger"><i class="fas fa-bell"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Nghiêm trọng (Mức Đỏ)</span>
                        <span class="info-box-number text-danger">{{ $summary['critical'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Thanh Tab + Hành động nhanh --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <ul class="nav nav-tabs border-bottom-0 mb-0">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'config' ? 'active font-weight-bold' : '' }}"
                       href="{{ route('backend_kpi_alerts_index', ['tab' => 'config', 'period' => $periodFilter]) }}">
                        <i class="fas fa-sliders-h mr-1"></i>Danh sách cấu hình KPI ({{ $kpis->count() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'history' ? 'active font-weight-bold' : '' }}"
                       href="{{ route('backend_kpi_alerts_index', ['tab' => 'history']) }}">
                        <i class="fas fa-history mr-1"></i>Lịch sử vi phạm ngưỡng
                        @if($summary['warning'] + $summary['critical'] > 0)
                            <span class="badge badge-danger ml-1">{{ $summary['warning'] + $summary['critical'] }}</span>
                        @endif
                    </a>
                </li>
            </ul>

            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                <form method="POST" action="{{ route('backend_kpi_alerts_check_now') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-sync-alt mr-1"></i>Kiểm tra tất cả KPI ngay
                    </button>
                </form>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#clonePeriodModal"
                        {{ $periods->isEmpty() ? 'disabled' : '' }}>
                    <i class="far fa-copy mr-1"></i>Nhân bản kỳ KPI
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="openKpiModal()">
                    <i class="fas fa-plus mr-1"></i>Thêm KPI mới
                </button>
            </div>
        </div>

        @if($activeTab === 'config')
            <div class="card card-outline card-primary">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center py-2">
                    <div class="small text-muted">
                        <i class="far fa-clock mr-1"></i>Hệ thống tự động kiểm tra ngưỡng KPI lúc <strong>07:00 hàng ngày</strong> và gửi email khi vượt ngưỡng Vàng/Đỏ.
                    </div>
                    <form method="GET" action="{{ route('backend_kpi_alerts_index') }}" class="form-inline">
                        <input type="hidden" name="tab" value="config">
                        <label class="small mr-2 mb-0">Lọc theo kỳ:</label>
                        <select name="period" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                            <option value="">-- Tất cả các kỳ --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p }}" {{ $periodFilter === $p ? 'selected' : '' }}>{{ $p }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0" style="font-size: 13px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="white-space: nowrap;">Mã KPI</th>
                                    <th style="white-space: nowrap;">Tên chỉ số &amp; Nguồn dữ liệu</th>
                                    <th style="white-space: nowrap;">Kỳ áp dụng</th>
                                    <th style="white-space: nowrap;" class="text-right">Giá trị hiện tại</th>
                                    <th style="white-space: nowrap;" class="text-right">Mục tiêu</th>
                                    <th style="white-space: nowrap;" class="text-center">Ngưỡng Vàng / Đỏ</th>
                                    <th style="white-space: nowrap;" class="text-center">Trạng thái</th>
                                    <th style="white-space: nowrap;">Kiểm tra gần nhất</th>
                                    <th style="white-space: nowrap;" class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($kpis as $item)
                                    @php
                                        $dirSymbol = $item->direction === 'below' ? '≤' : '≥';
                                        $statusBadge = match($item->last_status) {
                                            'critical' => '<span class="badge badge-danger px-2 py-1"><i class="fas fa-bell mr-1"></i>Mức Đỏ</span>',
                                            'warning' => '<span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i>Mức Vàng</span>',
                                            default => '<span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i>Đạt chuẩn</span>',
                                        };
                                    @endphp
                                    <tr class="{{ !$item->is_active ? 'text-muted' : '' }}">
                                        <td style="white-space: nowrap;">
                                            <span class="badge badge-light border">{{ $item->code }}</span>
                                            @if(!$item->is_active)
                                                <div><small class="text-muted">(Tạm tắt)</small></div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">{{ $item->name }}</div>
                                            <div class="small text-muted">
                                                <i class="fas fa-database mr-1"></i>{{ $item->metric_label }}
                                                @if($item->formula_desc)
                                                    <br><i class="fas fa-calculator mr-1"></i>{{ $item->formula_desc }}
                                                @endif
                                            </div>
                                        </td>
                                        <td style="white-space: nowrap;">{{ $item->period_label }}</td>
                                        <td style="white-space: nowrap;" class="text-right font-weight-bold">
                                            {{ $item->last_value !== null ? number_format($item->last_value, $item->last_value == (int)$item->last_value ? 0 : 1, ',', '.') : '—' }}
                                            <small class="text-muted">{{ $item->unit }}</small>
                                        </td>
                                        <td style="white-space: nowrap;" class="text-right">
                                            {{ $item->target_value !== null ? number_format($item->target_value, $item->target_value == (int)$item->target_value ? 0 : 1, ',', '.') . ' ' . $item->unit : '—' }}
                                        </td>
                                        <td style="white-space: nowrap;" class="text-center">
                                            <span class="badge badge-warning text-dark" title="Ngưỡng cảnh báo mức Vàng">
                                                {{ $dirSymbol }} {{ number_format($item->warning_threshold, $item->warning_threshold == (int)$item->warning_threshold ? 0 : 1, ',', '.') }}
                                            </span>
                                            <span class="badge badge-danger ml-1" title="Ngưỡng cảnh báo mức Đỏ">
                                                {{ $dirSymbol }} {{ number_format($item->critical_threshold, $item->critical_threshold == (int)$item->critical_threshold ? 0 : 1, ',', '.') }}
                                            </span>
                                        </td>
                                        <td style="white-space: nowrap;" class="text-center">{!! $statusBadge !!}</td>
                                        <td style="white-space: nowrap;" class="small text-muted">
                                            {{ $item->last_checked_at ? $item->last_checked_at->format('d/m/Y H:i') : 'Chưa kiểm tra' }}
                                        </td>
                                        <td style="white-space: nowrap;" class="text-center">
                                            <button type="button" class="btn btn-xs btn-info" title="Sửa cấu hình"
                                                    onclick='openKpiModal(@json($item))'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" action="{{ route('backend_kpi_alerts_delete', $item->id) }}"
                                                  class="d-inline" onsubmit="return confirm('Xóa cấu hình KPI này và toàn bộ lịch sử vi phạm liên quan?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-danger" title="Xóa KPI">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            Chưa có định nghĩa KPI nào. Nhấn <strong>"Thêm KPI mới"</strong> để cấu hình chỉ số và ngưỡng cảnh báo Vàng/Đỏ.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            {{-- Tab 2: Lịch sử vi phạm ngưỡng KPI cho Lãnh đạo --}}
            <div class="card card-outline card-danger mb-3">
                <div class="card-header py-2">
                    <h3 class="card-title font-weight-bold" style="font-size: 14px;">
                        <i class="fas fa-chart-bar mr-1"></i>Biểu đồ tần suất vi phạm ngưỡng KPI (14 ngày gần nhất)
                    </h3>
                </div>
                <div class="card-body">
                    <div style="height: 220px;">
                        <canvas id="kpiViolationChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="card card-outline card-secondary">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center py-2">
                    <h3 class="card-title font-weight-bold" style="font-size: 14px;">
                        Nhật ký vi phạm ngưỡng KPI
                    </h3>
                    <form method="GET" action="{{ route('backend_kpi_alerts_index') }}" class="form-inline" style="gap: 6px;">
                        <input type="hidden" name="tab" value="history">
                        <select name="kpi_id" class="form-control form-control-sm">
                            <option value="">-- Tất cả KPI --</option>
                            @foreach($allKpisForSelect as $k)
                                <option value="{{ $k->id }}" {{ (string)$kpiFilter === (string)$k->id ? 'selected' : '' }}>
                                    [{{ $k->code }}] {{ $k->name }} ({{ $k->period_label }})
                                </option>
                            @endforeach
                        </select>
                        <select name="severity" class="form-control form-control-sm">
                            <option value="">-- Tất cả mức độ --</option>
                            <option value="critical" {{ $severityFilter === 'critical' ? 'selected' : '' }}>Mức Đỏ (Nghiêm trọng)</option>
                            <option value="warning" {{ $severityFilter === 'warning' ? 'selected' : '' }}>Mức Vàng (Cảnh báo)</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Lọc</button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0" style="font-size: 13px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="white-space: nowrap;">Thời điểm</th>
                                    <th style="white-space: nowrap;">Mức độ</th>
                                    <th style="white-space: nowrap;">Chỉ số KPI</th>
                                    <th style="white-space: nowrap;">Kỳ</th>
                                    <th style="white-space: nowrap;" class="text-right">Thực đo</th>
                                    <th style="white-space: nowrap;" class="text-right">Ngưỡng vi phạm</th>
                                    <th style="white-space: nowrap;">Nội dung cảnh báo</th>
                                    <th style="white-space: nowrap;">Email đã gửi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td style="white-space: nowrap;">{{ $log->checked_at ? $log->checked_at->format('d/m/Y H:i') : '—' }}</td>
                                        <td style="white-space: nowrap;">
                                            @if($log->severity === 'critical')
                                                <span class="badge badge-danger">Mức Đỏ</span>
                                            @else
                                                <span class="badge badge-warning text-dark">Mức Vàng</span>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">
                                            @if($log->kpi)
                                                <strong>[{{ $log->kpi->code }}]</strong> {{ $log->kpi->name }}
                                            @else
                                                <span class="text-muted">(KPI đã xóa)</span>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">{{ $log->period_label }}</td>
                                        <td style="white-space: nowrap;" class="text-right font-weight-bold text-danger">
                                            {{ number_format($log->measured_value, $log->measured_value == (int)$log->measured_value ? 0 : 1, ',', '.') }}
                                        </td>
                                        <td style="white-space: nowrap;" class="text-right">
                                            {{ number_format($log->threshold_value, $log->threshold_value == (int)$log->threshold_value ? 0 : 1, ',', '.') }}
                                        </td>
                                        <td>{{ $log->message }}</td>
                                        <td class="small text-muted">{{ $log->notified_emails ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            Chưa ghi nhận lịch sử vi phạm ngưỡng KPI nào.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if(method_exists($logs, 'links') && $logs->hasPages())
                    <div class="card-footer py-2">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>

{{-- Modal Thêm / Sửa KPI --}}
<div class="modal fade" id="kpiFormModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="kpiForm" method="POST" action="{{ route('backend_kpi_alerts_save') }}">
                @csrf
                <div class="modal-header py-2">
                    <h5 class="modal-title font-weight-bold" id="kpiModalTitle">Thêm cấu hình KPI mới</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Mã KPI <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="fCode" class="form-control form-control-sm" required placeholder="VD: KPI-DA-01">
                        </div>
                        <div class="form-group col-md-5">
                            <label class="small font-weight-bold">Tên chỉ số KPI <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="fName" class="form-control form-control-sm" required placeholder="VD: Tổng dự án kêu gọi đầu tư">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">Kỳ áp dụng <span class="text-danger">*</span></label>
                            <input type="text" name="period_label" id="fPeriod" class="form-control form-control-sm" required
                                   value="Quý {{ ceil(now()->month / 3) }}/{{ now()->year }}" placeholder="VD: Quý 4/2026">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label class="small font-weight-bold">Nguồn dữ liệu đo lường tự động <span class="text-danger">*</span></label>
                            <select name="metric_source" id="fMetricSource" class="form-control form-control-sm" onchange="onMetricSourceChange()">
                                @foreach(\App\Models\KpiDefinition::METRIC_SOURCES as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }} (Hiện tại: {{ $liveMetrics[$k] ?? 0 }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Đơn vị tính <span class="text-danger">*</span></label>
                            <input type="text" name="unit" id="fUnit" class="form-control form-control-sm" required value="dự án" placeholder="dự án, %, tỷ VNĐ...">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold">Mô tả công thức tính</label>
                        <input type="text" name="formula_desc" id="fFormula" class="form-control form-control-sm"
                               placeholder="VD: Đếm tổng số dự án đã phê duyệt và đang hiển thị công khai trên bản đồ">
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold">Hướng cảnh báo <span class="text-danger">*</span></label>
                        <select name="direction" id="fDirection" class="form-control form-control-sm">
                            @foreach(\App\Models\KpiDefinition::DIRECTIONS as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Giá trị mục tiêu (Target)</label>
                            <input type="number" step="0.01" name="target_value" id="fTarget" class="form-control form-control-sm" placeholder="VD: 100">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold text-warning">Ngưỡng cảnh báo Mức Vàng <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="warning_threshold" id="fWarning" class="form-control form-control-sm" required placeholder="VD: 80">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold text-danger">Ngưỡng cảnh báo Mức Đỏ <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="critical_threshold" id="fCritical" class="form-control form-control-sm" required placeholder="VD: 50">
                        </div>
                    </div>

                    <div class="form-row align-items-center">
                        <div class="form-group col-md-9 mb-0">
                            <label class="small font-weight-bold">Email nhận cảnh báo (ngăn cách bởi dấu phẩy)</label>
                            <input type="text" name="notify_emails" id="fEmails" class="form-control form-control-sm"
                                   placeholder="lanhdao@hanoi.gov.vn, chuyenvien@hanoi.gov.vn">
                        </div>
                        <div class="form-group col-md-3 mb-0 pt-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="fActive" name="is_active" value="1" checked>
                                <label class="custom-control-label small font-weight-bold" for="fActive">Đang kích hoạt</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i>Lưu cấu hình KPI</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Nhân bản kỳ KPI --}}
<div class="modal fade" id="clonePeriodModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('backend_kpi_alerts_clone_period') }}">
                @csrf
                <div class="modal-header py-2">
                    <h5 class="modal-title font-weight-bold">Nhân bản cấu hình KPI sang kỳ mới</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="small font-weight-bold">Chọn kỳ nguồn <span class="text-danger">*</span></label>
                        <select name="source_period" class="form-control form-control-sm" required>
                            @foreach($periods as $p)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Tên kỳ mới <span class="text-danger">*</span></label>
                        <input type="text" name="target_period" class="form-control form-control-sm" required
                               placeholder="VD: Quý 1/2027 hoặc Năm 2027">
                        <small class="text-muted">Toàn bộ danh mục KPI, ngưỡng Vàng/Đỏ và email nhận cảnh báo từ kỳ nguồn sẽ được sao chép sang kỳ mới.</small>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="far fa-copy mr-1"></i>Nhân bản ngay</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const KPI_SAVE_BASE = "{{ route('backend_kpi_alerts_save') }}";
const METRIC_DEFAULTS = {
    projects_total: { unit: 'dự án', direction: 'below' },
    projects_calling: { unit: 'dự án', direction: 'below' },
    projects_invested: { unit: 'dự án', direction: 'below' },
    capital_total_billion: { unit: 'tỷ VNĐ', direction: 'below' },
    investors_new_30d: { unit: 'NĐT', direction: 'below' },
    bookmarks_30d: { unit: 'lượt', direction: 'below' },
    lot_vacancy_rate: { unit: '%', direction: 'above' },
    legal_expiring_30d: { unit: 'văn bản', direction: 'above' },
    map_layers_error: { unit: 'lớp', direction: 'above' }
};

function onMetricSourceChange() {
    const src = document.getElementById('fMetricSource').value;
    const def = METRIC_DEFAULTS[src];
    if (def) {
        document.getElementById('fUnit').value = def.unit;
        document.getElementById('fDirection').value = def.direction;
    }
}

function openKpiModal(kpi = null) {
    const form = document.getElementById('kpiForm');
    if (kpi) {
        form.action = KPI_SAVE_BASE + '/' + kpi.id;
        document.getElementById('kpiModalTitle').textContent = 'Chỉnh sửa cấu hình KPI';
        document.getElementById('fCode').value = kpi.code || '';
        document.getElementById('fName').value = kpi.name || '';
        document.getElementById('fPeriod').value = kpi.period_label || '';
        document.getElementById('fMetricSource').value = kpi.metric_source || 'projects_total';
        document.getElementById('fUnit').value = kpi.unit || '';
        document.getElementById('fFormula').value = kpi.formula_desc || '';
        document.getElementById('fDirection').value = kpi.direction || 'below';
        document.getElementById('fTarget').value = kpi.target_value !== null ? kpi.target_value : '';
        document.getElementById('fWarning').value = kpi.warning_threshold;
        document.getElementById('fCritical').value = kpi.critical_threshold;
        document.getElementById('fEmails').value = kpi.notify_emails || '';
        document.getElementById('fActive').checked = !!kpi.is_active;
    } else {
        form.action = KPI_SAVE_BASE;
        document.getElementById('kpiModalTitle').textContent = 'Thêm cấu hình KPI mới';
        form.reset();
        document.getElementById('fActive').checked = true;
        onMetricSourceChange();
    }
    $('#kpiFormModal').modal('show');
}

@if($activeTab === 'history')
(function () {
    const ctx = document.getElementById('kpiViolationChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'Cảnh báo Mức Vàng',
                    data: @json($chartWarning),
                    backgroundColor: 'rgba(255, 193, 7, 0.85)',
                    borderRadius: 4
                },
                {
                    label: 'Nghiêm trọng Mức Đỏ',
                    data: @json($chartCritical),
                    backgroundColor: 'rgba(220, 53, 69, 0.85)',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
            },
            plugins: {
                legend: { position: 'top' }
            }
        }
    });
})();
@endif
</script>
@endsection
