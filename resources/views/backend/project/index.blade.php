@extends('backend.index')

@section('title')
    Quản lý dự án
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item active">Dự án</li>
@endsection

@section('content')

    <hr class="mt-0">
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-8 text-center">
                    <form action="" method="GET" class="form-filter-top-index">
                        <input type="hidden" name="tab" value="{{ $activeTab ?? 'approved' }}">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <input type="text" name="name" class="form-control" value="{{ $filter['name'] }}"
                                           placeholder="Tìm kiếm">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <select class="form-control" name="type_number" onchange="this.form.submit()">
                                        <option value="">Loại dự án</option>
                                        @foreach($types as $id => $type)
                                            <option value="{{ $id }}"
                                                    @if($filter['type_number'] == $id) selected @endif>
                                                {{ $type }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <select class="form-control" name="industry_number" onchange="this.form.submit()">
                                        <option value="">Loại ngành nghề</option>
                                        @foreach($industries as $id => $industry)
                                            <option value="{{ $id }}"
                                                    @if($filter['industry_number'] == $id) selected @endif>
                                                {{ $industry }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <select class="form-control" name="district_id" onchange="this.form.submit()">
                                        <option value="">Địa điểm</option>
                                        @foreach($districts as $id => $district)
                                            <option value="{{ $id }}"
                                                    @if($filter['district_id'] == $id) selected @endif>
                                                {{ $district }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 text-left">
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary btn-sm">Tìm kiếm</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-xl-4">
                    <div class="float-right mb-3">
                        @if(($activeTab ?? '') === 'pending' && (auth('web')->user()->is_super_admin || auth('web')->user()->is_approve))
                            <button type="button" class="btn btn-success btn-sm" id="btnBulkApproveProjects">
                                <i class="fas fa-check-double mr-1"></i> Duyệt hàng loạt
                            </button>
                        @endif
                        @can('project/edit')
                            <x-forms.button-save/>
                        @endcan
                        @can('project/add')
                            <x-forms.button-url title="Thêm mới" class="btn-info" icon="fa fa-plus"
                                                url="{{ route('backend_project_create') }}"/>
                        @endcan
                        @can('project/delete')
                            <x-forms.button-bulk-delete url="{{ route('backend_project_bulk_delete')}}"/>
                        @endcan
                        @can('project/export')
                        <x-forms.button-url title="Xuất báo cáo" class="btn-success" icon="fa fa-file-export"
                                                url="{{ route('backend_project_export') }}"/>
                        @endcan
                    </div>
                </div>
            </div>
            
            <ul class="nav nav-tabs mb-3" id="custom-tabs-two-tab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ ($activeTab ?? 'approved') == 'approved' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => 'approved', 'page' => 1]) }}">
                        Đã duyệt
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ ($activeTab ?? '') == 'pending' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => 'pending', 'page' => 1]) }}">
                        Chờ duyệt
                        @if(($pendingCount ?? 0) > 0)
                            <span class="badge badge-danger ml-1">{{ $pendingCount }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ ($activeTab ?? '') == 'rejected' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => 'rejected', 'page' => 1]) }}">
                        Cần chỉnh sửa
                        @if(($rejectedCount ?? 0) > 0)
                            <span class="badge badge-warning ml-1">{{ $rejectedCount }}</span>
                        @endif
                    </a>
                </li>
            </ul>

            <form method="post" action="{{ route('backend_project_save_data_index') }}" id="formDataGrid">
                {{ csrf_field() }}
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body table-responsive p-0">
                                {!! $dataGrid !!}
                            </div>
                        </div>
                        {{ $projects->withQueryString()->links() }}
                    </div>
                </div>
            </form>
        </div>
    </section>

    <div class="modal fade" id="deleteProjectConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Xác nhận xóa dự án
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        Bạn có chắc chắn muốn xóa dự án: <strong id="deleteProjectNameText" class="text-danger"></strong>?
                    </p>
                    <p class="small text-muted mb-0">
                        Thao tác này không thể hoàn tác. Vui lòng kiểm tra kỹ trước khi xác nhận.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                    <a href="#" id="confirmDeleteProjectBtn" class="btn btn-danger btn-sm font-weight-bold">
                        <i class="fas fa-trash mr-1"></i> Xác nhận xóa
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('a[href*="/backend/project/delete/"]').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    const projectName = link.getAttribute('data-delete-name') || 'dự án này';
                    document.getElementById('deleteProjectNameText').textContent = projectName;
                    document.getElementById('confirmDeleteProjectBtn').setAttribute('href', link.getAttribute('href'));
                    $('#deleteProjectConfirmModal').modal('show');
                });
            });
        });
    </script>
    @if(($activeTab ?? '') === 'pending' && (auth('web')->user()->is_super_admin || auth('web')->user()->is_approve))
        <form id="bulkApproveProjectsForm" method="POST" action="{{ route('backend_project_bulk_approve') }}" class="d-none">
            @csrf
        </form>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const btn = document.getElementById('btnBulkApproveProjects');
                const form = document.getElementById('bulkApproveProjectsForm');
                if (!btn || !form) return;
                btn.addEventListener('click', function () {
                    const checked = Array.from(document.querySelectorAll('#formDataGrid input[type="checkbox"][name="ids[]"]:checked, #formDataGrid input[type="checkbox"].check_item:checked'))
                        .map(el => el.value)
                        .filter(Boolean);
                    if (checked.length === 0) {
                        alert('Vui lòng tích chọn ít nhất 1 dự án chờ duyệt.');
                        return;
                    }
                    if (!confirm(`Xác nhận phê duyệt hàng loạt ${checked.length} dự án đã chọn?`)) return;
                    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
                    checked.forEach(id => {
                        const inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = 'ids[]';
                        inp.value = id;
                        form.appendChild(inp);
                    });
                    form.submit();
                });
            });
        </script>
    @endif
@endsection
