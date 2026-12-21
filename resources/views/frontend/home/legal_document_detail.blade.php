@extends('frontend.index')

@section('content')
<div class="page__content">
    <article class="banner d-block px-0">
        <img class="banner__bg" src="{{ asset('images/banner-project.jpg') }}" alt="{{ $document->title }}">
    </article>

    <section class="py-5" style="background: #f8fafc; min-height: 65vh;">
        <div class="container">
            <div class="mb-3">
                <a href="{{ route('legal_documents.index') }}" class="text-decoration-none small fw-semibold">
                    &larr; Quay lại Thư viện văn bản pháp lý
                </a>
            </div>

            @if(session('error'))
                <div class="alert alert-warning">{{ session('error') }}</div>
            @endif

            @if($document->status === 'expired')
                <div class="alert alert-danger">
                    <strong>Văn bản đã hết hiệu lực</strong>
                    @if($document->expired_date)
                        (từ ngày {{ $document->expired_date->format('d/m/Y') }})
                    @endif
                    @if($document->replacedBy)
                        — Đã được thay thế bởi:
                        <a href="{{ route('legal_documents.show', $document->replacedBy->slug) }}" class="fw-bold text-danger">
                            {{ $document->replacedBy->doc_number }} — {{ $document->replacedBy->title }}
                        </a>
                    @endif
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge bg-primary">{{ $document->doc_number }}</span>
                                <span class="badge bg-light text-dark border">{{ $document->level_label }}</span>
                                <span class="badge bg-light text-dark border">{{ $document->doc_type_label }}</span>
                                <span class="badge {{ $document->status === 'active' ? 'bg-success' : 'bg-danger' }}">
                                    {{ $document->status === 'active' ? 'Còn hiệu lực' : 'Hết hiệu lực' }}
                                </span>
                            </div>
                            <h1 class="fw-bold mb-3" style="font-size: 24px; line-height: 1.4;">{{ $document->title }}</h1>

                            @if($document->summary)
                                <div class="p-3 rounded bg-light border mb-4">
                                    <div class="fw-bold small text-uppercase text-muted mb-1">Tóm tắt nội dung</div>
                                    <p class="mb-0" style="white-space: pre-line;">{{ $document->summary }}</p>
                                </div>
                            @endif

                            @if($document->extracted_text)
                                <div>
                                    <h5 class="fw-bold mb-2">Nội dung toàn văn</h5>
                                    <div class="p-3 border rounded bg-white" style="max-height: 520px; overflow-y: auto; white-space: pre-line; line-height: 1.65; font-size: 14.5px;">
                                        {{ $document->extracted_text }}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white fw-bold">Thông tin thuộc tính</div>
                        <div class="card-body small">
                            <dl class="row mb-0">
                                <dt class="col-5 text-muted">Số hiệu:</dt>
                                <dd class="col-7 fw-semibold">{{ $document->doc_number }}</dd>
                                <dt class="col-5 text-muted">Cấp ban hành:</dt>
                                <dd class="col-7">{{ $document->level_label }}</dd>
                                <dt class="col-5 text-muted">Loại văn bản:</dt>
                                <dd class="col-7">{{ $document->doc_type_label }}</dd>
                                <dt class="col-5 text-muted">Cơ quan:</dt>
                                <dd class="col-7">{{ $document->issuing_agency ?: '—' }}</dd>
                                <dt class="col-5 text-muted">Ngày ban hành:</dt>
                                <dd class="col-7">{{ optional($document->issued_date)->format('d/m/Y') ?: '—' }}</dd>
                                <dt class="col-5 text-muted">Ngày hiệu lực:</dt>
                                <dd class="col-7">{{ optional($document->effective_date)->format('d/m/Y') ?: '—' }}</dd>
                                <dt class="col-5 text-muted">Ngày hết hạn:</dt>
                                <dd class="col-7">{{ optional($document->expired_date)->format('d/m/Y') ?: 'Không giới hạn' }}</dd>
                                <dt class="col-5 text-muted">Phiên bản:</dt>
                                <dd class="col-7">v{{ $document->version_number }}</dd>
                                <dt class="col-5 text-muted">Lượt xem / tải:</dt>
                                <dd class="col-7">{{ number_format($document->view_count) }} / {{ number_format($document->download_count) }}</dd>
                            </dl>

                            <hr>

                            @if($document->file_path)
                                @if($canDownload)
                                    <a href="{{ route('legal_documents.download', $document->slug) }}" class="btn btn-primary w-100 fw-semibold">
                                        <i class="fas fa-download me-1"></i> Tải tệp văn bản ({{ strtoupper($document->file_ext ?: 'FILE') }} • {{ $document->formatted_file_size }})
                                    </a>
                                @else
                                    <div class="alert alert-warning small mb-0">
                                        <i class="fas fa-lock me-1"></i>
                                        Văn bản này yêu cầu <strong>đăng nhập tài khoản Nhà đầu tư</strong> để tải xuống tệp đính kèm.
                                    </div>
                                @endif
                            @else
                                <div class="text-muted text-center">Chưa có tệp đính kèm.</div>
                            @endif
                        </div>
                    </div>

                    {{-- Lịch sử phiên bản văn bản đã sửa đổi --}}
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white fw-bold">
                            Lịch sử phiên bản ({{ $document->versions->count() }})
                        </div>
                        <ul class="list-group list-group-flush small">
                            @forelse($document->versions as $ver)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <span class="badge bg-info text-dark">v{{ $ver->version_number }}</span>
                                        <span class="text-muted">{{ optional($ver->created_at)->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <div class="mt-1">{{ $ver->change_note ?: 'Cập nhật văn bản' }}</div>
                                </li>
                            @empty
                                <li class="list-group-item text-muted text-center">Phiên bản đầu tiên (v1).</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
