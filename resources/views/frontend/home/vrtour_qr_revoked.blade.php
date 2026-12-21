<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mã QR đã hết hiệu lực - Bản đồ đầu tư Hà Nội</title>
  <style>
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f1f5f9;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      color: #0f172a;
      padding: 20px;
    }
    .card {
      max-width: 480px;
      width: 100%;
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
      padding: 28px 26px;
      text-align: center;
      border: 1px solid #e2e8f0;
    }
    .icon {
      width: 58px;
      height: 58px;
      margin: 0 auto 14px;
      border-radius: 50%;
      background: #fee2e2;
      color: #dc2626;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      font-weight: 700;
    }
    h1 { font-size: 20px; margin: 0 0 8px; }
    p { font-size: 14px; color: #475569; line-height: 1.55; margin: 0 0 16px; }
    .meta {
      background: #f8fafc;
      border-radius: 8px;
      padding: 10px 12px;
      font-size: 12.5px;
      color: #64748b;
      margin-bottom: 18px;
      text-align: left;
    }
    .btn {
      display: inline-block;
      background: #2563eb;
      color: #fff;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      padding: 10px 20px;
      border-radius: 8px;
    }
    .btn:hover { background: #1d4ed8; }
  </style>
</head>
<body>
  <div class="card">
    <div class="icon">!</div>
    <h1>Mã QR này đã bị vô hiệu hóa</h1>
    <p>
      Mã QR <strong>{{ $qr->code }}</strong> (phiên bản v{{ $qr->version }}) của dự án
      <strong>{{ $qr->project->name ?? 'VRTour' }}</strong> không còn hiệu lực do nội dung VRTour đã được cập nhật hoặc thay thế bằng phiên bản mới.
    </p>
    @if($qr->revoked_reason)
      <div class="meta">
        <strong>Lý do:</strong> {{ $qr->revoked_reason }}<br>
        @if($qr->revoked_at)
          <strong>Thời điểm:</strong> {{ $qr->revoked_at->format('d/m/Y H:i') }}
        @endif
      </div>
    @endif
    <a class="btn" href="{{ $fallbackUrl }}">Mở phiên bản VRTour mới nhất</a>
  </div>
</body>
</html>
