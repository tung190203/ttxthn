<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodicReportSchedule extends Model
{
    protected $table = 'periodic_report_schedules';

    public const FREQUENCIES = [
        'weekly' => 'Hàng tuần',
        'monthly' => 'Hàng tháng',
        'quarterly' => 'Hàng quý',
    ];

    protected $fillable = [
        'name',
        'template_key',
        'frequency',
        'recipients',
        'visibility',
        'is_active',
        'last_run_at',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTemplateLabelAttribute(): string
    {
        return PeriodicReport::TEMPLATES[$this->template_key] ?? $this->template_key;
    }

    public function getFrequencyLabelAttribute(): string
    {
        return self::FREQUENCIES[$this->frequency] ?? $this->frequency;
    }
}
