<?php

namespace App\Exports;

use App\Models\Contact;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ContactsExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected array $filter;

    public function __construct(array $filter = [])
    {
        $this->filter = $filter;
    }

    public function query()
    {
        $query = Contact::query()
            ->with('projectIndustry')
            ->orderByDesc('created_at');

        if (!empty($this->filter['keyword'])) {
            $kw = trim($this->filter['keyword']);
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                    ->orWhere('email', 'like', "%{$kw}%")
                    ->orWhere('phone', 'like', "%{$kw}%")
                    ->orWhere('message', 'like', "%{$kw}%");
            });
        }

        if (!empty($this->filter['industry_id'])) {
            $query->where('project_industry_id', $this->filter['industry_id']);
        }

        if (isset($this->filter['is_processed']) && $this->filter['is_processed'] !== '' && $this->filter['is_processed'] !== null) {
            $query->where('is_processed', (bool) $this->filter['is_processed']);
        }

        if (!empty($this->filter['from_date'])) {
            $query->whereDate('created_at', '>=', $this->filter['from_date']);
        }

        if (!empty($this->filter['to_date'])) {
            $query->whereDate('created_at', '<=', $this->filter['to_date']);
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'Thời gian nhận',
            'Lĩnh vực quan tâm',
            'Họ và tên',
            'Email',
            'Số điện thoại',
            'Nội dung liên hệ',
            'Tình trạng xử lý',
        ];
    }

    public function map($contact): array
    {
        return [
            $contact->created_at ? $contact->created_at->format('d/m/Y H:i') : '',
            optional($contact->projectIndustry)->name ?? 'Không xác định',
            $contact->name ?? '',
            $contact->email ?? '',
            $contact->phone ?? '',
            filled($contact->message) ? $contact->message : '(Không có nội dung)',
            $contact->is_processed ? 'Đã xử lý' : 'Chưa xử lý',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('F')->getAlignment()->setWrapText(true);
        $sheet->getColumnDimension('F')->setAutoSize(false);
        $sheet->getColumnDimension('F')->setWidth(50);

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F4E78'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
