@extends('backend.index')
@section('title')
    Quản lý duyệt vrtour
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item active">Quản lý duyệt vrtour</li>
@endsection
@section('content')
    <hr class="mt-0">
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

            <div class="row mb-3">
                <div class="col-xl-6">
                    <form method="GET">
                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                        <div class="row">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="name" value="{{ $filter['name'] }}" placeholder="Tìm kiếm dự án">
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary">Tìm kiếm</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab == 'approved' ? 'active' : '' }}"
                        href="{{ request()->fullUrlWithQuery(['tab' => 'approved', 'page' => 1]) }}">
                        Đã duyệt
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab == 'pending' ? 'active' : '' }}"
                        href="{{ request()->fullUrlWithQuery(['tab' => 'pending', 'page' => 1]) }}">
                        Chờ duyệt
                        @if ($pendingCount > 0)
                            <span class="badge badge-danger ml-1">{{ $pendingCount }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab == 'scheduled' ? 'active' : '' }}"
                        href="{{ request()->fullUrlWithQuery(['tab' => 'scheduled', 'page' => 1]) }}">
                        <i class="far fa-calendar-alt mr-1"></i>Lịch xuất bản
                        @if (($scheduledCount ?? 0) > 0)
                            <span class="badge badge-info ml-1">{{ $scheduledCount }}</span>
                        @endif
                    </a>
                </li>
            </ul>

            @if($activeTab === 'scheduled')
                {{-- Tab Lịch xuất bản sắp tới & Lãnh đạo trì hoãn --}}
                <div class="card">
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover table-bordered mb-0">
                            <thead class="thead-light">
                                <tr style="white-space: nowrap;">
                                    <th style="width: 50px;" class="text-center">#</th>
                                    <th>Dự án VRTour</th>
                                    <th style="width: 175px;">Thời gian xuất bản</th>
                                    <th style="width: 150px;" class="text-center">Trạng thái</th>
                                    <th>Người lên lịch / Ghi chú</th>
                                    <th>Thông tin trì hoãn</th>
                                    <th style="width: 270px;" class="text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($schedules as $idx => $sched)
                                    @php
                                        $stMap = [
                                            'scheduled' => ['badge-info', 'Đang chờ xuất bản'],
                                            'postponed' => ['badge-warning', 'Đã trì hoãn'],
                                            'published' => ['badge-success', 'Đã xuất bản'],
                                            'cancelled' => ['badge-secondary', 'Đã hủy'],
                                        ];
                                        [$stClass, $stText] = $stMap[$sched->status] ?? ['badge-secondary', $sched->status];
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $schedules->firstItem() + $idx }}</td>
                                        <td class="font-weight-bold">{{ $sched->project->name ?? ('Dự án #' . $sched->project_id) }}</td>
                                        <td>
                                            <span class="font-weight-bold text-primary">
                                                {{ optional($sched->scheduled_at)->format('H:i d/m/Y') }}
                                            </span>
                                            @if($sched->published_at)
                                                <div class="small text-success">Xuất bản: {{ $sched->published_at->format('H:i d/m/Y') }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $stClass }}">{{ $stText }}</span>
                                        </td>
                                        <td class="small">
                                            <div><strong>{{ $sched->creator->name ?? 'Hệ thống' }}</strong></div>
                                            @if($sched->note)
                                                <div class="text-muted">{{ $sched->note }}</div>
                                            @endif
                                        </td>
                                        <td class="small">
                                            @if($sched->postpone_reason)
                                                <div class="text-danger font-weight-bold">{{ $sched->postpone_reason }}</div>
                                                <div class="text-muted">
                                                    {{ $sched->postponer->name ?? '' }} • {{ optional($sched->postponed_at)->format('H:i d/m/Y') }}
                                                </div>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-right" style="white-space: nowrap;">
                                            @if($sched->project)
                                                <button type="button" class="btn btn-outline-warning btn-xs js-check-resources"
                                                        data-url="{{ route('backend_vrtour_approval_check_resources', $sched->project->id) }}"
                                                        data-project="{{ $sched->project->name }}">
                                                    <i class="fas fa-stethoscope"></i> Kiểm tra
                                                </button>
                                            @endif
                                            @if(in_array($sched->status, ['scheduled', 'postponed'], true))
                                                <button type="button" class="btn btn-warning btn-xs js-open-postpone"
                                                        data-action="{{ route('backend_vrtour_approval_postpone', $sched->id) }}"
                                                        data-project="{{ $sched->project->name ?? '' }}"
                                                        data-current="{{ optional($sched->scheduled_at)->format('H:i d/m/Y') }}">
                                                    <i class="fas fa-pause-circle"></i> Trì hoãn
                                                </button>
                                                <form method="POST" action="{{ route('backend_vrtour_approval_publish_now', $sched->id) }}" class="d-inline"
                                                      onsubmit="return confirm('Xuất bản VRTour này ngay lập tức?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-xs">
                                                        <i class="fas fa-rocket"></i> Xuất bản ngay
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('backend_vrtour_approval_cancel', $sched->id) }}" class="d-inline"
                                                      onsubmit="return confirm('Hủy lịch xuất bản này?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-danger btn-xs" title="Hủy lịch">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            Chưa có lịch xuất bản VRTour nào. Bạn có thể bấm nút <strong>Lên lịch</strong> ở tab Đã duyệt / Chờ duyệt.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if(method_exists($schedules, 'links') && $schedules->hasPages())
                        <div class="card-footer">
                            {{ $schedules->links() }}
                        </div>
                    @endif
                </div>
            @else
                {{-- Tab Đã duyệt & Chờ duyệt --}}
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body table-responsive p-0">
                                <table class="table table-hover table-grid-admin text-center">
                                    <thead>
                                        <tr style="white-space: nowrap;">
                                            <th rowspan="2">Dự án</th>
                                            <th colspan="2">Kéo thả VRTour</th>
                                            <th colspan="2">Skin popup</th>
                                            <th colspan="2">Nội dung</th>
                                            <th colspan="2">Lô đất</th>
                                            <th rowspan="2">Thao tác</th>
                                        </tr>
                                        <tr style="white-space: nowrap;">
                                            <th>Chờ duyệt</th>
                                            <th>Đã duyệt</th>
                                            <th>Chờ duyệt</th>
                                            <th>Đã duyệt</th>
                                            <th>Chờ duyệt</th>
                                            <th>Đã duyệt</th>
                                            <th>Chờ duyệt</th>
                                            <th>Đã duyệt</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($projects as $project)
                                            @php
                                                $sched = $activeScheduleByProject[$project->id] ?? null;
                                            @endphp
                                            <tr>
                                                <td class="text-left pl-3">
                                                    <div class="font-weight-bold">
                                                        {{ $project->name }}
                                                    </div>
                                                    @if($sched)
                                                        <div class="small mt-1">
                                                            <span class="badge {{ $sched->status === 'postponed' ? 'badge-warning' : 'badge-info' }}">
                                                                <i class="far fa-clock mr-1"></i>
                                                                {{ $sched->status === 'postponed'
                                                                    ? 'Đang trì hoãn'
                                                                    : 'Lịch xuất bản: ' . optional($sched->scheduled_at)->format('H:i d/m/Y') }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-danger">
                                                        {{ $project->hotspotPosition_pending_count ?? 0 }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        {{ $project->hotspotPosition_approved_count ?? 0 }}
                                                    </span>
                                                </td>

                                                <td>
                                                    <span class="badge badge-danger">
                                                        {{ $project->skinApproval_pending_count ?? 0 }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        {{ $project->skinApproval_approved_count ?? 0 }}
                                                    </span>
                                                </td>

                                                {{-- Nội dung --}}
                                                <td>
                                                    <span class="badge badge-danger">
                                                        {{ $project->content_pending_count ?? 0 }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        {{ $project->content_approved_count ?? 0 }}
                                                    </span>
                                                </td>

                                                {{-- Lô đất --}}
                                                <td>
                                                    <span class="badge badge-danger">
                                                        {{ $project->hotspot_pending_count ?? 0 }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        {{ $project->hotspot_approved_count ?? 0 }}
                                                    </span>
                                                </td>

                                                {{-- Thao tác --}}
                                                <td style="white-space: nowrap; min-width: 180px;">

                                                    <a target="_blank"
                                                    href="{{ route('backend_vrtour_edit_hotspot_edit', $project->id) }}"
                                                    class="btn btn-primary btn-xs">
                                                        <i class="fas fa-arrows-alt"></i>
                                                        Kéo thả VRTour
                                                    </a>

                                                    <a target="_blank"
                                                    href="{{ route('backend_vrtour_skin_index', [
                                                            'vrtour' => $project->id,
                                                            'type' => \App\Models\SkinApproval::TYPE_ALL
                                                    ]) }}"
                                                    class="btn btn-secondary btn-xs">
                                                        Skin popup
                                                    </a>

                                                    <a target="_blank"
                                                    href="{{ route('backend_vrtour_content_index', [
                                                            'vrtour' => $project->id
                                                    ]) }}"
                                                    class="btn btn-primary btn-xs">
                                                        Nội dung
                                                    </a>

                                                    <a target="_blank"
                                                    href="{{ route('backend_vrtour_hotspot_index', [
                                                            'vrtour' => $project->id,
                                                            'type' => 2
                                                    ]) }}"
                                                    class="btn btn-info btn-xs">
                                                        Lô đất
                                                    </a>

                                                    <button type="button"
                                                            class="btn btn-outline-warning btn-xs js-check-resources"
                                                            data-url="{{ route('backend_vrtour_approval_check_resources', $project->id) }}"
                                                            data-project="{{ $project->name }}"
                                                            title="Kiểm tra link/tài nguyên hỏng trước khi duyệt">
                                                        <i class="fas fa-stethoscope"></i>
                                                        Kiểm tra tài nguyên
                                                    </button>

                                                    <button type="button"
                                                            class="btn btn-outline-success btn-xs js-open-schedule"
                                                            data-action="{{ route('backend_vrtour_approval_schedule', $project->id) }}"
                                                            data-project="{{ $project->name }}">
                                                        <i class="far fa-calendar-plus"></i>
                                                        Lên lịch
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="10" class="text-center py-4 text-muted">
                                                    Không có dự án nào.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        {{ $projects->links() }}
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Modal 1: Lên lịch xuất bản VRTour --}}
    <div class="modal fade" id="schedulePublishModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="schedulePublishForm" method="POST" action="">
                    @csrf
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title font-weight-bold"><i class="far fa-calendar-plus mr-1"></i> Lên lịch xuất bản VRTour</h5>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Dự án: <strong id="spProjectName"></strong></p>
                        <div class="form-group">
                            <label class="font-weight-bold">Thời điểm tự động xuất bản <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="scheduled_at" class="form-control" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Ghi chú xuất bản</label>
                            <textarea name="note" rows="3" class="form-control" maxlength="1000" placeholder="VD: Xuất bản đúng dịp hội nghị xúc tiến đầu tư..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-success btn-sm font-weight-bold">Lưu lịch xuất bản</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal 2: Lãnh đạo trì hoãn lịch xuất bản --}}
    <div class="modal fade" id="postponeScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="postponeScheduleForm" method="POST" action="">
                    @csrf
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title font-weight-bold"><i class="fas fa-pause-circle mr-1"></i> Trì hoãn lịch xuất bản VRTour</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            Dự án: <strong id="ppProjectName"></strong><br>
                            <small class="text-muted">Lịch dự kiến hiện tại: <strong id="ppCurrentTime"></strong></small>
                        </p>
                        <div class="form-group">
                            <label class="font-weight-bold">Lý do trì hoãn <span class="text-danger">*</span></label>
                            <textarea name="postpone_reason" rows="3" class="form-control" required minlength="3" maxlength="1000"
                                      placeholder="Nhập lý do yêu cầu trì hoãn xuất bản..."></textarea>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Dời sang thời điểm mới (bỏ trống để tạm hoãn vô thời hạn)</label>
                            <input type="datetime-local" name="new_scheduled_at" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-warning btn-sm font-weight-bold">Xác nhận trì hoãn</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal 3: Kết quả kiểm tra tài nguyên / link hotspot hỏng --}}
    <div class="modal fade" id="resourceCheckModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-stethoscope mr-1"></i> Kiểm tra tài nguyên VRTour — <span id="rcProjectName"></span>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="rcModalBody">
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                        <div>Đang kiểm tra các đường dẫn VRTour, Hotspot và Audio...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
$(document).on('click', '.js-open-schedule', function() {
    $('#schedulePublishForm').attr('action', $(this).data('action'));
    $('#spProjectName').text($(this).data('project'));
    $('#schedulePublishModal').modal('show');
});

