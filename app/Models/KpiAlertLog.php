<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiAlertLog extends Model
{
    protected $table = 'kpi_alert_logs';

    public $timestamps = false;

    protected $fillable = [
        'kpi_definition_id',
        'period_label',
        'measured_value',
        'threshold_value',
        'severity',
        'message',
        'notified_emails',
        'checked_at',
    ];

    protected $casts = [
        'measured_value' => 'float',
        'threshold_value' => 'float',
        'checked_at' => 'datetime',
    ];

    public function kpi()
    {
        return $this->belongsTo(KpiDefinition::class, 'kpi_definition_id');
    }
}
