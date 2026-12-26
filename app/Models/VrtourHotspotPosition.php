<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VrtourHotspotPosition extends Model
{
    protected $guarded = ['id'];
    protected $fillable = ['vrtour_id', 'panorama_id', 'draft_data', 'approved_data', 'status','approval_level', 'revision','user_id','label_audio'];
    protected $casts = ['approved_data' => 'array', 'draft_data' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}