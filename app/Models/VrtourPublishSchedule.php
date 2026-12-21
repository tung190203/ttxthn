<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VrtourPublishSchedule extends Model
{
    protected $table = 'vrtour_publish_schedules';

    protected $fillable = [
        'project_id',
        'scheduled_at',
        'status',
        'note',
        'postpone_reason',
        'postponed_by',
        'postponed_at',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'postponed_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postponer()
    {
        return $this->belongsTo(User::class, 'postponed_by');
    }
}
