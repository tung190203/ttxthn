<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiDefinition extends Model
{
    protected $table = 'kpi_definitions';

    public const METRIC_SOURCES = [
        'projects_total' => 'Tổng dự án thu hút đầu tư đã duyệt',
        'projects_calling' => 'Số dự án đang kêu gọi đầu tư',
        'projects_invested' => 'Số dự án đã có chủ đầu tư',
        'capital_total_billion' => 'Tổng quy mô vốn đầu tư (tỷ VNĐ)',
        'investors_new_30d' => 'Số Nhà đầu tư đăng ký mới (30 ngày gần nhất)',
        'bookmarks_30d' => 'Số lượt quan tâm / Bookmark dự án (30 ngày)',
        'lot_vacancy_rate' => 'Tỷ lệ lô đất KCN còn trống (%)',
        'legal_expiring_30d' => 'Số văn bản pháp lý sắp hết hiệu lực (≤30 ngày)',
        'map_layers_error' => 'Số lớp bản đồ GIS đang lỗi kết nối',
    ];

    public const DIRECTIONS = [
        'below' => 'Cảnh báo khi giá trị THẤP HƠN ngưỡng (VD: số dự án, vốn, NĐT)',
        'above' => 'Cảnh báo khi giá trị CAO HƠN ngưỡng (VD: % đất trống, lớp lỗi)',
    ];

    protected $fillable = [
        'code',
        'name',
        'period_label',
        'metric_source',
        'formula_desc',
        'unit',
        'direction',
        'target_value',
        'warning_threshold',
        'critical_threshold',
        'notify_emails',
        'is_active',
        'last_value',
        'last_status',
        'last_checked_at',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'target_value' => 'float',
        'warning_threshold' => 'float',
        'critical_threshold' => 'float',
        'last_value' => 'float',
        'last_checked_at' => 'datetime',
    ];

    public function alertLogs()
    {
        return $this->hasMany(KpiAlertLog::class, 'kpi_definition_id')->orderByDesc('checked_at');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getMetricLabelAttribute(): string
    {
        return self::METRIC_SOURCES[$this->metric_source] ?? $this->metric_source;
    }
}
