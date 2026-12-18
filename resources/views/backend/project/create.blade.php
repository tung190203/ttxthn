@extends('backend.index')
@use('\Illuminate\Support\HtmlString')

@section('title')
    {{ $project->exists ? 'Sửa dự án' : 'Thêm mới dự án' }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('backend_project') }}">Dự án</a></li>
    <li class="breadcrumb-item active"> {{ $project->exists ? 'Sửa dự án' : 'Thêm mới dự án' }}</li>
@endsection

@section('content')
    <script src="{{ asset('js/ckfinder/ckfinder.js') }}"></script>
    <script src="{{ asset('js/ckeditor/ckeditor.js') }}"></script>
    <script src="{{ asset('backend_assets/js/globals.js') }}"></script>
    <script>
        CKFinder.config({
            connectorPath: '/ckfinder/connector'
        });
    </script>

    @php
        $locales = config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']);
        $firstLocale = array_key_first($locales);
    @endphp

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 12px;">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px; min-width: 0; flex: 1 1 auto;">
                            @if ($project->exists)
                                @php
                                    $displayProjectName = $project->getTranslation('name', 'vi', false)
                                        ?: $project->getTranslation('name', 'en', false)
                                        ?: $project->name;
                                @endphp
                                <h5 class="mb-0 font-weight-bold text-dark" style="line-height: 1.35; word-break: break-word;">
                                    <i class="fas fa-building text-primary mr-1"></i>
                                    {{ $displayProjectName }}
                                </h5>
                                @if ($project->is_draft && $project->status !== 'pending_delete')
                                    <span class="badge badge-warning">Bản chỉnh sửa</span>
                                @endif
                            @endif
                        </div>
                        <div class="ml-auto">
                        @can('project/' . ($project->exists ? 'edit' : 'add'))
                            <span id="projectInfoSaveBtnWrap">
                                <x-forms.button-save />
                            </span>
                        @endcan
                        @if ($project->exists)
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#projectVersionHistoryModal">
                                <i class="fas fa-history" aria-hidden="true"></i> Lịch sử phiên bản
                                <span id="projectVersionCountBadge" class="badge badge-secondary ml-1 {{ ($versionsCount ?? 0) > 0 ? '' : 'd-none' }}">{{ $versionsCount ?? 0 }}</span>
                            </button>
                            @can('project/add')
                                <x-forms.button-url title="Thêm mới" class="btn-info" icon="fa fa-plus"
                                    url="{{ route('backend_project_create') }}" />
                            @endcan
                            @can('project/delete')
                                <x-forms.button-url title="Xóa" class="btn-danger" icon="fa fa-trash"
                                    url="{{ route('backend_project_delete', $project->id) }}" />
                            @endcan
                            @if(
                                (auth('web')->user()->is_super_admin || auth('web')->user()->is_approve) &&
                                $project->status === 'pending'
                            )
                                @include('backend.project.partials._project_diff_viewer')

                                <button type="button" class="btn btn-sm fw-bold btn-outline-danger" data-toggle="modal" data-target="#rejectReasonModal-{{ $project->id }}">
                                    <i class="fa fa-edit" aria-hidden="true"></i> Yêu cầu chỉnh sửa
                                </button>

                                <button type="button" class="btn btn-sm fw-bold btn-success" data-toggle="modal" data-target="#approveModal-{{ $project->id }}">
                                    <i class="fa fa-check" aria-hidden="true"></i> Duyệt
                                </button>

                                <div class="modal fade" id="approveModal-{{ $project->id }}" tabindex="-1" aria-labelledby="approveModalLabel-{{ $project->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header bg-success text-white">
                                                <h5 class="modal-title" id="approveModalLabel-{{ $project->id }}">
                                                    Xác nhận duyệt dự án
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                Bạn có chắc chắn muốn duyệt dự án: <strong>{{ $project->name }}</strong>?
                                                <p class="text-muted mt-2">
                                                    @if(auth('web')->user()->is_super_admin)
                                                        Sau khi duyệt, dự án (bao gồm thông tin chi tiết và tiến độ triển khai) sẽ được cập nhật trạng thái và hiển thị cho người dùng.
                                                    @elseif(auth('web')->user()->is_approve)
                                                        Sau khi duyệt thành công, dự án (bao gồm thông tin chi tiết và tiến độ triển khai) sẽ chờ duyệt lần cuối bởi admin.
                                                    @endif
                                                </p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-danger fw-bold" data-dismiss="modal" data-toggle="modal" data-target="#rejectReasonModal-{{ $project->id }}">
                                                    Yêu cầu chỉnh sửa
                                                </button>
                                                <form action="{{ route('backend_project_approve', $project->id) }}" method="post" class="d-inline" id="projectApproveForm">
                                                    @csrf
                                                    <input type="hidden" name="progress_payload" id="projectApproveProgressPayload" value="">
                                                    <input type="hidden" name="active_tab" id="projectApproveActiveTab" value="">
                                                    <button type="submit" class="btn btn-success fw-bold">Duyệt dự án</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="modal fade" id="rejectReasonModal-{{ $project->id }}" tabindex="-1" aria-labelledby="rejectReasonModalLabel-{{ $project->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="{{ route('backend_project_reject', $project->id) }}" method="post" id="projectRejectForm">
                                                @csrf
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title" id="rejectReasonModalLabel-{{ $project->id }}">
                                                        <i class="fas fa-edit mr-1"></i> Yêu cầu chỉnh sửa dự án
                                                    </h5>
                                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body text-left">
                                                    <p class="mb-2">
                                                        Dự án: <strong>{{ $project->name }}</strong>
                                                    </p>
                                                    @if(optional($project->submitter)->name || optional($project->submitter)->email)
                                                        <p class="small text-muted mb-3">
                                                            <i class="fas fa-user-edit mr-1"></i>
                                                            Sẽ đẩy về người soạn thảo: <strong>{{ optional($project->submitter)->name ?: optional($project->submitter)->email }}</strong>
                                                        </p>
                                                    @endif
                                                    <div class="form-group mb-0">
                                                        <label for="revision_note_{{ $project->id }}" class="font-weight-bold">
                                                            Nội dung yêu cầu chỉnh sửa <span class="text-danger">*</span>
                                                        </label>
                                                        <textarea
                                                            name="revision_note"
                                                            id="revision_note_{{ $project->id }}"
                                                            rows="5"
                                                            class="form-control @error('revision_note') is-invalid @enderror"
                                                            placeholder="Ghi rõ các mục/thông tin cần người soạn thảo điều chỉnh lại..."
                                                            required
                                                            minlength="3"
                                                            maxlength="5000"
                                                        >{{ old('revision_note') }}</textarea>
                                                        @error('revision_note')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                        <small class="form-text text-muted">
                                                            Bản nháp sẽ không bị xoá mà chuyển sang trạng thái <strong>Cần chỉnh sửa</strong> kèm nội dung này để người soạn thảo sửa lại và gửi duyệt.
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Huỷ</button>
                                                    <button type="submit" class="btn btn-danger btn-sm fw-bold">
                                                        <i class="fas fa-paper-plane mr-1"></i> Gửi yêu cầu chỉnh sửa
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @if($errors->has('revision_note'))
                                    <script>
                                        document.addEventListener('DOMContentLoaded', function () {
                                            $('#rejectReasonModal-{{ $project->id }}').modal('show');
                                        });
                                    </script>
                                @endif
                            @endif
                        @endif
                        </div>
                    </div>

                    @if($project->exists && $project->status === 'rejected' && !empty($project->revision_note))
                        @php
                            $rejectorName = optional($project->rejector)->name ?: (optional($project->rejector)->email ?: 'Người duyệt');
                            $rejectedAtText = $project->rejected_at?->format('H:i d/m/Y');
                            $revHistory = is_array($project->revision_history) ? $project->revision_history : [];
                        @endphp
                        <div class="alert alert-danger border-left mb-3" style="border-left: 4px solid #dc3545 !important;">
                            <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: 8px;">
                                <div class="font-weight-bold">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                    Yêu cầu chỉnh sửa từ {{ $rejectorName }}
                                    @if($rejectedAtText)
                                        <span class="font-weight-normal small ml-1">({{ $rejectedAtText }})</span>
                                    @endif
                                </div>
                                <span class="badge badge-light text-danger">Cần chỉnh sửa & gửi duyệt lại</span>
                            </div>
                            <div class="mt-2 p-2 rounded bg-white text-dark border" style="white-space: pre-wrap;">{{ $project->revision_note }}</div>
                            <div class="small mt-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Vui lòng điều chỉnh thông tin theo nội dung yêu cầu ở trên rồi nhấn <strong>Lưu</strong> để gửi duyệt lại.
                            </div>
                            @if(count($revHistory) > 1)
                                <div class="mt-2">
                                    <a class="small text-white text-underline" data-toggle="collapse" href="#revisionHistoryCollapse" role="button" aria-expanded="false">
                                        <i class="fas fa-history mr-1"></i>Xem các lần yêu cầu chỉnh sửa trước đó ({{ count($revHistory) - 1 }})
                                    </a>
                                    <div class="collapse mt-2" id="revisionHistoryCollapse">
                                        <div class="bg-white text-dark rounded border p-2 small">
                                            @foreach(array_slice($revHistory, 1) as $item)
                                                <div class="pb-2 mb-2 border-bottom">
                                                    <div class="text-muted">
                                                        <strong>{{ $item['by_name'] ?? 'Người duyệt' }}</strong>
                                                        @if(!empty($item['at'])) · {{ $item['at'] }} @endif
                                                    </div>
                                                    <div style="white-space: pre-wrap;">{{ $item['note'] ?? '' }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($project->exists && ($project->is_draft || $project->status === 'pending' || (!empty($peerDrafts) && $peerDrafts->count() > 1)))
                        @php
                            $currentSubmitterName = optional($project->submitter)->name ?: optional($project->submitter)->email;
                            $currentSubmittedAt = ($project->submitted_at ?? $project->updated_at)?->format('H:i d/m/Y');
                        @endphp
                        <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap mb-3 py-2 px-3" style="gap: 10px;">
                            <div class="small">
                                @if($project->is_draft || $project->status === 'pending')
                                    <span class="mr-3">
                                        <i class="fas fa-user-edit text-primary mr-1"></i>
                                        <strong>Đề xuất bởi:</strong>
                                        {{ $currentSubmitterName ?: 'Không xác định' }}
                                        @if($currentSubmittedAt)
                                            <span class="text-muted">lúc {{ $currentSubmittedAt }}</span>
                                        @endif
                                    </span>
                                    <span>
                                        @if($project->status === 'rejected')
                                            <i class="fas fa-exclamation-circle text-danger mr-1"></i>
                                            <strong class="text-danger">Đang yêu cầu chỉnh sửa</strong>
                                        @elseif($project->approval_level < ($project->max_approval ?: 2))
                                            <i class="fas fa-tasks text-warning mr-1"></i>
                                            Chờ duyệt cấp {{ $project->approval_level + 1 }}/{{ $project->max_approval ?: 2 }}
                                        @else
                                            <i class="fas fa-check-circle text-success mr-1"></i>
                                            Đã duyệt
                                        @endif
                                    </span>
                                @endif
                            </div>
                            @if(!empty($peerDrafts) && $peerDrafts->count() > 1)
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <span class="small font-weight-bold text-warning">
                                        <i class="fas fa-users mr-1"></i>{{ $peerDrafts->count() }} người cùng chỉnh sửa:
                                    </span>
                                    @foreach($peerDrafts as $pd)
                                        @php
                                            $pdName = optional($pd->submitter)->name ?: (optional($pd->submitter)->email ?: 'User #' . $pd->id);
                                            $pdTime = ($pd->submitted_at ?? $pd->updated_at)?->format('H:i d/m/Y');
                                        @endphp
                                        <a href="{{ route('backend_project_edit', $pd->id) }}"
                                           class="btn btn-xs {{ $pd->id === $project->id ? 'btn-primary' : 'btn-outline-primary' }}">
                                            {{ $pdName }}@if($pdTime) ({{ $pdTime }})@endif
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @if($project->exists && \Illuminate\Support\Facades\Gate::allows('project/edit', $project))
                <ul class="nav nav-tabs mb-0" id="projectMainTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold" data-toggle="tab" href="#project-tab-info" role="tab">
                            <i class="fas fa-info-circle mr-1"></i> Thông tin dự án
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold" data-toggle="tab" href="#project-tab-progress" role="tab">
                            <i class="fas fa-tasks mr-1"></i> Tiến độ dự án
                        </a>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="project-tab-info" role="tabpanel">
            @endif
            <div class="card card-primary">
                <form action="{{ route('backend_project_save', $project) }}" method="post" enctype="multipart/form-data"
                    class="form-horizontal" id="formDataGrid">
                    @csrf
                    <input type="hidden" name="progress_payload" id="projectProgressPayloadInput" value="{{ old('progress_payload') }}">
                    <input type="hidden" name="active_tab" id="projectActiveTabInput" value="{{ old('active_tab') }}">
                    <div class="card-body">

                        {{-- --- CÁC TRƯỜNG ĐƠN NGỮ --- --}}
                        <h4 class="mb-3">Thông tin Chung (Đơn ngữ)</h4>
                        
                        <x-forms.upload name="banner_image" value="{{ old('banner_image') ?: $project->banner_image }}"
                            label="Ảnh Chính (Banner)" type="image" :messages="$errors->get('banner_image')" />
                        <x-forms.upload name="detail_image" value="{{ old('detail_image') ?: $project->detail_image }}"
                            label="Ảnh Phụ (nhỏ)" type="image" :messages="$errors->get('detail_image')" />
                            
                        <div class="row">
                            <div class="col-md-12">
                                <x-forms.input name="lat" value="{{ old('lat') ?: $project->lat }}" label="Vĩ độ (Lat)"
                                    :messages="$errors->get('lat')" />
                            </div>
                            <div class="col-md-12">
                                <x-forms.input name="lng" value="{{ old('lng') ?: $project->lng }}" label="Kinh độ (Lng)"
                                    :messages="$errors->get('lng')" />
                            </div>
                        </div>

                        {{-- Map Picker & Preview (Module A2) --}}
                        <div class="form-group row">
                            <label class="col-lg-3 col-form-label font-weight-bold">
                                Chọn &amp; xem trước vị trí trên bản đồ
                            </label>
                            <div class="col-lg-9">
                                <div id="projectMapPicker" style="height: 300px; border-radius: 6px; border: 1px solid #ced4da; z-index: 1;"></div>
                                <small class="form-text text-muted mt-1">
                                    <i class="fas fa-map-marker-alt text-danger mr-1"></i>
                                    Nhấp lên bản đồ hoặc kéo ghim để tự động điền tọa độ <strong>Lat / Lng</strong> (cũng dùng làm bản đồ xem trước khi phê duyệt).
                                </small>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-lg-3 col-form-label font-weight-bold" for="marker_icon">
                                Icon đánh dấu bản đồ
                            </label>
                            <div class="col-lg-9">
                                <select name="marker_icon" id="marker_icon" class="form-control">
                                    @foreach(($marker_icons ?? \App\Models\Project::MARKER_ICONS) as $iconKey => $iconLabel)
                                        <option value="{{ $iconKey }}" {{ old('marker_icon', $project->marker_icon) === $iconKey ? 'selected' : '' }}>
                                            {{ $iconLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if(!empty($option_map_layers))
                            <x-forms.select-multiple name="map_layers" label="Lớp bản đồ (Map Layers)"
                                :options="$option_map_layers"
                                :selected="old('map_layers', $selected_map_layers ?? [])"
                                :messages="$errors->get('map_layers')"
                                help="Gán dự án vào một hoặc nhiều lớp bản đồ chuyên đề trong danh mục Map Layer" />
                        @endif

                        <x-forms.textarea name="boundary" value="{{ old('boundary') ?: $project->boundary }}" label="Tọa độ boundary dự án (khoanh vùng, tuỳ chọn) JSON: [[lat,lng], [lat,lng],...]"
                            :messages="$errors->get('boundary')" />
                        
                        <x-forms.input name="area" value="{{ old('area') ?: $project->area }}" label="Giá trị"
                            :messages="$errors->get('area')" />
                        <x-forms.select name="unit" label="Đơn vị tính" :required="true" :options="new HtmlString($option_units)"
                            :messages="$errors->get('unit')" />
                        <x-forms.select name="type_number" label="Loại dự án" :required="true" :options="new HtmlString($option_types)"
                            :messages="$errors->get('type_number')" />
                        <x-forms.select name="industry_number" label="Ngành/Lĩnh vực" :required="true" :options="new HtmlString($option_industries)"
                            :messages="$errors->get('industry_number')" />
                        <div id="railway-lines-field">
                            <x-forms.select-multiple name="railway_lines" label="Các tuyến ĐSĐT liên kết"
                                :options="$option_railway_lines"
                                :selected="old('railway_lines', $selected_railway_lines)"
                                :messages="$errors->get('railway_lines')"
                                :selectAll="true"
                                selectLabel="tuyến"
                                help="Danh sách này được đồng bộ từ public/js/railways.js. Có thể chọn nhiều tuyến hoặc chọn tất cả." />
                        </div>
                        <div id="occupancy-rate-field">
                            <x-forms.switch name="has_occupancy_rate" label="Bật thông số tỷ lệ lấp đầy" value="{{ old('has_occupancy_rate', $project->has_occupancy_rate) ? 1 : 0 }}"
                                :messages="$errors->get('has_occupancy_rate')" />
                            <div id="occupancy-rate-input-field" style="display: {{ ($project->has_occupancy_rate ?? 0) ? 'block' : 'none' }}">
                                <x-forms.input type="number" name="occupancy_rate" value="{{ old('occupancy_rate') ?: $project->occupancy_rate }}" label="Tỷ lệ lấp đầy (%)"
                                    :messages="$errors->get('occupancy_rate')" step="0.01" min="0" max="100" />
                            </div>
                        </div>
                        <x-forms.input name="price" value="{{ old('price') ?: $project->price }}" label="Vốn đầu tư"
                            :messages="$errors->get('price')" />
                        <x-forms.upload name="location_image"
                            value="{{ old('location_image') ?: $project->location_image }}"
                            label="Ảnh sơ đồ liên kết dự án" type="image" :messages="$errors->get('location_image')" />
                        <x-forms.select-multiple name="districts" label="Khu vực" :options="$option_districts" :selected="old('districts', $project->districts->pluck('id')->toArray())"
                            :messages="$errors->get('districts')" help="Chọn các khu vực liên quan" />
                        <x-forms.select name="is_invest" label="Trạng thái đầu tư" :options="new \Illuminate\Support\HtmlString($option_invest_statuses)"
                            :selected="old('is_invest', $project->is_invest ?? 0)" :messages="$errors->get('is_invest')" />
                        <x-forms.switch name="is_pinned" label="Có ghim dự án không" value="{{ $project->is_pinned ?? 0 }}"
                            :messages="$errors->get('is_pinned')" />
                        <x-forms.input name="pin_order" value="{{ old('pin_order') ?: $project->pin_order }}"
                            label="Thứ tự ghim dự án" :messages="$errors->get('pin_order')" />
                        <x-forms.switch name="is_hidden" label="Ẩn dự án" value="{{ old('is_hidden', $project->is_hidden ?? 0) ? 1 : 0 }}"
                            :messages="$errors->get('is_hidden')" help="Nếu bật, dự án sẽ không hiển thị trên bản đồ và danh sách ngoài trang chủ" />
                        <div id="mapRemovedReasonWrap" class="form-group row" style="display: {{ old('is_hidden', $project->is_hidden ?? 0) ? 'flex' : 'none' }};">
                            <label class="col-lg-3 col-form-label font-weight-bold" for="map_removed_reason">
                                Lý do ẩn / gỡ khỏi bản đồ <span class="text-danger">*</span>
                            </label>
                            <div class="col-lg-9">
                                <textarea name="map_removed_reason" id="map_removed_reason" rows="3"
                                    class="form-control @error('map_removed_reason') is-invalid @enderror"
                                    placeholder="Nhập lý do ẩn / gỡ dự án khỏi bản đồ công khai...">{{ old('map_removed_reason', $project->map_removed_reason) }}</textarea>
                                @error('map_removed_reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        @if($project->exists && !empty($project->map_removal_history) && is_array($project->map_removal_history))
                            <div class="form-group row">
                                <div class="col-lg-3"></div>
                                <div class="col-lg-9">
                                    <a class="small" data-toggle="collapse" href="#mapRemovalHistoryBox" role="button">
                                        <i class="fas fa-history mr-1"></i> Lịch sử ẩn / hiện trên bản đồ ({{ count($project->map_removal_history) }})
                                    </a>
                                    <div class="collapse mt-2" id="mapRemovalHistoryBox">
                                        <div class="border rounded bg-light p-2 small">
                                            @foreach($project->map_removal_history as $h)
                                                <div class="pb-1 mb-1 border-bottom">
                                                    <span class="badge {{ ($h['action'] ?? '') === 'removed' ? 'badge-danger' : 'badge-success' }}">
                                                        {{ ($h['action'] ?? '') === 'removed' ? 'Ẩn / gỡ khỏi bản đồ' : 'Hiển thị lại' }}
                                                    </span>
                                                    <strong>{{ $h['by_name'] ?? 'Admin' }}</strong>
                                                    <span class="text-muted">({{ $h['at'] ?? '' }})</span>:
                                                    {{ $h['reason'] ?? '' }}
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <x-forms.input name="link_vrtour" value="{{ old('link_vrtour') ?: $project->link_vrtour }}"
                            label="Link vrtour dự án" :messages="$errors->get('link_vrtour')" />
                            <div class="row mb-4">
                                <div class="col-lg-3"></div>
                                <div class="col-lg-9">
                                    @if(old('link_vrtour') ?: $project->link_vrtour)
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary mt-2"
                                            data-toggle="modal"
                                            data-target="#qrVRTourModal">
                                            <i class="fa fa-qrcode"></i> Generate QR
                                        </button>
                                    @endif
                                </div>
                            </div>
                        <x-forms.switch name="hide_vrtour" label="Ẩn VR Tour" value="{{ $project->hide_vrtour ?? 0 }}"
                            :messages="$errors->get('hide_vrtour')" help="Nếu bật, VR Tour sẽ không hiển thị trên website ngay cả khi có lưu link" />
                        <x-forms.input name="link_sand_table"
                            value="{{ old('link_sand_table') ?: $project->link_sand_table }}" label="Link sa bàn ảo dự án"
                            :messages="$errors->get('link_sand_table')" />
                        <x-forms.switch name="hide_saban" label="Ẩn sa bàn ảo" value="{{ $project->hide_saban ?? 0 }}"
                            :messages="$errors->get('hide_saban')" help="Nếu bật, sa bàn ảo sẽ không hiển thị trên website ngay cả khi có lưu link" />
                        <x-forms.select name="layout_id" label="Lựa chọn layout dự án" :required="true" :options="new HtmlString($option_layouts)"
                            :selected="old('layout_id', $project->layout_id)" :messages="$errors->get('layout_id')" />
                            
                        <hr class="my-4">

                        {{-- --- TABS ĐA NGÔN NGỮ --- --}}
                        <h4 class="mb-3">Nội dung Dự án (Đa ngôn ngữ)</h4>

                        <div class="form-group">
                            <div class="row">
                                @foreach($locales as $locale => $label)
                                    <div id="lang-{{ $locale }}" class="col-lg-6 mb-3">
                                        <div class="border rounded p-3 h-100 bg-white">
                                            <div class="d-flex align-items-center pb-2 mb-3 border-bottom">
                                                <span class="badge {{ $locale === $firstLocale ? 'badge-primary' : 'badge-info' }} px-2 py-1 mr-2" style="font-size: 13px;">
                                                    <i class="fas fa-language mr-1"></i> {{ $label }}
                                                </span>
                                            </div>
                                        
                                        {{-- 1. Name & Slug --}}
                                        <x-forms.input name="name[{{ $locale }}]" 
                                            value="{!! old('name.'.$locale) ?: $project->getTranslation('name', $locale, false) !!}" 
                                            label="Tên dự án ({{ $label }})" :required="$locale === $firstLocale"
                                            oninput="changeNameToSlug('name[{{ $locale }}]', 'slug[{{ $locale }}]', false)" 
                                            :messages="$errors->get('name.'.$locale)" />
                                            
                                        <x-forms.input
                                            type="hidden"
                                            name="slug[{{ $locale }}]" 
                                            value="{{ old('slug.'.$locale) ?: $project->getTranslation('slug', $locale, false) }}" 
                                            label="Slug ({{ $label }})"
                                            :messages="$errors->get('slug.'.$locale)" />

                                        {{-- 2. Mô tả ngắn & Nội dung chi tiết --}}
                                        <x-forms.textarea name="short_desc[{{ $locale }}]" :required="$locale === $firstLocale"
                                            value="{{ old('short_desc.'.$locale) ?: $project->getTranslation('short_desc', $locale, false) }}" 
                                            label="Mô tả ngắn ({{ $label }})" :messages="$errors->get('short_desc.'.$locale)" />
                                            
                                        <x-forms.textarea name="description[{{ $locale }}]" :required="$locale === $firstLocale"
                                            value="{{ old('description.'.$locale) ?: $project->getTranslation('description', $locale, false) }}" 
                                            label="Nội dung chi tiết ({{ $label }})"
                                            editor="true" :messages="$errors->get('description.'.$locale)" />

                                        <hr class="my-4">
                                        
                                        {{-- 3. Lợi thế nổi bật (Advantage) --}}
                                        <h6 class="text-info">Lợi thế nổi bật ({{ $label }})</h6>
                                        @php
                                            $rawAdvTitles = old('advantage_titles.'.$locale) ?: $project->getTranslation('advantage_titles', $locale, false);
                                            $rawAdvDescs = old('advantage_descs.'.$locale) ?: $project->getTranslation('advantage_descriptions', $locale, false);

                                            $advTitles = is_string($rawAdvTitles) ? json_decode($rawAdvTitles, true) : (is_array($rawAdvTitles) ? $rawAdvTitles : []);
                                            $advDescs = is_string($rawAdvDescs) ? json_decode($rawAdvDescs, true) : (is_array($rawAdvDescs) ? $rawAdvDescs : []);
                                        @endphp
                                        <x-forms.upload-multi-combo name="advantage" :locale="$locale" 
                                            :value="[
                                                'images' => explode(';', $project->advantage_images ?? ''), 
                                                'titles' => $advTitles, 
                                                'descs' => $advDescs, 
                                            ]" label="Ảnh và mô tả lợi thế nổi bật"
                                            :editor="true" :messages="$errors->get('advantage_titles.'.$locale)" />

                                        <hr class="my-4">

                                        {{-- 4. Thiết kế mặt bằng (Design) --}}
                                        <h6 class="text-info">Thiết kế mặt bằng ({{ $label }})</h6>
                                        <x-forms.textarea name="design_short_desc[{{ $locale }}]" :required="false"
                                            value="{{ old('design_short_desc.'.$locale) ?: $project->getTranslation('design_short_desc', $locale, false) }}"
                                            label="Mô tả ngắn thiết kế mặt bằng ({{ $label }})" :messages="$errors->get('design_short_desc.'.$locale)" />
                                        @php
                                            $rawDesignDescs = old('design_descs.'.$locale) ?: $project->getTranslation('design_description', $locale, false);
                                            $designDescs = is_string($rawDesignDescs) ? json_decode($rawDesignDescs, true) : (is_array($rawDesignDescs) ? $rawDesignDescs : []);
                                        @endphp
                                        <x-forms.upload-multi-combo name="design" :locale="$locale"
                                            :value="[
                                                'images' => explode(';', $project->design_images ?? ''), 
                                                'descs' => $designDescs, 
                                            ]" label="Ảnh và mô tả thiết kế mặt bằng"
                                            :messages="$errors->get('design_descs.'.$locale)" />

                                        <hr class="my-4">

                                        {{-- 5. Văn bản pháp quy (Legal) --}}
                                        <h6 class="text-info">Văn bản pháp quy ({{ $label }})</h6>
                                        <x-forms.input name="legal_short_desc[{{ $locale }}]"
                                            value="{{ old('legal_short_desc.'.$locale) ?: $project->getTranslation('legal_short_desc', $locale, false) }}"
                                            label="Mô tả văn bản pháp quy ({{ $label }})" :messages="$errors->get('legal_short_desc.'.$locale)" />
                                        @php
                                            $rawFilesDescs = old('files_descs.'.$locale) ?: $project->getTranslation('legal_description', $locale, false);
                                            $filesDescs = is_string($rawFilesDescs) ? json_decode($rawFilesDescs, true) : (is_array($rawFilesDescs) ? $rawFilesDescs : []);
                                            $filesAccessLevels = old('files_access_levels') ?: $project->getLegalAccessLevels();
                                        @endphp
                                        <x-forms.upload-multi-combo name="files" :locale="$locale"
                                            :value="[
                                                'images' => explode(';', $project->legal_file ?? ''), 
                                                'descs' => $filesDescs, 
                                                'access_levels' => $filesAccessLevels,
                                            ]" label="Tệp đính kèm văn bản pháp quy"
                                            :hasAccessLevel="true"
                                            :messages="$errors->get('files_descs.'.$locale)" />

                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                    </div>
                </form>
            </div>
            @if($project->exists && \Illuminate\Support\Facades\Gate::allows('project/edit', $project))
                    </div>
                    <div class="tab-pane fade" id="project-tab-progress" role="tabpanel">
                        <div class="card card-primary">
                            <div class="card-body">
                                @include('backend.project.partials._progress_tab', ['project' => $project])
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    </section>

    @include('backend.project.partials._version_history_modal')

    <script>
        function convertToSlug(text) {
            text = text.toLowerCase().trim();
            text = text.replace(/á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ/gi, 'a');
            text = text.replace(/é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ/gi, 'e');
            text = text.replace(/i|í|ì|ỉ|ĩ|ị/gi, 'i');
            text = text.replace(/ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ/gi, 'o');
            text = text.replace(/ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự/gi, 'u');
            text = text.replace(/ý|ỳ|ỷ|ỹ|ỵ/gi, 'y');
            text = text.replace(/đ/gi, 'd');
            text = text.replace(/[^a-z0-9\s-]/g, '');
            text = text.replace(/\s+/g, '-');
            text = text.replace(/-+/g, '-');
            text = text.replace(/^-+|-+$/g, '');
            return text;
        }

        function changeNameToSlug(nameFieldName, slugFieldName, allowDraftSuffix) {
            var nameInput = document.querySelector('input[name="' + nameFieldName + '"]');
            var slugInput = document.querySelector('input[name="' + slugFieldName + '"]');

            if (nameInput && slugInput) {
                var slug = convertToSlug(nameInput.value);
                slugInput.value = slug;
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            @foreach($locales as $locale => $label)
                var descriptionTextarea = document.querySelector('textarea[name="description[{{ $locale }}]"][editor="true"]');
                if (descriptionTextarea) {
                    CKEDITOR.replace('description[{{ $locale }}]', {
                        filebrowserBrowseUrl: '/ckfinder/browser',
                        filebrowserUploadUrl: '/ckfinder/connector?command=QuickUpload&type=Files'
                    });
                }
            @endforeach
        });
    </script>

    <div class="modal fade" id="qrVRTourModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center">
                <div class="modal-header">
                    <h5 class="modal-title">QR Code – VR Tour {{ $project->name }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div id="qrCodeContainer" style="display: flex; justify-content: center;"></div>
                    <small class="text-muted d-block mt-2">
                        {{ old('link_vrtour') ?: $project->link_vrtour }}
                    </small>
                </div>
                <div class="modal-footer justify-content-center">
                    <button class="btn btn-success btn-sm px-4" onclick="downloadQR()">Tải QR</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const railwayIndustryNumber = @json((string) $railway_industry_number);
        const industrySelect = document.getElementById('industry_number');
        const railwayField = document.getElementById('railway-lines-field');
        const occupancyField = document.getElementById('occupancy-rate-field');
        const occupancyInputField = document.getElementById('occupancy-rate-input-field');

        function toggleRailwayLinesField() {
            if (!industrySelect || !railwayField) return;

            const isRailwayIndustry = industrySelect.value === railwayIndustryNumber;
            railwayField.style.display = isRailwayIndustry ? '' : 'none';

            if (!isRailwayIndustry) {
                railwayField.querySelectorAll('input[type="checkbox"]').forEach(input => {
                    input.checked = false;
                });
                if (typeof updateTags_railway_lines === 'function') {
                    updateTags_railway_lines();
                }
            }
        }

        function toggleOccupancyInput() {
            if (!occupancyInputField) return;
            const switchEl = $('#has_occupancy_rate');
            if (switchEl.length) {
                occupancyInputField.style.display = switchEl.prop('checked') ? 'block' : 'none';
            }
        }

        toggleRailwayLinesField();
        
        setTimeout(() => {
            toggleOccupancyInput();
            $('#has_occupancy_rate').on('switchChange.bootstrapSwitch', function(event, state) {
                toggleOccupancyInput();
            });
        }, 500);

        if (industrySelect) {
            industrySelect.addEventListener('change', function() {
                toggleRailwayLinesField();
            });
        }

        // Tự động căn chiều cao textarea khi mở tab Tiến độ dự án
        $('#projectMainTabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            const activeHref = $(e.target).attr('href');
            if (activeHref === '#project-tab-progress') {
                setTimeout(() => {
                    document.querySelectorAll('#cmsProgItemsContainer .js-item-content').forEach(el => {
                        el.style.height = 'auto';
                        el.style.height = Math.max(31, el.scrollHeight) + 'px';
                    });
                }, 50);
            }
        });

        function getActiveProjectTab() {
            const activeLink = document.querySelector('#projectMainTabs a.nav-link.active');
            return activeLink ? activeLink.getAttribute('href') : '#project-tab-info';
        }

        // Thống nhất nút "Cập nhật": lưu đồng thời cả thông tin chi tiết dự án lẫn tiến độ triển khai
        $('#formDataGrid').on('submit', function (e) {
            if (window.CKEDITOR && CKEDITOR.instances) {
                Object.keys(CKEDITOR.instances).forEach(function (name) {
                    CKEDITOR.instances[name].updateElement();
                });
            }

            const activeTab = getActiveProjectTab();
            const activeTabInput = document.getElementById('projectActiveTabInput');
            if (activeTabInput) activeTabInput.value = activeTab;

            const payloadInput = document.getElementById('projectProgressPayloadInput');
            if (window.cmsProjectProgress) {
                const check = window.cmsProjectProgress.validateAndBuildPayload();
                if (!check.valid) {
                    e.preventDefault();
                    $('a[href="#project-tab-progress"]').tab('show');
                    return false;
                }
                if (payloadInput) {
                    payloadInput.value = check.hasChanges ? JSON.stringify(check.payload) : '';
                }
                window.cmsProjectProgress.clearDirty();
            }
        });

        // Thống nhất nút "Duyệt": duyệt đồng thời cả thông tin chi tiết dự án lẫn tiến độ triển khai
        $('#projectApproveForm').on('submit', function (e) {
            const activeTab = getActiveProjectTab();
            const activeTabInput = document.getElementById('projectApproveActiveTab');
            if (activeTabInput) activeTabInput.value = activeTab;

            const payloadInput = document.getElementById('projectApproveProgressPayload');
            if (window.cmsProjectProgress) {
                const check = window.cmsProjectProgress.validateAndBuildPayload();
                if (!check.valid) {
                    e.preventDefault();
                    $('#approveModal-{{ $project->id }}').modal('hide');
                    $('a[href="#project-tab-progress"]').tab('show');
                    return false;
                }
                if (payloadInput) {
                    payloadInput.value = check.hasChanges ? JSON.stringify(check.payload) : '';
                }
                window.cmsProjectProgress.clearDirty();
            }
        });

        $('#projectRejectForm').on('submit', function () {
            if (window.cmsProjectProgress) {
                window.cmsProjectProgress.clearDirty();
            }
        });
    });

    let qr;
    $('#qrVRTourModal').on('shown.bs.modal', function () {
        const box = document.getElementById('qrCodeContainer');
        box.innerHTML = '';
        qr = new QRCode(box, {
            text: @json(old('link_vrtour') ?: $project->link_vrtour),
            width: 220,
            height: 220
        });
    });
    
    function downloadQR() {
        const img = document.querySelector('#qrCodeContainer img');
        if (!img) return;
        const a = document.createElement('a');
        a.href = img.src;
        a.download = 'qr-vr-tour.png';
        a.click();
    }
    </script>

    @if($project->exists)
        <form id="restoreToMapForm" method="POST" action="{{ route('backend_project_restore_to_map', $project->id) }}" class="d-none">
            @csrf
        </form>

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
                            Bạn có chắc chắn muốn xóa dự án: <strong id="deleteProjectNameText" class="text-danger">{{ $project->name }}</strong>?
                        </p>
                        <p class="small text-muted mb-0">
                            Thao tác này không thể hoàn tác. Vui lòng kiểm tra kỹ trước khi xác nhận.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Hủy</button>
                        <a href="{{ route('backend_project_delete', $project->id) }}" id="confirmDeleteProjectBtn" class="btn btn-danger btn-sm font-weight-bold">
                            <i class="fas fa-trash mr-1"></i> Xác nhận xóa
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="removeFromMapModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('backend_project_remove_from_map', $project->id) }}">
                        @csrf
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title"><i class="fas fa-ban mr-1"></i> Gỡ dự án khỏi bản đồ công khai</h5>
                            <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Dự án: <strong>{{ $project->name }}</strong></p>
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Lý do gỡ khỏi bản đồ <span class="text-danger">*</span></label>
                                <textarea name="map_removed_reason" rows="4" class="form-control" required minlength="3" maxlength="2000" placeholder="Nhập lý do gỡ dự án khỏi bản đồ công khai...">{{ old('map_removed_reason') }}</textarea>
                                <small class="form-text text-muted">Hệ thống sẽ lưu lại lịch sử gỡ (người thực hiện, thời gian, lý do).</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Huỷ</button>
                            <button type="submit" class="btn btn-danger btn-sm fw-bold">Xác nhận gỡ khỏi bản đồ</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Leaflet Map Picker & Preview (Module A2) --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pickerEl = document.getElementById('projectMapPicker');
            if (!pickerEl || typeof L === 'undefined') return;

            const latInput = document.querySelector('input[name="lat"]');
            const lngInput = document.querySelector('input[name="lng"]');
            const boundaryInput = document.querySelector('textarea[name="boundary"]');

            const initLat = parseFloat(latInput && latInput.value) || 21.0285;
            const initLng = parseFloat(lngInput && lngInput.value) || 105.8542;
            const hasInitCoord = !!(latInput && latInput.value && lngInput && lngInput.value);

            const hanoiBounds = L.latLngBounds([20.4, 104.9], [21.7, 106.4]);

            // Đồng bộ đúng các API tile & lớp bản đồ nền với bản đồ FE
            const satelliteLayer = L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxNativeZoom: 18,
                    maxZoom: 21,
                    bounds: hanoiBounds,
                    noWrap: true
                }
            );
            const standardLayer = L.tileLayer(
                'https://api.maptiler.com/maps/outdoor-v2/{z}/{x}/{y}.png?key={{ config('services.maptiler.key') }}', {
                    maxNativeZoom: 19,
                    maxZoom: 21,
                    bounds: hanoiBounds,
                    noWrap: true,
                    updateWhenIdle: true,
                    updateWhenZooming: false,
                    keepBuffer: 3
                }
            );
            const topoLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                maxNativeZoom: 17,
                maxZoom: 21,
                bounds: hanoiBounds,
                noWrap: true
            });

            const pickerMap = L.map('projectMapPicker', {
                center: [initLat, initLng],
                zoom: hasInitCoord ? 14 : 11,
                layers: [satelliteLayer],
                maxBounds: hanoiBounds,
                attributionControl: false
            });

            L.control.layers({
                "{{ __('app.satellite_map') }}": satelliteLayer,
                "{{ __('app.standard_map') }}": standardLayer,
                "{{ __('app.topo_map') }}": topoLayer
            }).addTo(pickerMap);

            let marker = null;
            function setMarker(lat, lng, updateInputs = true) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { draggable: true }).addTo(pickerMap);
                    marker.on('dragend', function (ev) {
                        const pos = ev.target.getLatLng();
                        if (latInput) latInput.value = pos.lat.toFixed(6);
                        if (lngInput) lngInput.value = pos.lng.toFixed(6);
                    });
                }
                if (updateInputs) {
                    if (latInput) latInput.value = Number(lat).toFixed(6);
                    if (lngInput) lngInput.value = Number(lng).toFixed(6);
                }
            }

            if (hasInitCoord) {
                setMarker(initLat, initLng, false);
            }

            if (boundaryInput && boundaryInput.value.trim()) {
                try {
                    const coords = JSON.parse(boundaryInput.value.trim());
                    if (Array.isArray(coords) && coords.length >= 3) {
                        const poly = L.polygon(coords, { color: '#2563eb', fillOpacity: 0.18 }).addTo(pickerMap);
                        pickerMap.fitBounds(poly.getBounds(), { padding: [20, 20] });
                    }
                } catch (e) {}
            }

            pickerMap.on('click', function (e) {
                setMarker(e.latlng.lat, e.latlng.lng, true);
            });

            [latInput, lngInput].forEach(inp => {
                if (!inp) return;
                inp.addEventListener('change', function () {
                    const la = parseFloat(latInput.value);
                    const ln = parseFloat(lngInput.value);
                    if (!isNaN(la) && !isNaN(ln) && la >= -90 && la <= 90 && ln >= -180 && ln <= 180) {
                        setMarker(la, ln, false);
                        pickerMap.setView([la, ln], Math.max(pickerMap.getZoom(), 14));
                    }
                });
            });

            // Tự hiện ô Lý do ẩn / gỡ khỏi bản đồ khi bật công tắc Ẩn dự án
            const isHiddenInput = document.querySelector('input[name="is_hidden"]');
            const reasonWrap = document.getElementById('mapRemovedReasonWrap');
            if (isHiddenInput && reasonWrap) {
                const syncHiddenReason = () => {
                    const checked = isHiddenInput.type === 'checkbox' ? isHiddenInput.checked : (isHiddenInput.value == '1');
                    reasonWrap.style.display = checked ? 'flex' : 'none';
                };
                isHiddenInput.addEventListener('change', syncHiddenReason);
                if (typeof $ !== 'undefined') {
                    $(isHiddenInput).on('switchChange.bootstrapSwitch change', syncHiddenReason);
                }
            }

            // Xác nhận bằng modal riêng khi bấm nút Xóa dự án (C4)
            document.querySelectorAll('a[href*="/backend/project/delete/"]').forEach(function (link) {
                if (link.id === 'confirmDeleteProjectBtn') return;
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    $('#deleteProjectConfirmModal').modal('show');
                });
            });
        });
    </script>
@endsection
