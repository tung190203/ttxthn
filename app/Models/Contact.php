<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'project_industry_id',
        'message',
        'is_processed',
        'processed_at',
    ];

    protected $casts = [
        'is_processed' => 'boolean',
        'processed_at' => 'datetime',
    ];

    public function projectIndustry()
    {
        return $this->belongsTo(ProjectIndustries::class, 'project_industry_id')->withOther();
    }
}
