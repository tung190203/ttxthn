<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        .header-tbl { width: 100%; margin-bottom: 14px; border: 0; }
        .header-tbl td { border: 0; vertical-align: top; }
        .org { font-weight: bold; font-size: 11px; text-transform: uppercase; }
        .title { text-align: center; font-size: 15px; font-weight: bold; color: #1d4ed8; margin: 10px 0 4px; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 10.5px; color: #475569; margin-bottom: 12px; }
        .summary-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 10px; margin-bottom: 12px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        table.data th { background: #e2e8f0; font-weight: bold; }
        .sign-box { width: 320px; margin-left: auto; border: 1px dashed #16a34a; background: #f0fdf4; padding: 10px 12px; text-align: center; }
        .sign-title { font-weight: bold; color: #15803d; font-size: 11.5px; }
        .hash { font-size: 8.5px; color: #64748b; word-break: break-all; margin-top: 4px; }
    </style>
</head>
<body>
    <table class="header-tbl">
        <tr>
            <td style="width: 55%;">
                <div class="org">TRUNG TÂM XÚC TIẾN ĐẦU TƯ, THƯƠNG MẠI, DU LỊCH TP. HÀ NỘI</div>
                <div style="font-size: 10px; color: #475569;">Số báo cáo: {{ $report->report_code }}</div>
            </td>
            <td style="width: 45%; text-align: right;">
                <div class="org">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div style="font-size: 10px;">Độc lập - Tự do - Hạnh phúc</div>
                <div style="font-size: 9.5px; color: #64748b; margin-top: 4px;">Ngày xuất: {{ now()->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <div class="title">{{ $report->title }}</div>
    <div class="subtitle">Mẫu: {{ $report->template_label }} | Kỳ báo cáo: {{ $report->period_label }} | Người lập: {{ $report->creator->name ?? 'Hệ thống' }}</div>

    @php $snap = $report->snapshot_data ?? ['columns' => [], 'rows' => [], 'summary' => []]; @endphp
    @if(!empty($snap['summary']))
        <div class="summary-box">
            @foreach($snap['summary'] as $k => $v)
                <span style="margin-right: 16px;"><strong>{{ $k }}:</strong> {{ $v }}</span>
            @endforeach
        </div>
    @endif

    <table class="data">
        <thead>
            <tr>
                <th style="width: 35px;">STT</th>
                @foreach(($snap['columns'] ?? []) as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse(($snap['rows'] ?? []) as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($snap['columns'] ?? []) + 1 }}" style="text-align:center;">Không có dữ liệu trong kỳ báo cáo.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($report->status === 'signed')
        <div class="sign-box">
            <div class="sign-title">ĐÃ KÝ DUYỆT ĐIỆN TỬ</div>
            <div style="margin-top: 4px;"><strong>{{ $report->signer->name ?? '' }}</strong></div>
            <div style="font-size: 10px;">{{ $report->signer_title }}</div>
            <div style="font-size: 9.5px; color: #475569;">Thời điểm ký: {{ optional($report->signed_at)->format('H:i:s d/m/Y') }}</div>
            @if($report->sign_note)
                <div style="font-size: 9.5px; margin-top: 3px;">Ghi chú: {{ $report->sign_note }}</div>
            @endif
            <div class="hash">SHA-256: {{ $report->signature_hash }}</div>
        </div>
    @endif
</body>
</html>
