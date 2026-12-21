@extends('backend.index')

@section('title')
    Giám sát sức khỏe hệ thống &amp; SLA
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">Báo cáo &amp; BI</li>
    <li class="breadcrumb-item active">Giám sát hệ thống &amp; SLA</li>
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

        {{-- Cảnh báo tức thời nếu Disk >= ngưỡng (80%) hoặc Uptime tháng < SLA (99.5%) --}}
        @if($latest && $latest->disk_percent >= $thresholds['disk_threshold_percent'])
            <div class="alert alert-warning d-flex align-items-center justify-content-between py-2 mb-2">
                <div>
                    <i class="fas fa-hdd mr-1"></i>
                    <strong>Cảnh báo dung lượng lưu trữ:</strong> Ổ đĩa đang sử dụng <strong>{{ number_format($latest->disk_percent, 1) }}%</strong>
                    ({{ $latest->disk_used_gb }}/{{ $latest->disk_total_gb }} GB), vượt ngưỡng cảnh báo {{ $thresholds['disk_threshold_percent'] }}%.
                </div>
            </div>
        @endif

        @if($uptimeStats['month'] < $thresholds['sla_target_percent'])
            <div class="alert alert-danger d-flex align-items-center justify-content-between py-2 mb-2">
                <div>
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Cảnh báo vi phạm SLA:</strong> Uptime 30 ngày đạt <strong>{{ number_format($uptimeStats['month'], 2) }}%</strong>,
                    thấp hơn cam kết SLA <strong>{{ $thresholds['sla_target_percent'] }}%</strong>.
                </div>
            </div>
        @endif

        {{-- Thanh Tab + Hành động --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <ul class="nav nav-tabs border-bottom-0 mb-0">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'overview' ? 'active font-weight-bold' : '' }}"
                       href="{{ route('backend_system_health_index', ['tab' => 'overview', 'range' => $range, 'server' => $serverFilter]) }}">
                        <i class="fas fa-heartbeat mr-1"></i>Sức khỏe &amp; Uptime realtime
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'logs' ? 'active font-weight-bold' : '' }}"
                       href="{{ route('backend_system_health_index', ['tab' => 'logs', 'server' => $serverFilter]) }}">
                        <i class="fas fa-bug mr-1"></i>Log lỗi dịch vụ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'sla' ? 'active font-weight-bold' : '' }}"
                       href="{{ route('backend_system_health_index', ['tab' => 'sla', 'sla_month' => $slaMonth]) }}">
                        <i class="fas fa-shield-alt mr-1"></i>Báo cáo SLA &amp; Ngưỡng cảnh báo
                    </a>
                </li>
            </ul>

            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                <form method="POST" action="{{ route('backend_system_health_check_now') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-stethoscope mr-1"></i>Health Check toàn hệ thống
                    </button>
                </form>
                <a href="{{ route('backend_system_health_export_csv') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-file-csv mr-1"></i>Xuất log 90 ngày (CSV)
                </a>
            </div>
        </div>

        @if($activeTab === 'overview')
            {{-- Bộ lọc server & khoảng thời gian --}}
            <div class="card card-outline card-primary mb-3">
                <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                    <div class="small text-muted">
                        <i class="far fa-clock mr-1"></i>Kiểm tra gần nhất:
                        <strong>{{ $latest && $latest->checked_at ? $latest->checked_at->format('d/m/Y H:i:s') : 'Chưa có' }}</strong>
                        &nbsp;|&nbsp; Tự động giám sát mỗi <strong>5 phút</strong> &amp; lưu trữ tối thiểu <strong>90 ngày</strong>.
                    </div>
                    <form method="GET" action="{{ route('backend_system_health_index') }}" class="form-inline" style="gap: 6px;">
                        <input type="hidden" name="tab" value="overview">
                        <select name="server" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">-- Tất cả server --</option>
                            @foreach($servers as $srv)
                                <option value="{{ $srv }}" {{ $serverFilter === $srv ? 'selected' : '' }}>{{ $srv }}</option>
                            @endforeach
                        </select>
                        <select name="range" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="day" {{ $range === 'day' ? 'selected' : '' }}>24 giờ gần nhất</option>
                            <option value="week" {{ $range === 'week' ? 'selected' : '' }}>7 ngày gần nhất</option>
                            <option value="month" {{ $range === 'month' ? 'selected' : '' }}>30 ngày gần nhất</option>
                            <option value="90d" {{ $range === '90d' ? 'selected' : '' }}>90 ngày gần nhất</option>
                        </select>
                    </form>
                </div>
            </div>

            {{-- 6 Thẻ thông số realtime --}}
            <div class="row mb-3">
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="info-box shadow-sm mb-2">
                        <span class="info-box-icon {{ ($latest->cpu_percent ?? 0) >= $thresholds['cpu_threshold_percent'] ? 'bg-danger' : 'bg-info' }}">
                            <i class="fas fa-microchip"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">CPU Server</span>
                            <span class="info-box-number">{{ number_format($latest->cpu_percent ?? 0, 1) }}%</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="info-box shadow-sm mb-2">
                        <span class="info-box-icon {{ ($latest->ram_percent ?? 0) >= $thresholds['ram_threshold_percent'] ? 'bg-danger' : 'bg-primary' }}">
                            <i class="fas fa-memory"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">RAM Sử dụng</span>
                            <span class="info-box-number">{{ number_format($latest->ram_percent ?? 0, 1) }}%</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="info-box shadow-sm mb-2">
                        <span class="info-box-icon {{ ($latest->disk_percent ?? 0) >= $thresholds['disk_threshold_percent'] ? 'bg-warning' : 'bg-success' }}">
                            <i class="fas fa-hdd"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Ổ đĩa (Disk)</span>
                            <span class="info-box-number">{{ number_format($latest->disk_percent ?? 0, 1) }}%</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="info-box shadow-sm mb-2">
                        <span class="info-box-icon {{ ($latest->api_latency_ms ?? 0) >= $thresholds['api_latency_threshold_ms'] ? 'bg-danger' : 'bg-teal' }}">
                            <i class="fas fa-tachometer-alt"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Độ trễ API/DB</span>
                            <span class="info-box-number">{{ $latest->api_latency_ms ?? 0 }} ms</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="info-box shadow-sm mb-2">
                        <span class="info-box-icon bg-indigo"><i class="fas fa-exchange-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Request / phút</span>
                            <span class="info-box-number">{{ $latest->requests_per_min ?? 0 }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="info-box shadow-sm mb-2">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Hàng đợi / Lỗi</span>
                            <span class="info-box-number">{{ $latest->queue_pending ?? 0 }} / {{ $latest->errors_per_min ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Trạng thái Uptime ngày/tuần/tháng & từng dịch vụ --}}
            <div class="row mb-3">
                <div class="col-lg-4">
                    <div class="card card-outline card-success h-100">
                        <div class="card-header py-2">
                            <h3 class="card-title font-weight-bold" style="font-size: 14px;">Tỷ lệ Uptime (Cam kết SLA {{ $thresholds['sla_target_percent'] }}%)</h3>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>24 giờ gần nhất</span>
                                <span class="badge {{ $uptimeStats['day'] >= $thresholds['sla_target_percent'] ? 'badge-success' : 'badge-danger' }} px-2 py-1">
                                    {{ number_format($uptimeStats['day'], 2) }}%
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>7 ngày gần nhất</span>
                                <span class="badge {{ $uptimeStats['week'] >= $thresholds['sla_target_percent'] ? 'badge-success' : 'badge-danger' }} px-2 py-1">
                                    {{ number_format($uptimeStats['week'], 2) }}%
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span>30 ngày gần nhất</span>
                                <span class="badge {{ $uptimeStats['month'] >= $thresholds['sla_target_percent'] ? 'badge-success' : 'badge-danger' }} px-2 py-1">
                                    {{ number_format($uptimeStats['month'], 2) }}%
                                </span>
                            </div>
                            <hr class="my-2">
                            <div class="small font-weight-bold mb-2">Trạng thái các dịch vụ lõi:</div>
                            @foreach(($latest->services_json ?? []) as $svcKey => $svcInfo)
                                @php
                                    $svcLabel = \App\Models\SystemServiceLog::SERVICES[$svcKey] ?? $svcKey;
                                    $svcBadge = match($svcInfo['status'] ?? 'up') {
                                        'down' => 'badge-danger',
                                        'degraded' => 'badge-warning text-dark',
                                        'info' => 'badge-secondary',
                                        default => 'badge-success',
                                    };
                                @endphp
                                <div class="d-flex justify-content-between align-items-center mb-1 small">
                                    <span>{{ $svcLabel }}</span>
                                    <span>
                                        <span class="text-muted mr-1">{{ $svcInfo['detail'] ?? '' }}</span>
                                        <span class="badge {{ $svcBadge }}">{{ strtoupper($svcInfo['status'] ?? 'UP') }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card card-outline card-info h-100">
                        <div class="card-header py-2">
                            <h3 class="card-title font-weight-bold" style="font-size: 14px;">Biểu đồ tài nguyên Server (CPU / RAM / Disk) &amp; Độ trễ phản hồi</h3>
                        </div>
                        <div class="card-body">
                            <div style="height: 245px;">
                                <canvas id="systemMetricsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bảng sự cố & khoảng downtime gần nhất --}}
            <div class="card card-outline card-warning">
                <div class="card-header py-2">
                    <h3 class="card-title font-weight-bold" style="font-size: 14px;">Lịch sử sự cố &amp; cảnh báo quá tải (90 ngày gần nhất)</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0" style="font-size: 13px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="white-space: nowrap;">Thời điểm</th>
                                    <th style="white-space: nowrap;">Server</th>
                                    <th style="white-space: nowrap;">Mức độ</th>
                                    <th style="white-space: nowrap;" class="text-right">CPU / RAM / Disk</th>
                                    <th style="white-space: nowrap;" class="text-right">Độ trễ</th>
                                    <th style="white-space: nowrap;">Nguyên nhân &amp; Chi tiết</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($incidents as $inc)
                                    <tr>
                                        <td style="white-space: nowrap;">{{ $inc->checked_at ? $inc->checked_at->format('d/m/Y H:i:s') : '—' }}</td>
                                        <td style="white-space: nowrap;">{{ $inc->server_name }}</td>
                                        <td style="white-space: nowrap;">
                                            @if($inc->status === 'down')
                                                <span class="badge badge-danger">GIÁN ĐOẠN (DOWN)</span>
                                            @else
                                                <span class="badge badge-warning text-dark">CẢNH BÁO (DEGRADED)</span>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;" class="text-right">
                                            {{ number_format($inc->cpu_percent, 1) }}% / {{ number_format($inc->ram_percent, 1) }}% / {{ number_format($inc->disk_percent, 1) }}%
                                        </td>
                                        <td style="white-space: nowrap;" class="text-right">{{ $inc->api_latency_ms }} ms</td>
                                        <td>{{ $inc->incident_reason ?: 'Vượt ngưỡng giám sát' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fas fa-check-circle text-success mr-1"></i>Không ghi nhận sự cố downtime hay quá tải nào trong 90 ngày gần nhất.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @elseif($activeTab === 'logs')
            {{-- Tab 2: Log lỗi chi tiết theo từng dịch vụ --}}
            <div class="card card-outline card-danger">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center py-2">
                    <h3 class="card-title font-weight-bold" style="font-size: 14px;">Nhật ký lỗi &amp; cảnh báo theo dịch vụ</h3>
                    <form method="GET" action="{{ route('backend_system_health_index') }}" class="form-inline" style="gap: 6px;">
                        <input type="hidden" name="tab" value="logs">
                        <select name="service" class="form-control form-control-sm">
                            <option value="">-- Tất cả dịch vụ --</option>
                            @foreach(\App\Models\SystemServiceLog::SERVICES as $k => $lbl)
                                <option value="{{ $k }}" {{ $serviceFilter === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <select name="severity" class="form-control form-control-sm">
                            <option value="">-- Tất cả mức độ --</option>
                            @foreach(\App\Models\SystemServiceLog::SEVERITIES as $k => $lbl)
                                <option value="{{ $k }}" {{ $severityFilter === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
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
                                    <th style="white-space: nowrap;">Server</th>
                                    <th style="white-space: nowrap;">Dịch vụ</th>
                                    <th style="white-space: nowrap;">Mức nghiêm trọng</th>
                                    <th style="white-space: nowrap;">Nội dung thông báo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($serviceLogs as $log)
                                    @php
                                        $sevBadge = match($log->severity) {
                                            'critical' => 'badge-danger',
                                            'error' => 'badge-danger',
                                            'warning' => 'badge-warning text-dark',
                                            default => 'badge-info',
                                        };
                                    @endphp
                                    <tr>
                                        <td style="white-space: nowrap;">{{ $log->logged_at ? $log->logged_at->format('d/m/Y H:i:s') : '—' }}</td>
                                        <td style="white-space: nowrap;">{{ $log->server_name }}</td>
                                        <td style="white-space: nowrap;">{{ \App\Models\SystemServiceLog::SERVICES[$log->service] ?? $log->service }}</td>
                                        <td style="white-space: nowrap;"><span class="badge {{ $sevBadge }}">{{ strtoupper($log->severity) }}</span></td>
                                        <td>
                                            {{ $log->message }}
                                            @if($log->context)
                                                <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($log->context, 200) }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Chưa có log lỗi dịch vụ nào được ghi nhận.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if(method_exists($serviceLogs, 'links') && $serviceLogs->hasPages())
                    <div class="card-footer py-2">{{ $serviceLogs->links() }}</div>
                @endif
            </div>
        @else
            {{-- Tab 3: Báo cáo tuân thủ SLA hàng tháng & Cấu hình ngưỡng cảnh báo --}}
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <div class="card card-outline card-success h-100">
                        <div class="card-header d-flex justify-content-between align-items-center py-2">
                            <h3 class="card-title font-weight-bold" style="font-size: 14px;">Báo cáo tuân thủ SLA hàng tháng</h3>
                            <form method="GET" action="{{ route('backend_system_health_index') }}" class="form-inline" style="gap: 6px;">
                                <input type="hidden" name="tab" value="sla">
                                <input type="month" name="sla_month" value="{{ $slaMonth }}" class="form-control form-control-sm" onchange="this.form.submit()">
                            </form>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center p-3 rounded mb-3 {{ $slaReport['is_compliant'] ? 'bg-light border border-success' : 'bg-light border border-danger' }}">
                                <div>
                                    <div class="small text-muted">Kỳ báo cáo Tháng {{ $slaReport['month_label'] }}</div>
                                    <div class="h3 mb-0 font-weight-bold {{ $slaReport['is_compliant'] ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($slaReport['uptime_percent'], 2) }}% Uptime
                                    </div>
                                    <div class="small">Cam kết SLA: <strong>{{ $slaReport['sla_target'] }}%</strong></div>
                                </div>
                                <div>
                                    @if($slaReport['is_compliant'])
                                        <span class="badge badge-success px-3 py-2" style="font-size: 13px;"><i class="fas fa-check-circle mr-1"></i>ĐẠT CAM KẾT SLA</span>
                                    @else
                                        <span class="badge badge-danger px-3 py-2" style="font-size: 13px;"><i class="fas fa-times-circle mr-1"></i>VI PHẠM SLA</span>
                                    @endif
                                </div>
                            </div>

                            <table class="table table-sm table-bordered mb-3" style="font-size: 13px;">
                                <tbody>
                                    <tr>
                                        <td>Tổng số lần kiểm tra định kỳ</td>
                                        <td class="text-right font-weight-bold">{{ $slaReport['total_checks'] }}</td>
                                    </tr>
                                    <tr>
                                        <td>Số lần ổn định (UP) / Cảnh báo (DEGRADED) / Gián đoạn (DOWN)</td>
                                        <td class="text-right">
                                            <span class="text-success font-weight-bold">{{ $slaReport['up_checks'] }}</span> /
                                            <span class="text-warning font-weight-bold">{{ $slaReport['degraded_checks'] }}</span> /
                                            <span class="text-danger font-weight-bold">{{ $slaReport['down_checks'] }}</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Thời gian gián đoạn ước tính</td>
                                        <td class="text-right font-weight-bold">{{ $slaReport['est_downtime_minutes'] }} phút</td>
                                    </tr>
                                    <tr>
                                        <td>CPU / RAM / Disk trung bình kỳ</td>
                                        <td class="text-right">{{ $slaReport['avg_cpu'] }}% / {{ $slaReport['avg_ram'] }}% / {{ $slaReport['avg_disk'] }}%</td>
                                    </tr>
                                    <tr>
                                        <td>Độ trễ phản hồi API/DB trung bình</td>
                                        <td class="text-right font-weight-bold">{{ $slaReport['avg_latency_ms'] }} ms</td>
                                    </tr>
                                </tbody>
                            </table>

                            <a href="{{ route('backend_system_health_sla_pdf', ['sla_month' => $slaMonth]) }}" class="btn btn-sm btn-danger">
                                <i class="fas fa-file-pdf mr-1"></i>Xuất báo cáo tuân thủ SLA Tháng {{ $slaReport['month_label'] }} (PDF)
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-3">
                    <div class="card card-outline card-primary h-100">
                        <div class="card-header py-2">
                            <h3 class="card-title font-weight-bold" style="font-size: 14px;">Thiết lập ngưỡng cảnh báo tùy chỉnh</h3>
                        </div>
                        <form method="POST" action="{{ route('backend_system_health_thresholds') }}">
                            @csrf
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="small font-weight-bold">Ngưỡng cam kết SLA tháng (%)</label>
                                        <input type="number" step="0.1" name="sla_target_percent" class="form-control form-control-sm"
                                               value="{{ $thresholds['sla_target_percent'] }}" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label class="small font-weight-bold">Ngưỡng cảnh báo Ổ đĩa Disk (%)</label>
                                        <input type="number" step="1" name="disk_threshold_percent" class="form-control form-control-sm"
                                               value="{{ $thresholds['disk_threshold_percent'] }}" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="small font-weight-bold">Ngưỡng cảnh báo CPU (%)</label>
                                        <input type="number" step="1" name="cpu_threshold_percent" class="form-control form-control-sm"
                                               value="{{ $thresholds['cpu_threshold_percent'] }}" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label class="small font-weight-bold">Ngưỡng cảnh báo RAM (%)</label>
                                        <input type="number" step="1" name="ram_threshold_percent" class="form-control form-control-sm"
                                               value="{{ $thresholds['ram_threshold_percent'] }}" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label class="small font-weight-bold">Ngưỡng độ trễ API/DB (ms)</label>
                                        <input type="number" step="50" name="api_latency_threshold_ms" class="form-control form-control-sm"
                                               value="{{ $thresholds['api_latency_threshold_ms'] }}" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label class="small font-weight-bold">Ngưỡng số lỗi ứng dụng / phút</label>
                                        <input type="number" step="1" name="errors_per_min_threshold" class="form-control form-control-sm"
                                               value="{{ $thresholds['errors_per_min_threshold'] }}" required>
                                    </div>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small font-weight-bold">Email nhận cảnh báo tự động (cách nhau bằng dấu phẩy)</label>
                                    <input type="text" name="notify_emails" class="form-control form-control-sm"
                                           value="{{ $thresholds['notify_emails'] }}"
                                           placeholder="qtht@hanoi.gov.vn, lanhdao@hanoi.gov.vn">
                                </div>
                            </div>
                            <div class="card-footer py-2">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-save mr-1"></i>Lưu cấu hình cảnh báo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
@if($activeTab === 'overview')
(function () {
    const ctx = document.getElementById('systemMetricsChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'CPU (%)',
                    data: @json($chartCpu),
                    borderColor: '#17a2b8',
                    backgroundColor: 'rgba(23,162,184,0.1)',
                    tension: 0.3,
                    yAxisID: 'y'
                },
                {
                    label: 'RAM (%)',
                    data: @json($chartRam),
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0,123,255,0.08)',
                    tension: 0.3,
                    yAxisID: 'y'
                },
                {
                    label: 'Disk (%)',
                    data: @json($chartDisk),
                    borderColor: '#28a745',
                    borderDash: [4, 4],
                    tension: 0.2,
                    yAxisID: 'y'
                },
                {
                    label: 'Độ trễ API/DB (ms)',
                    data: @json($chartLatency),
                    borderColor: '#dc3545',
                    tension: 0.3,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: {
                    type: 'linear',
                    position: 'left',
                    min: 0,
                    max: 100,
                    title: { display: true, text: 'Tài nguyên (%)' }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    min: 0,
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Độ trễ (ms)' }
                }
            }
        }
    });
})();
@endif
</script>
@endsection
