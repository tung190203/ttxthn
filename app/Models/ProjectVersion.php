<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectVersion extends Model
{
    protected $table = 'project_versions';

    protected $fillable = [
        'project_id',
        'version_number',
        'created_by',
        'proposed_by',
        'action',
        'summary',
        'snapshot',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'snapshot'       => 'array',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function proposer()
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}
