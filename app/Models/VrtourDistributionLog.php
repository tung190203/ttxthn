<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VrtourDistributionLog extends Model
{
    protected $table = 'vrtour_distribution_logs';

    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'vrtour_qr_code_id',
        'channel',
        'referer',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function qrCode()
    {
        return $this->belongsTo(VrtourQrCode::class, 'vrtour_qr_code_id');
    }
}
