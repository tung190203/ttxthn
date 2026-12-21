@extends('backend.index')

@section('title')
    Thư viện văn bản pháp lý
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item active">Thư viện văn bản pháp lý</li>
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

        @if($expiringSoonCount > 0)
            <div class="alert alert-warning d-flex justify-content-between align-items-center py-2">
                <div>
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Cảnh báo:</strong> Có <strong>{{ $expiringSoonCount }}</strong> văn bản pháp lý sắp hết hiệu lực trong vòng <strong>30 ngày tới</strong>.
                </div>
                <a href="{{ route('backend_legal_document_index', ['status' => 'expiring_soon']) }}" class="btn btn-dark btn-xs font-weight-bold">
                    Xem danh sách sắp hết hạn
                </a>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ number_format($stats['total']) }}</h3>
                        <p>Tổng số văn bản</p>
                    </div>
                    <div class="icon"><i class="fas fa-balance-scale"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>{{ number_format($stats['active']) }}</h3>
                        <p>Đang có hiệu lực</p>
                    </div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>{{ number_format($stats['expiring_soon']) }}</h3>
                        <p>Sắp hết hiệu lực (≤30 ngày)</p>
                    </div>
                    <div class="icon"><i class="far fa-clock"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3>{{ number_format($stats['expired']) }}</h3>
                        <p>Đã hết hiệu lực</p>
                    </div>
                    <div class="icon"><i class="fas fa-ban"></i></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <form method="GET" action="{{ route('backend_legal_document_index') }}" class="form-inline d-flex flex-wrap" style="gap: 6px;">
                    <input type="text" name="keyword" class="form-control form-control-sm" style="min-width: 240px;"
                           value="{{ $keyword }}" placeholder="Tìm số hiệu, tên hoặc toàn văn...">
                    <select name="level" class="form-control form-control-sm">
                        <option value="all">-- Cấp ban hành --</option>
                        @foreach(\App\Models\LegalDocument::LEVELS as $k => $lbl)
                            <option value="{{ $k }}" {{ $level === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <select name="doc_type" class="form-control form-control-sm">
                        <option value="all">-- Loại văn bản --</option>
                        @foreach(\App\Models\LegalDocument::DOC_TYPES as $k => $lbl)
                            <option value="{{ $k }}" {{ $docType === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-control form-control-sm">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>-- Trạng thái --</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Còn hiệu lực</option>
                        <option value="expiring_soon" {{ $status === 'expiring_soon' ? 'selected' : '' }}>Sắp hết hiệu lực (≤30 ngày)</option>
                        <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Hết hiệu lực</option>
                    </select>
                    <select name="permission" class="form-control form-control-sm">
                        <option value="all">-- Quyền tải --</option>
                        @foreach(\App\Models\LegalDocument::DOWNLOAD_PERMISSIONS as $k => $lbl)
                            <option value="{{ $k }}" {{ $permission === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Tìm</button>
                    @if($keyword !== '' || $level !== 'all' || $docType !== 'all' || $status !== 'all' || $permission !== 'all')
                        <a href="{{ route('backend_legal_document_index') }}" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
                    @endif
                </form>

                <div class="d-flex" style="gap: 6px;">
                    <a href="{{ route('legal_documents.index') }}" target="_blank" class="btn btn-outline-info btn-sm">
                        <i class="fas fa-external-link-alt mr-1"></i>Trang công khai
                    </a>
                    <a href="{{ route('backend_legal_document_create') }}" class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-plus-circle mr-1"></i>Thêm văn bản
                    </a>
                </div>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="thead-light">
                        <tr style="white-space: nowrap;">
                            <th style="width: 45px;" class="text-center">#</th>
                            <th style="width: 150px;">Số hiệu</th>
                            <th>Tên / Trích yếu văn bản</th>
                            <th style="width: 135px;">Cấp / Loại</th>
                            <th style="width: 130px;">Hiệu lực</th>
                            <th style="width: 120px;" class="text-center">Quyền tải</th>
                            <th style="width: 115px;" class="text-center">Trạng thái</th>
                            <th style="width: 120px;" class="text-center">Chỉ mục AI</th>
                            <th style="width: 215px;" class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $idx => $doc)
                            <tr>
                                <td class="text-center">{{ $documents->firstItem() + $idx }}</td>
                                <td>
                                    <div class="font-weight-bold text-primary">{{ $doc->doc_number }}</div>
                                    <div class="small text-muted">v{{ $doc->version_number }} • {{ $doc->versions_count }} bản</div>
                                </td>
                                <td>
                                    <div class="font-weight-bold">{{ $doc->title }}</div>
                                    <div class="small text-muted">
                                        @if($doc->issuing_agency) {{ $doc->issuing_agency }} • @endif
                                        @if($doc->file_name)
                                            <i class="far fa-file-alt"></i> {{ $doc->file_name }} ({{ $doc->formatted_file_size }})
                                        @else
                                            Chưa đính kèm tệp
                                        @endif
                                        @if(!empty($doc->ocr_warning))
                                            <span class="badge badge-danger ml-1" title="{{ $doc->ocr_warning }}"><i class="fas fa-exclamation-triangle"></i> Lỗi OCR / File scan</span>
                                        @elseif(!empty($doc->extracted_text))
                                            <span class="badge badge-light border ml-1">Đã lập chỉ mục toàn văn</span>
                                        @endif
                                    </div>
                                    @if($doc->replacedBy)
                                        <div class="small text-info mt-1">
                                            <i class="fas fa-exchange-alt"></i> Thay thế bởi: <strong>{{ $doc->replacedBy->doc_number }}</strong>
                                        </div>
                                    @endif
                                </td>
                                <td class="small">
                                    <span class="badge badge-primary">{{ $doc->level_label }}</span><br>
                                    <span class="text-muted">{{ $doc->doc_type_label }}</span>
                                </td>
                                <td class="small">
                                    <div>HL: {{ optional($doc->effective_date)->format('d/m/Y') ?: '—' }}</div>
                                    <div>HH: {{ optional($doc->expired_date)->format('d/m/Y') ?: 'Không giới hạn' }}</div>
                                    @if($doc->is_expiring_soon)
                                        <span class="badge badge-warning">Còn {{ $doc->days_until_expiry }} ngày</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($doc->download_permission === 'public')
                                        <span class="badge badge-success">Công khai</span>
                                    @elseif($doc->download_permission === 'logged_in')
                                        <span class="badge badge-info">Đăng nhập</span>
                                    @else
                                        <span class="badge badge-dark">Nội bộ</span>
                                    @endif
                                    <div class="small text-muted mt-1">{{ number_format($doc->download_count) }} tải</div>
                                </td>
                                <td class="text-center">
                                    @if($doc->status === 'active')
                                        <span class="badge badge-success">Còn hiệu lực</span>
                                    @else
                                        <span class="badge badge-danger">Hết hiệu lực</span>
                                    @endif
                                </td>
                                <td class="text-center small">
                                    @if($doc->ai_sync_status === 'synced')
                                        <span class="badge badge-success">Đã đồng bộ AI</span>
                                    @elseif($doc->ai_sync_status === 'removed')
                                        <span class="badge badge-secondary">Đã gỡ khỏi AI</span>
                                    @elseif($doc->ai_sync_status === 'failed')
                                        <span class="badge badge-danger" title="{{ $doc->ai_sync_error }}">Lỗi đồng bộ AI</span>
                                    @elseif($doc->ai_sync_status === 'skipped')
                                        <span class="badge badge-warning" title="{{ $doc->ai_sync_error }}">Chưa có text</span>
                                    @else
                                        <span class="badge badge-light border">Chờ đồng bộ</span>
                                    @endif
                                </td>
                                <td class="text-right" style="white-space: nowrap;">
                                    <form method="POST" action="{{ route('backend_legal_document_sync_ai', $doc->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-info btn-xs" title="Đồng bộ sang kho tri thức AI">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </form>
                                    @if($doc->file_path)
                                        <a href="{{ route('backend_legal_document_download', $doc->id) }}" class="btn btn-outline-success btn-xs" title="Tải tệp">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('backend_legal_document_edit', $doc->id) }}" class="btn btn-primary btn-xs">
                                        <i class="fas fa-edit"></i> Sửa
                                    </a>
                                    @if($doc->status === 'active')
                                        <form method="POST" action="{{ route('backend_legal_document_mark_expired', $doc->id) }}" class="d-inline"
                                              onsubmit="return confirm('Đánh dấu văn bản {{ addslashes($doc->doc_number) }} là Hết hiệu lực?');">
                                            @csrf
                                            <button type="submit" class="btn btn-warning btn-xs" title="Đánh dấu hết hiệu lực">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('backend_legal_document_delete', $doc->id) }}" class="d-inline"
                                          onsubmit="return confirm('Xóa vĩnh viễn văn bản {{ addslashes($doc->doc_number) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-xs" title="Xóa">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    Chưa có văn bản pháp lý nào. Bấm <strong>Thêm văn bản</strong> để tạo mới.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($documents, 'links') && $documents->hasPages())
                <div class="card-footer">
                    {{ $documents->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
