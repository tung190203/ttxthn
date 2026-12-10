@extends('backend.index')

@section('title')
    Thống kê & Quản lý Liên hệ
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item active">Liên hệ</li>
@endsection

@section('content')
<hr class="mt-0">
<section class="content">
    <div class="container-fluid">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <!-- Thống kê nhanh -->
        <div class="row mb-3">
            <div class="col-lg-4 col-12">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3 id="stat-total">{{ $stats['total'] }}</h3>
                        <p>Tổng số liên hệ</p>
                    </div>
                    <div class="icon"><i class="fas fa-envelope"></i></div>
                </div>
            </div>
            <div class="col-lg-4 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3 id="stat-unprocessed">{{ $stats['unprocessed'] }}</h3>
                        <p>Chưa xử lý</p>
                    </div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
            <div class="col-lg-4 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3 id="stat-processed">{{ $stats['processed'] }}</h3>
                        <p>Đã xử lý</p>
                    </div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>
        </div>

        <!-- Thanh lọc & Xuất Excel -->
        <div class="card card-outline card-primary">
            <div class="card-body pb-2">
                <div class="row align-items-end">
                    <div class="col-xl-10">
                        <form action="{{ route('backend_contact') }}" method="GET" class="row">
                            <div class="col-md-3 mb-2">
                                <input type="text" name="keyword" class="form-control form-control-sm"
                                    value="{{ $filter['keyword'] ?? '' }}"
                                    placeholder="Họ tên, Email, SĐT, nội dung...">
                            </div>
                            <div class="col-md-3 mb-2">
                                <select name="industry_id" class="form-control form-control-sm">
                                    <option value="">-- Lĩnh vực quan tâm --</option>
                                    @foreach ($industries as $industry)
                                        <option value="{{ $industry->id }}"
                                            {{ (string)($filter['industry_id'] ?? '') === (string)$industry->id ? 'selected' : '' }}>
                                            {{ $industry->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <select name="is_processed" class="form-control form-control-sm">
                                    <option value="">-- Tình trạng xử lý --</option>
                                    <option value="0" {{ ($filter['is_processed'] ?? '') === '0' ? 'selected' : '' }}>Chưa xử lý</option>
                                    <option value="1" {{ ($filter['is_processed'] ?? '') === '1' ? 'selected' : '' }}>Đã xử lý</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <input type="date" name="from_date" class="form-control form-control-sm"
                                    value="{{ $filter['from_date'] ?? '' }}" title="Từ ngày">
                            </div>
                            <div class="col-md-2 mb-2 d-flex">
                                <input type="date" name="to_date" class="form-control form-control-sm mr-1"
                                    value="{{ $filter['to_date'] ?? '' }}" title="Đến ngày">
                                <button type="submit" class="btn btn-primary btn-sm mr-1" title="Tìm kiếm">
                                    <i class="fa fa-search"></i>
                                </button>
                                <a href="{{ route('backend_contact') }}" class="btn btn-default btn-sm" title="Làm mới">
                                    <i class="fas fa-sync-alt"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                    <div class="col-xl-2 text-xl-right mb-2">
                        <a href="{{ route('backend_contact_export', request()->query()) }}"
                            class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel mr-1"></i> Xuất Excel
                        </a>
                    </div>
                </div>
            </div>

            <!-- Bảng dữ liệu -->
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-hover table-striped mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 135px; white-space: nowrap;" class="text-nowrap">Thời gian nhận</th>
                            <th style="min-width: 155px; white-space: nowrap;" class="text-nowrap">Lĩnh vực quan tâm</th>
                            <th style="min-width: 165px; white-space: nowrap;" class="text-nowrap">Họ và tên</th>
                            <th style="min-width: 190px; white-space: nowrap;" class="text-nowrap">Email</th>
                            <th style="width: 125px; white-space: nowrap;" class="text-nowrap">Số điện thoại</th>
                            <th style="min-width: 240px; white-space: nowrap;" class="text-nowrap">Nội dung liên hệ</th>
                            <th style="width: 155px; white-space: nowrap;" class="text-center text-nowrap">Tình trạng xử lý</th>
                            <th style="width: 95px; white-space: nowrap;" class="text-center text-nowrap">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($contacts as $contact)
                            <tr id="contact-row-{{ $contact->id }}" class="{{ $contact->is_processed ? 'table-success' : '' }}">
                                <td class="text-nowrap align-middle">
                                    {{ $contact->created_at ? $contact->created_at->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td class="align-middle">
                                    <span class="badge badge-info" style="white-space: normal; text-align: left; font-size: 12px;">
                                        {{ optional($contact->projectIndustry)->name ?? 'Không xác định' }}
                                    </span>
                                </td>
                                <td class="align-middle font-weight-bold" style="max-width: 220px; word-break: break-word;">
                                    <a href="{{ route('backend_contact_show', $contact->id) }}" class="text-dark">
                                        {{ $contact->name }}
                                    </a>
                                </td>
                                <td class="align-middle" style="word-break: break-word;">
                                    <a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
                                </td>
                                <td class="text-nowrap align-middle">
                                    {{ $contact->phone ?: '-' }}
                                </td>
                                <td class="align-middle" style="min-width: 240px; max-width: 380px;">
                                    @if (filled($contact->message))
                                        <div style="display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; white-space: pre-line; word-break: break-word; line-height: 1.45;">{{ $contact->message }}</div>
                                        @if (\Illuminate\Support\Str::length($contact->message) > 160 || substr_count($contact->message, "\n") >= 3)
                                            <a href="{{ route('backend_contact_show', $contact->id) }}" class="small font-weight-bold d-inline-block mt-1">
                                                Xem thêm &rarr;
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-muted font-italic">(Không có nội dung)</span>
                                    @endif
                                </td>
                                <td class="text-center align-middle">
                                    <div class="custom-control custom-checkbox d-inline-block">
                                        <input type="checkbox"
                                            class="custom-control-input js-toggle-processed"
                                            id="processed-{{ $contact->id }}"
                                            data-id="{{ $contact->id }}"
                                            data-url="{{ route('backend_contact_toggle_processed', $contact->id) }}"
                                            {{ $contact->is_processed ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-normal" for="processed-{{ $contact->id }}" style="cursor: pointer;">
                                            <span class="js-status-label {{ $contact->is_processed ? 'text-success font-weight-bold' : 'text-muted' }}">
                                                {{ $contact->is_processed ? 'Đã xử lý' : 'Chưa xử lý' }}
                                            </span>
                                        </label>
                                    </div>
                                    <div class="small text-muted js-processed-at">
                                        @if ($contact->is_processed && $contact->processed_at)
                                            {{ $contact->processed_at->format('d/m/Y H:i') }}
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    <a href="{{ route('backend_contact_show', $contact->id) }}"
                                        class="btn btn-info btn-xs"
                                        title="Xem chi tiết">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @can('contact/delete')
                                        <a href="{{ route('backend_contact_delete', $contact->id) }}"
                                            class="btn btn-danger btn-xs ml-1"
                                            onclick="return confirm('Bạn có chắc muốn xóa liên hệ này?')"
                                            title="Xóa">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Chưa có dữ liệu liên hệ nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($contacts->hasPages())
                <div class="card-footer clearfix">
                    <div class="float-right">
                        {{ $contacts->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@section('script')
<script>
    $(document).ready(function () {
        $(document).on('change', '.js-toggle-processed', function () {
            const $checkbox = $(this);
            const id = $checkbox.data('id');
            const url = $checkbox.data('url');
            const isProcessed = $checkbox.is(':checked') ? 1 : 0;
            const $row = $('#contact-row-' + id);

            $checkbox.prop('disabled', true);

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    is_processed: isProcessed
                },
                success: function (res) {
                    if (res && res.success) {
                        const $label = $row.find('.js-status-label');
                        const $time = $row.find('.js-processed-at');

                        if (res.is_processed) {
                            $row.addClass('table-success');
                            $label.removeClass('text-muted').addClass('text-success font-weight-bold').text('Đã xử lý');
                            $time.text(res.processed_at || '');
                        } else {
                            $row.removeClass('table-success');
                            $label.removeClass('text-success font-weight-bold').addClass('text-muted').text('Chưa xử lý');
                            $time.text('');
                        }

                        if (res.stats) {
                            $('#stat-total').text(res.stats.total);
                            $('#stat-processed').text(res.stats.processed);
                            $('#stat-unprocessed').text(res.stats.unprocessed);
                        }
                    }
                },
                error: function () {
                    $checkbox.prop('checked', !isProcessed);
                    alert('Cập nhật tình trạng xử lý thất bại. Vui lòng thử lại.');
                },
                complete: function () {
                    $checkbox.prop('disabled', false);
                }
            });
        });
    });
</script>
@endsection
