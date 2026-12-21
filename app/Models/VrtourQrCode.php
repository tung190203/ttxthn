<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VrtourQrCode extends Model
{
    protected $table = 'vrtour_qr_codes';

    protected $fillable = [
        'project_id',
        'hotspot_id',
        'code',
        'version',
        'status',
        'target_url',
        'embed_config',
        'scan_count',
        'embed_view_count',
        'created_by',
        'revoked_by',
        'revoked_at',
        'revoked_reason',
    ];

    protected $casts = [
        'embed_config' => 'array',
        'revoked_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function hotspot()
    {
        return $this->belongsTo(Hotspot::class, 'hotspot_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revoker()
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function logs()
    {
        return $this->hasMany(VrtourDistributionLog::class, 'vrtour_qr_code_id');
    }

    public function getShortUrlAttribute(): string
    {
        return url('/qr/' . $this->code);
    }
}
