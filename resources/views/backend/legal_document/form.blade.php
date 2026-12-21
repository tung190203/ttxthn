@extends('backend.index')

@section('title')
    {{ $document->exists ? 'Cập nhật văn bản pháp lý: ' . $document->doc_number : 'Thêm mới văn bản pháp lý' }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('backend_legal_document_index') }}">Thư viện văn bản pháp lý</a></li>
    <li class="breadcrumb-item active">{{ $document->exists ? 'Cập nhật' : 'Thêm mới' }}</li>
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
        @if(session('ocr_warning') || !empty($document->ocr_warning))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <strong>Cảnh báo lỗi OCR:</strong> {{ session('ocr_warning') ?: $document->ocr_warning }}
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

        <form method="POST" action="{{ route('backend_legal_document_save', $document->exists ? $document->id : null) }}" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-lg-8">
                    <div class="card card-outline card-primary">
                        <div class="card-header">
                            <h3 class="card-title font-weight-bold">Thông tin văn bản pháp lý</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5 form-group">
                                    <label class="font-weight-bold">Số hiệu văn bản <span class="text-danger">*</span></label>
                                    <input type="text" name="doc_number" class="form-control" required
                                           value="{{ old('doc_number', $document->doc_number) }}" placeholder="VD: 15/2026/QĐ-UBND">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">Cấp ban hành <span class="text-danger">*</span></label>
                                    <select name="level" class="form-control" required>
                                        @foreach(\App\Models\LegalDocument::LEVELS as $k => $lbl)
                                            <option value="{{ $k }}" {{ old('level', $document->level) === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label class="font-weight-bold">Loại văn bản <span class="text-danger">*</span></label>
                                    <select name="doc_type" class="form-control" required>
                                        @foreach(\App\Models\LegalDocument::DOC_TYPES as $k => $lbl)
                                            <option value="{{ $k }}" {{ old('doc_type', $document->doc_type) === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Tên / Trích yếu văn bản <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" required
                                       value="{{ old('title', $document->title) }}" placeholder="Nhập tên đầy đủ của văn bản pháp lý...">
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Cơ quan ban hành</label>
                                <input type="text" name="issuing_agency" class="form-control"
                                       value="{{ old('issuing_agency', $document->issuing_agency) }}" placeholder="VD: UBND Thành phố Hà Nội / Bộ Kế hoạch và Đầu tư">
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">Ngày ban hành</label>
                                    <input type="date" name="issued_date" class="form-control"
                                           value="{{ old('issued_date', optional($document->issued_date)->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">Ngày có hiệu lực</label>
                                    <input type="date" name="effective_date" class="form-control"
                                           value="{{ old('effective_date', optional($document->effective_date)->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">Ngày hết hiệu lực</label>
                                    <input type="date" name="expired_date" class="form-control"
                                           value="{{ old('expired_date', optional($document->expired_date)->format('Y-m-d')) }}">
                                    <small class="text-muted">Hệ thống tự cảnh báo trước 30 ngày.</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Tóm tắt nội dung</label>
                                <textarea name="summary" rows="3" class="form-control" placeholder="Mô tả ngắn gọn nội dung chính của văn bản...">{{ old('summary', $document->summary) }}</textarea>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">
                                    Tệp văn bản đính kèm (PDF / DOCX / TXT — tối đa 25MB)
                                </label>
                                <input type="file" name="document_file" class="form-control-file" accept=".pdf,.docx,.doc,.txt">
                                @if($document->file_name)
                                    <div class="mt-2 small text-success">
                                        <i class="fas fa-paperclip"></i> Tệp hiện tại:
                                        <strong>{{ $document->file_name }}</strong> ({{ $document->formatted_file_size }})
                                        <a href="{{ route('backend_legal_document_download', $document->id) }}" class="ml-2">Tải xuống</a>
                                    </div>
                                @endif
                                <small class="text-muted d-block mt-1">Khi tải lên tệp PDF/DOCX, hệ thống tự động trích xuất văn bản toàn văn vào ô bên dưới để phục vụ tìm kiếm.</small>
                            </div>

                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Nội dung trích xuất toàn văn (phục vụ tìm kiếm toàn văn)</label>
                                <textarea name="extracted_text" rows="6" class="form-control" placeholder="Tự động điền khi tải file PDF/DOCX hoặc dán bổ sung nội dung toàn văn...">{{ old('extracted_text', $document->extracted_text) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card card-outline card-info">
                        <div class="card-header">
                            <h3 class="card-title font-weight-bold">Hiệu lực &amp; Phân quyền tải xuống</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="font-weight-bold">Trạng thái hiệu lực</label>
                                <select name="status" class="form-control">
                                    <option value="active" {{ old('status', $document->status) === 'active' ? 'selected' : '' }}>Còn hiệu lực</option>
                                    <option value="expired" {{ old('status', $document->status) === 'expired' ? 'selected' : '' }}>Hết hiệu lực</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Văn bản thay thế (nếu có)</label>
                                <select name="replaced_by_id" class="form-control">
                                    <option value="">-- Không có --</option>
                                    @foreach($otherDocuments as $od)
                                        <option value="{{ $od->id }}" {{ old('replaced_by_id', $document->replaced_by_id) == $od->id ? 'selected' : '' }}>
                                            {{ $od->doc_number }} — {{ \Illuminate\Support\Str::limit($od->title, 55) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Phân quyền tải xuống (3 cấp)</label>
                                <select name="download_permission" class="form-control">
                                    @foreach(\App\Models\LegalDocument::DOWNLOAD_PERMISSIONS as $k => $lbl)
                                        <option value="{{ $k }}" {{ old('download_permission', $document->download_permission) === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Ghi chú phiên bản chỉnh sửa</label>
                                <input type="text" name="change_note" class="form-control" value="{{ old('change_note') }}"
                                       placeholder="VD: Cập nhật phụ lục mới / đính chính số hiệu...">
                            </div>

                            <div class="d-flex justify-content-between pt-2">
                                <a href="{{ route('backend_legal_document_index') }}" class="btn btn-outline-secondary btn-sm">Quay lại</a>
                                <button type="submit" class="btn btn-primary btn-sm font-weight-bold">
                                    <i class="fas fa-save mr-1"></i>{{ $document->exists ? 'Lưu cập nhật (v' . ($document->version_number + 1) . ')' : 'Lưu văn bản mới' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($document->exists)
                        <div class="card card-outline card-secondary mb-3">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <h3 class="card-title font-weight-bold small mb-0">
                                    <i class="fas fa-robot mr-1"></i> Trạng thái đồng bộ AI Chatbot
                                </h3>
                                <button type="submit" form="syncAiDocForm" class="btn btn-outline-info btn-xs">
                                    <i class="fas fa-sync-alt mr-1"></i>Đồng bộ lại AI
                                </button>
                            </div>
                            <div class="card-body py-2 px-3 small">
                                <div>
                                    Trạng thái:
                                    @if($document->ai_sync_status === 'synced')
                                        <span class="badge badge-success">Đã đồng bộ AI</span>
                                    @elseif($document->ai_sync_status === 'removed')
                                        <span class="badge badge-secondary">Đã gỡ khỏi ngữ cảnh AI</span>
                                    @elseif($document->ai_sync_status === 'failed')
                                        <span class="badge badge-danger">Lỗi đồng bộ AI</span>
                                    @else
                                        <span class="badge badge-warning">{{ $document->ai_sync_status ?: 'Chờ đồng bộ' }}</span>
                                    @endif
                                </div>
                                @if($document->ai_doc_id)
                                    <div class="text-muted mt-1">AI Doc ID: <code>{{ $document->ai_doc_id }}</code></div>
                                @endif
                                @if($document->ai_synced_at)
                                    <div class="text-muted">Cập nhật: {{ $document->ai_synced_at->format('H:i d/m/Y') }}</div>
                                @endif
                                @if($document->ai_sync_error)
                                    <div class="text-danger mt-1">{{ $document->ai_sync_error }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header py-2">
                                <h3 class="card-title font-weight-bold small">
                                    <i class="fas fa-history mr-1"></i> Lịch sử phiên bản ({{ $document->versions->count() }})
                                </h3>
                            </div>
                            <div class="card-body p-0" style="max-height: 290px; overflow-y: auto;">
                                <ul class="list-group list-group-flush">
                                    @forelse($document->versions as $ver)
                                        <li class="list-group-item py-2 px-3 small">
                                            <div class="d-flex justify-content-between">
                                                <span class="badge badge-info">v{{ $ver->version_number }}</span>
                                                <span class="text-muted">{{ optional($ver->created_at)->format('H:i d/m/Y') }}</span>
                                            </div>
                                            <div class="mt-1 font-weight-bold">{{ $ver->change_note ?: 'Cập nhật văn bản' }}</div>
                                            <div class="text-muted">Người thực hiện: {{ $ver->creator->name ?? 'Hệ thống' }}</div>
                                        </li>
                                    @empty
                                        <li class="list-group-item text-muted text-center py-3 small">Chưa có lịch sử phiên bản.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </form>
        @if($document->exists)
            <form id="syncAiDocForm" method="POST" action="{{ route('backend_legal_document_sync_ai', $document->id) }}" class="d-none">
                @csrf
            </form>
        @endif
    </div>
</section>
@endsection
