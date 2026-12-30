<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Spatie\Translatable\HasTranslations;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;

class Project extends Model
{
    use HasFactory, HasTranslations, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->dontLogIfAttributesChangedOnly(['view_num', 'views_month', 'views_month_code', 'updated_at']);
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $exclude = ['view_num', 'views_month', 'views_month_code'];
        $properties = $activity->properties;
        $attributes = $properties->get('attributes', []);
        $old = $properties->get('old', []);
        foreach ($exclude as $field) {
            unset($attributes[$field], $old[$field]);
        }
        $activity->properties = $properties
            ->put('attributes', $attributes)
            ->put('old', $old);
    }
    protected $table = 'projects';

    protected $fillable = [
        'name',
        'slug',
        'old_slugs',
        'short_desc',
        'description',
        'lat',
        'lng',
        'marker_icon',
        'area',
        'unit',
        'type_number',
        'industry_number',
        'price',
        'link',
        'banner_image',
        'detail_image',
        'location_image',
        'advantage_images',
        'advantage_titles',
        'advantage_descriptions',
        'link_vrtour',
        'design_short_desc',
        'design_images',
        'design_description',
        'legal_short_desc',
        'location_in_tour',
        'legal_file',
        'legal_access_levels',
        'legal_description',
        'layout_id',
        'is_invest',
        'is_pinned',
        'pin_order',
        'link_sand_table',
        'approval_level',
        'max_approval',
        'is_draft',
        'parent_id',
        'submitted_by',
        'submitted_at',
        'revision_note',
        'rejected_by',
        'rejected_at',
        'revision_history',
        'vrtour_code',
        'status',
        'view_num',
        'views_month',
        'views_month_code',
        'boundary',
        'railway_lines',
        'is_hidden',
        'map_removed_reason',
        'map_removed_by',
        'map_removed_at',
        'map_removal_history',
        'hide_vrtour',
        'hide_saban',
        'has_occupancy_rate',
        'occupancy_rate'
    ];

    public $translatable = [
        'name',
        'slug',
        'old_slugs',
        'short_desc',
        'description',
        'advantage_titles',
        'advantage_descriptions',
        'design_short_desc',
        'design_description',
        'legal_short_desc',
        'legal_description',
    ];

    public function getLinkSandTableAttribute($value)
    {
        return localize_portal_url($value);
    }

    public function scopePublicVisible($query)
    {
        return $query->whereNull('parent_id')
            ->where('is_draft', false)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('is_hidden')->orWhere('is_hidden', 0);
            });
    }

    const LAYOUTS = [
        1 => 'Layout 1',
        2 => 'Layout 2',
        3 => 'Layout 3',
    ];

    const PROJECTS_PER_PAGE = 9;

    const KILOMETERS = 1;
    const HECTARES = 2;
    const RAILWAY_INDUSTRY_NUMBER = 7;

    const UNIT_OPTIONS = [
        self::KILOMETERS => 'km',
        self::HECTARES => 'ha',
    ];

    const STATUS_CALLING_FOR_INVESTMENT = 0;
    const STATUS_HAS_INVESTOR = 1;
    const STATUS_PROPOSED = 2;

    public static function getInvestmentStatuses()
    {
        return [
            self::STATUS_CALLING_FOR_INVESTMENT => __('app.projects_calling_for_investment'),
            self::STATUS_HAS_INVESTOR => __('app.projects_with_investors'),
            self::STATUS_PROPOSED => __('app.projects_proposed'),
        ];
    }

    protected $appends = ['unit_type_text'];

    protected $casts = [
        'old_slugs' => 'array',
        'railway_lines' => 'array',
        'hide_vrtour' => 'boolean',
        'hide_saban' => 'boolean',
        'has_occupancy_rate' => 'boolean',
        'occupancy_rate' => 'float',
        'submitted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'revision_history' => 'array',
        'map_removed_at' => 'datetime',
        'map_removal_history' => 'array',
    ];

    /**
     * Tự sinh URL chi tiết dự án chuẩn theo slug hiện tại (không phụ thuộc giá trị nhập tay).
     */
    public function buildDetailUrl(?string $locale = null): ?string
    {
        $locales = array_keys(config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']));
        $targetLocale = $locale ?: ($locales[0] ?? 'vi');

        $slug = (string) $this->getTranslation('slug', $targetLocale, false);
        if ($slug === '') {
            foreach ($locales as $loc) {
                $candidate = (string) $this->getTranslation('slug', $loc, false);
                if ($candidate !== '') {
                    $slug = $candidate;
                    break;
                }
            }
        }

        $slug = preg_replace('/-draft$/', '', trim($slug));
        if ($slug === '') {
            return null;
        }

        return url('/project-detail/' . $slug);
    }

    /**
     * Tự sinh URL mở thẳng mục Tiến độ dự án trên web (dùng cho VRTour).
     */
    public function buildProgressUrl(?string $locale = null): ?string
    {
        $detailUrl = $this->buildDetailUrl($locale);
        return $detailUrl ? ($detailUrl . '#tien-do') : null;
    }

    /**
     * Luôn trả về link chuẩn tự sinh theo slug hiện tại (fallback về cột DB nếu chưa có slug).
     */
    public function getLinkAttribute($value)
    {
        return $this->buildDetailUrl() ?: $value;
    }

    /**
     * Lưu lại các slug cũ khi đổi tên/slug để hỗ trợ redirect 301 tránh gãy link đã phát hành.
     */
    public function recordOldSlugs(array $previousSlugs, array $newSlugs): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'old_slugs')) {
            return;
        }

        $existing = is_array($this->old_slugs) ? $this->old_slugs : [];
        $currentSet = array_values(array_filter(array_map(
            fn($s) => preg_replace('/-draft$/', '', trim((string) $s)),
            $newSlugs
        )));

        foreach ($previousSlugs as $prev) {
            $cleanPrev = preg_replace('/-draft$/', '', trim((string) $prev));
            if ($cleanPrev !== '' && !in_array($cleanPrev, $currentSet, true) && !in_array($cleanPrev, $existing, true)) {
                $existing[] = $cleanPrev;
            }
        }

        // Loại bỏ bất kỳ slug nào đang là slug hiện tại
        $existing = array_values(array_diff($existing, $currentSet));
        $this->old_slugs = !empty($existing) ? $existing : null;
    }

    /**
     * Đồng bộ file public/vrtour/<vrtour_code>/location.js (general + progress tự sinh theo slug).
     */
    public function syncLocationJs(): void
    {
        if (empty($this->vrtour_code)) {
            return;
        }

        $dir = 'vrtour/' . $this->vrtour_code;
        createFile($dir, 'location.js');
        file_put_contents($dir . '/location.js', json_encode([
            'location' => $this->location_in_tour,
            'general'  => $this->buildDetailUrl(),
            'progress' => $this->buildProgressUrl(),
        ]));
    }

    public function getUnitTypeTextAttribute()
    {
        return self::UNIT_OPTIONS[$this->unit] ?? '';
    }

        public static function makeListInvestmentStatuses($selected = null)
    {
        $statuses = self::getInvestmentStatuses();
        $html = '';
        foreach ($statuses as $value => $label) {
            $isSelected = ($value == $selected) ? 'selected' : '';
            $html .= "<option value=\"{$value}\" {$isSelected}>{$label}</option>";
        }
        return $html;
    }

    public function getInvestmentStatusTextAttribute()
    {
        $statuses = self::getInvestmentStatuses();
        return $statuses[$this->is_invest] ?? 'Dự án đang kêu gọi đầu tư';
    }

    public function interests()
    {
        return $this->morphMany(Interest::class, 'interestable');
    }

    public function type()
    {
        return $this->belongsTo(ProjectType::class, 'type_number', 'id');
    }
    public function industry()
    {
        return $this->belongsTo(ProjectIndustries::class, 'industry_number', 'id');
    }
    public function districts()
    {
        return $this->belongsToMany(District::class, 'project_district');
    }

    public function plan()
    {
        return $this->hasOne(Plan::class, 'vrtour_id', 'id');
    }

    public function progress()
    {
        return $this->hasOne(ProjectProgress::class, 'project_id', 'id');
    }

    public function milestones()
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id', 'id')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function industrialProjects()
    {
        return $this->hasMany(IndustrialProject::class);
    }

    public function hotspots()
    {
        return $this->hasMany(Hotspot::class, 'vrtour_id', 'id');
    }

    public function draft()
    {
        return $this->hasOne(Project::class, 'parent_id')
            ->where('is_draft', true)
            ->latest('updated_at');
    }

    public function drafts()
    {
        $query = $this->hasMany(Project::class, 'parent_id')
            ->where('is_draft', true)
            ->where('status', '!=', 'rejected');

        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'submitted_at')) {
            $query->orderByDesc('submitted_at');
        }

        return $query->orderByDesc('updated_at');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public const MARKER_ICONS = [
        ''              => 'Mặc định theo ngành/trạng thái',
        'industrial'    => 'Khu / Cụm công nghiệp (Xanh dương)',
        'hightech'      => 'Công nghệ cao / Đổi mới sáng tạo (Tím)',
        'infrastructure'=> 'Hạ tầng giao thông / ĐSĐT (Cam)',
        'urban'         => 'Đô thị / Bất động sản (Xanh lá)',
        'commercial'    => 'Thương mại / Dịch vụ / Du lịch (Vàng)',
        'agriculture'   => 'Nông nghiệp / Sinh thái (Xanh ngọc)',
        'priority'      => 'Dự án trọng điểm (Đỏ)',
    ];

    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function mapRemover()
    {
        return $this->belongsTo(User::class, 'map_removed_by');
    }

    public function versions()
    {
        return $this->hasMany(ProjectVersion::class, 'project_id')
            ->orderByDesc('version_number');
    }

    public function parent()
    {
        return $this->belongsTo(Project::class, 'parent_id');
    }

    public function mapLayers()
    {
        return $this->belongsToMany(MapLayer::class, 'project_map_layer', 'project_id', 'map_layer_id');
    }

    public static function makeListProject($selected_id = '')
    {
        $query = Project::select('id', 'name')->get();
        $html = '<option value="">-- Chọn dự án --</option>';
        foreach ($query as $project) {
            $isSelected = ($project->id == $selected_id) ? 'selected' : '';
            $html .= "<option value=\"{$project->id}\" {$isSelected}>{$project->name}</option>";
        }

        return $html;
    }

    public static function makeListProjectArray()
    {
        return Project::where('status', 'approved')->pluck('name', 'id')->toArray();
    }

    public function scopeInBounds($query, $minLat, $maxLat, $minLng, $maxLng)
    {
        return $query->whereBetween('lat', [$minLat, $maxLat])
            ->whereBetween('lng', [$minLng, $maxLng]);
    }

    public function scopeFilterByRequest($query, Request $request)
    {
        return $query
            ->when(
                $request->filled('type') && $request->type !== 'all',
                fn($q) => $q->where('type_number', $request->type)
            )
            ->when(
                $request->filled('industry') && $request->industry !== 'all',
                fn($q) => $q->where('industry_number', $request->industry)
            )
            ->when(
                $request->filled('search'),
                fn($q) => $q->searchByName($request->search)
            )
            ->when(
                $request->has('price') && (int)$request->price > 0,
                fn($q) => $q->where(function ($sub) use ($request) {
                    $sub->whereNull('price')
                        ->orWhere('price', '<=', (int) $request->price);
                })
            )
            ->when(
                $request->filled('district'),
                fn($q) => $q->whereHas('districts', fn($q2) => $q2->where('name', 'like', '%' . $request->district . '%'))
            )
            ->when(
                $request->filled('invest_status') && $request->invest_status !== 'all',
                fn($q) => $q->where('is_invest', $request->invest_status)
            );
    }

    public function scopeSearchByName($query, ?string $keyword)
    {
        $normalized = \App\Supports\SearchQueryParser::normalizeKeyword($keyword);
        if ($normalized === '') {
            return $query;
        }

        $lower = mb_strtolower($normalized);
        $like = '%' . $lower . '%';
        $col = $this->qualifyColumn('name');
        $shortCol = $this->qualifyColumn('short_desc');

        // Tách câu tìm kiếm tự nhiên (VD: "dự án nhà ở xã hội ở Gia Lâm" -> ["nhà ở xã hội", "gia lâm"])
        $cleaned = preg_replace('/(?<![\p{L}\d])(dự án|tìm kiếm|tìm|khu vực|thành phố hà nội|tp\.?\s*hà nội|hà nội)(?![\p{L}\d])/iu', ' ', $lower);
        $cleaned = trim(preg_replace('/\s+/u', ' ', (string) $cleaned));
        $segments = preg_split('/\s+(?:ở|tại|thuộc|khu vực|quận|huyện|xã|phường)\s+/iu', $cleaned) ?: [];
        $segments = array_values(array_filter(array_map('trim', $segments), fn($s) => mb_strlen($s) >= 2));

        return $query->where(function ($q) use ($col, $shortCol, $like, $segments) {
            $q->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT({$col}, '$.vi'))) LIKE ?", [$like])
                ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT({$col}, '$.en'))) LIKE ?", [$like])
                ->orWhereRaw("LOWER({$col}) LIKE ?", [$like]);

            if (!empty($segments)) {
                $q->orWhere(function ($naturalQ) use ($col, $shortCol, $segments) {
                    foreach ($segments as $seg) {
                        $segLike = '%' . $seg . '%';
                        $naturalQ->where(function ($partQ) use ($col, $shortCol, $segLike) {
                            $partQ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT({$col}, '$.vi'))) LIKE ?", [$segLike])
                                ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT({$col}, '$.en'))) LIKE ?", [$segLike])
                                ->orWhereRaw("LOWER({$col}) LIKE ?", [$segLike])
                                ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT({$shortCol}, '$.vi'))) LIKE ?", [$segLike])
                                ->orWhereHas('districts', function ($dq) use ($segLike) {
                                    $dq->whereRaw('LOWER(name) LIKE ?', [$segLike]);
                                })
                                ->orWhereHas('industry', function ($iq) use ($segLike) {
                                    $iq->whereRaw('LOWER(name) LIKE ?', [$segLike]);
                                })
                                ->orWhereHas('type', function ($tq) use ($segLike) {
                                    $tq->whereRaw('LOWER(name) LIKE ?', [$segLike]);
                                });
                        });
                    }
                });
            }
        });
    }

    public function scopeFilterProjectOnly($query, Request $request)
    {
        return $query
            ->when(
                $request->filled('type') && $request->type !== 'all',
                fn($q) => $q->where('type_number', $request->type)
            )
            ->when(
                $request->filled('industry') && $request->industry !== 'all',
                fn($q) => $q->where('industry_number', $request->industry)
            )
            ->when(
                $request->filled('district'),
                fn($q) => $q->whereHas('districts', fn($q2) => $q2->where('name', 'like', '%' . $request->district . '%'))
            );
    }

    protected static function booted()
    {
        static::creating(function ($project) {
            // Chỉ tạo slug nếu chưa có
            if (empty($project->slug) && !empty($project->name)) {
                $project->slug = Str::slug($project->name);
            }
        });

        // Tự động ẩn dự án ở trang chủ/bản đồ nếu is_hidden = 1
        if (!request()->is('backend*')) {
            static::addGlobalScope('active', function ($builder) {
                $builder->where('is_hidden', 0);
            });
        }
    }

    public static function makeOptionColumnButton(): array
    {
        $options = [
            'view' => [
                'route' => 'project_detail',
            ]
        ];

        foreach (['edit', 'delete'] as $action) {
            if (Gate::allows('project/' . $action)) {
                $options[$action] = [
                    'route' => 'backend_project_' . $action,
                ];
            }
        }

        return $options;
    }
    public static function makeListType($selected = null, $include_default = false)
    {
        $types = ProjectType::all();
        $html = '';

        // Nếu cần hiển thị option mặc định
        if ($include_default || $selected === null) {
            $isSelected = ($selected === null) ? 'selected' : '';
            $html .= "<option value=\"\" {$isSelected}>-- Chọn loại dự án --</option>";
        }

        foreach ($types as $type) {
            $isSelected = ($type->id == $selected) ? 'selected' : '';
            $html .= "<option value=\"{$type->id}\" {$isSelected}>{$type->name}</option>";
        }

        // Trường hợp giá trị $selected không nằm trong danh sách, hiển thị "Khác"
        if (
            $selected !== null &&
            $selected != 0 &&
            !$types->pluck('id')->contains($selected)
        ) {
            $html .= "<option value=\"{$selected}\" selected>Khác</option>";
        }

        return $html;
    }
    public static function makeListIndustry($selected = null, $include_default = false)
    {
        $industries = ProjectIndustries::all();
        $html = '';

        if ($include_default || $selected === null) {
            $isSelected = ($selected === null) ? 'selected' : '';
            $html .= "<option value=\"\" {$isSelected}>-- Chọn Ngành / Lĩnh vực --</option>";
        }

        foreach ($industries as $industry) {
            $isSelected = ($industry->id == $selected) ? 'selected' : '';
            $html .= "<option value=\"{$industry->id}\" {$isSelected}>{$industry->name}</option>";
        }

        if (
            $selected !== null &&
            $selected != 0 &&
            !$industries->pluck('id')->contains($selected)
        ) {
            $html .= "<option value=\"{$selected}\" selected>Khác</option>";
        }

        return $html;
    }

    public static function makeListDistricts()
    {
        return District::pluck('name', 'id')->toArray();
    }

    public static function makeListLayout($selected = null, $include_default = false)
    {
        $layouts = self::LAYOUTS;

        $html = '';

        if ($include_default || $selected === null) {
            $isSelected = ($selected === null) ? 'selected' : '';
            $html .= "<option value=\"\" {$isSelected}>-- Chọn Layout --</option>";
        }

        foreach ($layouts as $id => $name) {
            $isSelected = ($id == $selected) ? 'selected' : '';
            $html .= "<option value=\"{$id}\" {$isSelected}>{$name}</option>";
        }

        return $html;
    }

    public static function makeListUnit($selected = null, $include_default = false)
    {
        $units = self::UNIT_OPTIONS;
        $html = '<option value="">-- Chọn đơn vị --</option>';
        foreach ($units as $key => $value) {
            $isSelected = ($key == $selected) ? 'selected' : '';
            $html .= "<option value=\"{$key}\" {$isSelected}>{$value}</option>";
        }

        return $html;
    }

    public function scopeWithRelations($query)
    {
        return $query->with(['type', 'industry', 'districts', 'interests']);
    }
    public function scopeVisibleFor($query, $user)
    {
        return $query->where(function ($q) use ($user) {

            if ($user->is_super_admin || $user->is_approve) {
                $q->where(function ($sub) {
                    $sub->where('is_draft', false)
                        ->where(function ($s) {
                            $s->whereDoesntHave('draft')
                                ->orWhereHas('draft', function ($d) {
                                    $d->where('status', 'rejected');
                                });
                        });
                })
                    ->orWhere(function ($sub) {
                        $sub->where('is_draft', true)
                            ->where('status', '!=', 'rejected');
                    });
            } else {
                $q->where(function ($sub) {
                    $sub->where('is_draft', false)
                        ->whereDoesntHave('draft');
                })
                    ->orWhere(function ($sub) {
                        $sub->where('is_draft', true);
                    });
            }
        });
    }

    public function pendingSkinApproval()
    {
        return $this->hasOne(SkinApproval::class, 'record_id')
            ->where('type', SkinApproval::TYPE_LOCATION)
            ->where('status', 'pending');
    }

    public function skinApprovals()
    {
        return $this->hasMany(SkinApproval::class, 'vrtour_id');
    }

    public function panoramas()
    {
        return $this->hasMany(Panorama::class, 'vrtour_id', 'id');
    }

    public function welcomeScreen()
    {
        return $this->hasOne(WelcomeScreen::class, 'vrtour_id', 'id');
    }

    public function isVrtourReady()
    {
        return $this->panoramas()->where('is_draft', false)->exists() && $this->welcomeScreen()->exists();
    }

    public function canShowVrtour()
    {
        return filled($this->link_vrtour) && !$this->hide_vrtour && $this->isVrtourReady();
    }

    /**
     * Ghi lại vrtour/<vrtour_code>/pano.js theo panorama đã xuất bản.
     * Trả về danh sách panorama vừa ghi để nơi gọi dùng lại, không phải query lần 2.
     */
    public function syncPanoFile()
    {
        $panoramas = Panorama::query()->where('vrtour_id', $this->getKey())->where('is_draft', 0)->get();
        $dir = 'vrtour/' . $this->vrtour_code;
        try {
            createFile($dir, 'pano.js');
            file_put_contents($dir . '/pano.js', $panoramas);
        } catch (\Throwable $e) {
            // Không để lỗi ghi file làm hỏng luồng chính (DB thường đã commit)
            Log::error('VRTour: ghi pano.js thất bại', [
                'vrtour_id' => $this->getKey(),
                'dir'       => $dir,
                'error'     => $e->getMessage(),
            ]);
        }

        return $panoramas;
    }

    public function syncHotspotFile()
    {
        $data = Hotspot::with('investmentProductStatus')->where('vrtour_id', $this->getKey())->where('is_draft', 0)->get()
            ->map(function ($h) {
                $arr = $h->toArray();
                $arr['status_color'] = optional($h->investmentProductStatus)->color_code;
                return $arr;
            });

        $dir = 'vrtour/' . $this->vrtour_code;
        createFile($dir, 'hotspot.js');
        file_put_contents($dir . '/hotspot.js', $data->toJson());
    }

    /**
 * Ghi lại vrtour/{vrtour_code}/hotspot-position.js
 * theo vị trí hotspot đã được duyệt của Panorama.
 */
    public function syncHotspotPositionFile(string $panoramaId)
    {
        $dir = 'vrtour/' . $this->vrtour_code;
        try {
            $row = VrtourHotspotPosition::query()->where('vrtour_id', $this->getKey())->where('panorama_id', $panoramaId)->first();
            // Chỉ lấy dữ liệu đã được duyệt.
            $data = $row?->approved_data ?? [];
            createFile($dir, 'hotspot-position.js');
            file_put_contents(
                $dir . '/hotspot-position.js',json_encode($data,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
            return $data;
        } catch (\Throwable $e) {
            Log::error('VRTour: ghi hotspot-position.js thất bại', [
                'vrtour_id'  => $this->getKey(),
                'panorama_id' => $panoramaId,
                'dir'        => $dir,
                'error'      => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function getLegalAccessLevels(): array
    {
        if (empty($this->legal_access_levels)) {
            $files = $this->legal_file ? explode(';', $this->legal_file) : [];
            return array_fill(0, count($files), 'public');
        }
        return explode(';', $this->legal_access_levels);
    }

    public function checkLegalFileAccess(int $index, $user = null): array
    {
        $levels = $this->getLegalAccessLevels();
        $level = $levels[$index] ?? 'public';

        $guest = $user ?: auth('guest')->user();
        $isLoggedIn = $guest !== null;
        $invType = $guest ? $guest->investor_type : null;

        if ($level === 'public') {
            return [
                'can_access' => true,
                'level' => 'public',
                'level_label' => __('app.access_public'),
                'reason' => null,
            ];
        }

        if ($level === 'login_required') {
            if ($isLoggedIn) {
                return [
                    'can_access' => true,
                    'level' => 'login_required',
                    'level_label' => __('app.access_login_required'),
                    'reason' => null,
                ];
            }
            return [
                'can_access' => false,
                'level' => 'login_required',
                'level_label' => __('app.access_login_required'),
                'reason' => 'login',
            ];
        }

        // internal level
        if ($isLoggedIn && in_array($invType, ['organization', 'fdi'])) {
            return [
                'can_access' => true,
                'level' => 'internal',
                'level_label' => __('app.access_internal'),
                'reason' => null,
            ];
        }

        return [
            'can_access' => false,
            'level' => 'internal',
            'level_label' => __('app.access_internal'),
            'reason' => $isLoggedIn ? 'role' : 'login',
        ];
    }

    /**
     * Đảm bảo mọi đường dẫn VR Tour luôn trỏ đúng domain môi trường hiện tại và dùng HTTPS (trừ localhost).
     */
    public function getLinkVrtourAttribute($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }

        $value = localize_portal_url($value) ?? $value;

        if (str_starts_with($value, 'http://') && !str_contains($value, 'http://localhost') && !str_contains($value, 'http://127.0.0.1')) {
            return 'https://' . substr($value, 7);
        }

        return $value;
    }

    public function hotspotPositions()
    {
        return $this->hasMany(VrtourHotspotPosition::class, 'vrtour_id', 'id');
    }

    public function vrtourBaseUrl(): string
    {
        $link = trim((string) $this->link_vrtour); // đã đi qua accessor ở trên

        if ($link === '' || preg_match('#^https?://#i', $link)) {
            return rtrim($link, '/');
        }

        $host = config('cms.vrtour_base_url') ?: request()->getSchemeAndHttpHost();

        return rtrim($host, '/') . '/' . trim($link, '/');
    }
}