$(document).on('click', '.js-open-postpone', function() {
    $('#postponeScheduleForm').attr('action', $(this).data('action'));
    $('#ppProjectName').text($(this).data('project'));
    $('#ppCurrentTime').text($(this).data('current'));
    $('#postponeScheduleModal').modal('show');
});

$(document).on('click', '.js-check-resources', function() {
    var url = $(this).data('url');
    var name = $(this).data('project');
    $('#rcProjectName').text(name || '');
    $('#rcModalBody').html('<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Đang kiểm tra các đường dẫn VRTour, Hotspot và Audio...</div></div>');
    $('#resourceCheckModal').modal('show');

    $.getJSON(url, function(res) {
        if (!res || !res.success) {
            $('#rcModalBody').html('<div class="alert alert-danger mb-0">Không thể thực hiện kiểm tra tài nguyên.</div>');
            return;
        }
        if (res.broken_count === 0) {
            $('#rcModalBody').html(
                '<div class="alert alert-success mb-0">' +
                '<i class="fas fa-check-circle mr-1"></i> ' +
                '<strong>Tất cả tài nguyên đều hợp lệ!</strong> Đã kiểm tra <strong>' + res.total_checked + '</strong> liên kết/tài nguyên, không phát hiện hotspot hay audio bị hỏng.' +
                '</div>'
            );
            return;
        }
        var rows = res.broken_items.map(function(item) {
            return '<tr>' +
                '<td><span class="badge badge-secondary">' + item.type + '</span></td>' +
                '<td><code>' + item.code + '</code></td>' +
                '<td>' + item.label + '</td>' +
                '<td class="small text-break">' + item.url + '</td>' +
                '<td><span class="badge badge-danger">' + item.error + '</span></td>' +
            '</tr>';
        }).join('');
        $('#rcModalBody').html(
            '<div class="alert alert-warning py-2">' +
            '<i class="fas fa-exclamation-triangle mr-1"></i> Phát hiện <strong>' + res.broken_count + '</strong> tài nguyên/link có vấn đề trong tổng số <strong>' + res.total_checked + '</strong> mục kiểm tra:' +
            '</div>' +
            '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">' +
            '<thead class="thead-light"><tr style="white-space:nowrap;"><th>Loại</th><th>Mã</th><th>Tên mục</th><th>Đường dẫn</th><th>Lỗi</th></tr></thead>' +
            '<tbody>' + rows + '</tbody></table></div>'
        );
    }).fail(function() {
        $('#rcModalBody').html('<div class="alert alert-danger mb-0">Lỗi kết nối khi kiểm tra tài nguyên.</div>');
    });
});
</script>
@endsection
