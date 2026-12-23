@extends('backend.index')

@section('title')
    Chi tiết Liên hệ #{{ $contact->id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('backend_contact') }}">Liên hệ</a></li>
    <li class="breadcrumb-item active">Chi tiết #{{ $contact->id }}</li>
@endsection

@section('content')
<hr class="mt-0">
<section class="content">
    <div class="container-fluid">
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <a href="{{ route('backend_contact') }}" class="btn btn-default btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Quay lại danh sách
            </a>
            @can('contact/delete')
                <button type="button"
                    class="btn btn-danger btn-sm js-datagrid-delete"
                    data-delete-url="{{ route('backend_contact_delete', $contact->id) }}"
                    data-delete-method="GET"
                    data-delete-name="liên hệ của {{ $contact->name }}">
                    <i class="fas fa-trash mr-1"></i> Xóa liên hệ
                </button>
            @endcan
        </div>

        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-envelope-open-text mr-1"></i>
                    Thông tin liên hệ từ <strong>{{ $contact->name }}</strong>
                </h3>
                <span id="detail-status-badge" class="badge {{ $contact->is_processed ? 'badge-success' : 'badge-warning' }} px-3 py-2" style="font-size: 13px;">
                    {{ $contact->is_processed ? 'Đã xử lý' : 'Chưa xử lý' }}
                </span>
            </div>

            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-sm mb-3">
                            <tbody>
                                <tr>
                                    <th style="width: 170px;" class="bg-light text-nowrap">Thời gian nhận</th>
                                    <td>{{ $contact->created_at ? $contact->created_at->format('d/m/Y H:i') : '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-nowrap">Lĩnh vực quan tâm</th>
                                    <td>
                                        <span class="badge badge-info" style="font-size: 13px;">
                                            {{ optional($contact->projectIndustry)->name ?? 'Không xác định' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-nowrap">Họ và tên</th>
                                    <td class="font-weight-bold" style="word-break: break-word;">{{ $contact->name }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-sm mb-3">
                            <tbody>
                                <tr>
                                    <th style="width: 170px;" class="bg-light text-nowrap">Email</th>
                                    <td style="word-break: break-word;">
                                        <a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-nowrap">Số điện thoại</th>
                                    <td>{{ $contact->phone ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-nowrap">Tình trạng xử lý</th>
                                    <td>
                                        <div class="custom-control custom-checkbox d-inline-block">
                                            <input type="checkbox"
                                                class="custom-control-input"
                                                id="detail-toggle-processed"
                                                data-url="{{ route('backend_contact_toggle_processed', $contact->id) }}"
                                                {{ $contact->is_processed ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-normal" for="detail-toggle-processed" style="cursor: pointer;">
                                                <span id="detail-status-text" class="{{ $contact->is_processed ? 'text-success font-weight-bold' : 'text-muted' }}">
                                                    {{ $contact->is_processed ? 'Đã xử lý' : 'Chưa xử lý' }}
                                                </span>
                                            </label>
                                        </div>
                                        <span id="detail-processed-at" class="small text-muted ml-2">
                                            @if ($contact->is_processed && $contact->processed_at)
                                                ({{ $contact->processed_at->format('d/m/Y H:i') }})
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-2">
                    <label class="font-weight-bold">Nội dung liên hệ:</label>
                    <div class="p-3 bg-light border rounded" style="white-space: pre-wrap; word-break: break-word; min-height: 120px; line-height: 1.65;">@if (filled($contact->message)){{ $contact->message }}@else<span class="text-muted font-italic">(Không có nội dung)</span>@endif</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
<script>
    $(document).ready(function () {
        $('#detail-toggle-processed').on('change', function () {
            const $checkbox = $(this);
            const url = $checkbox.data('url');
            const isProcessed = $checkbox.is(':checked') ? 1 : 0;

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
                        const $badge = $('#detail-status-badge');
                        const $text = $('#detail-status-text');
                        const $time = $('#detail-processed-at');

                        if (res.is_processed) {
                            $badge.removeClass('badge-warning').addClass('badge-success').text('Đã xử lý');
                            $text.removeClass('text-muted').addClass('text-success font-weight-bold').text('Đã xử lý');
                            $time.text(res.processed_at ? '(' + res.processed_at + ')' : '');
                        } else {
                            $badge.removeClass('badge-success').addClass('badge-warning').text('Chưa xử lý');
                            $text.removeClass('text-success font-weight-bold').addClass('text-muted').text('Chưa xử lý');
                            $time.text('');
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
