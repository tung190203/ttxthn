@extends('frontend.index')

@section('content')
    <div class="page__content">
        <!-- main content-->
        <article class="banner">
            <div class="banner__breadcrumb">
                <nav>
                    <div class="container">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"></li>
                        </ol>
                    </div>
                </nav>
            </div>
            <img class="banner__bg" src="{{ asset('images/thong-tin-chung-banner.jpg') }}" alt=""/>
            <div class="banner__title">{{ __('app.contact') }}</div>
        </article>
        <section class="pt-40 pb-40">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="bg-white p-5 rounded shadow-sm">
                            <h2 class="mb-4 text-primary">{{ __('app.contact') }}</h2>

                            @if(session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif

                            @if(session('warning'))
                                <div class="alert alert-warning">
                                    {{ session('warning') }}
                                </div>
                            @endif

                            @if(session('error'))
                                <div class="alert alert-danger">
                                    {{ session('error') }}
                                </div>
                            @endif

                            <form action="{{route('contact')}}" method="POST" id="frontendContactForm">
                                @csrf
                                <input type="hidden" name="submission_token" value="{{ $submissionToken ?? '' }}">
                                <div class="mb-3">
                                    <label for="name" class="form-label">{{ __('app.full_name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" required
                                           class="form-control @error('name') is-invalid @enderror"
                                           placeholder="{{ __('app.input_full_name') }}" value="{{ old('name', Auth::guard('guest')->check() ? Auth::guard('guest')->user()->name : '') }}">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">{{ __('app.email_address') }} <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" required
                                           class="form-control @error('email') is-invalid @enderror"
                                           placeholder="you@example.com" value="{{ old('email', request('email') ?? (Auth::guard('guest')->check() ? Auth::guard('guest')->user()->email : '')) }}">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="phone" class="form-label">{{ __('app.phone_number') }}</label>
                                    <input type="text" name="phone" id="phone"
                                           class="form-control @error('phone') is-invalid @enderror"
                                           placeholder="{{ __('app.input_phone_number') }}" value="{{ old('phone', Auth::guard('guest')->check() ? Auth::guard('guest')->user()->phone : '') }}">
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="project_industry_id" class="form-label">{{ __('app.fields_of_interest') }}</label>
                                    <select name="project_industry_id" id="project_industry_id" class="form-select @error('project_industry_id') is-invalid @enderror">
                                        <option value="">-- {{ __('app.choice_fields') }} --</option>
                                        @foreach ($project_industries as $industries)
                                            <option value="{{ $industries->id }}" {{ old('project_industry_id') == $industries->id ? 'selected' : '' }}>{{ $industries->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('project_industry_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="message" class="form-label">{{ __('app.note') }} <span class="text-danger">*</span></label>
                                    <textarea name="message" id="message" rows="4" required
                                              class="form-control @error('message') is-invalid @enderror"
                                              placeholder="{{ __('app.what_are_you_interested_in') }}">{{ old('message') }}</textarea>
                                    <div class="invalid-feedback" id="contactMessageClientError">
                                        @error('message'){{ $message }}@enderror
                                    </div>
                                </div>

                                <button type="submit" id="frontendContactSubmitBtn" class="btn btn-primary text-white">
                                    {{ __('app.sent_contact') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('bottom')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('frontendContactForm');
    const submitBtn = document.getElementById('frontendContactSubmitBtn');
    const messageEl = document.getElementById('message');
    const messageErrEl = document.getElementById('contactMessageClientError');
    if (!form || !submitBtn) return;

    // Prefill from AI Chatbot contact_form action (v2 section 3.9 - dùng localStorage để đọc được khi mở tab noopener)
    try {
        const rawPrefill = localStorage.getItem('ttxt_ai_contact_prefill') || sessionStorage.getItem('ttxt_ai_contact_prefill');
        if (rawPrefill) {
            const prefill = JSON.parse(rawPrefill);
            localStorage.removeItem('ttxt_ai_contact_prefill');
            sessionStorage.removeItem('ttxt_ai_contact_prefill');
            const nameEl = document.getElementById('name');
            const emailEl = document.getElementById('email');
            const phoneEl = document.getElementById('phone');
            const indEl = document.getElementById('project_industry_id');
            if (prefill.name && nameEl && !nameEl.value) nameEl.value = prefill.name;
            if (prefill.email && emailEl && !emailEl.value) emailEl.value = prefill.email;
            if (prefill.phone && phoneEl && !phoneEl.value) phoneEl.value = prefill.phone;
            if (prefill.project_industry_id && indEl) indEl.value = String(prefill.project_industry_id);
            if (prefill.message && messageEl && !messageEl.value) messageEl.value = prefill.message;

            const notice = document.createElement('div');
            notice.className = 'alert alert-info py-2 px-3 mb-3 small';
            notice.innerHTML = '<i class="fas fa-robot me-1"></i> Thông tin nhu cầu đã được điền sẵn từ Trợ lý AI. Vui lòng kiểm tra, bổ sung và bấm gửi.';
            form.parentNode.insertBefore(notice, form);
        }
    } catch (e) {}

    const originalBtnHtml = submitBtn.innerHTML;
    let isSubmitting = false;

    if (messageEl) {
        messageEl.addEventListener('input', function () {
            if (messageEl.value.trim() !== '') {
                messageEl.classList.remove('is-invalid');
            }
        });
    }

    form.addEventListener('submit', function (e) {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }

        if (messageEl && messageEl.value.trim() === '') {
            e.preventDefault();
            messageEl.classList.add('is-invalid');
            if (messageErrEl) {
                messageErrEl.textContent = @json(__('app.contact_message_required'));
            }
            messageEl.focus();
            return;
        }

        isSubmitting = true;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ' + @json(__('app.contact_sending'));
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            isSubmitting = false;
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
        }
    });
});
</script>
@endpush
