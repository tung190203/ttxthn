@extends('frontend.index')

@php
if (!function_exists('formatCriteriaDetail')) {
    function formatCriteriaDetail($text) {
        if (!$text) return 'Không có thông tin chi tiết';
        
        // Handle JSON array
        if (is_string($text) && str_starts_with(trim($text), '[')) {
            $decoded = json_decode($text, true);
            if (is_array($decoded)) {
                return '<ul class="ps-3 mb-0"><li>' . implode('</li><li class="mt-2">', $decoded) . '</li></ul>';
            }
        }
        
        // Handle Google Maps iframe
        if (is_string($text) && str_starts_with(trim($text), 'http') && str_contains($text, 'google.com/maps')) {
            return '<div class="ratio ratio-16x9"><iframe src="' . $text . '" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>';
        }
        
        // Handle other URLs
        if (filter_var($text, FILTER_VALIDATE_URL)) {
            return '<a href="' . $text . '" target="_blank" class="text-primary text-break">' . $text . '</a>';
        }
        
        return nl2br($text);
    }
}

if (!function_exists('formatLegalStatusSummary')) {
    function formatLegalStatusSummary($project) {
        $isEn = app()->getLocale() === 'en';
        $descs = [];
        $rawDesc = $project->legal_description;

        if (is_array($rawDesc)) {
            $descs = $rawDesc;
        } elseif (is_string($rawDesc) && trim($rawDesc) !== '') {
            $trimmed = trim($rawDesc);
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $descs = $decoded;
                }
            } else {
                $descs = [$trimmed];
            }
        }

        $descs = array_values(array_filter(array_map(function ($item) {
            return trim(strip_tags((string) $item));
        }, $descs)));

        $files = array_values(array_filter(array_map('trim', explode(';', (string) ($project->legal_file ?? '')))));
        $docCount = max(count($descs), count($files));

        if (count($descs) > 0) {
            $first = \Illuminate\Support\Str::limit($descs[0], 120);
            if ($docCount > 1) {
                $more = $docCount - 1;
                $suffix = $isEn ? " (+{$more} legal docs)" : " (+{$more} văn bản pháp lý)";
                return $first . $suffix;
            }
            return $first;
        }

        if (count($files) > 0) {
            return $isEn
                ? count($files) . ' legal document(s) available'
                : 'Đã có ' . count($files) . ' văn bản pháp lý';
        }

        $shortDesc = trim(strip_tags((string) ($project->legal_short_desc ?? '')));
        if ($shortDesc !== '' && !preg_match('/^(dưới đây là|sau đây là|below are|here are)/iu', $shortDesc)) {
            return \Illuminate\Support\Str::limit($shortDesc, 120);
        }

        return __('app.updating');
    }
}
@endphp

