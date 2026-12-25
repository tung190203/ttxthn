@extends('backend.index')

@section('title')
    {{ $pageTitle ?? 'Cấu hình Chatbot AI GĐ2' }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('backend_chatbot_overview') }}">Cấu hình Chatbot</a></li>
    <li class="breadcrumb-item active">{{ $pageTitle ?? 'Giai đoạn 2' }}</li>
@endsection

@section('content')
<section class="content">
    <div class="container-fluid" id="chatbot-v2-root"
         data-tab="{{ $tab }}"
         data-can-manager="{{ $canApproveManager ? '1' : '0' }}"
         data-can-leader="{{ $canApproveLeader ? '1' : '0' }}">

        {{-- 1. KỊCH BẢN THEO TRANG (4.11) --}}
        @if($tab === 'page_scenarios')
        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold"><i class="fas fa-sitemap mr-2"></i>Kịch bản hội thoại theo trang (Trang chủ / Trang dự án / VR Tour)</h3>
                <button class="btn btn-sm btn-outline-secondary" id="v2-reload-scenarios"><i class="fas fa-sync-alt mr-1"></i>Tải lại</button>
            </div>
            <div class="card-body">
                <div class="alert alert-info py-2 small">
                    <i class="fas fa-info-circle mr-1"></i>
                    Dùng <code>{project}</code> trong lời chào để tự chèn tên dự án. Ở trang dự án / VR Tour, để trống câu gợi ý nếu muốn hệ thống tự gợi ý theo hồ sơ dự án. Có thể <strong>Lưu áp dụng ngay</strong> hoặc <strong>Lưu bản nháp</strong> (chỉ sandbox thấy) để kiểm thử trước.
                </div>
                <div id="v2-scenarios-container" class="text-center py-4"><div class="spinner-border text-primary"></div></div>
            </div>
        </div>
        @endif

        {{-- 2. GIÁM SÁT CHẤT LƯỢNG TRẢ LỜI & DANH SÁCH CẦN CẢI THIỆN (4.13) --}}
        @if($tab === 'quality')
        <div class="card card-outline card-primary">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
                <h3 class="card-title font-weight-bold"><i class="fas fa-clipboard-check mr-2"></i>Giám sát chất lượng trả lời &amp; Cần cải thiện</h3>
                <div class="form-inline" style="gap:6px;">
                    <input type="month" class="form-control form-control-sm" id="v2-quality-month" value="{{ now()->format('Y-m') }}">
                    <select class="form-control form-control-sm" id="v2-quality-scope">
                        <option value="real">Người dùng thật (real)</option>
                        <option value="all">Tất cả (all)</option>
                    </select>
                    <button class="btn btn-sm btn-primary" id="v2-quality-reload"><i class="fas fa-sync-alt mr-1"></i>Xem báo cáo</button>
                </div>
            </div>
            <div class="card-body">
                <div id="v2-quality-metrics" class="mb-4 text-center py-3"><div class="spinner-border text-primary"></div></div>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#v2-q-review-pane">Câu cần rà soát tự động</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v2-q-improve-pane">Danh sách cần cải thiện</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="v2-q-review-pane">
                        <div class="form-inline mb-3" style="gap:6px;">
                            <select class="form-control form-control-sm" id="v2-quality-reason">
                                <option value="">-- Tất cả lý do --</option>
                                <option value="negative_feedback">Đánh giá tiêu cực</option>
                                <option value="no_data">Chưa có dữ liệu</option>
                                <option value="blocked">Bị chặn (Blacklist)</option>
                                <option value="error">Lỗi AI</option>
                                <option value="no_tool">Không tra cứu dữ liệu (rủi ro bịa)</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" id="v2-quality-review-filter">Lọc</button>
                        </div>
                        <div id="v2-quality-review-table"></div>
                    </div>
                    <div class="tab-pane fade" id="v2-q-improve-pane">
                        <div class="form-inline mb-3" style="gap:6px;">
                            <select class="form-control form-control-sm" id="v2-imp-status">
                                <option value="">-- Tất cả trạng thái --</option>
                                <option value="open">Cần sửa (open)</option>
                                <option value="done">Đã xong (done)</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" id="v2-imp-reload">Tải lại</button>
                        </div>
                        <div id="v2-quality-improvements-table"></div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- 3. BÁO CÁO TUẦN CHO LÃNH ĐẠO (4.14) --}}
        @if($tab === 'weekly_reports')
        <div class="row">
            <div class="col-lg-5">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-envelope-open-text mr-2"></i>Cấu hình gửi báo cáo tuần (Thứ 2, 08:00)</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="v2-weekly-enabled">
                                <label class="custom-control-label font-weight-bold" for="v2-weekly-enabled">Bật tự động gửi báo cáo hàng tuần</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold small">Danh sách email người nhận (mỗi dòng 1 email)</label>
                            <textarea class="form-control" id="v2-weekly-recipients" rows="5" placeholder="lanhdao@hanoi.gov.vn&#10;quanly@hanoi.gov.vn"></textarea>
                        </div>
                        <div class="d-flex flex-wrap" style="gap:8px;">
                            <button class="btn btn-primary btn-sm" id="v2-weekly-save"><i class="fas fa-save mr-1"></i>Lưu cấu hình</button>
                            <button class="btn btn-outline-success btn-sm" id="v2-weekly-send-now"><i class="fas fa-paper-plane mr-1"></i>Gửi ngay tới người nhận</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card card-outline card-info">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold"><i class="fas fa-eye mr-2"></i>Xem trước nội dung báo cáo tuần</h3>
                        <div class="form-inline" style="gap:6px;">
                            <input type="date" class="form-control form-control-sm" id="v2-weekly-dateto">
                            <button class="btn btn-sm btn-outline-primary" id="v2-weekly-preview-noai">Xem nhanh</button>
                            <button class="btn btn-sm btn-info" id="v2-weekly-preview-ai">Xem kèm tóm tắt AI</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="v2-weekly-preview-box" class="text-muted small">Bấm "Xem nhanh" hoặc "Xem kèm tóm tắt AI" để tải báo cáo tuần gần nhất.</div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- 4. THỐNG KÊ NGUỒN ĐƯỢC TRÍCH DẪN (4.6 /stats/citations) --}}
        @if($tab === 'citations')
        <div class="card card-outline card-primary">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
                <h3 class="card-title font-weight-bold"><i class="fas fa-quote-right mr-2"></i>Thống kê nguồn được AI trích dẫn</h3>
                <div class="form-inline" style="gap:6px;">
                    <input type="date" class="form-control form-control-sm" id="v2-cit-from" value="{{ now()->subDays(30)->format('Y-m-d') }}">
                    <span>đến</span>
                    <input type="date" class="form-control form-control-sm" id="v2-cit-to" value="{{ now()->format('Y-m-d') }}">
                    <button class="btn btn-sm btn-primary" id="v2-cit-reload"><i class="fas fa-sync-alt mr-1"></i>Tải</button>
                </div>
            </div>
            <div class="card-body">
                <div id="v2-citations-container" class="text-center py-4"><div class="spinner-border text-primary"></div></div>
            </div>
        </div>
        @endif

        {{-- 5. CHU KỲ CẢI TIẾN & TRIỂN KHAI MODEL AI (4.15 & 4.17) --}}
        @if($tab === 'model_cycle')
        <div class="card card-outline card-primary">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active font-weight-bold" data-toggle="tab" href="#v2-mc-rollout"><i class="fas fa-rocket mr-1"></i>Triển khai Model &amp; Duyệt 2 cấp</a></li>
                    <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#v2-mc-evals"><i class="fas fa-vial mr-1"></i>Đánh giá bộ 100 câu hỏi chuẩn</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    {{-- 4.15 Rollout --}}
                    <div class="tab-pane fade show active" id="v2-mc-rollout">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="card border">
                                    <div class="card-header bg-light font-weight-bold">Trạng thái Model &amp; Điều chỉnh tỷ lệ %</div>
                                    <div class="card-body">
                                        <div id="v2-rollout-info" class="mb-3 small text-muted">Đang tải...</div>
                                        <div class="form-row">
                                            <div class="col-md-7 form-group">
                                                <label class="small font-weight-bold">Model ứng viên (để trống = bỏ ứng viên)</label>
                                                <input type="text" class="form-control form-control-sm" id="v2-rollout-candidate" placeholder="VD: gpt-6.1-terra">
                                            </div>
                                            <div class="col-md-5 form-group">
                                                <label class="small font-weight-bold">Tỷ lệ % phiên (0–100)</label>
                                                <input type="number" class="form-control form-control-sm" id="v2-rollout-percent" min="0" max="100" value="0">
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap" style="gap:8px;">
                                            <button class="btn btn-primary btn-sm" id="v2-rollout-save"><i class="fas fa-save mr-1"></i>Lưu cấu hình</button>
                                            <button class="btn btn-danger btn-sm" id="v2-rollout-rollback"><i class="fas fa-undo mr-1"></i>Quay lui ngay (0%)</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="card border">
                                    <div class="card-header bg-light font-weight-bold">Gửi yêu cầu phê duyệt 2 cấp (Quản lý → Lãnh đạo)</div>
                                    <div class="card-body">
                                        <div class="form-row">
                                            <div class="col-md-4 form-group">
                                                <label class="small font-weight-bold">Mã lần đánh giá (eval_run_id)</label>
                                                <input type="number" class="form-control form-control-sm" id="v2-approval-eval-id" min="1" placeholder="VD: 12">
                                            </div>
                                            <div class="col-md-8 form-group">
                                                <label class="small font-weight-bold">Ghi chú đề xuất</label>
                                                <input type="text" class="form-control form-control-sm" id="v2-approval-note" placeholder="VD: Kết quả đạt 94/100, độ trễ giảm 20%">
                                            </div>
                                        </div>
                                        <button class="btn btn-success btn-sm" id="v2-approval-submit"><i class="fas fa-paper-plane mr-1"></i>Gửi duyệt 2 cấp</button>
                                        <div class="small text-muted mt-2">
                                            Quyền duyệt của tài khoản hiện tại:
                                            <span class="badge {{ $canApproveManager ? 'badge-success' : 'badge-secondary' }}">Cấp 1: Quản lý</span>
                                            <span class="badge {{ $canApproveLeader ? 'badge-success' : 'badge-secondary' }}">Cấp 2: Lãnh đạo</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h6 class="font-weight-bold mt-3">Danh sách yêu cầu duyệt Model</h6>
                        <div id="v2-rollout-approvals-table" class="mb-4"></div>

                        <h6 class="font-weight-bold">So sánh chỉ số thực tế theo Model (7 ngày gần nhất)</h6>
                        <div id="v2-rollout-compare-table"></div>
                    </div>

                    {{-- 4.17 Evals --}}
                    <div class="tab-pane fade" id="v2-mc-evals">
                        <div class="bg-light p-3 rounded border mb-3 d-flex flex-wrap align-items-center justify-content-between" style="gap:10px;">
                            <div class="form-inline" style="gap:8px;">
                                <input type="text" class="form-control form-control-sm" id="v2-eval-model" placeholder="Model cần test (trống = mặc định)" style="width:240px;">
                                <button class="btn btn-primary btn-sm" id="v2-eval-start"><i class="fas fa-play mr-1"></i>Chạy đánh giá 100 câu</button>
                                <button class="btn btn-outline-secondary btn-sm" id="v2-eval-reload"><i class="fas fa-sync-alt"></i></button>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="v2-eval-nightly">
                                <label class="custom-control-label small font-weight-bold" for="v2-eval-nightly">Tự động chạy 01:00 hằng đêm</label>
                            </div>
                        </div>

                        <div class="bg-light p-2 rounded border mb-3 form-inline" style="gap:8px;">
                            <span class="small font-weight-bold">So sánh 2 lần chạy:</span>
                            <input type="number" class="form-control form-control-sm" id="v2-eval-base" placeholder="ID gốc (base)" style="width:130px;">
                            <input type="number" class="form-control form-control-sm" id="v2-eval-cand" placeholder="ID mới (candidate)" style="width:150px;">
                            <button class="btn btn-sm btn-info" id="v2-eval-compare-btn"><i class="fas fa-balance-scale mr-1"></i>So sánh</button>
                        </div>
                        <div id="v2-eval-compare-result" class="mb-3"></div>

                        <div id="v2-eval-runs-table"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal xem chi tiết 100 câu hỏi đánh giá (Mục 4.17) -->
        <div class="modal fade" id="v2EvalDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold" id="v2-eval-modal-title">Chi tiết lần chạy đánh giá</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
                            <div id="v2-eval-modal-summary" class="small text-muted"></div>
                            <select class="form-control form-control-sm" id="v2-eval-case-filter" style="width:170px;">
                                <option value="all">Tất cả câu</option>
                                <option value="failed">Chỉ câu chưa đạt</option>
                                <option value="passed">Chỉ câu đạt</option>
                            </select>
                        </div>
                        <div id="v2-eval-modal-cases" style="max-height:65vh;overflow-y:auto;"></div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- 6. KHO THỦ TỤC HÀNH CHÍNH (4.18) --}}
        @if($tab === 'procedures')
        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold"><i class="fas fa-file-excel mr-2 text-success"></i>Kho thủ tục hành chính AI</h3>
                <a href="/backend/chatbot-admin/procedures/export" target="_blank" class="btn btn-success btn-sm">
                    <i class="fas fa-download mr-1"></i>Tải file Excel hiện tại (File mẫu)
                </a>
            </div>
            <div class="card-body">
                <div id="v2-proc-status" class="mb-4 text-center py-3"><div class="spinner-border text-primary"></div></div>

                <div class="bg-light p-4 rounded border">
                    <h6 class="font-weight-bold mb-2">Cập nhật kho thủ tục từ file Excel (.xlsx, tối đa 5MB)</h6>
                    <p class="small text-muted mb-3">
                        Quy trình an toàn 2 bước: (1) Tải file hiện tại về điền bổ sung (giữ nguyên tên sheet và cột Mã) → (2) Chọn file bấm <strong>Xem trước thay đổi (Dry-run)</strong> → kiểm tra bảng thay đổi rồi bấm <strong>Áp dụng vào kho AI</strong>.
                    </p>
                    <div class="form-inline" style="gap:10px;">
                        <input type="file" id="v2-proc-file" accept=".xlsx" class="form-control-file">
                        <button class="btn btn-info btn-sm" id="v2-proc-dryrun"><i class="fas fa-search mr-1"></i>1. Xem trước thay đổi</button>
                        <button class="btn btn-primary btn-sm" id="v2-proc-apply" disabled><i class="fas fa-check-circle mr-1"></i>2. Áp dụng vào kho AI</button>
                    </div>
                    <div id="v2-proc-preview" class="mt-3"></div>
                </div>
            </div>
        </div>
        @endif

        {{-- 7. LỊCH SỬ CẤU HÌNH & BẢN NHÁP (4.12 & 4.16) --}}
        @if($tab === 'config_history')
        <div class="card card-outline card-primary">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active font-weight-bold" data-toggle="tab" href="#v2-ch-history"><i class="fas fa-history mr-1"></i>Lịch sử thay đổi &amp; Khôi phục</a></li>
                    <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#v2-ch-drafts"><i class="fas fa-flask mr-1"></i>Cấu hình nháp (Sandbox)</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="v2-ch-history">
                        <div class="form-inline mb-3" style="gap:8px;">
                            <select class="form-control form-control-sm" id="v2-ch-scope">
                                <option value="">-- Tất cả phạm vi --</option>
                                <option value="prompt">Câu thoại bot (prompt)</option>
                                <option value="blacklist_keyword">Từ khóa chặn (blacklist_keyword)</option>
                                <option value="blacklist_refusal">Câu từ chối (blacklist_refusal)</option>
                                <option value="page_scenario">Kịch bản trang (page_scenario)</option>
                                <option value="model_rollout">Triển khai model (model_rollout)</option>
                                <option value="knowledge">Tài liệu nội bộ (knowledge)</option>
                            </select>
                            <button class="btn btn-sm btn-primary" id="v2-ch-reload"><i class="fas fa-sync-alt mr-1"></i>Lọc</button>
                        </div>
                        <div id="v2-ch-table"></div>
                    </div>
                    <div class="tab-pane fade" id="v2-ch-drafts">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small text-muted">Bản nháp chỉ áp dụng cho key sandbox để kiểm thử trước khi áp dụng cho người dùng thật.</span>
                            <button class="btn btn-success btn-sm" id="v2-drafts-apply-all"><i class="fas fa-check-double mr-1"></i>Áp dụng tất cả bản nháp</button>
                        </div>
                        <div id="v2-drafts-table"></div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- 8. EMAIL CẢNH BÁO SỰ CỐ AI (4.10) --}}
        @if($tab === 'alert_emails')
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-bell mr-2 text-warning"></i>Cấu hình Email cảnh báo sự cố LLM &amp; Tài liệu sắp hết hạn</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="small font-weight-bold text-muted">Email mặc định từ cấu hình máy chủ (chỉ đọc)</label>
                            <div id="v2-alert-env" class="p-2 bg-light rounded border small text-muted">Đang tải...</div>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Email quản trị bổ sung (mỗi dòng 1 địa chỉ email)</label>
                            <textarea class="form-control" id="v2-alert-custom" rows="5" placeholder="admin@hanoi.gov.vn&#10;it@hanoi.gov.vn"></textarea>
                        </div>
                        <div class="d-flex flex-wrap" style="gap:8px;">
                            <button class="btn btn-primary btn-sm" id="v2-alert-save"><i class="fas fa-save mr-1"></i>Lưu danh sách</button>
                            <button class="btn btn-outline-info btn-sm" id="v2-alert-test"><i class="fas fa-paper-plane mr-1"></i>Gửi email test</button>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="alert alert-light border">
                            <h6 class="font-weight-bold"><i class="fas fa-list-check mr-1 text-primary"></i>Danh sách thực nhận (effective)</h6>
                            <div id="v2-alert-effective" class="small text-muted">—</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

    </div>
</section>
@endsection

@section('script')
<script src="{{ asset('backend_assets/js/chatbot-admin-v2.js') }}?v={{ time() }}"></script>
@endsection
