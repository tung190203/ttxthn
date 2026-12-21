<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemHealthCheck extends Model
{
    protected $table = 'system_health_checks';

    public $timestamps = false;

    protected $fillable = [
        'server_name',
        'status',
        'cpu_percent',
        'ram_percent',
        'disk_percent',
        'disk_used_gb',
        'disk_total_gb',
        'api_latency_ms',
        'db_latency_ms',
        'requests_per_min',
        'queue_pending',
        'errors_per_min',
        'services_json',
        'incident_reason',
        'checked_at',
    ];

    protected $casts = [
        'cpu_percent' => 'float',
        'ram_percent' => 'float',
        'disk_percent' => 'float',
        'disk_used_gb' => 'float',
        'disk_total_gb' => 'float',
        'services_json' => 'array',
        'checked_at' => 'datetime',
    ];
}
