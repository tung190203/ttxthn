<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Nhà đầu tư mới đăng ký tài khoản</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family: Arial, Helvetica, sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8; padding:30px 0;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 6px 20px rgba(0,0,0,0.08);">

                <!-- Header -->
                <tr>
                    <td style="background:#0d6efd; padding:24px; text-align:center;">
                        <h2 style="margin:0; color:#ffffff; font-size:22px;">
                            Nhà đầu tư mới đăng ký tài khoản
                        </h2>
                        <p style="margin:6px 0 0; color:#dbeafe; font-size:14px;">
                            Bản đồ Đầu tư Hà Nội - Thông báo phê duyệt
                        </p>
                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding:30px; line-height:1.6; color:#333333; font-size:15px;">
                        <p>Xin chào Quản trị viên,</p>

                        <p>Hệ thống <strong>Bản đồ Đầu tư Hà Nội</strong> vừa ghi nhận một tài khoản Nhà đầu tư mới đăng ký. Vui lòng kiểm tra thông tin và xem xét phê duyệt tài khoản trên CMS.</p>

                        @php
                            $typeLabels = [
                                'individual' => 'Cá nhân',
                                'organization' => 'Tổ chức / Doanh nghiệp',
                                'fdi' => 'Nhà đầu tư FDI',
                            ];
                            $typeLabel = $typeLabels[$guest->investor_type] ?? ($guest->investor_type ?? 'Cá nhân');
                        @endphp

                        <div style="margin:20px 0; padding:16px; background:#f8f9fb; border-left:4px solid #0d6efd; border-radius:4px; font-size:14px;">
                            <strong>Thông tin nhà đầu tư:</strong><br>
                            • <strong>Họ tên:</strong> {{ $guest->name }}<br>
                            • <strong>Email:</strong> <a href="mailto:{{ $guest->email }}" style="color:#0d6efd; text-decoration:none;">{{ $guest->email }}</a><br>
                            @if(!empty($guest->phone))
                            • <strong>Số điện thoại:</strong> {{ $guest->phone }}<br>
                            @endif
                            • <strong>Loại nhà đầu tư:</strong> {{ $typeLabel }}<br>
                            @if(!empty($guest->organization_name))
                            • <strong>Tổ chức / Doanh nghiệp:</strong> {{ $guest->organization_name }}<br>
                            @endif
                            @if(!empty($guest->tax_code))
                            • <strong>Mã số thuế:</strong> {{ $guest->tax_code }}<br>
                            @endif
                            @if(!empty($guest->identification_number))
                            • <strong>Số giấy tờ:</strong> {{ $guest->identification_number }}<br>
                            @endif
                            • <strong>Trạng thái hiện tại:</strong> <span style="color:#d97706; font-weight:bold;">Chờ xác thực</span>
                        </div>

                        <div style="text-align:center; margin:28px 0;">
                            <a href="{{ $reviewUrl }}" style="background-color:#0d6efd; color:#ffffff; padding:12px 28px; text-decoration:none; border-radius:6px; font-weight:bold; display:inline-block; box-shadow:0 4px 10px rgba(13, 110, 253, 0.25);">
                                Xem hồ sơ &amp; Phê duyệt
                            </a>
                        </div>

                        <p style="font-size:13px; color:#666; text-align:center; margin-top:0;">
                            Hoặc truy cập danh sách tài khoản Nhà đầu tư:
                            <a href="{{ $listUrl }}" style="color:#0d6efd;">{{ $listUrl }}</a>
                        </p>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="background:#fafafa; padding:18px 30px; font-size:13px; color:#777; border-top:1px solid #eeeeee;">
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td>
                                    Thời gian đăng ký: <strong>{{ now()->format('d/m/Y H:i') }}</strong>
                                </td>
                                <td align="right" style="color:#999;">
                                    © {{ date('Y') }} Hanoi Investment
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
