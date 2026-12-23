<?php

namespace App\Http\Controllers\Backend;

use App\Exports\ProjectsExport;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Libs\DataGrid;
use App\Models\District;
use App\Models\Group;
use App\Models\ProjectIndustries;
use App\Models\ProjectProgress;
use App\Models\ProjectType;
use App\Models\ProjectVersion;
use App\Models\RailwayLine;
use App\Services\ProjectProgressDiffService;
use App\Services\ProjectVersionService;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelType;

class ProjectController extends Controller
{
    private Project $project;

    public function __construct(Project $project)
    {
        $this->project = $project;
        $this->selectedMainMenu = 'project';

        parent::__construct();

        if (!Gate::allows('project')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }

    public function index(Request $request)
    {
        $this->selectedSubMenu('project');
        $filter = [
            'name' => $request->get('name', ''),
            'type_number' => $request->get('type_number') !== null ? (int) $request->get('type_number') : null,
            'industry_number' => $request->get('industry_number') !== null ? (int) $request->get('industry_number') : null,
            'district_id' => $request->get('district_id') !== null ? (int) $request->get('district_id') : null,
        ];
    
        $activeTab = $request->get('tab', 'approved');
        $paginate = 10;
        $user = auth('web')->user();

        $baseQuery = $this->project
            ->with(['type', 'industry', 'districts', 'draft', 'parent', 'submitter', 'rejector'])
            ->orderBy('is_pinned', 'desc')
            ->orderByRaw('CASE WHEN pin_order IS NULL THEN 999999 ELSE pin_order END ASC')
            ->orderBy('updated_at', 'desc');

        // Áp dụng filter
        if (!empty($filter['name'])) {
            $baseQuery->where('name', 'like', '%' . $filter['name'] . '%');
        }

        if (!is_null($filter['type_number'])) {
            $baseQuery->where('type_number', $filter['type_number']);
        }

        if (!is_null($filter['industry_number'])) {
            $baseQuery->where('industry_number', $filter['industry_number']);
        }

        if (!is_null($filter['district_id'])) {
            $baseQuery->whereHas('districts', function ($q) use ($filter) {
                $q->where('district_id', $filter['district_id']);
            });
        }

        // Giới hạn theo scope quyền truy cập
        $scope = $user->getScope('project');
        if (!empty($scope)) {
            $baseQuery->whereIn('id', $scope);
        }

        $visibleQuery = (clone $baseQuery)->visibleFor($user);
        $pendingCount = (clone $visibleQuery)->whereIn('status', ['pending', 'pending_delete'])->count();

        $rejectedQuery = (clone $baseQuery)->where('status', 'rejected');
        if (!($user->is_super_admin || $user->is_approve)) {
            $rejectedQuery->where(function ($q) use ($user) {
                $q->where('submitted_by', $user->id)
                    ->orWhereNull('submitted_by');
            });
        }
        $rejectedCount = (clone $rejectedQuery)->count();

        if ($activeTab === 'pending') {
            $query = (clone $visibleQuery)->whereIn('status', ['pending', 'pending_delete']);
        } elseif ($activeTab === 'rejected') {
            $query = $rejectedQuery;
        } else {
            $query = (clone $visibleQuery)->whereNotIn('status', ['pending', 'pending_delete', 'rejected']);
        }

        $projects = $query->paginate($paginate);

        $route_name = 'backend_project_edit';
        $option_column_button = Project::makeOptionColumnButton();

        $clsDataGrid = new DataGrid();
        $clsDataGrid->setLinkEdit($route_name);
        $clsDataGrid->addColumnLabel("name", "Tên dự án", "width='10%' nowrap", 1, '', function ($col, $val, $id, $row) {
            $html = e($row->name);
    
            // Hiển thị nhãn trạng thái
            if ($row->is_draft && $row->status !== 'pending_delete') {
                $html .= " <span class='badge bg-warning'>Bản chỉnh sửa</span>";
            }
            if ($row->is_draft && $row->status === 'pending_delete') {
                $html .= " <span class='badge bg-danger'>Yêu cầu xóa</span>";
            }
    
            // Hiển thị trạng thái duyệt
            if ($row->status === 'pending') {
                if ($row->approval_level == 0) $html .= " <span class='badge bg-secondary'>Chờ duyệt cấp 1</span>";
                elseif ($row->approval_level == 1) $html .= " <span class='badge bg-primary'>Chờ duyệt cấp 2</span>";
            } elseif ($row->status === 'pending_delete') {
                if ($row->approval_level == 0) $html .= " <span class='badge bg-secondary'>Chờ duyệt xóa cấp 1</span>";
                elseif ($row->approval_level == 1) $html .= " <span class='badge bg-primary'>Chờ duyệt xóa cấp 2</span>";
            } elseif ($row->status === 'approved') {
                $html .= " <span class='badge bg-success'>Đã duyệt</span>";
            } elseif ($row->status === 'rejected') {
                $html .= " <span class='badge bg-danger'>Yêu cầu chỉnh sửa</span>";
            }

            // Hiển thị thông tin người đề xuất và thời gian đề xuất
            if ($row->is_draft || in_array($row->status, ['pending', 'pending_delete', 'rejected'], true)) {
                $submitterName = optional($row->submitter)->name ?: optional($row->submitter)->email;
                $submittedTime = ($row->submitted_at ?? $row->updated_at)?->format('H:i d/m/Y');
                if ($submitterName) {
                    $html .= "<div class='small text-muted mt-1'><i class='fas fa-user-edit mr-1'></i>Đề xuất bởi <strong>" . e($submitterName) . "</strong>" . ($submittedTime ? " lúc " . e($submittedTime) : "") . "</div>";
                } elseif ($submittedTime) {
                    $html .= "<div class='small text-muted mt-1'><i class='far fa-clock mr-1'></i>Đề xuất lúc " . e($submittedTime) . "</div>";
                }
            }

            if ($row->status === 'rejected' && !empty($row->revision_note)) {
                $rejectorName = optional($row->rejector)->name ?: optional($row->rejector)->email;
                $rejectedTime = $row->rejected_at?->format('H:i d/m/Y');
                $html .= "<div class='small text-danger mt-1'><i class='fas fa-exclamation-circle mr-1'></i><strong>Yêu cầu chỉnh sửa" . ($rejectorName ? " (" . e($rejectorName) . ($rejectedTime ? " - " . e($rejectedTime) : "") . ")" : "") . ":</strong> " . e(Str::limit($row->revision_note, 140)) . "</div>";
            }

            return $html;
        });
    
        $clsDataGrid->addColumnImage("banner_image", "Ảnh chính", "", "width='10%' nowrap");
        $clsDataGrid->addColumnLabel("coordinates", "Tọa độ(lat/lng)", "width='10%' nowrap", 1, '', function ($col, $val, $id, $row) {
            return ($row->lat && $row->lng) ? "{$row->lat} - {$row->lng}" : '';
        });
        $clsDataGrid->addColumnLabel('area', 'Giá trị', "width='10%' nowrap", 1, '', function ($col, $val, $id, $row) {
            return $row->area ? number_format($row->area) : '';
        });
        $clsDataGrid->addColumnLabel('unit', 'Đơn vị tính', "width='5%' nowrap", 1, '', function ($col, $val, $id, $row) {
            return Project::UNIT_OPTIONS[$row->unit] ?? '';
        });
        $clsDataGrid->addColumnLabel("type.name", "Loại dự án", "width='10%' nowrap");
        $clsDataGrid->addColumnLabel("industry.name", "Ngành nghề", "width='2%' nowrap");
        $clsDataGrid->addColumnLabel("districts", "Khu vực", "width='15%' nowrap", 1, '', function ($col, $val, $id, $row) {
            return collect($row->districts)->pluck('name')->implode(', ');
        });
        $clsDataGrid->addColumnLabel("is_hidden", "Trạng thái", "width='5%' nowrap", 1, '', function ($col, $val, $id, $row) {
            return $row->is_hidden 
                ? "<span class='badge bg-danger'>Đang ẩn</span>" 
                : "<span class='badge bg-success'>Đang hiện</span>";
        });
        $clsDataGrid->addColumnDate("created_at", "Ngày tạo", "width='10%' nowrap", 'd-m-Y');
        $clsDataGrid->addColumnButton('id', '&nbsp', $option_column_button, "width='5%' nowrap ");

        $dataGrid = $clsDataGrid->showDataGrid($projects, $paginate, $projects->total());

        $types = ProjectType::pluck('name', 'id');
        $industries = ProjectIndustries::pluck('name', 'id');
        $districts = District::pluck('name', 'id');

        return view('backend.project.index', compact(
            'projects',
            'dataGrid',
            'filter',
            'types',
            'industries',
            'districts',
            'activeTab',
            'pendingCount',
            'rejectedCount'
        ));
    }

    public function saveDataIndex(Request $request)
    {
        // foreach ($request->ids as $id) {
        //     $p = Project::find($id);
        //     if (!Gate::allows('project/edit', $p)) {
        //         abort(403);
        //     }
        // }

        $update = $request->get('update', []);
        foreach ($update as $key => $value) {
            Project::where('id', $key)->update($value);
        }
        return redirect()->route('backend_project')->with('success', 'Cập nhật thông tin thành công');
    }

    public function edit(Project $project)
    {
        if ($project->exists && !Gate::allows('project/edit', $project)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
        if (!$project->exists && !Gate::allows('project/add')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $option_types = Project::makeListType($project->type_number, true);
        $option_industries = Project::makeListIndustry($project->industry_number, true);
        $option_districts = Project::makeListDistricts();
        $option_layouts = Project::makeListLayout($project->layout_id, true);
        $option_units = Project::makeListUnit($project->unit, true);
        $option_railway_lines = RailwayLine::orderBy('sort_order')->pluck('name', 'name')->toArray();
        $selected_railway_lines = $this->normalizeRailwayLineSelection($project->railway_lines ?? [], $option_railway_lines);
        $railway_industry_number = Project::RAILWAY_INDUSTRY_NUMBER;
        $option_invest_statuses = Project::makeListInvestmentStatuses($project->is_invest ?? 0);
        $option_map_layers = \Illuminate\Support\Facades\Schema::hasTable('map_layers')
            ? \App\Models\MapLayer::ordered()->pluck('name', 'id')->toArray()
            : [];
        $selected_map_layers = ($project->exists && \Illuminate\Support\Facades\Schema::hasTable('project_map_layer'))
            ? $project->mapLayers()->pluck('map_layers.id')->toArray()
            : [];
        $marker_icons = Project::MARKER_ICONS;

        $parentData = [];
        $draftData = [];
        $peerDrafts = collect();
        $peerDraftDiffs = [];
        $mainProject = $project->exists
            ? ($project->parent_id ? Project::find($project->parent_id) : $project)
            : null;
        $versionsCount = 0;

        if ($project->exists) {
            $project->loadMissing('submitter');
        }

        if ($mainProject) {
            if (ProjectVersionService::tableReady()) {
                $versionsCount = ProjectVersion::where('project_id', $mainProject->id)->count();
            }

            $peerDraftsQuery = Project::with(['submitter', 'districts'])
                ->where('parent_id', $mainProject->id)
                ->where('is_draft', true)
                ->where('status', 'pending');

            if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'submitted_at')) {
                $peerDraftsQuery->orderByDesc('submitted_at');
            }

            $peerDrafts = $peerDraftsQuery
                ->orderByDesc('updated_at')
                ->get();

            foreach ($peerDrafts as $d) {
                $pair = $this->buildProjectDiffData($mainProject, $d);
                $peerDraftDiffs[] = [
                    'id'              => $d->id,
                    'is_current'      => $d->id === $project->id,
                    'submitter_name'  => optional($d->submitter)->name ?: (optional($d->submitter)->email ?: 'Không xác định'),
                    'submitter_email' => optional($d->submitter)->email,
                    'submitted_at'    => ($d->submitted_at ?? $d->updated_at)?->format('H:i d/m/Y') ?? '',
                    'approval_level'  => (int) $d->approval_level,
                    'max_approval'    => (int) ($d->max_approval ?: 2),
                    'edit_url'        => route('backend_project_edit', $d->id),
                    'parentData'      => $pair['parentData'],
                    'draftData'       => $pair['draftData'],
                ];
            }

            if ($project->is_draft && $project->parent_id) {
                $currentPair = $this->buildProjectDiffData($mainProject, $project);
                $parentData = $currentPair['parentData'];
                $draftData = $currentPair['draftData'];
            }
        }

        return view('backend.project.create', compact(
            'project',
            'mainProject',
            'option_types',
            'option_industries',
            'option_districts',
            'option_layouts',
            'option_units',
            'option_railway_lines',
            'selected_railway_lines',
            'railway_industry_number',
            'option_invest_statuses',
            'option_map_layers',
            'selected_map_layers',
            'marker_icons',
            'parentData',
            'draftData',
            'peerDrafts',
            'peerDraftDiffs',
            'versionsCount'
        ));
    }

    private function buildProjectDiffData(Project $parent, Project $draft): array
    {
        $parentData = [];
        $draftData = [];

        $standardFields = [
            'price' => 'Giá',
            'area' => 'Diện tích',
            'unit' => 'Đơn vị tính',
            'lat' => 'Vĩ độ (Lat)',
            'lng' => 'Kinh độ (Lng)',
            'boundary' => 'Tọa độ boundary',
            'type_number' => 'Loại dự án',
            'industry_number' => 'Ngành/Lĩnh vực',
            'railway_lines' => 'Các tuyến ĐSĐT liên kết',
            'has_occupancy_rate' => 'Bật tỷ lệ lấp đầy',
            'occupancy_rate' => 'Tỷ lệ lấp đầy',
            'link_vrtour' => 'Link VR360',
            'hide_vrtour' => 'Ẩn VR Tour',
            'link_sand_table' => 'Link Sa Bàn',
            'hide_saban' => 'Ẩn sa bàn ảo',
            'is_invest' => 'Trạng thái đầu tư (0,1,2)',
            'layout_id' => 'Layout hiển thị',
            'is_pinned' => 'Có ghim dự án',
            'pin_order' => 'Thứ tự ghim',
            'is_hidden' => 'Ẩn dự án',
            'banner_image' => 'Ảnh Banner',
            'detail_image' => 'Ảnh chi tiết',
            'location_image' => 'Ảnh vị trí',
        ];
        foreach ($standardFields as $field => $label) {
            $pVal = $parent->$field ?? '';
            $dVal = $draft->$field ?? '';
            if (is_array($pVal)) $pVal = implode(', ', $pVal);
            if (is_array($dVal)) $dVal = implode(', ', $dVal);
            $parentData[$label] = (string) $pVal;
            $draftData[$label] = (string) $dVal;
        }

        if ($parent->relationLoaded('districts') || $parent->districts()->exists() || $draft->districts()->exists()) {
            $parentData['Khu vực'] = $parent->districts->pluck('name')->implode(', ');
            $draftData['Khu vực'] = $draft->districts->pluck('name')->implode(', ');
        }

        $locales = ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh'];
        foreach ($draft->translatable as $field) {
            foreach ($locales as $locale => $localeName) {
                $parentVal = $parent->getTranslation($field, $locale, false);
                $draftVal = $draft->getTranslation($field, $locale, false);

                if (is_array($parentVal) || is_object($parentVal)) $parentVal = json_encode($parentVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if (is_array($draftVal) || is_object($draftVal)) $draftVal = json_encode($draftVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $parentData["{$field} ({$localeName})"] = (string) $parentVal;
                $draftData["{$field} ({$localeName})"] = (string) $draftVal;
            }
        }

        $trailingFields = [
            'advantage_images' => 'Ảnh thế mạnh',
            'design_images' => 'Ảnh thiết kế',
            'legal_file' => 'Tệp đính kèm văn bản pháp quy',
            'legal_access_levels' => 'Cấp độ quyền tài liệu pháp lý',
            'pdf_file' => 'Tệp PDF',
        ];
        foreach ($trailingFields as $field => $label) {
            $parentData[$label] = (string) ($parent->$field ?? '');
            $draftData[$label] = (string) ($draft->$field ?? '');
        }

        // So sánh thay đổi Tiến độ triển khai dự án (chỉ khi bản nháp có lưu bản chỉnh sửa tiến độ riêng)
        $draftProgress = ProjectProgress::with(['milestones.items'])
            ->where('project_id', $draft->id)
            ->first();
        if ($draftProgress) {
            $parentProgress = ProjectProgress::with(['milestones.items'])
                ->where('project_id', $parent->id)
                ->first();

            $progressDiff = ProjectProgressDiffService::buildDiffPairs(
                ProjectProgressDiffService::snapshotFromModel($parentProgress),
                ProjectProgressDiffService::snapshotFromModel($draftProgress)
            );

            foreach ($progressDiff['new'] as $label => $newVal) {
                $parentData[$label] = $progressDiff['old'][$label] ?? '';
                $draftData[$label] = $newVal;
            }
        }

        return [
            'parentData' => $parentData,
            'draftData'  => $draftData,
        ];
    }

    private function normalizeRailwayLineSelection(array $selectedLines, array $options): array
    {
        $optionLookup = collect(array_keys($options))
            ->mapWithKeys(fn($line) => [mb_strtolower($line) => $line]);

        return collect($selectedLines)
            ->map(fn($line) => $optionLookup->get(mb_strtolower(trim($line)), trim($line)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function save(Project $project, Request $request)
    {
        $user = auth('web')->user();

        if ($project->exists && !Gate::allows('project/edit', $project)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
        if (!$project->exists && !Gate::allows('project/add')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $locales = config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']);
        $firstLocale = array_key_first($locales);
        $validationRules = [];
        $translatableFields = [
            'name',
            'slug',
            'short_desc',
            'description',
            'design_short_desc',
            'legal_short_desc',
            'advantage_titles',
            'advantage_descs',
            'design_descs',
        ];

        // 1. Validation cho các trường đa ngôn ngữ
        foreach (array_keys($locales) as $locale) {
            // Name: Bắt buộc cho ngôn ngữ chính
            $validationRules["name.{$locale}"] = $locale === $firstLocale ? 'required|max:255' : 'nullable|max:255';

            // Slug: Không cần validate unique ở đây, xử lý thủ công sau
            $validationRules["slug.{$locale}"] = 'nullable|alpha_dash|max:255';

            // Short_desc & Description: Bắt buộc cho ngôn ngữ chính
            $validationRules["short_desc.{$locale}"] = $locale === $firstLocale ? 'required' : 'nullable';
            $validationRules["description.{$locale}"] = $locale === $firstLocale ? 'required' : 'nullable';

            // Các trường còn lại (mô tả ngắn thiết kế, pháp lý)
            $validationRules["design_short_desc.{$locale}"] = 'nullable';
            $validationRules["legal_short_desc.{$locale}"] = 'nullable|string';

            // Các trường dạng array/JSON
            $validationRules["advantage_titles.{$locale}"] = 'nullable|array';
            $validationRules["advantage_titles.{$locale}.*"] = 'nullable|string';
            $validationRules["advantage_descs.{$locale}"] = 'nullable|array';
            $validationRules["advantage_descs.{$locale}.*"] = 'nullable';
            $validationRules["design_descs.{$locale}"] = 'nullable|array';
            $validationRules["design_descs.{$locale}.*"] = 'nullable';
            $validationRules["files_descs.{$locale}"] = 'nullable|array';
            $validationRules["files_descs.{$locale}.*"] = 'nullable';
        }

        // 2. Validation cho các trường đơn ngữ
        $validationRules = array_merge($validationRules, [
            'banner_image' => 'nullable|max:2048',
            'detail_image' => 'nullable|max:2048',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'marker_icon' => 'nullable|string|max:255',
            'map_removed_reason' => 'nullable|string|max:2000',
            'map_layers' => 'nullable|array',
            'map_layers.*' => 'integer|exists:map_layers,id',
            'boundary' => 'nullable|string',
            'railway_lines' => 'nullable',
            'area' => 'nullable|numeric|min:0',
            'unit' => 'nullable|integer',
            'type_number' => 'nullable|integer|min:0|exists:project_types,id',
            'industry_number' => 'nullable|integer|min:0|exists:project_industries,id',
            'price' => 'nullable|numeric|min:0',
            'location_image' => 'nullable|max:2048',
            'districts' => 'nullable|array',
            'districts.*' => 'integer|exists:districts,id',
            'advantage_images' => 'nullable|array',
            'advantage_images.*' => 'nullable',
            'design_images' => 'nullable|array',
            'design_images.*' => 'nullable|max:2048',
            'files_images' => 'nullable|array',
            'files_images.*' => 'nullable|max:10240',
            'files_access_levels' => 'nullable|array',
            'files_access_levels.*' => 'nullable|in:public,login_required,internal',
            'link_vrtour' => ['nullable', 'string', 'max:500', 'regex:/^(\/|https?:\/\/)/i'],
            'link_sand_table' => ['nullable', 'string', 'max:500', 'regex:/^(\/|https?:\/\/)/i'],
            'layout_id' => 'required|integer|min:1|max:3',
            'is_invest' => 'nullable|integer|in:0,1,2',
            'is_pinned' => 'nullable|boolean',
            'pin_order' => 'nullable|integer|min:1',
            'is_hidden' => 'nullable|boolean',
            'hide_vrtour' => 'nullable|boolean',
            'hide_saban' => 'nullable|boolean',
        ]);

        $validated = $request->validate($validationRules);

        // Kiểm tra payload tiến độ triển khai (nếu có chỉnh sửa trong tab Tiến độ dự án)
        $progressCheck = $this->extractValidatedProgressPayload($request, $project->exists ? $project : null);
        if ($progressCheck['error'] !== null) {
            $backUrl = url()->previous();
            if ($request->input('active_tab') === '#project-tab-progress' && !str_contains($backUrl, '#')) {
                $backUrl .= '#project-tab-progress';
            }
            return redirect($backUrl)
                ->withInput()
                ->withErrors(['progress_payload' => $progressCheck['error']]);
        }
        $railwayLines = $request->input('railway_lines', []);
        $railwayLines = is_array($railwayLines) ? $railwayLines : preg_split('/[,;\n]+/', (string) $railwayLines, -1, PREG_SPLIT_NO_EMPTY);
        $validated['railway_lines'] = collect($railwayLines)
            ->map(fn($line) => trim($line))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ((int) ($validated['industry_number'] ?? 0) !== Project::RAILWAY_INDUSTRY_NUMBER) {
            $validated['railway_lines'] = [];
        }

        if ($request->has('advantage_images')) {
            if (is_array($request->advantage_images) && count($request->advantage_images) > 0) {
                // Có ảnh mới -> lọc và nối chuỗi
                $validated['advantage_images'] = implode(';', array_filter(array_map('trim', $request->advantage_images)));
            } else {
                // Array rỗng hoặc null -> xóa hết ảnh
                $validated['advantage_images'] = null;
            }
        } else {
            $validated['advantage_images'] = null;
        }

        // Xử lý design_images
        if ($request->has('design_images')) {
            if (is_array($request->design_images) && count($request->design_images) > 0) {
                $validated['design_images'] = implode(';', array_filter(array_map('trim', $request->design_images)));
            } else {
                $validated['design_images'] = null;
            }
        } else {
            $validated['design_images'] = null;
        }

        if ($request->has('files_images')) {
            if (is_array($request->files_images) && count($request->files_images) > 0) {
                $validated['files_images'] = implode(';', array_filter(array_map('trim', $request->files_images)));
            } else {
                $validated['files_images'] = null;
            }
        } else {
            $validated['files_images'] = null;
        }

        // Xử lý files_access_levels
        if ($request->has('files_access_levels') && is_array($request->files_access_levels)) {
            $levels = array_map(function($lvl) {
                return in_array($lvl, ['public', 'login_required', 'internal'], true) ? $lvl : 'public';
            }, $request->files_access_levels);
            $validated['files_access_levels'] = implode(';', $levels);
        } else {
            $fileCount = $request->has('files_images') && is_array($request->files_images) ? count(array_filter($request->files_images)) : 0;
            $validated['files_access_levels'] = $fileCount > 0 ? implode(';', array_fill(0, $fileCount, 'public')) : null;
        }

        // ✅ FIXED: Chuẩn bị data đa ngôn ngữ
        $translatableData = [];

        foreach (array_keys($locales) as $locale) {
            $translatableData['name'][$locale] = $request->input("name.{$locale}");
            $translatableData['slug'][$locale] = $request->input("slug.{$locale}");
            $translatableData['short_desc'][$locale] = $request->input("short_desc.{$locale}");
            $translatableData['description'][$locale] = $request->input("description.{$locale}");
            $translatableData['design_short_desc'][$locale] = $request->input("design_short_desc.{$locale}");
            $translatableData['legal_short_desc'][$locale] = $request->input("legal_short_desc.{$locale}");

            // ✅ FIXED: Xử lý JSON/Array fields với tên trường đúng trong DB
            // advantage_titles
            $advTitles = $request->input("advantage_titles.{$locale}");
            $translatableData['advantage_titles'][$locale] = is_array($advTitles)
                ? json_encode(array_map('trim', array_filter($advTitles)))
                : null;

            // advantage_descs -> advantage_descriptions (tên trong DB)
            $advDescs = $request->input("advantage_descs.{$locale}");
            $translatableData['advantage_descriptions'][$locale] = is_array($advDescs)
                ? json_encode(array_map('trim', array_filter($advDescs)))
                : null;

            // design_descs -> design_description (tên trong DB)
            $designDescs = $request->input("design_descs.{$locale}");
            $translatableData['design_description'][$locale] = is_array($designDescs)
                ? json_encode(array_map('trim', array_filter($designDescs)))
                : null;

            // files_descs -> legal_description (tên trong DB)
            $filesDescs = $request->input("files_descs.{$locale}");
            $translatableData['legal_description'][$locale] = is_array($filesDescs)
                ? json_encode(array_map('trim', array_filter($filesDescs)))
                : null;
        }

        try {
            if (!$project->exists) {
                // 🟩 Tạo bản chính mới
                $project->fill($validated);
                $project->legal_file = $validated['files_images'] ?? null;
                $project->legal_access_levels = $validated['files_access_levels'] ?? null;

                // Gán các trường đa ngôn ngữ
                foreach ($translatableData as $key => $values) {
                    $project->setTranslations($key, $values);
                }

                // Trạng thái duyệt
                $project->approval_level = $user->is_super_admin ? 2 : ($user->is_approve ? 1 : 0);
                $project->max_approval = 2;
                $project->is_draft = false;
                $project->status = $user->is_super_admin ? 'approved' : 'pending';
                $project->submitted_by = $user->id;
                $project->submitted_at = now();

                // Tạo slug unique cho tất cả ngôn ngữ
                $slugTranslations = [];
                foreach (array_keys($locales) as $locale) {
                    $requestedSlug = $translatableData['slug'][$locale] ?: Str::slug($translatableData['name'][$locale]);
                    $slug = Str::slug($requestedSlug);
                    $originalSlug = $slug;
                    $counter = 1;
                    while (Project::where("slug->$locale", $slug)->exists()) {
                        $slug = $originalSlug . '-' . $counter++;
                    }
                    $slugTranslations[$locale] = $slug;
                }
                $project->setTranslations('slug', $slugTranslations);
                $firstLocaleSlug = $slugTranslations[$firstLocale];
                $project->vrtour_code = 'vrtour-' . $firstLocaleSlug;
                $project->link = $project->buildDetailUrl();
                $project->save();

                if ($request->filled('districts')) {
                    $project->districts()->sync($request->input('districts'));
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('project_map_layer')) {
                    $project->mapLayers()->sync($request->input('map_layers', []));
                }

                if ($project->status === 'approved') {
                    $this->writeDocumentFile($project);
                    ProjectVersionService::recordVersion(
                        $project->fresh(),
                        'created',
                        'Tạo mới dự án',
                        $user->id,
                        $user->id
                    );
                }

                if (Gate::allows('project/add')) {
                    $this->addProjectToScope($user, $project->id);
                }
            } else {
                if ($user->is_super_admin) {
                    // 🟦 Super admin merge nháp vào bản chính
                    $wasDraft = (bool) $project->is_draft;
                    $proposedBy = $wasDraft ? $project->submitted_by : null;
                    $proposerName = $wasDraft ? (optional($project->submitter)->name ?: optional($project->submitter)->email) : null;
                    $mainProject = $project->parent_id ? Project::find($project->parent_id) : $project;

                    // Đảm bảo có bản gốc trong lịch sử phiên bản trước khi ghi đè
                    ProjectVersionService::ensureBaselineVersion($mainProject, $user->id);

                    $previousNames = $mainProject->getTranslations('name');
                    $previousSlugs = $mainProject->getTranslations('slug');

                    $wasHiddenBefore = (bool) $mainProject->is_hidden;
                    $nowHidden = (bool) ($validated['is_hidden'] ?? false);
                    if (!$wasHiddenBefore && $nowHidden && trim((string) $request->input('map_removed_reason', '')) === '') {
                        return redirect()->back()->withInput()->withErrors([
                            'map_removed_reason' => 'Vui lòng nhập lý do khi ẩn / gỡ dự án khỏi bản đồ.',
                        ]);
                    }

                    // Merge dữ liệu đơn ngữ
                    $mainProject->fill($validated);
                    if ($wasHiddenBefore !== $nowHidden && \Illuminate\Support\Facades\Schema::hasColumn('projects', 'map_removal_history')) {
                        $reason = trim((string) $request->input('map_removed_reason', ''));
                        $history = is_array($mainProject->map_removal_history) ? $mainProject->map_removal_history : [];
                        array_unshift($history, [
                            'action'  => $nowHidden ? 'removed' : 'restored',
                            'reason'  => $nowHidden ? ($reason ?: 'Ẩn dự án khỏi bản đồ') : 'Hiển thị lại dự án trên bản đồ công khai',
                            'by'      => $user->id,
                            'by_name' => $user->name ?: $user->email,
                            'at'      => now()->format('H:i d/m/Y'),
                        ]);
                        $mainProject->map_removal_history = array_slice($history, 0, 30);
                        if ($nowHidden) {
                            $mainProject->map_removed_reason = $reason;
                            $mainProject->map_removed_by = $user->id;
                            $mainProject->map_removed_at = now();
                        }
                    }
                    $mainProject->legal_file = $validated['files_images'];
                    $mainProject->legal_access_levels = $validated['files_access_levels'] ?? null;

                    // Gán các trường đa ngôn ngữ
                    foreach ($translatableData as $key => $values) {
                        $mainProject->setTranslations($key, $values);
                    }

                    // Reset duyệt
                    $mainProject->approval_level = $mainProject->max_approval;
                    $mainProject->status = 'approved';
                    $mainProject->is_draft = false;
                    $mainProject->parent_id = null;
                    $mainProject->submitted_by = null;
                    $mainProject->submitted_at = null;

                    // Slug unique cho tất cả ngôn ngữ (tự cập nhật theo tên nếu đổi tên dự án)
                    $mainProjectSlugTranslations = [];
                    foreach (array_keys($locales) as $locale) {
                        $oldName = trim((string) ($previousNames[$locale] ?? ''));
                        $newName = trim((string) ($translatableData['name'][$locale] ?? ''));
                        $oldSlug = preg_replace('/-draft$/', '', trim((string) ($previousSlugs[$locale] ?? '')));
                        $inputSlug = preg_replace('/-draft$/', '', trim((string) ($translatableData['slug'][$locale] ?? '')));

                        $nameChanged = $newName !== '' && $newName !== $oldName;
                        if ($nameChanged && ($inputSlug === '' || $inputSlug === $oldSlug)) {
                            $requestedSlug = Str::slug($newName);
                        } else {
                            $requestedSlug = $inputSlug ?: Str::slug($newName);
                        }
                        $slug = preg_replace('/-draft$/', '', Str::slug($requestedSlug));
                        $originalSlug = $slug;
                        $counter = 1;
                        while (Project::where("slug->$locale", $slug)->where('id', '<>', $mainProject->id)->exists()) {
                            $slug = $originalSlug . '-' . $counter++;
                        }
                        $mainProjectSlugTranslations[$locale] = $slug;
                    }
                    $mainProject->setTranslations('slug', $mainProjectSlugTranslations);
                    $mainProject->recordOldSlugs($previousSlugs, $mainProjectSlugTranslations);
                    $mainProject->link = $mainProject->buildDetailUrl();
                    
                    $wasChanged = $mainProject->isDirty(['status', 'legal_file', 'legal_access_levels']);
                    $mainProject->save();
                    $this->writeDocumentFile($mainProject);
    
                    if ($wasChanged) {
                        $this->notifyInterestedGuests($mainProject, 'vừa có cập nhật pháp lý hoặc thay đổi trạng thái');
                    }
                    // Đồng bộ districts
                    if (isset($validated['districts'])) {
                        $mainProject->districts()->sync($validated['districts']);
                    } else {
                        $mainProject->districts()->detach();
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('project_map_layer')) {
                        $mainProject->mapLayers()->sync($request->input('map_layers', []));
                    }

                    // Nếu đang thao tác trên 1 bản nháp cụ thể, chỉ gộp/xoá bản nháp đó (giữ nguyên bản nháp của user khác nếu có)
                    if ($wasDraft && $project->id !== $mainProject->id) {
                        if ($progressCheck['has_progress']) {
                            \App\Http\Controllers\ProjectProgressController::deleteProgressForProject($project->id);
                        } else {
                            \App\Http\Controllers\ProjectProgressController::mergeDraftProgressIntoParent($project, $mainProject);
                        }
                        $this->removeProjectFromScope($project->id);
                        $project->delete();
                    }

                    if ($progressCheck['has_progress']) {
                        \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                            $mainProject,
                            $progressCheck['data'],
                            true,
                            $request
                        );
                    }

                    // Lưu phiên bản mới vào Version History (giữ ít nhất 5 phiên bản)
                    ProjectVersionService::recordVersion(
                        $mainProject->fresh(),
                        $wasDraft ? 'approved' : 'updated',
                        $wasDraft
                            ? ($proposerName ? "Duyệt & cập nhật đề xuất của {$proposerName}" : 'Duyệt & cập nhật đề xuất chỉnh sửa')
                            : 'Super Admin cập nhật trực tiếp',
                        $user->id,
                        $proposedBy
                    );

                    $project = $mainProject;
                } else {
                    // 🟨 Người dùng thường (hỗ trợ mỗi user có bản đề xuất riêng khi nhiều user cùng sửa 1 dự án)
                    $isEditingApprovedMain = ($project->status === 'approved' && !$project->is_draft);
                    $isEditingOtherUsersDraft = ($project->is_draft && $project->parent_id && $project->submitted_by && (int) $project->submitted_by !== (int) $user->id);

                    if ($isEditingApprovedMain || $isEditingOtherUsersDraft) {
                        $baseParentId = $isEditingApprovedMain ? $project->id : $project->parent_id;
                        $baseParent = $isEditingApprovedMain ? $project : (Project::find($baseParentId) ?? $project);

                        // Tìm bản nháp riêng của user hiện tại (không ghi đè bản nháp của user khác)
                        $draft = Project::where('parent_id', $baseParentId)
                            ->where('is_draft', true)
                            ->where('submitted_by', $user->id)
                            ->where('status', '!=', 'pending_delete')
                            ->first();
                        
                        if (!$draft) {
                            $draft = $baseParent->replicate();
                            $draft->parent_id = $baseParentId;
                            $draft->is_draft = true;
                        }

                        // Cập nhật nháp với dữ liệu mới từ request
                        $draft->fill($validated);
                        $draft->legal_file = $validated['files_images'];
                        $draft->legal_access_levels = $validated['files_access_levels'] ?? null;
                        $draft->status = 'pending';
                        $draft->approval_level = $user->is_approve ? 1 : 0;
                        $draft->submitted_by = $user->id;
                        $draft->submitted_at = now();

                        // Xử lý slug cho bản nháp (luôn có hậu tố -draft và đảm bảo unique)
                        $draftSlugTranslations = [];
                        foreach (array_keys($locales) as $locale) {
                            $requestedSlug = $translatableData['slug'][$locale] ?: Str::slug($translatableData['name'][$locale]);
                            if (!Str::endsWith($requestedSlug, '-draft')) {
                                $requestedSlug .= '-draft';
                            }
                            
                            $slug = $requestedSlug;
                            $originalSlug = $slug;
                            $counter = 1;
                            while (Project::where("slug->$locale", $slug)->where('id', '<>', $draft->id)->exists()) {
                                $slug = $originalSlug . '-' . $counter++;
                            }
                            $draftSlugTranslations[$locale] = $slug;
                        }
                        $draft->setTranslations('slug', $draftSlugTranslations);
                        
                        // Gán các trường đa ngôn ngữ còn lại
                        foreach ($translatableData as $key => $values) {
                            if ($key !== 'slug') {
                                $draft->setTranslations($key, $values);
                            }
                        }

                        $draft->save();

                        if ($request->filled('districts')) {
                            $draft->districts()->sync($request->input('districts'));
                        } else {
                            $draft->districts()->detach();
                        }
                        if (\Illuminate\Support\Facades\Schema::hasTable('project_map_layer')) {
                            $draft->mapLayers()->sync($request->input('map_layers', []));
                        }

                        $this->addProjectToScope($user, $draft->id);

                        if ($progressCheck['has_progress']) {
                            \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                                $draft,
                                $progressCheck['data'],
                                false,
                                $request
                            );
                        }

                        $project = $draft;
                    } else {
                        // Cập nhật bản hiện tại (nháp của chính user hoặc dự án mới chưa duyệt)
                        $project->fill($validated);
                        $project->legal_file = $validated['files_images'];
                        $project->legal_access_levels = $validated['files_access_levels'] ?? null;

                        foreach ($translatableData as $key => $values) {
                            if ($key === 'slug') {
                                // Đảm bảo draft luôn có hậu tố -draft nếu chưa có và check unique
                                foreach ($values as $lang => $slugVal) {
                                    if (!Str::endsWith($slugVal, '-draft')) {
                                        $slugVal .= '-draft';
                                    }
                                    
                                    $slug = $slugVal;
                                    $originalSlug = $slug;
                                    $counter = 1;
                                    while (Project::where("slug->$lang", $slug)->where('id', '<>', $project->id)->exists()) {
                                        $slug = $originalSlug . '-' . $counter++;
                                    }
                                    $values[$lang] = $slug;
                                }
                            }
                            $project->setTranslations($key, $values);
                        }

                        $wasRejected = ($project->status === 'rejected');
                        $project->status = 'pending';
                        $project->approval_level = $user->is_approve ? 1 : 0;
                        $project->submitted_by = $project->submitted_by ?: $user->id;
                        $project->submitted_at = now();
                        $project->save();

                        if ($wasRejected) {
                            try {
                                \App\Models\User::notifyApprovers(
                                    'project',
                                    "Dự án '{$project->name}' đã được " . ($user->name ?: $user->email) . " chỉnh sửa theo yêu cầu và gửi duyệt lại.",
                                    route('backend_project_edit', $project->id)
                                );
                            } catch (\Throwable $e) {
                                \Illuminate\Support\Facades\Log::warning('Notify approvers on resubmission failed: ' . $e->getMessage());
                            }
                        }

                        if ($request->filled('districts')) {
                            $project->districts()->sync($request->input('districts'));
                        } else {
                            $project->districts()->detach();
                        }
                        if (\Illuminate\Support\Facades\Schema::hasTable('project_map_layer')) {
                            $project->mapLayers()->sync($request->input('map_layers', []));
                        }

                        if (Gate::allows('project/add')) {
                            $this->addProjectToScope($user, $project->id);
                        }

                        if ($progressCheck['has_progress']) {
                            \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                                $project,
                                $progressCheck['data'],
                                false,
                                $request
                            );
                        }
                    }
                }
            }

            if (!$project->is_draft) {
                $project->syncLocationJs();
            }

            $redirectUrl = route('backend_project_edit', $project);
            if ($request->input('active_tab') === '#project-tab-progress') {
                $redirectUrl .= '#project-tab-progress';
            }

            return redirect($redirectUrl)
                ->with('success', 'Lưu dữ liệu thành công ' . (
                    $user->is_super_admin ? '(Đã duyệt)' : ($user->is_approve ? '(Chờ duyệt cấp 2)' : '')
                ));
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => 'Lỗi khi lưu dữ liệu: ' . $e->getMessage()]);
        }
    }

    private function extractValidatedProgressPayload(Request $request, ?Project $project): array
    {
        $raw = $request->input('progress_payload');
        if ($raw === null || trim((string) $raw) === '') {
            return ['has_progress' => false, 'data' => null, 'error' => null];
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return ['has_progress' => true, 'data' => null, 'error' => 'Dữ liệu tiến độ dự án không hợp lệ.'];
        }

        $validation = \App\Http\Controllers\ProjectProgressController::validateAndNormalizePayload($decoded);
        if (!$validation['ok']) {
            return ['has_progress' => true, 'data' => null, 'error' => $validation['message']];
        }

        if ($project && $project->exists) {
            $lockError = \App\Http\Controllers\ProjectProgressController::checkOptimisticLock(
                $project->id,
                $validation['data']['updated_at'] ?? null
            );
            if ($lockError !== null) {
                return ['has_progress' => true, 'data' => null, 'error' => $lockError['message']];
            }
        }

        return ['has_progress' => true, 'data' => $validation['data'], 'error' => null];
    }

    public function approve(Project $project, Request $request)
    {
        $user = auth('web')->user();
        $locales = config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']);
        $firstLocale = array_key_first($locales);

        if (!($user->is_super_admin || $user->is_approve)) {
            abort(403, 'Bạn không có quyền duyệt dự án.');
        }

        $progressCheck = $this->extractValidatedProgressPayload($request, $project);
        if ($progressCheck['error'] !== null) {
            $backUrl = url()->previous();
            if ($request->input('active_tab') === '#project-tab-progress' && !str_contains($backUrl, '#')) {
                $backUrl .= '#project-tab-progress';
            }
            return redirect($backUrl)
                ->withInput()
                ->withErrors(['progress_payload' => $progressCheck['error']]);
        }

        if ($user->is_super_admin) {
            if ($project->status === 'pending_delete') {
                $parent = Project::find($project->parent_id);
                $project->delete();
                if ($parent) {
                    $parent->districts()->detach();
                    $parent->delete();
                    $this->removeProjectFromScope($parent->id);
                }
                return redirect()->route('backend_project')->with('success', 'Đã duyệt yêu cầu xóa dự án');
            }

            $project->approval_level = $project->max_approval;
            $project->status = 'approved';
            $project->is_draft = false;
    
            if ($project->parent_id) {
                $parent = Project::find($project->parent_id);
                if ($parent) {
                    $proposedBy = $project->submitted_by;
                    $proposerName = optional($project->submitter)->name ?: optional($project->submitter)->email;

                    // Đảm bảo bản gốc được lưu vào Version History trước khi duyệt ghi đè
                    ProjectVersionService::ensureBaselineVersion($parent, $user->id);

                    $previousNames = $parent->getTranslations('name');
                    $previousSlugs = $parent->getTranslations('slug');

                    $draftData = $project->toArray();
                    unset($draftData['old_slugs'], $draftData['link'], $draftData['revision_note'], $draftData['rejected_by'], $draftData['rejected_at'], $draftData['revision_history']);
                    $draftDistricts = $project->districts->pluck('id')->toArray();

                    // Gộp tiến độ dự án từ bản nháp sang bản chính (hoặc xoá nháp tiến độ nếu người duyệt vừa chỉnh sửa tiến độ mới)
                    if ($progressCheck['has_progress']) {
                        \App\Http\Controllers\ProjectProgressController::deleteProgressForProject($project->id);
                    } else {
                        \App\Http\Controllers\ProjectProgressController::mergeDraftProgressIntoParent($project, $parent);
                    }

                    $this->removeProjectFromScope($project->id);
                    $project->delete();

                    $parent->fill($draftData);

                    $parent->parent_id = null;
                    $parent->is_draft = false;
                    $parent->status = 'approved';
                    $parent->approval_level = $parent->max_approval;
                    $parent->submitted_by = null;
                    $parent->submitted_at = null;

                    // Tạo slug unique cho tất cả ngôn ngữ khi duyệt (tự cập nhật theo tên nếu đổi tên dự án)
                    $parentSlugTranslations = [];
                    foreach (array_keys($locales) as $locale) {
                        $oldName = trim((string) ($previousNames[$locale] ?? ''));
                        $newName = trim((string) $parent->getTranslation('name', $locale, false));
                        $oldSlug = preg_replace('/-draft$/', '', trim((string) ($previousSlugs[$locale] ?? '')));
                        $draftSlug = preg_replace('/-draft$/', '', trim((string) $parent->getTranslation('slug', $locale, false)));

                        $nameChanged = $newName !== '' && $newName !== $oldName;
                        if ($nameChanged && ($draftSlug === '' || $draftSlug === $oldSlug)) {
                            $requestedSlug = Str::slug($newName);
                        } else {
                            $requestedSlug = $draftSlug ?: Str::slug($newName);
                        }
                        $slug = preg_replace('/-draft$/', '', Str::slug($requestedSlug));
                        $originalSlug = $slug;
                        $counter = 1;
                        while (Project::where("slug->$locale", $slug)->where('id', '<>', $parent->id)->exists()) {
                            $slug = $originalSlug . '-' . $counter++;
                        }
                        $parentSlugTranslations[$locale] = $slug;
                    }
                    $parent->setTranslations('slug', $parentSlugTranslations);
                    $parent->recordOldSlugs($previousSlugs, $parentSlugTranslations);
                    $parent->link = $parent->buildDetailUrl();

                    $parent->save();
                    $parent->refresh();
                    $parent->syncLocationJs();

                    if ($progressCheck['has_progress']) {
                        \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                            $parent,
                            $progressCheck['data'],
                            true,
                            $request
                        );
                    }

                    try {
                        $this->notifyInterestedGuests($parent, 'vừa được cập nhật thông tin mới');
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Notify interested guests failed on project approve: ' . $e->getMessage());
                    }

                    $parent->districts()->sync($draftDistricts);

                    // Lưu phiên bản mới vào Version History
                    ProjectVersionService::recordVersion(
                        $parent->fresh(),
                        'approved',
                        $proposerName ? "Duyệt đề xuất của {$proposerName}" : 'Duyệt đề xuất chỉnh sửa',
                        $user->id,
                        $proposedBy
                    );

                    $project = $parent;
                } else {
                    $project->save();
                    if ($progressCheck['has_progress']) {
                        \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                            $project,
                            $progressCheck['data'],
                            true,
                            $request
                        );
                    }
                }
            } else {
                $proposedBy = $project->submitted_by;
                $proposerName = optional($project->submitter)->name ?: optional($project->submitter)->email;
                $project->submitted_by = null;
                $project->submitted_at = null;
                if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'revision_note')) {
                    $project->revision_note = null;
                    $project->rejected_by = null;
                    $project->rejected_at = null;
                }
                $project->save();
                if ($progressCheck['has_progress']) {
                    \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                        $project,
                        $progressCheck['data'],
                        true,
                        $request
                    );
                }
                ProjectVersionService::recordVersion(
                    $project->fresh(),
                    'approved',
                    $proposerName ? "Duyệt dự án mới của {$proposerName}" : 'Duyệt dự án mới',
                    $user->id,
                    $proposedBy
                );
            }
        } elseif ($user->is_approve) {
            if ($project->submitted_by && (int) $project->submitted_by === (int) $user->id) {
                return redirect()->back()->withErrors(['error' => 'Bạn không thể tự duyệt dự án do chính mình đề xuất.']);
            }
            if ($project->approval_level < 1) {
                $project->approval_level = 1;
                if ($project->status !== 'pending_delete') {
                    $project->status = 'pending';
                }
            }
            $project->save();
            if ($progressCheck['has_progress']) {
                \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                    $project,
                    $progressCheck['data'],
                    false,
                    $request
                );
            }
        }

        if ($user->is_super_admin && $project->status === 'approved') {
            $this->writeDocumentFile($project);
        }

        $redirectUrl = route('backend_project_edit', $project->id);
        if ($request->input('active_tab') === '#project-tab-progress') {
            $redirectUrl .= '#project-tab-progress';
        }

        return redirect($redirectUrl)
            ->with('success', 'Duyệt dự án thành công ' . ($user->is_super_admin ? '(Đã duyệt)' : '(Chờ duyệt cấp 2)'));
    }

    public function reject(Request $request, Project $project)
    {
        $user = auth('web')->user();

        if (!($user->is_super_admin || $user->is_approve)) {
            abort(403, 'Bạn không có quyền từ chối duyệt dự án.');
        }

        // Nếu là yêu cầu xoá dự án bị từ chối thì xoá bản yêu cầu xoá
        if ($project->status === 'pending_delete') {
            $project->delete();

            return redirect()
                ->route('backend_project')
                ->with('success', 'Đã từ chối yêu cầu xóa dự án.');
        }

        $validated = $request->validate([
            'revision_note' => 'required|string|min:3|max:5000',
        ], [
            'revision_note.required' => 'Vui lòng nhập nội dung yêu cầu chỉnh sửa.',
            'revision_note.min'      => 'Nội dung yêu cầu chỉnh sửa cần tối thiểu 3 ký tự.',
            'revision_note.max'      => 'Nội dung yêu cầu chỉnh sửa không được vượt quá 5000 ký tự.',
        ]);

        $note = trim($validated['revision_note']);
        $project->status = 'rejected';
        $project->approval_level = 0;

        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'revision_note')) {
            $project->revision_note = $note;
            $project->rejected_by = $user->id;
            $project->rejected_at = now();

            $history = is_array($project->revision_history) ? $project->revision_history : [];
            array_unshift($history, [
                'note'    => $note,
                'by'      => $user->id,
                'by_name' => $user->name ?: $user->email,
                'at'      => now()->format('H:i d/m/Y'),
            ]);
            $project->revision_history = array_slice($history, 0, 20);
        }

        $project->save();

        // Gửi thông báo về cho người soạn thảo kèm link mở thẳng dự án để chỉnh sửa
        try {
            \App\Models\User::notifyCreator(
                $project,
                'project',
                "Dự án '{$project->name}' được yêu cầu chỉnh sửa bởi " . ($user->name ?: $user->email) . ': ' . Str::limit($note, 120),
                route('backend_project_edit', $project->id)
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Notify creator on project revision request failed: ' . $e->getMessage());
        }

        return redirect()
            ->route('backend_project', ['tab' => 'rejected'])
            ->with('success', 'Đã gửi yêu cầu chỉnh sửa về cho người soạn thảo.');
    }

    public function bulkApprove(Request $request)
    {
        $user = auth('web')->user();
        if (!($user->is_super_admin || $user->is_approve)) {
            abort(403, 'Bạn không có quyền phê duyệt hàng loạt dự án.');
        }

        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));
        if (empty($ids)) {
            return redirect()->back()->withErrors(['error' => 'Vui lòng chọn ít nhất một dự án chờ duyệt.']);
        }

        $approvedCount = 0;
        $targets = Project::whereIn('id', $ids)->whereIn('status', ['pending', 'pending_delete'])->get();
        foreach ($targets as $item) {
            try {
                $subReq = Request::create(route('backend_project_approve', $item->id), 'POST');
                $subReq->setUserResolver(fn() => $user);
                $this->approve($subReq, $item);
                $approvedCount++;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Bulk approve project #{$item->id} failed: " . $e->getMessage());
            }
        }

        return redirect()
            ->route('backend_project', ['tab' => 'pending'])
            ->with('success', "Đã phê duyệt hàng loạt {$approvedCount} dự án thành công.");
    }

    public function removeFromMap(Request $request, Project $project)
    {
        if (!Gate::allows('project/edit', $project)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $validated = $request->validate([
            'map_removed_reason' => 'required|string|min:3|max:2000',
        ], [
            'map_removed_reason.required' => 'Vui lòng nhập lý do gỡ dự án khỏi bản đồ.',
            'map_removed_reason.min'      => 'Lý do gỡ cần tối thiểu 3 ký tự.',
        ]);

        $user = auth('web')->user();
        $reason = trim($validated['map_removed_reason']);

        $project->is_hidden = 1;
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'map_removed_reason')) {
            $project->map_removed_reason = $reason;
            $project->map_removed_by = $user->id;
            $project->map_removed_at = now();

            $history = is_array($project->map_removal_history) ? $project->map_removal_history : [];
            array_unshift($history, [
                'action'  => 'removed',
                'reason'  => $reason,
                'by'      => $user->id,
                'by_name' => $user->name ?: $user->email,
                'at'      => now()->format('H:i d/m/Y'),
            ]);
            $project->map_removal_history = array_slice($history, 0, 30);
        }
        $project->save();

        return redirect()
            ->route('backend_project_edit', $project->id)
            ->with('success', 'Đã gỡ dự án khỏi bản đồ công khai và lưu lịch sử gỡ.');
    }

    public function restoreToMap(Project $project)
    {
        if (!Gate::allows('project/edit', $project)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $user = auth('web')->user();
        $project->is_hidden = 0;
        if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'map_removal_history')) {
            $history = is_array($project->map_removal_history) ? $project->map_removal_history : [];
            array_unshift($history, [
                'action'  => 'restored',
                'reason'  => 'Hiển thị lại dự án trên bản đồ công khai',
                'by'      => $user->id,
                'by_name' => $user->name ?: $user->email,
                'at'      => now()->format('H:i d/m/Y'),
            ]);
            $project->map_removal_history = array_slice($history, 0, 30);
        }
        $project->save();

        return redirect()
            ->route('backend_project_edit', $project->id)
            ->with('success', 'Đã hiển thị lại dự án lên bản đồ công khai.');
    }

    /**
     * GET /backend/project/{project}/versions
     * Trả về danh sách phiên bản lịch sử của dự án chính.
     */
    public function versions(Project $project)
    {
        if (!Gate::allows('project/edit', $project) && !Gate::allows('project')) {
            return response()->json(['message' => 'Không có quyền truy cập.'], 403);
        }

        if (!ProjectVersionService::tableReady()) {
            return response()->json(['versions' => []]);
        }

        $mainProject = $project->parent_id ? Project::find($project->parent_id) : $project;
        if (!$mainProject) {
            return response()->json(['versions' => []]);
        }

        $rows = ProjectVersion::with(['creator', 'proposer'])
            ->where('project_id', $mainProject->id)
            ->orderByDesc('version_number')
            ->get();

        $latestVersionNumber = $rows->first()?->version_number;

        $versions = $rows->map(function (ProjectVersion $v) use ($mainProject, $latestVersionNumber) {
            return [
                'id'             => $v->id,
                'version_number' => $v->version_number,
                'action'         => $v->action,
                'action_label'   => ProjectVersionService::actionLabel($v->action),
                'summary'        => $v->summary ?: ProjectVersionService::actionLabel($v->action),
                'creator_name'   => $v->creator ? ($v->creator->name ?: $v->creator->email) : 'Hệ thống',
                'proposer_name'  => $v->proposer ? ($v->proposer->name ?: $v->proposer->email) : null,
                'created_at'     => $v->created_at ? $v->created_at->format('H:i d/m/Y') : '',
                'is_latest'      => $v->version_number === $latestVersionNumber,
                'diff_url'       => route('backend_project_version_diff', [$mainProject->id, $v->id]),
                'restore_url'    => route('backend_project_version_restore', [$mainProject->id, $v->id]),
                'delete_url'     => route('backend_project_version_delete', [$mainProject->id, $v->id]),
            ];
        })->values()->all();

        return response()->json(['versions' => $versions]);
    }

    /**
     * GET /backend/project/{project}/versions/{version}/diff
     * So sánh một phiên bản lịch sử với bản hiện tại của dự án chính.
     */
    public function versionDiff(Project $project, ProjectVersion $version)
    {
        if (!Gate::allows('project/edit', $project) && !Gate::allows('project')) {
            return response()->json(['message' => 'Không có quyền truy cập.'], 403);
        }

        $mainProject = $project->parent_id ? Project::findOrFail($project->parent_id) : $project;
        if ((int) $version->project_id !== (int) $mainProject->id) {
            return response()->json(['message' => 'Phiên bản không thuộc dự án này.'], 404);
        }

        $diff = ProjectVersionService::buildDiffPairsAgainstCurrent($mainProject, $version);

        return response()->json([
            'version_number' => $version->version_number,
            'created_at'     => $version->created_at ? $version->created_at->format('H:i d/m/Y') : '',
            'old'            => $diff['old'],
            'new'            => $diff['new'],
        ]);
    }

    /**
     * POST /backend/project/{project}/versions/{version}/restore
     * Khôi phục dự án chính về một phiên bản lịch sử (tự động sao lưu bản hiện tại trước khi khôi phục).
     */
    public function restoreVersion(Project $project, ProjectVersion $version)
    {
        $user = auth('web')->user();
        if (!$user || !$user->is_super_admin) {
            abort(403, 'Chỉ Super Admin mới có quyền khôi phục phiên bản dự án.');
        }

        $mainProject = $project->parent_id ? Project::findOrFail($project->parent_id) : $project;
        if ((int) $version->project_id !== (int) $mainProject->id) {
            abort(404, 'Phiên bản không thuộc dự án này.');
        }

        $restored = ProjectVersionService::restoreVersion($mainProject, $version, $user->id);

        $this->writeDocumentFile($restored);
        $restored->syncLocationJs();

        return redirect()
            ->route('backend_project_edit', $restored->id)
            ->with('success', "Đã khôi phục dự án về phiên bản v{$version->version_number} thành công!");
    }

    /**
     * DELETE /backend/project/{project}/versions/{version}
     * Xoá một phiên bản trong lịch sử phiên bản (chỉ Super Admin).
     */
    public function deleteVersion(Project $project, ProjectVersion $version)
    {
        $user = auth('web')->user();
        if (!$user || !$user->is_super_admin) {
            return response()->json(['message' => 'Chỉ Super Admin mới có quyền xoá phiên bản lịch sử.'], 403);
        }

        $mainProject = $project->parent_id ? Project::findOrFail($project->parent_id) : $project;
        if ((int) $version->project_id !== (int) $mainProject->id) {
            return response()->json(['message' => 'Phiên bản không thuộc dự án này.'], 404);
        }

        $verNum = $version->version_number;
        $version->delete();

        $remaining = ProjectVersion::where('project_id', $mainProject->id)->count();

        return response()->json([
            'success'         => true,
            'message'         => "Đã xoá phiên bản v{$verNum} khỏi lịch sử.",
            'remaining_count' => $remaining,
        ]);
    }

    protected function addProjectToScope($user, $projectId)
    {
        $group = Group::find($user->group_id);
        if (!$group) return;

        $scopeData = $group->scope_data ?? [];
        if (is_string($scopeData)) {
            $scopeData = json_decode($scopeData, true) ?: [];
        }
        $resource = 'project';

        // Nếu scope_data['project'] đang rỗng => nhóm có quyền toàn bộ dự án, không thêm ID lẻ để tránh khóa phạm vi
        if (empty($scopeData[$resource]) || !is_array($scopeData[$resource])) {
            return;
        }

        if (!in_array((string) $projectId, $scopeData[$resource])) {
            $scopeData[$resource][] = (string) $projectId;
            $group->scope_data = $scopeData;
            $group->save();
        }
    }

    protected function removeProjectFromScope($projectId)
    {
        $groups = Group::whereJsonContains('scope_data->project', (string)$projectId)->get();

        foreach ($groups as $group) {
            $scopeData = $group->scope_data ?? [];
    
            if (!isset($scopeData['project']) || !is_array($scopeData['project'])) {
                continue;
            }

            if (empty($scopeData['project'])) {
                continue;
            }

            $scopeData['project'] = array_values(array_filter(
                $scopeData['project'],
                fn($id) => (string)$id !== (string)$projectId
            ));
    
            $group->scope_data = $scopeData;
            $group->save();
        }
    }

    public function delete(Request $request, $id)
    {
        $project = Project::find($id);
        if (!Gate::allows('project/delete', $project)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $user = auth('web')->user();

        if ($user->is_super_admin) {
            if ($project->is_draft) {
                 $project->districts()->detach();
                 $project->delete();
                 return redirect()->route('backend_project')->with('success', 'Xóa bản nháp thành công');
            }
            $this->project->destroy($id);
            $project->districts()->detach();
            $this->removeProjectFromScope($id);

            return redirect()->route('backend_project')->with('success', 'Xóa dự án thành công');
        } else {
            if ($project->status === 'pending' || $project->status === 'rejected') {
                $project->districts()->detach();
                $project->delete();
                return redirect()->route('backend_project')->with('success', 'Xóa dự án/bản nháp thành công');
            } else {
                $draft = $project->draft;
                if ($draft) {
                    $draft->status = 'pending_delete';
                    $draft->approval_level = $user->is_approve ? 1 : 0;
                    $draft->save();
                } else {
                    $draft = $project->replicate();
                    $draft->parent_id = $project->id;
                    $draft->is_draft = true;
                    $draft->status = 'pending_delete';
                    $draft->approval_level = $user->is_approve ? 1 : 0;
                    $draft->save();
                    
                    $draft->districts()->sync($project->districts->pluck('id'));
                    $this->addProjectToScope($user, $draft->id);
                }
                return redirect()->route('backend_project')->with('success', 'Yêu cầu xóa dự án đã được gửi để duyệt');
            }
        }
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        $ids = $request->get('ids');
        if (empty($ids)) {
            return response()->json(['status' => 'bad_request'], 400);
        }

        $user = auth('web')->user();

        foreach ($ids as $id) {
            $project = Project::find($id);
            if (!$project) continue;

            if (!Gate::allows('project/delete', $project)) {
                abort(403, self::MESSAGE_UNAUTHORIZED);
            }

            if ($user->is_super_admin) {
                if ($project->is_draft) {
                    $project->districts()->detach();
                    $project->delete();
                } else {
                    $this->project->destroy($id);
                    $project->districts()->detach();
                    $this->removeProjectFromScope($id);
                }
            } else {
                if ($project->status === 'pending' || $project->status === 'rejected') {
                    $project->districts()->detach();
                    $project->delete();
                } else {
                    $draft = $project->draft;
                    if ($draft) {
                        $draft->status = 'pending_delete';
                        $draft->approval_level = $user->is_approve ? 1 : 0;
                        $draft->save();
                    } else {
                        $draft = $project->replicate();
                        $draft->parent_id = $project->id;
                        $draft->is_draft = true;
                        $draft->status = 'pending_delete';
                        $draft->approval_level = $user->is_approve ? 1 : 0;
                        $draft->save();
                        
                        $draft->districts()->sync($project->districts->pluck('id'));
                        $this->addProjectToScope($user, $draft->id);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    public function exportCsv() {
        return Excel::download(new ProjectsExport, 'projects.xlsx', ExcelType::XLSX);
    }

    private function writeDocumentFile(Project $project): void
    {
        // $project phải là BẢN CHÍNH đã duyệt (không phải bản nháp)
        $files  = array_values(array_filter(array_map('trim', explode(';', (string) $project->legal_file))));
        $descVi = json_decode($project->getTranslation('legal_description', 'vi', false) ?: '[]', true) ?: [];
        $descEn = json_decode($project->getTranslation('legal_description', 'en', false) ?: '[]', true) ?: [];

        $documents = [];
        foreach ($files as $i => $path) {
            $documents[] = [
                'vrtour_id' => $project->id,
                'name'      => $descVi[$i] ?? '',
                'name_en'   => $descEn[$i] ?? '',
                'download'  => $path,
            ];
        }

        createFile('vrtour/' . $project->vrtour_code, 'document.js');
        file_put_contents('vrtour/' . $project->vrtour_code . '/document.js',json_encode($documents));
    }

    protected function notifyInterestedGuests(Project $project, $message = 'đã có cập nhật mới')
    {
        $interestedGuestIds = \App\Models\Interest::where('interestable_type', Project::class)
            ->where('interestable_id', $project->id)
            ->pluck('guest_id');
            
        $guests = \App\Models\Guest::whereIn('id', $interestedGuestIds)->get();
        foreach ($guests as $guest) {
            $guest->notify(new \App\Notifications\ProjectUpdatedNotification($project, $message));
        }
    }
}