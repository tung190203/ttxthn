<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class ProjectProgress extends Model
{
    use HasTranslations;

    protected $table = 'project_progress';

    protected $primaryKey = 'project_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'project_id',
        'enabled',
        'note',
        'updated_by',
        'published_at',
    ];

    public $translatable = [
        'note',
    ];

    protected $casts = [
        'project_id'   => 'integer',
        'enabled'      => 'boolean',
        'updated_by'   => 'integer',
        'published_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function milestones()
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id', 'project_id')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    /**
     * Dữ liệu gọn cho popup bản đồ số (mục 4 & 6.1):
     * { statuses: ['done', ...], doing: [{ name, explanation }] } hoặc null nếu chưa bật.
     */
    public function toMapSummary(?string $locale = null): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        $locale = $locale ?: (app()->getLocale() === 'vn' ? 'vi' : app()->getLocale());
        $milestones = ($this->relationLoaded('milestones')
            ? $this->milestones
            : $this->milestones()->get())
            ->filter(fn(ProjectMilestone $m) => (bool) $m->is_visible)
            ->values();

        if ($milestones->isEmpty()) {
            return null;
        }

        $statuses = [];
        $doing = [];

        foreach ($milestones as $milestone) {
            $status = $milestone->status;
            $statuses[] = $status;

            if ($status === ProjectMilestone::STATUS_DOING) {
                $name = $milestone->getTranslation('name', $locale, false)
                    ?: $milestone->getTranslation('name', 'vi', false)
                    ?: '';
                $explanation = $milestone->getTranslation('explanation', $locale, false)
                    ?: $milestone->getTranslation('explanation', 'vi', false)
                    ?: '';

                $doing[] = [
                    'name'        => $name,
                    'explanation' => $explanation,
                ];
            }
        }

        return [
            'statuses' => $statuses,
            'doing'    => $doing,
        ];
    }

    /**
     * Payload đầy đủ cho trang chi tiết dự án (bản đã xuất bản, mục 6.1).
     * Không tính và không trả về số %.
     */
    public function toPublicArray(?string $locale = null): array
    {
        $locale = $locale ?: (app()->getLocale() === 'vn' ? 'vi' : app()->getLocale());

        $milestones = ($this->relationLoaded('milestones')
            ? $this->milestones
            : $this->milestones()->with('items')->get())
            ->filter(fn(ProjectMilestone $m) => (bool) $m->is_visible)
            ->values();

        $note = $this->getTranslation('note', $locale, false);
        if ($note === '' || $note === null) {
            $note = $this->getTranslation('note', 'vi', false) ?: '';
        }

        return [
            'enabled'      => (bool) $this->enabled,
            'note'         => $note,
            'published_at' => $this->published_at ? $this->published_at->toIso8601String() : null,
            'published_date_display' => $this->published_at ? $this->published_at->format('d/m/Y') : null,
            'milestones'   => $milestones->values()->map(function (ProjectMilestone $m) use ($locale) {
                $name = $m->getTranslation('name', $locale, false)
                    ?: $m->getTranslation('name', 'vi', false)
                    ?: '';
                $explanation = $m->getTranslation('explanation', $locale, false)
                    ?: $m->getTranslation('explanation', 'vi', false)
                    ?: '';

                $items = $m->relationLoaded('items') ? $m->items : $m->items()->get();

                return [
                    'id'          => $m->id,
                    'order'       => $m->order,
                    'name'        => $name,
                    'status'      => $m->status,
                    'explanation' => $m->status === ProjectMilestone::STATUS_DOING ? $explanation : '',
                    'items'       => $items->values()->map(function (MilestoneItem $item) use ($locale) {
                        $content = $item->getTranslation('content', $locale, false)
                            ?: $item->getTranslation('content', 'vi', false)
                            ?: '';
                        return [
                            'id'         => $item->id,
                            'order'      => $item->order,
                            'content'    => $content,
                            'time_label' => $item->time_label ?? '',
                            'status'     => $item->status,
                        ];
                    })->all(),
                ];
            })->all(),
        ];
    }

    /**
     * Payload đầy đủ đa ngôn ngữ cho CMS editor (mục 5 & 6.1).
     */
    public function toCmsArray(): array
    {
        $milestones = $this->relationLoaded('milestones')
            ? $this->milestones
            : $this->milestones()->with('items')->get();

        return [
            'project_id'   => $this->project_id,
            'enabled'      => (bool) $this->enabled,
            'note'         => [
                'vi' => (string) ($this->getTranslation('note', 'vi', false) ?? ''),
                'en' => (string) ($this->getTranslation('note', 'en', false) ?? ''),
            ],
            'updated_at'   => $this->updated_at ? $this->updated_at->toIso8601String() : null,
            'updated_by'   => $this->updated_by,
            'updater_name' => $this->updater ? ($this->updater->name ?? $this->updater->email) : null,
            'published_at' => $this->published_at ? $this->published_at->toIso8601String() : null,
            'milestones'   => $milestones->values()->map(function (ProjectMilestone $m) {
                $items = $m->relationLoaded('items') ? $m->items : $m->items()->get();

                return [
                    'id'          => $m->id,
                    'order'       => $m->order,
                    'is_visible'  => (bool) $m->is_visible,
                    'name'        => [
                        'vi' => (string) ($m->getTranslation('name', 'vi', false) ?? ''),
                        'en' => (string) ($m->getTranslation('name', 'en', false) ?? ''),
                    ],
                    'status'      => $m->status,
                    'explanation' => [
                        'vi' => (string) ($m->getTranslation('explanation', 'vi', false) ?? ''),
                        'en' => (string) ($m->getTranslation('explanation', 'en', false) ?? ''),
                    ],
                    'items'       => $items->values()->map(function (MilestoneItem $item) {
                        return [
                            'id'         => $item->id,
                            'order'      => $item->order,
                            'content'    => [
                                'vi' => (string) ($item->getTranslation('content', 'vi', false) ?? ''),
                                'en' => (string) ($item->getTranslation('content', 'en', false) ?? ''),
                            ],
                            'time_label' => (string) ($item->time_label ?? ''),
                            'status'     => $item->status,
                        ];
                    })->all(),
                ];
            })->all(),
        ];
    }
}
