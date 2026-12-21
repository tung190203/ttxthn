<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemServiceLog extends Model
{
    protected $table = 'system_service_logs';

    public $timestamps = false;

    public const SERVICES = [
        'web' => 'Web Application (PHP/Laravel)',
        'database' => 'Cơ sở dữ liệu (MySQL)',
        'ai_api' => 'Dịch vụ AI API',
        'cdn_storage' => 'Lưu trữ & Tệp tĩnh (Disk/Storage)',
    ];

    public const SEVERITIES = [
        'critical' => 'Nghiêm trọng (Critical)',
        'error' => 'Lỗi (Error)',
        'warning' => 'Cảnh báo (Warning)',
        'info' => 'Thông tin (Info)',
    ];

    protected $fillable = [
        'server_name',
        'service',
        'severity',
        'message',
        'context',
        'logged_at',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
    ];
}
