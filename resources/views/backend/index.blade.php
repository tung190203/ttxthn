<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>@yield('title') - {!! config('cms.name') !!}</title>

    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link href="{{ asset('backend_assets/vendor/fontawesome/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/vendor/bootstrap/tempusdominus-bootstrap-4.min.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/vendor/bootstrap/icheck-bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/css/adminlte.min.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/vendor/OverlayScrollbars/OverlayScrollbars.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flag-icon-css/3.3.0/css/flag-icon.min.css">
    <link rel="stylesheet" href="{{ asset('backend_assets/vendor/toastr/toastr.min.css') }}">
    <link href="{{ asset('backend_assets/css/style.css') }}?v=1.1.1" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">

    <script src="{{ asset('backend_assets/js/jquery.min.js') }}"></script>
    <link href="{{ asset('css/cropper.min.css') }}" rel="stylesheet">
    <script src="{{ asset('js/cropper.min.js') }}"></script>

    @csrf

    @yield('meta')
    @yield('head')
    @yield('css')

    <script>
        var baseUrl = "{{ url('/') }}";
        var url_admin = "{{ config('cms.prefix_admin') }}";
        assetUrl = baseUrl + '/backend/';
    </script>
    <base href="{{ url('/') }}">

    {{-- Style cho trang không có sidebar --}}
    @if(!empty($hideSidebar))
    <style>
        .main-sidebar {
            display: none !important;
        }

        .content-wrapper {
            margin-left: 0 !important;
        }
    </style>
    @endif

</head>

<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed {{ !empty($hideSidebar) ? 'sidebar-collapse' : '' }}">
    <div class="wrapper">
        @if(empty($hideHeader))
        @include('backend.header')
        @endif

        @if(empty($hideSidebar))
        @include('backend.blocks.sidebar')
        @endif

        <div class="content-wrapper">
            @if(empty($hideBreadcrumb))
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <h1 class="m-0 text-dark">@yield('title')</h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="{{ route('backend_dashboard') }}">Trang chủ</a></li>
                                @yield('breadcrumb')
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <section class="content">
                @yield('content')
            </section>
        </div>

        @if(empty($hideFooter))
        @include('backend.footer')
        @endif

    </div>

    <script src="{{ asset('backend_assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('backend_assets/vendor/OverlayScrollbars/jquery.overlayScrollbars.min.js') }}"></script>
    <script src="{{ asset('backend_assets/vendor/bootstrap/bootstrap-switch.min.js') }}"></script>
    <script src="{{ asset('backend_assets/js/adminlte.js') }}"></script>
    <script src="{{ asset('backend_assets/vendor/toastr/toastr.min.js') }}"></script>

    <script src="{{ asset('backend_assets/js/app.js') }}"></script>

    {{-- Modal xác nhận xóa dùng chung cho toàn CMS --}}
    <div class="modal fade" id="globalDeleteConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Xác nhận xóa
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        Bạn có chắc chắn muốn xóa: <strong id="globalDeleteNameText" class="text-danger"></strong>?
                    </p>
                    <p class="small text-muted mb-0">
                        Thao tác này không thể hoàn tác. Vui lòng kiểm tra kỹ trước khi xác nhận.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                    <button type="button" id="globalConfirmDeleteBtn" class="btn btn-danger btn-sm font-weight-bold">
                        <i class="fas fa-trash mr-1"></i> Xác nhận xóa
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var pendingConfirmCallback = null;

            window.cmsConfirmDelete = function (itemName, onConfirm) {
                pendingConfirmCallback = typeof onConfirm === 'function' ? onConfirm : null;
                $('#globalDeleteNameText').text(itemName || 'mục này');
                $('#globalDeleteConfirmModal').modal('show');
            };

            $(document).on('click', '.js-datagrid-delete', function (e) {
                e.preventDefault();
                var url = $(this).data('delete-url') || $(this).attr('href');
                var method = ($(this).data('delete-method') || 'GET').toUpperCase();
                var name = $(this).data('delete-name') || 'mục này';
                if (!url) return;

                window.cmsConfirmDelete(name, function () {
                    if (method === 'GET') {
                        window.location.href = url;
                        return;
                    }

                    var form = $('<form>', {
                        method: 'POST',
                        action: url,
                        style: 'display:none;'
                    });
                    form.append($('<input>', {
                        type: 'hidden',
                        name: '_token',
                        value: '{{ csrf_token() }}'
                    }));
                    if (method !== 'POST') {
                        form.append($('<input>', {
                            type: 'hidden',
                            name: '_method',
                            value: method
                        }));
                    }
                    $('body').append(form);
                    form.submit();
                });
            });

            $(document).on('click', '#globalConfirmDeleteBtn', function () {
                var cb = pendingConfirmCallback;
                pendingConfirmCallback = null;
                $('#globalDeleteConfirmModal').modal('hide');
                if (typeof cb === 'function') {
                    cb();
                }
            });
        })();
    </script>

    <x-forms.notification success="{{ session('success') }}" error="{{ session('error') }}" warning="{{ session('warning') }}"/>

    @yield('script')
    @yield('bottom')

</body>

</html>