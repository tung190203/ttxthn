<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodicReport extends Model
{
    protected $table = 'periodic_reports';

    public const TEMPLATES = [
        'investment_summary' => 'Báo cáo tổng hợp tình hình thu hút đầu tư',
        'industry_breakdown' => 'Báo cáo phân bổ dự án theo Lĩnh vực / Ngành',
        'district_breakdown' => 'Báo cáo phân bổ dự án theo Địa bàn (Quận/Huyện)',
        'investor_activity' => 'Báo cáo hoạt động & nhu cầu Nhà đầu tư',
    ];

    public const VISIBILITIES = [
        'all_cms' => 'Toàn bộ cán bộ CMS',
        'managers_only' => 'Cán bộ quản lý & Lãnh đạo',
        'leaders_only' => 'Chỉ Lãnh đạo / Super Admin',
    ];

    protected $fillable = [
        'report_code',
        'title',
        'template_key',
        'period_type',
        'period_label',
        'from_date',
        'to_date',
        'visibility',
        'status',
        'snapshot_data',
        'signature_hash',
        'signer_title',
        'sign_note',
        'signed_by',
        'signed_at',
        'sent_recipients',
        'created_by',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'snapshot_data' => 'array',
        'sent_recipients' => 'array',
        'signed_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signer()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function getTemplateLabelAttribute(): string
    {
        return self::TEMPLATES[$this->template_key] ?? $this->template_key;
    }

    public function getVisibilityLabelAttribute(): string
    {
        return self::VISIBILITIES[$this->visibility] ?? $this->visibility;
    }
}
