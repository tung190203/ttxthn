@extends('frontend.index')

@section('content')
    <div class="page__content">
        <nav class="breadcrumb-wrapper mt-4">
            <div class="container">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a class="link-unstyled" href="{{ route('home_page') }}">
                            <i class="fal fa-fw fa-home me-2"></i>
                            <span>{{ __('app.home') }}</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active">{{ __('app.search') }}</li>
                </ol>
            </div>
        </nav>
        <section class="pt-10 pb-60 search-min-height">
            <div class="container">
                <h1 class="section__title">{{ __('app.search_results_for') }}: "{{ $key ?? '...' }}"</h1>
                <div class="mx-auto mt-4" style="max-width: 800px">
                    <form class="search-field" method="GET" action="{{ route('search') }}" id="search-form">
                        <div class="input-group">
                            <input class="form-control" type="text" name="keyword" id="search-keyword-input" value="{{ $key ?? '' }}"
                                placeholder="{{ __('app.search') }}" style="padding: 10px" />
                            <input type="hidden" name="type" value="{{ $type ?? 'all' }}">
                            <button class="input-group-text" type="submit" title="{{ __('app.search') }}"><i class="fal fa-fw fa-search"></i></button>
                            <button class="btn btn-primary text-white" type="button" id="btn-ai-smart-search" onclick="runAiSmartSearch()">
                                <i class="fas fa-robot me-1"></i>{{ app()->getLocale() === 'en' ? 'AI Search' : 'Tìm bằng AI' }}
                            </button>
                        </div>
                    </form>
                    <div class="small text-muted mt-2">
                        {{ app()->getLocale() === 'en' ? 'Tip: Try AI Search with natural language, e.g. "industrial park in Soc Son over 500 billion"' : 'Gợi ý: Thử "Tìm bằng AI" bằng câu tự nhiên, VD: "khu công nghiệp ở Sóc Sơn trên 500 tỷ"' }}
                    </div>
                </div>

                <!-- KẾT QUẢ TÌM KIẾM AI (v2 section 3.10) -->
                <div id="ai-search-section" class="mt-4" style="display:none;">
                    <div class="card border-primary-subtle shadow-sm">
                        <div class="card-header bg-primary bg-opacity-10 d-flex justify-content-between align-items-center py-2 px-3">
                            <span class="fw-bold text-primary"><i class="fas fa-robot me-1"></i>{{ app()->getLocale() === 'en' ? 'AI Natural-Language Search Results' : 'Kết quả tìm kiếm thông minh bằng AI' }}</span>
                            <button type="button" class="btn-close btn-sm" aria-label="Close" onclick="document.getElementById('ai-search-section').style.display='none'"></button>
                        </div>
                        <div class="card-body">
                            <div id="ai-search-loading" style="display:none;" class="text-center py-3 text-secondary">
                                <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                                <span>{{ app()->getLocale() === 'en' ? 'AI is understanding your query...' : 'AI đang phân tích điều kiện tìm kiếm...' }}</span>
                            </div>
                            <div id="ai-search-error" style="display:none;" class="alert alert-warning mb-0"></div>
                            <div id="ai-search-content" style="display:none;">
                                <div id="ai-search-filters" class="d-flex flex-wrap gap-2 mb-3"></div>
                                <div id="ai-search-notice" class="alert alert-info py-2 px-3 small" style="display:none;"></div>
                                <div id="ai-search-results" class="row g-3"></div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(empty($groupedResults) || collect($groupedResults)->isEmpty())
                    <p class="text-center text-danger fs-5 pt-5 pb-5">
                        <i class="fas fa-search-minus me-2"></i>
                        {{ __('app.no_results_for_keyword', ['key' => $key ?? '...']) }}
                    </p>                
                @else
                    @foreach($groupedResults as $categoryName => $paginator)
                        @php
                            $ajax_type = $paginator->first()?->type ?? 'unknown'; 
                        @endphp

                        <div class="mt-40 mb-3" id="category-{{ $ajax_type }}">
                            <h2 class="section__subtitle section__subtitle--line text-primary">
                                {{ $categoryName }}
                                <span class="badge bg-primary ms-2">{{ $paginator->total() }}</span>
                            </h2>
                        </div>
                        <div id="results-{{ $ajax_type }}">
                            @include('frontend.home.partials.search_results_ajax', ['results' => $paginator, 'type_name' => $categoryName])
                        </div>                        

                        @if(!$loop->last)
                            <hr class="mb-5 mt-5">
                        @endif
                    @endforeach
                @endif
            </div>
        </section>
    </div>
@endsection

