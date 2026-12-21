@extends('frontend.index')

@section('content')
<div class="page__content">
    <article class="banner d-block px-0">
        <img class="banner__bg" src="{{ asset('images/banner-project.jpg') }}" alt="Thư viện văn bản pháp lý">
    </article>

    <section class="py-5" style="background: #f8fafc; min-height: 65vh;">
        <div class="container">
            <div class="mb-4">
                <h1 class="fw-bold text-primary mb-1" style="font-size: 28px;">Thư viện văn bản pháp lý</h1>
                <p class="text-muted mb-0">Tra cứu toàn văn các văn bản pháp luật về đầu tư, quy hoạch, đất đai cấp Trung ương, Thành phố Hà Nội và Sở/Ngành.</p>
            </div>

            {{-- Bộ lọc tìm kiếm toàn văn --}}
            <form method="GET" action="{{ route('legal_documents.index') }}" class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold mb-1">Tìm kiếm toàn văn (số hiệu, tên, nội dung văn bản)</label>
                            <input type="text" name="q" class="form-control" value="{{ $keyword }}" placeholder="Nhập số hiệu, từ khóa hoặc đoạn nội dung...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Cấp ban hành</label>
                            <select name="level" class="form-select">
                                <option value="all">Tất cả cấp</option>
                                @foreach(\App\Models\LegalDocument::LEVELS as $k => $lbl)
                                    <option value="{{ $k }}" {{ $level === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Loại văn bản</label>
                            <select name="doc_type" class="form-select">
                                <option value="all">Tất cả loại</option>
                                @foreach(\App\Models\LegalDocument::DOC_TYPES as $k => $lbl)
                                    <option value="{{ $k }}" {{ $docType === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Hiệu lực</label>
                            <select name="status" class="form-select">
                                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tất cả</option>
                                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Còn hiệu lực</option>
                                <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Hết hiệu lực</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-grid">
                            <button type="submit" class="btn btn-primary fw-semibold">Tìm</button>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Danh sách kết quả --}}
            <div class="row g-3">
                @forelse($documents as $doc)
                    <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-flex justify-content-between align-items-start flex-wrap gap-3">
                                <div style="flex: 1; min-width: 280px;">
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                        <span class="badge bg-primary">{{ $doc->doc_number }}</span>
                                        <span class="badge bg-light text-dark border">{{ $doc->level_label }}</span>
                                        <span class="badge bg-light text-dark border">{{ $doc->doc_type_label }}</span>
                                        @if($doc->status === 'active')
                                            <span class="badge bg-success">Còn hiệu lực</span>
                                        @else
                                            <span class="badge bg-danger">Hết hiệu lực</span>
                                        @endif
                                        @if($doc->download_permission === 'logged_in')
                                            <span class="badge bg-warning text-dark"><i class="fas fa-lock me-1"></i>Yêu cầu đăng nhập để tải</span>
                                        @endif
                                    </div>

                                    <h5 class="fw-bold mb-1">
                                        <a href="{{ route('legal_documents.show', $doc->slug) }}" class="text-dark text-decoration-none">
                                            {{ $doc->title }}
                                        </a>
                                    </h5>

                                    @if($doc->summary)
                                        <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($doc->summary, 240) }}</p>
                                    @endif

                                    <div class="small text-muted d-flex flex-wrap gap-3">
                                        @if($doc->issuing_agency)
                                            <span><strong>Cơ quan:</strong> {{ $doc->issuing_agency }}</span>
                                        @endif
                                        @if($doc->issued_date)
                                            <span><strong>Ban hành:</strong> {{ $doc->issued_date->format('d/m/Y') }}</span>
                                        @endif
                                        @if($doc->effective_date)
                                            <span><strong>Hiệu lực:</strong> {{ $doc->effective_date->format('d/m/Y') }}</span>
                                        @endif
                                        <span><strong>Phiên bản:</strong> v{{ $doc->version_number }}</span>
                                    </div>

                                    @if($doc->replacedBy)
                                        <div class="alert alert-danger py-1 px-2 small mt-2 mb-0 d-inline-block">
                                            Văn bản này đã được thay thế bởi:
                                            <a href="{{ route('legal_documents.show', $doc->replacedBy->slug) }}" class="fw-bold text-danger">
                                                {{ $doc->replacedBy->doc_number }} — {{ $doc->replacedBy->title }}
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div class="d-flex flex-column gap-2" style="min-width: 145px;">
                                    <a href="{{ route('legal_documents.show', $doc->slug) }}" class="btn btn-outline-primary btn-sm fw-semibold">
                                        Xem chi tiết
                                    </a>
                                    @if($doc->file_path)
                                        <a href="{{ route('legal_documents.download', $doc->slug) }}" class="btn btn-primary btn-sm fw-semibold">
                                            <i class="fas fa-download me-1"></i>Tải xuống
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-5 text-muted">
                                Không tìm thấy văn bản pháp lý nào phù hợp với điều kiện tìm kiếm.
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>

            @if(method_exists($documents, 'links') && $documents->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $documents->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
