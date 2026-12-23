<?php

namespace App\Http\Requests\Guest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:guests,email',
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'investor_type' => 'required|in:individual,organization,fdi',
            'interested_sectors' => 'nullable|array',
            'organization_name' => 'required_if:investor_type,organization,fdi|nullable|string|max:255',
            'tax_code' => 'required_if:investor_type,organization,fdi|nullable|string|max:50',
            'identification_number' => 'nullable|string|max:20|min:6',
            'nation_id' => 'nullable|exists:nations,id',
            'privacy_consent' => 'accepted',
            'website_url' => 'nullable|max:0',
        ];
    }

    public function messages()
    {
        $isEn = app()->getLocale() === 'en';
        return [
            'name.required' => $isEn ? 'Please enter your full name.' : 'Vui lòng nhập họ tên.',
            'name.string' => __('validation.fields.name.string'),
            'name.max' => __('validation.fields.name.max'),
            'email.required' => $isEn ? 'Please enter your email address.' : 'Vui lòng nhập địa chỉ email.',
            'email.email' => $isEn ? 'Invalid email format.' : 'Địa chỉ email không đúng định dạng.',
            'email.unique' => $isEn ? 'This email address is already registered.' : 'Địa chỉ thư điện tử này đã được đăng ký.',
            'password.required' => $isEn ? 'Please enter a password.' : 'Vui lòng nhập mật khẩu.',
            'password.string' => __('validation.fields.password.string'),
            'password.min' => $isEn ? 'Password must be at least 8 characters and include uppercase, lowercase, number and special character.' : 'Mật khẩu phải có ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường, chữ số và ký tự đặc biệt.',
            'investor_type.required' => $isEn ? 'Please select an investor type.' : 'Vui lòng chọn loại nhà đầu tư.',
            'investor_type.in' => $isEn ? 'Invalid investor type.' : 'Loại nhà đầu tư không hợp lệ.',
            'organization_name.required_if' => $isEn ? 'Please enter organization / company name.' : 'Vui lòng nhập tên tổ chức/doanh nghiệp.',
            'tax_code.required_if' => $isEn ? 'Please enter business tax code.' : 'Vui lòng nhập mã số thuế.',
            'privacy_consent.accepted' => $isEn ? 'You must agree to the personal data processing notice.' : 'Vui lòng đồng ý với thông báo xử lý dữ liệu cá nhân trước khi đăng ký.',
            'website_url.max' => $isEn ? 'Invalid automated submission detected.' : 'Phát hiện gửi biểu mẫu tự động không hợp lệ.',
        ];
    }
}
