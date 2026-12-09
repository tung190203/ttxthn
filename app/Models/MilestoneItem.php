<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class MilestoneItem extends Model
{
    use HasTranslations;

    protected $table = 'milestone_items';

    protected $fillable = [
        'milestone_id',
        'order',
        'content',
        'time_label',
        'status',
    ];

    public $translatable = [
        'content',
    ];

    protected $casts = [
        'milestone_id' => 'integer',
        'order'        => 'integer',
    ];

    public function milestone()
    {
        return $this->belongsTo(ProjectMilestone::class, 'milestone_id', 'id');
    }
}
