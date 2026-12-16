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
use App\Models\RailwayLine;
use App\Services\ProjectProgressDiffService;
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

        $query = $this->project
        ->with(['type', 'industry', 'districts', 'draft', 'parent'])
        ->visibleFor($user)
        ->orderBy('is_pinned', 'desc')
        ->orderByRaw('CASE WHEN pin_order IS NULL THEN 999999 ELSE pin_order END ASC')
        ->orderBy('updated_at', 'desc');
    
        // Áp dụng filter
        if (!empty($filter['name'])) {
            $query->where('name', 'like', '%' . $filter['name'] . '%');
        }
    
        if (!is_null($filter['type_number'])) {
            $query->where('type_number', $filter['type_number']);
        }
    
        if (!is_null($filter['industry_number'])) {
            $query->where('industry_number', $filter['industry_number']);
        }
    
        if (!is_null($filter['district_id'])) {
            $query->whereHas('districts', function ($q) use ($filter) {
                $q->where('district_id', $filter['district_id']);
            });
        }
    
        // Giới hạn theo scope quyền truy cập
        $scope = $user->getScope('project');
        if (!empty($scope)) {
            $query->whereIn('id', $scope);
        }

        $pendingCount = (clone $query)->whereIn('status', ['pending', 'pending_delete'])->count();

        if ($activeTab === 'pending') {
            $query->whereIn('status', ['pending', 'pending_delete']);
        } else {
            $query->whereNotIn('status', ['pending', 'pending_delete']);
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
                $html .= " <span class='badge bg-danger'>Từ chối</span>";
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
            'pendingCount'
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

        $parentData = [];
        $draftData = [];

        if ($project->exists && $project->is_draft && $project->parent_id) {
            $parent = Project::find($project->parent_id);
            if ($parent) {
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
                    'link' => 'Link dự án',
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
                    $dVal = $project->$field ?? '';
                    if (is_array($pVal)) $pVal = implode(', ', $pVal);
                    if (is_array($dVal)) $dVal = implode(', ', $dVal);
                    $parentData[$label] = (string) $pVal;
                    $draftData[$label] = (string) $dVal;
                }

                if ($parent->relationLoaded('districts') || $parent->districts()->exists()) {
                    $parentData['Khu vực'] = $parent->districts->pluck('name')->implode(', ');
                    $draftData['Khu vực'] = $project->districts->pluck('name')->implode(', ');
                }

                $locales = ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh'];
                foreach ($project->translatable as $field) {
                    foreach ($locales as $locale => $localeName) {
                        $parentVal = $parent->getTranslation($field, $locale, false);
                        $draftVal = $project->getTranslation($field, $locale, false);
                        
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
                    $draftData[$label] = (string) ($project->$field ?? '');
                }

                // So sánh thay đổi Tiến độ triển khai dự án (chỉ khi bản nháp có lưu bản chỉnh sửa tiến độ riêng)
                $draftProgress = ProjectProgress::with(['milestones.items'])
                    ->where('project_id', $project->id)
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
            }
        }

        return view('backend.project.create', compact(
            'project',
            'option_types',
            'option_industries',
            'option_districts',
            'option_layouts',
            'option_units',
            'option_railway_lines',
            'selected_railway_lines',
            'railway_industry_number',
            'option_invest_statuses',
            'parentData',
            'draftData'
        ));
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
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'boundary' => 'nullable|string',
            'railway_lines' => 'nullable',
            'area' => 'nullable|numeric|min:0',
            'unit' => 'nullable|integer',
            'type_number' => 'nullable|integer|min:0|exists:project_types,id',
            'industry_number' => 'nullable|integer|min:0|exists:project_industries,id',
            'price' => 'nullable|numeric|min:0',
            'link' => 'nullable|url',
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
            'link_vrtour' => 'nullable|url',
            'link_sand_table' => 'nullable|url',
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
                $project->link = $request->input('link') ?? url("/project-detail/$firstLocaleSlug");
                $project->save();

                if ($project->status === 'approved') {
                    $this->writeDocumentFile($project);
                }
                if ($request->filled('districts')) {
                    $project->districts()->sync($request->input('districts'));
                }

                if (Gate::allows('project/add')) {
                    $this->addProjectToScope($user, $project->id);
                }
            } else {
                if ($user->is_super_admin) {
                    // 🟦 Super admin merge nháp vào bản chính
                    $mainProject = $project->parent_id ? Project::find($project->parent_id) : $project;

                    // Merge dữ liệu đơn ngữ
                    $mainProject->fill($validated);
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

                    // Slug unique cho tất cả ngôn ngữ
                    $mainProjectSlugTranslations = [];
                    foreach (array_keys($locales) as $locale) {
                        $requestedSlug = $translatableData['slug'][$locale] ?: Str::slug($translatableData['name'][$locale]);
                        $slug = preg_replace('/-draft$/', '', Str::slug($requestedSlug));
                        $originalSlug = $slug;
                        $counter = 1;
                        while (Project::where("slug->$locale", $slug)->where('id', '<>', $mainProject->id)->exists()) {
                            $slug = $originalSlug . '-' . $counter++;
                        }
                        $mainProjectSlugTranslations[$locale] = $slug;
                    }
                    $mainProject->setTranslations('slug', $mainProjectSlugTranslations);
                    $firstLocaleSlug = $mainProjectSlugTranslations[$firstLocale];
                    $mainProject->link = $request->input('link') ?? url("/project-detail/$firstLocaleSlug");
                    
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

                    // Xoá toàn bộ nháp cũ và xử lý tiến độ triển khai thống nhất trên bản chính
                    $drafts = Project::where('parent_id', $mainProject->id)->get();
                    foreach ($drafts as $draft) {
                        if ($progressCheck['has_progress']) {
                            \App\Http\Controllers\ProjectProgressController::deleteProgressForProject($draft->id);
                        } else {
                            \App\Http\Controllers\ProjectProgressController::mergeDraftProgressIntoParent($draft, $mainProject);
                        }
                        $this->removeProjectFromScope($draft->id);
                        $draft->delete();
                    }

                    if ($progressCheck['has_progress']) {
                        \App\Http\Controllers\ProjectProgressController::saveProgressForProject(
                            $mainProject,
                            $progressCheck['data'],
                            true,
                            $request
                        );
                    }

                    $project = $mainProject;
                } else {
                    // 🟨 Người dùng thường
                    if ($project->status === 'approved' && !$project->is_draft) {
                        // Bản chính đã duyệt → kiểm tra xem đã có bản nháp chưa
                        $draft = $project->draft;
                        
                        if (!$draft) {
                            // Chưa có nháp -> tạo nháp mới từ bản chính
                            $draft = $project->replicate();
                            $draft->parent_id = $project->id;
                            $draft->is_draft = true;
                        }

                        // Cập nhật nháp với dữ liệu mới từ request
                        $draft->fill($validated);
                        $draft->legal_file = $validated['files_images'];
                        $draft->legal_access_levels = $validated['files_access_levels'] ?? null;
                        $draft->status = 'pending';
                        $draft->approval_level = $user->is_approve ? 1 : 0;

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
                        // Cập nhật bản hiện tại (nháp/chưa duyệt)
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

                        $project->status = 'pending';
                        $project->approval_level = $user->is_approve ? 1 : 0;
                        $project->save();

                        if ($request->filled('districts')) {
                            $project->districts()->sync($request->input('districts'));
                        } else {
                            $project->districts()->detach();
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

            createFile('vrtour/' . $project->vrtour_code, 'location.js');
            file_put_contents('vrtour/' . $project->vrtour_code . '/location.js', json_encode([
                'location'  => $project->location_in_tour,
                'general'   => $project->link
            ]));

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
                    $draftData = $project->toArray();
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

                    // Tạo slug unique cho tất cả ngôn ngữ khi duyệt
                    $parentSlugTranslations = [];
                    foreach (array_keys($locales) as $locale) {
                        $requestedSlug = $parent->getTranslation('slug', $locale) ?: Str::slug($parent->getTranslation('name', $locale));
                        $slug = preg_replace('/-draft$/', '', Str::slug($requestedSlug));
                        $originalSlug = $slug;
                        $counter = 1;
                        while (Project::where("slug->$locale", $slug)->where('id', '<>', $parent->id)->exists()) {
                            $slug = $originalSlug . '-' . $counter++;
                        }
                        $parentSlugTranslations[$locale] = $slug;
                    }
                    $parent->setTranslations('slug', $parentSlugTranslations);

                    $parent->save();
                    $parent->refresh();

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
        } elseif ($user->is_approve) {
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

    public function reject(Project $project)
    {
        $user = auth('web')->user();

        if (!($user->is_super_admin || $user->is_approve)) {
            abort(403, 'Bạn không có quyền từ chối duyệt dự án.');
        }
        $project->delete();

        return redirect()
            ->route('backend_project')
            ->with('success', 'Từ chối duyệt dự án thành công');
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