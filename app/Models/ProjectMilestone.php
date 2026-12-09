<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class ProjectMilestone extends Model
{
    use HasTranslations;

    const STATUS_DONE  = 'done';
    const STATUS_DOING = 'doing';
    const STATUS_TODO  = 'todo';

    const VALID_STATUSES = [
        self::STATUS_DONE,
        self::STATUS_DOING,
        self::STATUS_TODO,
    ];

    const MAX_MILESTONES = 30;
    const MAX_NAME_LENGTH = 120;

    protected $table = 'project_milestones';

    protected $fillable = [
        'project_id',
        'order',
        'is_visible',
        'name',
        'status',
        'explanation',
    ];

    public $translatable = [
        'name',
        'explanation',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'order'      => 'integer',
        'is_visible' => 'boolean',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(MilestoneItem::class, 'milestone_id', 'id')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc');
    }
}