@section('content')
<div class="page__content bg-light" style="min-height: 100vh; padding-top: 120px; padding-bottom: 50px;">
    <div class="container-fluid px-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-uppercase mb-1"><i class="fal fa-balance-scale me-2"></i>{{ __('app.compare_parallel_projects') }}</h3>
            </div>
            <div>
                <a href="{{ route('guest.dashboard') }}#project-interest" class="btn btn-outline-secondary me-2"><i class="fal fa-arrow-left me-1"></i>{{ __('app.back_to_dashboard') }}</a>
                <a href="{{ route('guest.compare.export_pdf', $session->id) }}" class="btn btn-success"><i class="fal fa-file-pdf me-1"></i>{{ __('app.export_pdf') }}</a>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <input type="text" id="session-name" class="form-control form-control-sm fw-bold border-0 bg-light" value="{{ $session->name }}" style="width: 300px;">
                    <button class="btn btn-sm btn-link text-decoration-none ms-2" onclick="saveNotes(this)"><i class="fal fa-save"></i> {{ __('app.save_session_name') }}</button>
                </div>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered mb-0" id="compare-table" style="table-layout: fixed; min-width: 1000px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 20%;" class="text-primary fw-bold text-uppercase align-middle">{{ __('app.standard_criteria_7') }} <br><button class="btn btn-sm btn-outline-primary mt-2" onclick="showAllCriteria()" id="btn-show-all" style="display:none;"><i class="fal fa-eye"></i> {{ __('app.show_all') }}</button></th>
                            @foreach($projects as $p)
                            <th class="p-3 text-center align-middle" style="width: {{ 80 / count($projects) }}%;">
                                <h5 class="fw-bold mb-1"><a href="{{ route('project_detail', ['slug' => $p->slug ?? 'untitled']) }}" target="_blank" class="text-dark">{{ $p->name }}</a></h5>
                                <small class="text-secondary">{{ $p->districts->pluck('name')->join(', ') }}</small>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <!-- TIÊU CHÍ 1: {{ __('app.criteria_1') }} -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-map-marker-alt me-2"></i>1. {{ __('app.criteria_1') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3 cursor-pointer" onclick="showCriteriaDetail('{{ __('app.criteria_1') }}', '{{ rawurlencode($p->name) }}', '{{ rawurlencode(formatCriteriaDetail($p->location_in_tour)) }}', '')">{{ $p->districts->pluck('name')->join(', ') }} <i class="fal fa-info-circle text-muted ms-1"></i></td>
                            @endforeach
                        </tr>

                        <!-- TIÊU CHÍ 2: {{ __('app.criteria_2') }} -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-expand-arrows me-2"></i>2. {{ __('app.criteria_2') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3 area-cell cursor-pointer" data-val="{{ $p->area ?? 0 }}" onclick="showCriteriaDetail('{{ __('app.criteria_2') }}', '{{ rawurlencode($p->name) }}', '{{ rawurlencode(formatCriteriaDetail($p->description)) }}', '')">
        {{ $p->area ? formatDecimalByLocale($p->area) . ' ' . ($p->unit_type_text ?? '') : __('app.updating') }} <i class="fal fa-info-circle text-muted ms-1"></i>
    </td>
                            @endforeach
                        </tr>

                        <!-- TIÊU CHÍ 3: {{ __('app.criteria_3') }} -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-file-contract me-2"></i>3. {{ __('app.criteria_3') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3 cursor-pointer" onclick="showCriteriaDetail('{{ __('app.criteria_3') }}', '{{ rawurlencode($p->name) }}', '{{ rawurlencode(formatCriteriaDetail($p->legal_description)) }}', '{{ $p->legal_file ? $p->legal_file : '' }}', '{{ $p->legal_access_levels ? $p->legal_access_levels : '' }}')">{{ formatLegalStatusSummary($p) }} <i class="fal fa-info-circle text-muted ms-1"></i></td>
                            @endforeach
                        </tr>

                        <!-- TIÊU CHÍ 4: {{ __('app.criteria_4') }} -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-money-bill me-2"></i>4. {{ __('app.criteria_4') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3 price-cell cursor-pointer" data-val="{{ $p->price ?? 0 }}" onclick="showCriteriaDetail('{{ __('app.criteria_4') }}', '{{ rawurlencode($p->name) }}', '{{ rawurlencode(formatCriteriaDetail($p->estimated_cost)) }}', '')">
        {{ $p->price ? formatDecimalByLocale($p->price, null, 0) . ' ' . __('app.billion_vnd') : __('app.updating') }} <i class="fal fa-info-circle text-muted ms-1"></i>
    </td>
                            @endforeach
                        </tr>

                        <!-- TIÊU CHÍ 5: Ngành nghề ưu tiên -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-industry me-2"></i>5. {{ __('app.criteria_5') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3">{{ $p->industry->name ?? __('app.updating') }}</td>
                            @endforeach
                        </tr>

                        <!-- TIÊU CHÍ 6: Tỷ lệ lấp đầy -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-chart-pie me-2"></i>6. {{ __('app.criteria_6') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3 occ-cell" data-val="{{ $p->has_occupancy_rate ? $p->occupancy_rate : 0 }}">
                                {{ $p->has_occupancy_rate && $p->occupancy_rate !== null ? $p->occupancy_rate . '%' : __('app.updating') }}
                            </td>
                            @endforeach
                        </tr>

                        <!-- TIÊU CHÍ 7: Loại dự án -->
                        <tr>
                            <td class="fw-bold bg-light align-middle text-secondary">
                                <i class="fal fa-building me-2"></i>7. {{ __('app.criteria_7') }}
                            <button class="btn btn-sm text-muted float-end" title="Ẩn tiêu chí này" onclick="hideCriteria(this)"><i class="fal fa-eye-slash"></i></button></td>
                            @foreach($projects as $p)
                            <td class="p-3">{{ $p->type->name ?? __('app.updating') }}</td>
                            @endforeach
                        </tr>
                        
                        <!-- GHI CHÚ CÁ NHÂN -->
                        <tr class="border-top border-2 border-primary">
                            <td class="fw-bold bg-light align-middle text-primary">
                                <i class="fal fa-pen me-2"></i>{{ __('app.my_notes') }}
                            </td>
                            @foreach($projects as $p)
                            <td class="p-2">
                                @php $noteText = isset($notes[$p->id]['general']) ? $notes[$p->id]['general']->note : ''; @endphp
                                <textarea class="form-control border-0 bg-light compare-note-input" 
                                          rows="3" 
                                          placeholder="{{ __('app.enter_personal_notes') }}" 
                                          data-project="{{ $p->id }}" 
                                          data-key="general">{{ $noteText }}</textarea>
                            </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
                <div class="p-3 bg-light text-end">
                    <button class="btn btn-primary px-4 text-white" onclick="saveNotes(this)"><i class="fal fa-save me-2"></i>{{ __('app.save_compare_session') }}</button>
                </div>
            </div>
        </div>

        <!-- NHẬN XÉT AI CHO TRANG SO SÁNH DỰ ÁN (v2 section 3.8) -->
        @php
            $aiCompareProjectIds = $projects->take(3)->pluck('id')->map(fn($id) => (int) $id)->values()->all();
            $isEnCompare = app()->getLocale() === 'en';
        @endphp
        @if(count($aiCompareProjectIds) >= 2)
        <div class="card shadow-sm border-0 rounded-3 mt-4" id="ai-compare-review-card">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold text-primary mb-0">
                        <i class="fas fa-robot me-2"></i>{{ $isEnCompare ? 'AI Comparison Review' : 'Nhận xét & Phân tích từ Trợ lý AI' }}
                    </h5>
                    @if(count($projects) > 3)
                        <small class="text-muted">{{ $isEnCompare ? 'AI review compares up to 3 projects (using the first 3 projects above).' : 'Trợ lý AI hỗ trợ nhận xét tối đa 3 dự án (đang phân tích 3 dự án đầu tiên).' }}</small>
                    @endif
                </div>
                <span class="badge bg-light text-secondary border" id="ai-compare-cache-badge" style="display:none;"></span>
            </div>
            <div class="card-body">
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-9">
                        <label for="ai-compare-needs" class="form-label small fw-semibold text-secondary mb-1">
                            {{ $isEnCompare ? 'Your investment needs (optional, max 500 chars)' : 'Nhu cầu đầu tư của bạn (tùy chọn, tối đa 500 ký tự)' }}
                        </label>
                        <input type="text" id="ai-compare-needs" maxlength="500" class="form-control"
                               placeholder="{{ $isEnCompare ? 'e.g. Need ~5 ha for electronics factory near airport...' : 'VD: Cần khoảng 5 ha đất làm nhà máy điện tử, gần sân bay...' }}">
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="button" class="btn btn-primary text-white" id="btn-run-ai-compare" onclick="runAiCompareReview()">
                            <i class="fas fa-magic me-1"></i>{{ $isEnCompare ? 'Analyze with AI' : 'Phân tích bằng AI' }}
                        </button>
                    </div>
                </div>

                <div id="ai-compare-loading" style="display:none;" class="text-center py-4 text-secondary">
                    <div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>
                    <span>{{ $isEnCompare ? 'AI is analyzing project profiles (takes ~5–8 seconds)...' : 'Trợ lý AI đang đối chiếu hồ sơ các dự án (mất khoảng 5–8 giây)...' }}</span>
                </div>

                <div id="ai-compare-error" style="display:none;" class="alert alert-warning mb-0"></div>

                <div id="ai-compare-result" style="display:none;">
                    <div class="alert alert-primary bg-opacity-10 border-primary-subtle mb-3">
                        <div class="fw-bold mb-1"><i class="fas fa-lightbulb me-1"></i>{{ $isEnCompare ? 'Summary' : 'Nhận xét tổng quan' }}</div>
                        <div id="ai-compare-summary"></div>
                    </div>
                    <div class="row g-3 mb-3" id="ai-compare-projects-grid"></div>
                    <div class="bg-light rounded p-3 border" id="ai-compare-diff-box" style="display:none;">
                        <div class="fw-bold text-dark mb-2"><i class="fas fa-exchange-alt me-1 text-primary"></i>{{ $isEnCompare ? 'Key Differences' : 'Điểm khác biệt chính' }}</div>
                        <ul class="mb-0 ps-3" id="ai-compare-differences"></ul>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal Chi Tiết Tiêu Chí -->
