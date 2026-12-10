<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Translatable\HasTranslations;

class ProjectIndustries extends Model
{
    use HasFactory, HasTranslations;

    public const EXCLUDE_OTHER_SCOPE = 'exclude_other';

    protected $table = 'project_industries';

    protected $fillable = [
        'name',
    ];
    public $translatable = [
        'name',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(self::EXCLUDE_OTHER_SCOPE, function (Builder $builder) {
            $column = $builder->getModel()->qualifyColumn('name');

            $builder->where(function (Builder $query) use ($column) {
                $query->where(function (Builder $q) use ($column) {
                    $q->whereNull("{$column}->vi")->orWhere("{$column}->vi", '!=', 'Khác');
                })->where(function (Builder $q) use ($column) {
                    $q->whereNull("{$column}->en")->orWhere("{$column}->en", '!=', 'Other');
                })->where($column, '!=', 'Khác')
                  ->where($column, '!=', 'Other');
            });
        });
    }

    public function scopeWithOther(Builder $query): Builder
    {
        return $query->withoutGlobalScope(self::EXCLUDE_OTHER_SCOPE);
    }

    public function projects()
    {
        return $this->hasMany(Project::class, 'industry_number', 'id');
    }
}
