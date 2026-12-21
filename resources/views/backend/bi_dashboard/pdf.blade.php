<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Dashboard BI - Bản đồ đầu tư Hà Nội</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; color: #1d4ed8; margin: 0 0 4px; }
        .meta { font-size: 10px; color: #64748b; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .kpi-grid td { text-align: center; background: #f8fafc; }
        .kpi-val { font-size: 16px; font-weight: bold; color: #0f172a; }
        .kpi-lbl { font-size: 9.5px; color: #475569; }
        h2 { font-size: 13px; color: #0f172a; margin: 10px 0 6px; }
    </style>
</head>
<body>
    <h1>BÁO CÁO TỔNG HỢP DASHBOARD BI — BẢN ĐỒ ĐẦU TƯ HÀ NỘI</h1>
    <div class="meta">
        Ngày xuất: {{ $payload['generated_at'] }} | Người xuất: {{ $exportedBy }} | Kỳ lọc: {{ strtoupper($period) }}
    </div>

    <table class="kpi-grid">
        <tr>
            <td><div class="kpi-val">{{ number_format($payload['kpis']['total_projects']) }}</div><div class="kpi-lbl">Tổng dự án đầu tư</div></td>
            <td><div class="kpi-val">{{ number_format($payload['kpis']['total_capital'], 0, ',', '.') }}</div><div class="kpi-lbl">Tổng vốn (tỷ VNĐ)</div></td>
            <td><div class="kpi-val">{{ number_format($payload['kpis']['calling_projects']) }}</div><div class="kpi-lbl">Kêu gọi đầu tư</div></td>
            <td><div class="kpi-val">{{ number_format($payload['kpis']['invested_projects']) }}</div><div class="kpi-lbl">Đã có chủ đầu tư</div></td>
            <td><div class="kpi-val">{{ number_format($payload['kpis']['total_investors']) }}</div><div class="kpi-lbl">Nhà đầu tư</div></td>
            <td><div class="kpi-val">{{ number_format($payload['kpis']['total_bookmarks']) }}</div><div class="kpi-lbl">Lượt quan tâm</div></td>
        </tr>
    </table>

    <h2>1. Phân bổ dự án theo Lĩnh vực</h2>
    <table>
        <thead><tr><th>Lĩnh vực</th><th style="width:120px;">Số dự án</th><th style="width:160px;">Tổng vốn (tỷ VNĐ)</th></tr></thead>
        <tbody>
            @foreach($payload['by_industry'] as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td>{{ number_format($row['count']) }}</td>
                    <td>{{ number_format($row['capital'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>2. Phân bổ theo Địa bàn (Top 12) &amp; Quy mô vốn</h2>
    <table>
        <thead><tr><th>Địa bàn</th><th style="width:120px;">Số dự án</th><th>Phân nhóm quy mô vốn</th><th style="width:120px;">Số dự án</th></tr></thead>
        <tbody>
            @php $maxRows = max(count($payload['by_district']), count($payload['by_capital'])); @endphp
            @for($i = 0; $i < $maxRows; $i++)
                <tr>
                    <td>{{ $payload['by_district'][$i]['label'] ?? '' }}</td>
                    <td>{{ isset($payload['by_district'][$i]) ? number_format($payload['by_district'][$i]['count']) : '' }}</td>
                    <td>{{ $payload['by_capital'][$i]['label'] ?? '' }}</td>
                    <td>{{ isset($payload['by_capital'][$i]) ? number_format($payload['by_capital'][$i]['count']) : '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>
</body>
</html>