<div class="modal fade" id="criteriaDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-primary" id="modalCriteriaTitle">{{ __('app.criteria_detail') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold text-dark mb-2" id="modalProjectName"></h6>
                <div id="modalCriteriaContent" class="text-secondary mb-3" style="word-break: break-word;"></div>
                <div id="modalAttachment" style="display:none;" class="mt-3">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('bottom')
<script>
    const AI_COMPARE_PROJECT_IDS = @json($projects->take(3)->pluck('id')->map(fn($id) => (int) $id)->values()->all());
    const AI_COMPARE_LOCALE = @json(app()->getLocale() === 'en' ? 'en' : 'vi');

    function escapeCompareHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function runAiCompareReview() {
        if (!AI_COMPARE_PROJECT_IDS || AI_COMPARE_PROJECT_IDS.length < 2) return;
        const btn = document.getElementById('btn-run-ai-compare');
        const loading = document.getElementById('ai-compare-loading');
        const errBox = document.getElementById('ai-compare-error');
        const resBox = document.getElementById('ai-compare-result');
        const badge = document.getElementById('ai-compare-cache-badge');
        const needs = (document.getElementById('ai-compare-needs')?.value || '').trim();

        if (btn) btn.disabled = true;
        if (loading) loading.style.display = 'block';
        if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }
        if (resBox) resBox.style.display = 'none';
        if (badge) badge.style.display = 'none';

        try {
            const resp = await fetch('/chat/compare-review', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    project_ids: AI_COMPARE_PROJECT_IDS,
                    language: AI_COMPARE_LOCALE,
                    needs: needs || undefined
                })
            });

            const data = await resp.json().catch(() => ({}));
            if (!resp.ok) {
                throw new Error(data.detail || data.message || (AI_COMPARE_LOCALE === 'en' ? 'Unable to generate AI review right now.' : 'Hiện chưa tạo được nhận xét AI. Vui lòng thử lại sau.'));
            }

            document.getElementById('ai-compare-summary').textContent = data.summary || '';
            if (badge && data.cached) {
                badge.textContent = AI_COMPARE_LOCALE === 'en' ? 'Cached result' : 'Kết quả từ bộ nhớ đệm';
                badge.style.display = 'inline-block';
            }

            const grid = document.getElementById('ai-compare-projects-grid');
            grid.innerHTML = '';
            const colClass = (data.projects && data.projects.length === 2) ? 'col-md-6' : 'col-md-4';
            (data.projects || []).forEach(p => {
                const strengths = (p.strengths || []).map(s => `<li>${escapeCompareHtml(s)}</li>`).join('') || `<li class="text-muted">${AI_COMPARE_LOCALE === 'en' ? 'No data' : 'Chưa có dữ liệu'}</li>`;
                const limitations = (p.limitations || []).map(s => `<li>${escapeCompareHtml(s)}</li>`).join('') || `<li class="text-muted">${AI_COMPARE_LOCALE === 'en' ? 'None noted' : 'Không có ghi nhận'}</li>`;
                const missing = (p.missing || []).length
                    ? (p.missing || []).map(s => `<span class="badge bg-light text-secondary border me-1 mb-1">${escapeCompareHtml(s)}</span>`).join('')
                    : `<span class="text-muted small">${AI_COMPARE_LOCALE === 'en' ? 'Complete' : 'Đầy đủ'}</span>`;

                grid.insertAdjacentHTML('beforeend', `
                    <div class="${colClass}">
                        <div class="card h-100 border">
                            <div class="card-header bg-light fw-bold">
                                ${p.url ? `<a href="${escapeCompareHtml(p.url)}" target="_blank" rel="noopener" class="text-dark text-decoration-none">${escapeCompareHtml(p.name)}</a>` : escapeCompareHtml(p.name)}
                            </div>
                            <div class="card-body small">
                                <div class="fw-semibold text-success mb-1"><i class="fas fa-check-circle me-1"></i>${AI_COMPARE_LOCALE === 'en' ? 'Strengths' : 'Điểm mạnh'}</div>
                                <ul class="ps-3 mb-2">${strengths}</ul>
                                <div class="fw-semibold text-warning mb-1"><i class="fas fa-exclamation-circle me-1"></i>${AI_COMPARE_LOCALE === 'en' ? 'Limitations' : 'Hạn chế'}</div>
                                <ul class="ps-3 mb-2">${limitations}</ul>
                                <div class="fw-semibold text-secondary mb-1"><i class="fas fa-info-circle me-1"></i>${AI_COMPARE_LOCALE === 'en' ? 'Missing data' : 'Hồ sơ chưa có'}</div>
                                <div>${missing}</div>
                            </div>
                        </div>
                    </div>
                `);
            });

            const diffBox = document.getElementById('ai-compare-diff-box');
            const diffList = document.getElementById('ai-compare-differences');
            diffList.innerHTML = '';
            if (Array.isArray(data.differences) && data.differences.length > 0) {
                data.differences.forEach(d => {
                    diffList.insertAdjacentHTML('beforeend', `<li class="mb-1">${escapeCompareHtml(d)}</li>`);
                });
                diffBox.style.display = 'block';
            } else {
                diffBox.style.display = 'none';
            }

            if (resBox) resBox.style.display = 'block';
        } catch (err) {
            if (errBox) {
                errBox.textContent = err.message || 'Lỗi kết nối Trợ lý AI.';
                errBox.style.display = 'block';
            }
        } finally {
            if (loading) loading.style.display = 'none';
            if (btn) btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        highlightBestWorst('.area-cell', true); // Area: higher is better
        highlightBestWorst('.occ-cell', true);  // Occupancy: higher is better
        highlightBestWorst('.price-cell', true); // Price/Capital: lower is better
    });

    function highlightBestWorst(selector, higherIsBetter) {
        const cells = document.querySelectorAll(selector);
        let values = [];
        let validCells = [];
        
        cells.forEach(cell => {
            const val = parseFloat(cell.getAttribute('data-val'));
            if (val > 0) {
                values.push(val);
                validCells.push(cell);
            }
        });

        if (values.length < 2) return;

        const max = Math.max(...values);
        const min = Math.min(...values);

        validCells.forEach(cell => {
            const val = parseFloat(cell.getAttribute('data-val'));
            if (val === max) {
                if(higherIsBetter) cell.classList.add('bg-success', 'text-white', 'fw-bold');
                else cell.classList.add('bg-danger', 'text-white', 'fw-bold');
            }
            if (val === min) {
                if(!higherIsBetter) cell.classList.add('bg-success', 'text-white', 'fw-bold');
                else cell.classList.add('bg-danger', 'text-white', 'fw-bold');
            }
        });
    }

    function saveNotes(btn) {
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Đang lưu...';
        btn.disabled = true;

        const name = document.getElementById('session-name').value;
        const notes = {};

        document.querySelectorAll('.compare-note-input').forEach(input => {
            const projectId = input.getAttribute('data-project');
            const key = input.getAttribute('data-key');
            if (!notes[projectId]) notes[projectId] = {};
            notes[projectId][key] = input.value;
        });

        fetch('{{ route('guest.compare.notes.save', $session->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ name: name, notes: notes })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire('Thành công', 'Đã lưu thành công phiên so sánh!', 'success');
            } else {
                Swal.fire('Thất bại', 'Có lỗi xảy ra, vui lòng thử lại sau.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Lỗi mạng', 'Không thể kết nối máy chủ!', 'error');
        })
        .finally(() => {
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        });
    }
    function hideCriteria(btn) {
        btn.closest('tr').style.display = 'none';
        document.getElementById('btn-show-all').style.display = 'inline-block';
    }

    function showAllCriteria() {
        document.querySelectorAll('#compare-table tbody tr').forEach(tr => {
            tr.style.display = '';
        });
        document.getElementById('btn-show-all').style.display = 'none';
    }

    function promptLoginForDoc() {
        Swal.fire({
            title: '{{ __('app.access_login_required') }}',
            text: '{{ __('app.login_to_view_doc') }}',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: '{{ __('app.login') }}',
            cancelButtonText: '{{ __('app.cancel') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var myModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('md-sign-in'));
                    if (myModal) myModal.show();
                } else {
                    $('#md-sign-in').modal('show');
                }
            }
        });
    }

    function showCriteriaDetail(title, projectName, content, attachmentUrl, attachmentAccessLevels = '') {
        document.getElementById('modalCriteriaTitle').innerText = title;
        document.getElementById('modalProjectName').innerText = decodeURIComponent(projectName);
        document.getElementById('modalCriteriaContent').innerHTML = content ? decodeURIComponent(content) : 'Không có thông tin chi tiết.';
        
        const attachDiv = document.getElementById('modalAttachment');
        attachDiv.innerHTML = ''; // Clear previous
        if (attachmentUrl) {
            let files = attachmentUrl.split(';');
            let accessLevels = attachmentAccessLevels ? attachmentAccessLevels.split(';') : [];
            let isGuestLoggedIn = @json(auth('guest')->check());
            let investorType = @json(auth('guest')->check() ? auth('guest')->user()->investor_type : null);
            let isOrgOrFdi = isGuestLoggedIn && (investorType === 'organization' || investorType === 'fdi');

            files.forEach((file, index) => {
                if (file.trim() === '') return;
                let href = file.trim();
                if (href.startsWith('/')) {
                    href = window.location.origin + href;
                }
                let level = (accessLevels[index] || 'public').trim();

                let badgeHtml = '';
                let btnHtml = '';

                if (level === 'public') {
                    badgeHtml = '<span class="badge bg-success ms-1">{{ __('app.access_public') }}</span>';
                    btnHtml = '<a href="' + href + '" class="btn btn-sm btn-outline-success me-2 mb-2" target="_blank"><i class="fal fa-globe-americas me-1"></i>{{ __('app.download_doc') }} ' + (index + 1) + ' ' + badgeHtml + '</a>';
                } else if (level === 'login_required') {
                    badgeHtml = '<span class="badge bg-warning text-dark ms-1">{{ __('app.access_login_required') }}</span>';
                    if (isGuestLoggedIn) {
                        btnHtml = '<a href="' + href + '" class="btn btn-sm btn-outline-success me-2 mb-2" target="_blank"><i class="fal fa-download me-1"></i>{{ __('app.download_doc') }} ' + (index + 1) + ' ' + badgeHtml + '</a>';
                    } else {
                        btnHtml = '<a href="#" onclick="promptLoginForDoc(); return false;" class="btn btn-sm btn-outline-warning text-dark me-2 mb-2"><i class="fal fa-lock me-1"></i>{{ __('app.download_doc') }} ' + (index + 1) + ' ' + badgeHtml + '</a>';
                    }
                } else {
                    badgeHtml = '<span class="badge bg-danger ms-1">{{ __('app.access_internal') }}</span>';
                    if (isOrgOrFdi) {
                        btnHtml = '<a href="' + href + '" class="btn btn-sm btn-outline-success me-2 mb-2" target="_blank"><i class="fal fa-download me-1"></i>{{ __('app.download_doc') }} ' + (index + 1) + ' ' + badgeHtml + '</a>';
                    } else {
                        btnHtml = '<a href="#" onclick="Swal.fire(\'{{ __('app.access_denied') }}\', \'{{ __('app.internal_doc_warning') }}\', \'warning\'); return false;" class="btn btn-sm btn-outline-secondary me-2 mb-2"><i class="fal fa-lock me-1"></i>{{ __('app.download_doc') }} ' + (index + 1) + ' ' + badgeHtml + '</a>';
                    }
                }

                attachDiv.innerHTML += btnHtml;
            });
            attachDiv.style.display = 'block';
        } else {
            attachDiv.style.display = 'none';
        }
        
        new bootstrap.Modal(document.getElementById('criteriaDetailModal')).show();
    }
</script>
<style>.cursor-pointer { cursor: pointer; transition: background-color 0.2s; } .cursor-pointer:hover { background-color: rgba(0,0,0,0.03); }</style>
@endpush