@push('bottom')
    <style>
        .text-truncate-3-lines {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .search-min-height {
            min-height: 75vh;
        }
    </style>

<script>
    const AI_SEARCH_LOCALE = @json(app()->getLocale() === 'en' ? 'en' : 'vi');

    function escapeAiSearchHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function runAiSmartSearch() {
        const input = document.getElementById('search-keyword-input');
        const q = (input ? input.value : '').trim();
        if (!q) {
            if (input) input.focus();
            return;
        }
        const section = document.getElementById('ai-search-section');
        const loading = document.getElementById('ai-search-loading');
        const errBox = document.getElementById('ai-search-error');
        const content = document.getElementById('ai-search-content');
        const filtersEl = document.getElementById('ai-search-filters');
        const noticeEl = document.getElementById('ai-search-notice');
        const resultsEl = document.getElementById('ai-search-results');

        section.style.display = 'block';
        loading.style.display = 'block';
        errBox.style.display = 'none';
        content.style.display = 'none';

        try {
            const resp = await fetch('/chat/ai-search', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    query: q.slice(0, 300),
                    language: AI_SEARCH_LOCALE,
                    limit: 20
                })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok) {
                throw new Error(data.detail || data.message || 'Không thể tìm kiếm bằng AI.');
            }

            // Render filter chips
            filtersEl.innerHTML = '';
            const f = data.filters || {};
            const addChip = (icon, label) => {
                filtersEl.insertAdjacentHTML('beforeend', `<span class="badge rounded-pill bg-primary bg-opacity-10 text-primary border border-primary-subtle px-3 py-2"><i class="${icon} me-1"></i>${escapeAiSearchHtml(label)}</span>`);
            };
            if (f.industry && f.industry.text) addChip('fas fa-industry', f.industry.text);
            if (f.project_type && f.project_type.text) addChip('fas fa-building', f.project_type.text);
            if (f.area && f.area.text) addChip('fas fa-map-marker-alt', f.area.text);
            if (f.capital_billion_vnd) {
                const cap = f.capital_billion_vnd;
                const capTxt = (cap.min ? `Từ ${cap.min} tỷ` : '') + (cap.max ? ` đến ${cap.max} tỷ` : '');
                if (capTxt.trim()) addChip('fas fa-coins', `Vốn: ${capTxt.trim()}`);
            }
            if (f.area_ha) {
                const ar = f.area_ha;
                const arTxt = (ar.min ? `Từ ${ar.min} ha` : '') + (ar.max ? ` đến ${ar.max} ha` : '');
                if (arTxt.trim()) addChip('fas fa-ruler-combined', `Diện tích: ${arTxt.trim()}`);
            }
            if (f.keyword) addChip('fas fa-search', `Từ khóa: ${f.keyword}`);
            if (Array.isArray(data.unrecognized) && data.unrecognized.length) {
                filtersEl.insertAdjacentHTML('beforeend', `<span class="badge rounded-pill bg-warning bg-opacity-25 text-dark px-3 py-2">Chưa đối chiếu: ${escapeAiSearchHtml(data.unrecognized.join(', '))}</span>`);
            }

            if (data.full_match_count === 0 && (data.results || []).length > 0) {
                noticeEl.textContent = AI_SEARCH_LOCALE === 'en'
                    ? 'No project matched all conditions; showing closest projects below.'
                    : 'Không có dự án khớp đủ điều kiện, dưới đây là các dự án gần nhất.';
                noticeEl.style.display = 'block';
            } else {
                noticeEl.style.display = 'none';
            }

            resultsEl.innerHTML = '';
            const items = data.results || [];
            if (!items.length) {
                resultsEl.innerHTML = `<div class="col-12 text-center text-muted py-3">${AI_SEARCH_LOCALE === 'en' ? 'No matching projects found.' : 'Không tìm thấy dự án phù hợp.'}</div>`;
            } else {
                items.forEach(item => {
                    const m = item.match || {};
                    const matchBadge = (m.total > 0)
                        ? `<span class="badge ${m.matched === m.total ? 'bg-success' : 'bg-secondary'}">Khớp ${m.matched}/${m.total} điều kiện</span>`
                        : '';
                    const condHtml = (m.conditions || []).map(c => {
                        const cls = c.matched ? 'text-success' : 'text-muted';
                        const ic = c.matched ? 'fa-check-circle' : 'fa-minus-circle';
                        const note = c.note ? ` (${c.note})` : '';
                        return `<div class="small ${cls}"><i class="fas ${ic} me-1"></i>${escapeAiSearchHtml(c.label + note)}</div>`;
                    }).join('');
                    const imgHtml = (item.image && item.image.url)
                        ? `<div class="position-relative" style="height:150px;overflow:hidden;background:#f1f5f9;">
                               <img src="${escapeAiSearchHtml(item.image.url)}" alt="${escapeAiSearchHtml(item.name)}" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                               ${item.image.illustrative ? '<span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-2" style="font-size:10px;">Ảnh minh họa</span>' : ''}
                           </div>`
                        : '';
                    const areaStr = item.area != null ? `${item.area} ${item.area_unit || 'ha'}` : null;
                    const capStr = item.capital_billion_vnd != null ? `${Number(item.capital_billion_vnd).toLocaleString('vi-VN')} tỷ đồng` : null;

                    resultsEl.insertAdjacentHTML('beforeend', `
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm border">
                                ${imgHtml}
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <h6 class="fw-bold mb-0"><a href="${escapeAiSearchHtml(item.url || '#')}" target="_blank" rel="noopener" class="text-dark text-decoration-none">${escapeAiSearchHtml(item.name)}</a></h6>
                                        ${matchBadge}
                                    </div>
                                    <div class="small text-secondary mb-2">
                                        ${areaStr ? `<span class="me-2"><i class="fas fa-ruler-combined me-1"></i>${escapeAiSearchHtml(areaStr)}</span>` : ''}
                                        ${capStr ? `<span><i class="fas fa-coins me-1"></i>${escapeAiSearchHtml(capStr)}</span>` : ''}
                                    </div>
                                    <div class="mb-3">${condHtml}</div>
                                    <div class="mt-auto d-flex flex-wrap gap-2">
                                        ${item.url ? `<a href="${escapeAiSearchHtml(item.url)}" target="_blank" rel="noopener" class="btn btn-sm btn-primary text-white">Xem chi tiết</a>` : ''}
                                        ${item.vrtour_url ? `<a href="${escapeAiSearchHtml(item.vrtour_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">VR 360°</a>` : ''}
                                        ${(item.lat && item.lng) ? `<a href="https://www.google.com/maps?q=${encodeURIComponent(item.lat)},${encodeURIComponent(item.lng)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Bản đồ</a>` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `);
                });
            }

            content.style.display = 'block';
        } catch (err) {
            errBox.textContent = err.message || 'Lỗi kết nối tìm kiếm AI.';
            errBox.style.display = 'block';
        } finally {
            loading.style.display = 'none';
        }
    }

    $(document).ready(function () {
        const keyword = @json($key ?? '');

        // QUAN TRỌNG: Sử dụng event delegation đúng cách
        $(document).on('click', '.pagination a', function (e) {
            e.preventDefault();
            
            const $link = $(this);
            const href = $link.attr('href');
            
            if (!href || $link.parent().hasClass('active') || $link.parent().hasClass('disabled')) {
                return; // Bỏ qua nếu là trang hiện tại hoặc disabled
            }

            // Tìm container chứa pagination này
            const $paginationWrapper = $link.closest('[id^="results-"]');
            const type = $paginationWrapper.attr('id').replace('results-', '');
            
            if (!type) {
                console.error('Không tìm thấy type từ container');
                return;
            }

            // Parse page number từ URL
            let page = 1;
            try {
                const url = new URL(href, window.location.href);
                // Thử tìm page theo nhiều pattern
                page = url.searchParams.get(type + '_page') 
                    || url.searchParams.get('page') 
                    || 1;
            } catch (err) {
                // Fallback: parse query string manually
                const match = href.match(/[?&](page|' + type + '_page)=(\d+)/);
                if (match) {
                    page = match[2];
                }
            }

            console.log('Pagination click:', { type, page, href });

            // Hiển thị loading state
            $paginationWrapper.css('opacity', '0.5').css('pointer-events', 'none');

            // AJAX request
            $.ajax({
                url: '{{ route("search") }}',
                type: 'GET',
                data: {
                    keyword: keyword,
                    ajax_type: type,
                    page: page,
                    [type + '_page']: page
                },
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function (response) {
                    if (response.html) {
                        $paginationWrapper.html(response.html);
                        
                        // Scroll đến vị trí category
                        const $category = $('#category-' + type);
                        if ($category.length) {
                            $('html, body').animate({
                                scrollTop: $category.offset().top - 100
                            }, 500);
                        }
                    } else {
                        console.warn('Response không có HTML');
                    }
                },
                error: function (xhr, status, error) {
                    console.error('AJAX Error:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        error: error,
                        response: xhr.responseText
                    });
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __('app.error') ?? 'Lỗi!' }}',
                            text: 'Có lỗi xảy ra khi tải dữ liệu. Vui lòng thử lại!'
                        });
                    } else {
                        console.error('Có lỗi xảy ra khi tải dữ liệu.');
                    }
                },
                complete: function () {
                    $paginationWrapper.css('opacity', '1').css('pointer-events', 'auto');
                }
            });
        });
    });
</script>

@endpush