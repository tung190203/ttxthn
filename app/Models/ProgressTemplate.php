<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class ProgressTemplate extends Model
{
    use HasTranslations;

    protected $table = 'progress_templates';

    protected $fillable = [
        'name',
        'order',
    ];

    public $translatable = [
        'name',
    ];

    protected $casts = [
        'order' => 'integer',
    ];
}
