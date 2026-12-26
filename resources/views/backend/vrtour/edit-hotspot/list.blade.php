@extends('backend.index')

@section('title', 'Chỉnh sửa vị trí Hotspot')

@section('breadcrumb')
    <li class="breadcrumb-item active">Danh sách dự án</li>
@endsection

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <form method="GET" action="{{ route('backend_vrtour_edit_hotspot_index') }}" class="form-inline">
                        <input type="search" name="keyword" value="{{ $keyword }}"
                            class="form-control form-control-sm mr-2" placeholder="Tên hoặc mã dự án">
                        <button class="btn btn-primary btn-sm mr-2">Tìm kiếm</button>
                        <a href="{{ route('backend_vrtour_edit_hotspot_index') }}"
                            class="btn btn-secondary btn-sm">Xóa lọc</a>
                    </form>
                </div>

                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="60">STT</th>
                                <th>Tên dự án</th>
                                <th>Mã</th>
                                <th width="170"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($projects as $project)
                                <tr>
                                    <td>{{ $projects->firstItem() + $loop->index }}</td>
                                    <td>{{ $project->name }}</td>
                                    <td>{{ $project->vrtour_code }}</td>
                                    <td class="text-right">
                                        <a href="{{ url('backend/vrtour/edit-hotspot/' . $project->id) }}"
                                            class="btn btn-info btn-sm">Sửa vị trí Hotspot</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Không tìm thấy dự án.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card-footer">
                    {{ $projects->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </section>
@endsection