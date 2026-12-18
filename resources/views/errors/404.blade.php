<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'vi' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - {{ app()->getLocale() === 'en' ? 'Page Not Found' : 'Không tìm thấy trang' }}</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #f0f5ff 0%, #e6eefc 100%);
            color: #1e293b;
            padding: 20px;
        }
        .box {
            max-width: 520px;
            width: 100%;
            background: #fff;
            border-radius: 16px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 12px 32px rgba(15, 45, 94, 0.12);
        }
        .code {
            font-size: 72px;
            font-weight: 800;
            color: #1169ff;
            line-height: 1;
            margin-bottom: 12px;
        }
        h1 {
            font-size: 22px;
            margin: 0 0 10px;
            color: #0f2d5e;
        }
        p {
            font-size: 14.5px;
            color: #64748b;
            line-height: 1.6;
            margin: 0 0 24px;
        }
        .actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        a.btn {
            display: inline-block;
            padding: 10px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        a.btn-primary {
            background: #1169ff;
            color: #fff;
        }
        a.btn-secondary {
            background: #f1f5f9;
            color: #334155;
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="code">404</div>
        <h1>{{ app()->getLocale() === 'en' ? 'Page Not Found' : 'Không tìm thấy trang bạn yêu cầu' }}</h1>
        <p>
            {{ app()->getLocale() === 'en'
                ? 'The page or project you are looking for may have been removed, renamed, or is temporarily unavailable.'
                : 'Đường dẫn hoặc dự án bạn đang truy cập có thể đã được thay đổi, chưa được xuất bản hoặc không tồn tại.' }}
        </p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-primary">
                {{ app()->getLocale() === 'en' ? 'Back to Home' : 'Về trang chủ' }}
            </a>
            <a href="javascript:history.back()" class="btn btn-secondary">
                {{ app()->getLocale() === 'en' ? 'Go Back' : 'Quay lại' }}
            </a>
        </div>
    </div>
</body>
</html>
