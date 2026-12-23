@extends('backend.index')

@section('title')
    Báo cáo định kỳ
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">Báo cáo &amp; BI</li>
    <li class="breadcrumb-item active">Báo cáo định kỳ</li>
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

        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'library' ? 'active' : '' }}" href="{{ route('backend_periodic_reports_index', ['tab' => 'library']) }}">
                    <i class="fas fa-archive mr-1"></i>Thư viện &amp; Lịch sử báo cáo
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'create' ? 'active' : '' }}" href="{{ route('backend_periodic_reports_index', ['tab' => 'create']) }}">
                    <i class="fas fa-plus-circle mr-1"></i>Tạo &amp; Xem trước báo cáo mới
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'schedules' ? 'active' : '' }}" href="{{ route('backend_periodic_reports_index', ['tab' => 'schedules']) }}">
                    <i class="far fa-clock mr-1"></i>Đặt lịch gửi tự động ({{ $schedules->count() }})
                </a>
            </li>
        </ul>

        @if($activeTab === 'create')
            {{-- Tab 1: Tạo & Xem trước dữ liệu thực theo mẫu chuẩn --}}
            <div class="row">
                <div class="col-lg-4">
                    <div class="card card-outline card-primary">
                        <div class="card-header"><h3 class="card-title font-weight-bold">Thiết lập mẫu báo cáo</h3></div>
                        <form method="POST" action="{{ route('backend_periodic_reports_generate') }}">
                            @csrf
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="font-weight-bold small">Mẫu báo cáo chuẩn</label>
                                    <select name="template_key" id="prTemplateKey" class="form-control form-control-sm">
                                        @foreach(\App\Models\PeriodicReport::TEMPLATES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small">Tiêu đề báo cáo <span class="text-danger">*</span></label>
                                    <input type="text" name="title" id="prTitleInput" class="form-control form-control-sm" required
                                           value="Báo cáo tổng hợp tình hình thu hút đầu tư Tháng {{ now()->format('m/Y') }}">
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small">Kỳ báo cáo</label>
                                    <select name="period_type" id="prPeriodType" class="form-control form-control-sm">
                                        <option value="all" selected>Toàn thời gian</option>
                                        <option value="month">Tháng hiện tại</option>
                                        <option value="quarter">Quý hiện tại</option>
                                        <option value="year">Năm hiện tại</option>
                                        <option value="custom">Tùy chọn khoảng ngày</option>
                                    </select>
                                </div>
                                <div class="form-row d-none" id="prCustomDates">
                                    <div class="form-group col-6">
                                        <label class="small font-weight-bold">Từ ngày</label>
                                        <input type="date" name="from_date" id="prFromDate" class="form-control form-control-sm">
                                    </div>
                                    <div class="form-group col-6">
                                        <label class="small font-weight-bold">Đến ngày</label>
                                        <input type="date" name="to_date" id="prToDate" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small">Phân quyền xem/tải trong thư viện</label>
                                    <select name="visibility" class="form-control form-control-sm">
                                        @foreach(\App\Models\PeriodicReport::VISIBILITIES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold small">Gửi thông báo tới Email (ngăn cách dấu phẩy)</label>
                                    <input type="text" name="send_emails" class="form-control form-control-sm" placeholder="lanhdao@hanoi.gov.vn, ...">
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-between">
                                <button type="button" id="btnPreviewReport" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-eye mr-1"></i>Xem trước
                                </button>
                                <button type="submit" class="btn btn-primary btn-sm font-weight-bold">
                                    <i class="fas fa-save mr-1"></i>Tạo &amp; Lưu báo cáo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-table mr-1"></i>Bản xem trước dữ liệu thực</h3>
                            <span id="prPreviewBadge" class="badge badge-info"></span>
                        </div>
                        <div class="card-body">
                            <div id="prSummaryBar" class="d-flex flex-wrap mb-3" style="gap: 8px;"></div>
                            <div class="table-responsive" style="max-height: 440px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover mb-0">
                                    <thead class="thead-light" id="prPreviewHead"></thead>
                                    <tbody id="prPreviewBody">
                                        <tr><td class="text-center py-4 text-muted">Bấm <strong>Xem trước</strong> để nạp dữ liệu thực từ hệ thống.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @elseif($activeTab === 'schedules')
            {{-- Tab 3: Đặt lịch tự động định kỳ --}}
            <div class="row">
                <div class="col-lg-4">
                    <div class="card card-outline card-info">
                        <div class="card-header"><h3 class="card-title font-weight-bold">Thêm lịch báo cáo tự động</h3></div>
                        <form method="POST" action="{{ route('backend_periodic_reports_schedule_store') }}">
                            @csrf
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="small font-weight-bold">Tên lịch báo cáo <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control form-control-sm" required placeholder="VD: Báo cáo thu hút đầu tư hàng tháng">
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Mẫu báo cáo</label>
                                    <select name="template_key" class="form-control form-control-sm">
                                        @foreach(\App\Models\PeriodicReport::TEMPLATES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Tần suất</label>
                                    <select name="frequency" class="form-control form-control-sm">
                                        @foreach(\App\Models\PeriodicReportSchedule::FREQUENCIES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Danh sách Email nhận <span class="text-danger">*</span></label>
                                    <textarea name="recipients" rows="2" class="form-control form-control-sm" required placeholder="email1@hanoi.gov.vn, email2@hanoi.gov.vn"></textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small font-weight-bold">Phân quyền lưu thư viện</label>
                                    <select name="visibility" class="form-control form-control-sm">
                                        @foreach(\App\Models\PeriodicReport::VISIBILITIES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="card-footer text-right">
                                <button type="submit" class="btn btn-info btn-sm font-weight-bold">Lưu lịch tự động</button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover table-bordered mb-0">
                                <thead class="thead-light">
                                    <tr style="white-space: nowrap;">
                                        <th>Tên lịch / Mẫu báo cáo</th>
                                        <th style="width: 110px;">Tần suất</th>
                                        <th>Email nhận</th>
                                        <th style="width: 115px;" class="text-center">Trạng thái</th>
                                        <th style="width: 130px;" class="text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($schedules as $sc)
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold">{{ $sc->name }}</div>
                                                <div class="small text-muted">{{ $sc->template_label }}</div>
                                            </td>
                                            <td><span class="badge badge-info">{{ $sc->frequency_label }}</span></td>
                                            <td class="small">{{ $sc->recipients }}</td>
                                            <td class="text-center">
                                                <span class="badge {{ $sc->is_active ? 'badge-success' : 'badge-secondary' }}">
                                                    {{ $sc->is_active ? 'Đang chạy' : 'Tạm dừng' }}
                                                </span>
                                            </td>
                                            <td class="text-right" style="white-space: nowrap;">
                                                <form method="POST" action="{{ route('backend_periodic_reports_schedule_toggle', $sc->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-warning btn-xs">{{ $sc->is_active ? 'Tạm dừng' : 'Bật lại' }}</button>
                                                </form>
                                                <button type="button"
                                                    class="btn btn-outline-danger btn-xs js-datagrid-delete"
                                                    data-delete-url="{{ route('backend_periodic_reports_schedule_delete', $sc->id) }}"
                                                    data-delete-method="DELETE"
                                                    data-delete-name="lịch báo cáo này"
                                                    title="Xóa lịch">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center py-4 text-muted">Chưa có lịch báo cáo tự động nào.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Tab 2: Thư viện & Lịch sử báo cáo (có ký duyệt điện tử + tải PDF/Excel) --}}
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <form method="GET" action="{{ route('backend_periodic_reports_index') }}" class="form-inline d-flex" style="gap: 8px;">
                        <input type="hidden" name="tab" value="library">
                        <select name="status" class="form-control form-control-sm">
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Tất cả trạng thái ký</option>
                            <option value="pending_sign" {{ $statusFilter === 'pending_sign' ? 'selected' : '' }}>Chờ ký duyệt</option>
                            <option value="signed" {{ $statusFilter === 'signed' ? 'selected' : '' }}>Đã ký duyệt điện tử</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
                    </form>
                    <a href="{{ route('backend_periodic_reports_index', ['tab' => 'create']) }}" class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-plus-circle mr-1"></i>Tạo báo cáo mới
                    </a>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered mb-0">
                        <thead class="thead-light">
                            <tr style="white-space: nowrap;">
                                <th style="width: 140px;">Mã báo cáo</th>
                                <th>Tiêu đề &amp; Mẫu báo cáo</th>
                                <th style="width: 135px;">Kỳ báo cáo</th>
                                <th style="width: 150px;">Người tạo / Quyền</th>
                                <th style="width: 170px;">Trạng thái ký duyệt</th>
                                <th style="width: 245px;" class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reports as $rp)
                                <tr>
                                    <td>
                                        <code class="font-weight-bold">{{ $rp->report_code }}</code>
                                        <div class="small text-muted">{{ optional($rp->created_at)->format('H:i d/m/Y') }}</div>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $rp->title }}</div>
                                        <div class="small text-muted">{{ $rp->template_label }}</div>
                                        @if(!empty($rp->sent_recipients))
                                            <div class="small text-info">Đã gửi: {{ implode(', ', $rp->sent_recipients) }}</div>
                                        @endif
                                    </td>
                                    <td class="small font-weight-bold">{{ $rp->period_label }}</td>
                                    <td class="small">
                                        <div>{{ $rp->creator->name ?? 'Hệ thống' }}</div>
                                        <span class="badge badge-light border">{{ $rp->visibility_label }}</span>
                                    </td>
                                    <td class="small">
                                        @if($rp->status === 'signed')
                                            <span class="badge badge-success"><i class="fas fa-signature mr-1"></i>Đã ký điện tử</span>
                                            <div class="text-muted mt-1">{{ $rp->signer->name ?? '' }} ({{ $rp->signer_title }})</div>
                                            <div class="text-muted">{{ optional($rp->signed_at)->format('H:i d/m/Y') }}</div>
                                        @else
                                            <span class="badge badge-warning">Chờ Lãnh đạo ký</span>
                                        @endif
                                    </td>
                                    <td class="text-right" style="white-space: nowrap;">
                                        <a href="{{ route('backend_periodic_reports_pdf', $rp->id) }}" class="btn btn-outline-danger btn-xs" title="Tải PDF">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                        <a href="{{ route('backend_periodic_reports_excel', $rp->id) }}" class="btn btn-outline-success btn-xs" title="Tải Excel">
                                            <i class="fas fa-file-excel"></i> Excel
                                        </a>
                                        @if($rp->status !== 'signed' && (auth('web')->user()->isSuperAdmin() || auth('web')->user()->is_approve))
                                            <button type="button" class="btn btn-primary btn-xs js-open-sign-modal"
                                                    data-action="{{ route('backend_periodic_reports_sign', $rp->id) }}"
                                                    data-code="{{ $rp->report_code }}"
                                                    data-title="{{ $rp->title }}">
                                                <i class="fas fa-signature"></i> Ký duyệt
                                            </button>
                                        @endif
                                        <button type="button"
                                            class="btn btn-outline-secondary btn-xs js-datagrid-delete"
                                            data-delete-url="{{ route('backend_periodic_reports_delete', $rp->id) }}"
                                            data-delete-method="DELETE"
                                            data-delete-name="báo cáo {{ $rp->report_code }}"
                                            title="Xóa báo cáo">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-5 text-muted">Chưa có báo cáo định kỳ nào. Bấm <strong>Tạo báo cáo mới</strong> để bắt đầu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(method_exists($reports, 'links') && $reports->hasPages())
                    <div class="card-footer">{{ $reports->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</section>

{{-- Modal Ký duyệt điện tử --}}
<div class="modal fade" id="signReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="signReportForm" method="POST" action="">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-signature mr-1"></i> Ký duyệt điện tử báo cáo</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Báo cáo: <strong id="srCode"></strong> — <span id="srTitle"></span></p>
                    <div class="alert alert-info small py-2">
                        Hệ thống sẽ tạo mã băm xác thực <code>SHA-256</code> gắn vào báo cáo và lưu vào Thư viện báo cáo đã ký.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Chức danh người ký <span class="text-danger">*</span></label>
                        <input type="text" name="signer_title" class="form-control" required value="Giám đốc Trung tâm / Lãnh đạo phê duyệt">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Ghi chú phê duyệt</label>
                        <textarea name="sign_note" rows="2" class="form-control" placeholder="VD: Đồng ý phát hành báo cáo định kỳ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold">Xác nhận ký duyệt điện tử</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    const previewUrl = @json(route('backend_periodic_reports_preview', [], false));

    $('#prPeriodType').on('change', function () {
        $('#prCustomDates').toggleClass('d-none', $(this).val() !== 'custom');
    });

    function runPreview() {
        $('#prPreviewBody').html('<tr><td class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Đang tổng hợp dữ liệu...</td></tr>');
        $.getJSON(previewUrl, {
            template_key: $('#prTemplateKey').val(),
            period_type: $('#prPeriodType').val(),
            from_date: $('#prFromDate').val(),
            to_date: $('#prToDate').val()
        }, function (res) {
            if (!res || !res.success) return;
            $('#prPreviewBadge').text(res.period_label);
            const sum = res.snapshot.summary || {};
            $('#prSummaryBar').html(Object.entries(sum).map(([k, v]) => `<span class="badge badge-light border p-2">${k}: <strong class="text-primary">${v}</strong></span>`).join(''));
            const cols = res.snapshot.columns || [];
            $('#prPreviewHead').html('<tr style="white-space:nowrap;">' + cols.map(c => `<th>${c}</th>`).join('') + '</tr>');
            const rows = res.snapshot.rows || [];
            if (rows.length === 0) {
                $('#prPreviewBody').html(`<tr><td colspan="${cols.length || 1}" class="text-center py-4 text-muted">Không có dữ liệu trong kỳ đã chọn.</td></tr>`);
            } else {
                $('#prPreviewBody').html(rows.map(r => '<tr>' + r.map(cell => `<td>${cell}</td>`).join('') + '</tr>').join(''));
            }
        });
    }

    $('#btnPreviewReport').on('click', runPreview);
    if (document.getElementById('btnPreviewReport')) {
        runPreview();
    }

    $(document).on('click', '.js-open-sign-modal', function () {
        $('#signReportForm').attr('action', $(this).data('action'));
        $('#srCode').text($(this).data('code'));
        $('#srTitle').text($(this).data('title'));
        $('#signReportModal').modal('show');
    });
})();
</script>
@endsection
