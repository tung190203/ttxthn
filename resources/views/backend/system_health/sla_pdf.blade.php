<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo tuân thủ SLA Tháng {{ $slaReport['month_label'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; line-height: 1.45; }
        .header { border-bottom: 2px solid #0d47a1; padding-bottom: 10px; margin-bottom: 14px; }
        .org { font-size: 12px; font-weight: bold; color: #0d47a1; text-transform: uppercase; }
        .title { font-size: 16px; font-weight: bold; margin: 6px 0 2px; color: #111827; }
        .meta { font-size: 10px; color: #6b7280; }
        .summary-box { border: 1px solid #d1d5db; padding: 10px; margin-bottom: 14px; background: #f9fafb; }
        .badge-ok { display: inline-block; padding: 3px 8px; background: #16a34a; color: #fff; font-weight: bold; border-radius: 3px; }
        .badge-fail { display: inline-block; padding: 3px 8px; background: #dc2626; color: #fff; font-weight: bold; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background: #e5e7eb; font-weight: bold; }
        .text-right { text-align: right; }
        h3 { font-size: 13px; color: #0d47a1; margin: 12px 0 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="org">TRUNG TÂM XÚC TIẾN ĐẦU TƯ VÀ HỖ TRỢ DOANH NGHIỆP HÀ NỘI</div>
        <div class="title">BÁO CÁO TUÂN THỦ SLA &amp; SỨC KHỎE HỆ THỐNG — THÁNG {{ $slaReport['month_label'] }}</div>
        <div class="meta">Ngày xuất báo cáo: {{ $generatedAt }} | Người xuất: {{ $generatedBy }}</div>
    </div>

    <div class="summary-box">
        <strong>Kết quả tuân thủ SLA:</strong>
        @if($slaReport['is_compliant'])
            <span class="badge-ok">ĐẠT CAM KẾT SLA</span>
        @else
            <span class="badge-fail">KHÔNG ĐẠT CAM KẾT SLA</span>
        @endif
        <br><br>
        Tỷ lệ Uptime thực tế: <strong>{{ number_format($slaReport['uptime_percent'], 2) }}%</strong>
        (Cam kết SLA: <strong>{{ $slaReport['sla_target'] }}%</strong>) —
        Thời gian gián đoạn ước tính: <strong>{{ $slaReport['est_downtime_minutes'] }} phút</strong>.
    </div>

    <h3>1. Tổng hợp chỉ số vận hành kỳ Tháng {{ $slaReport['month_label'] }}</h3>
    <table>
        <thead>
            <tr>
                <th>Chỉ tiêu giám sát</th>
                <th class="text-right">Giá trị thực tế</th>
                <th class="text-right">Ngưỡng cam kết / cảnh báo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Tỷ lệ sẵn sàng hệ thống (Uptime)</td>
                <td class="text-right"><strong>{{ number_format($slaReport['uptime_percent'], 2) }}%</strong></td>
                <td class="text-right">≥ {{ $slaReport['sla_target'] }}%</td>
            </tr>
            <tr>
                <td>Tổng số lần kiểm tra định kỳ (UP / DEGRADED / DOWN)</td>
                <td class="text-right">{{ $slaReport['total_checks'] }} ({{ $slaReport['up_checks'] }} / {{ $slaReport['degraded_checks'] }} / {{ $slaReport['down_checks'] }})</td>
                <td class="text-right">Mỗi 5 phút</td>
            </tr>
            <tr>
                <td>Tải CPU trung bình</td>
                <td class="text-right">{{ $slaReport['avg_cpu'] }}%</td>
                <td class="text-right">&lt; {{ $thresholds['cpu_threshold_percent'] }}%</td>
            </tr>
            <tr>
                <td>Bộ nhớ RAM trung bình</td>
                <td class="text-right">{{ $slaReport['avg_ram'] }}%</td>
                <td class="text-right">&lt; {{ $thresholds['ram_threshold_percent'] }}%</td>
            </tr>
            <tr>
                <td>Dung lượng lưu trữ Disk trung bình</td>
                <td class="text-right">{{ $slaReport['avg_disk'] }}%</td>
                <td class="text-right">&lt; {{ $thresholds['disk_threshold_percent'] }}%</td>
            </tr>
            <tr>
                <td>Độ trễ phản hồi API / CSDL trung bình</td>
                <td class="text-right">{{ $slaReport['avg_latency_ms'] }} ms</td>
                <td class="text-right">&lt; {{ $thresholds['api_latency_threshold_ms'] }} ms</td>
            </tr>
        </tbody>
    </table>

    <h3>2. Danh sách sự cố &amp; cảnh báo trong kỳ</h3>
    <table>
        <thead>
            <tr>
                <th>Thời điểm</th>
                <th>Server</th>
                <th>Mức độ</th>
                <th>Nguyên nhân / Ghi chú</th>
            </tr>
        </thead>
        <tbody>
            @forelse($incidents as $inc)
                <tr>
                    <td>{{ $inc->checked_at ? $inc->checked_at->format('d/m/Y H:i:s') : '' }}</td>
                    <td>{{ $inc->server_name }}</td>
                    <td>{{ strtoupper($inc->status) }}</td>
                    <td>{{ $inc->incident_reason ?: 'Vượt ngưỡng giám sát' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align:center;">Không ghi nhận sự cố nào trong kỳ báo cáo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
