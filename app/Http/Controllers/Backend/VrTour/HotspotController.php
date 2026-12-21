<?php

namespace App\Http\Controllers\Backend\VrTour;

use App\Http\Controllers\Controller;
use App\Models\VrtourVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Models\Project;
use App\Models\Hotspot;
use App\Models\IndustrialProject;
use App\Models\InvestmentProductStatus;
use App\Models\VrtourVersionItem;
use App\Models\ProductType;
use Auth;
use Illuminate\Support\Facades\DB;
use App\Exports\HotspotExport;
use App\Supports\HotspotImageColorizer;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class HotspotController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'vr_tour';
        $this->selectedSubMenu('hotspot');
        parent::__construct();

        if (!Gate::allows('vr_tour/hotspot')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth('web')->user();
        $query = Project::query()->visibleFor($user);
        $scope = $user->getScope('project');
        if (!empty($scope)) {
            $query->whereIn('id', $scope);
        }
        $vrtour = $query->orderBy('name')->get();
        $investmentStatuses = InvestmentProductStatus::orderBy('id')->get();
        $vacancyThreshold = $this->getVacancyThreshold();
        return view('backend.vrtour.hotspot.index', compact('vrtour', 'investmentStatuses', 'vacancyThreshold'));
    }

    public function getHotspot(Request $request, $vrtour_id)
    {
        try {
            DB::beginTransaction();
            //get tour
            $vrtour = Project::find($vrtour_id);
            $link_vrtour = $vrtour->link_vrtour;
            $media_index = $vrtour->media_index;
            $notice = null;
            //get hotspot from db
            $typeFilter = match ((int) $request->type) {
                0 => [1, 2],
                1 => [1, 2, 3],
                2 => [2],
            };
            $user = auth()->user();

            if ($request->reset == 'true') {
                $response = getDataVrtour($link_vrtour . 'vista3d/hotspot.json');
                if (empty($response) || empty($response['data'])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Hiện tại data hotspot không tồn tại',
                        'data' => ''
                    ]);
                }
                $beforeState = VrtourVersionItem::hotspotStates($vrtour_id);   // trước khi đồng bộ và xóa
                $hotspotsJson = json_decode($response['data'], true);
                $media_index = $response['media_index'];
                $vrtour->media_index = $media_index;
                $vrtour->save();
                $positionsFromJson = collect($hotspotsJson)->pluck('position')->toArray();
                $existingHotspots = Hotspot::where('vrtour_id', $vrtour_id)->get()->keyBy('potision');
                $existingProjects = IndustrialProject::where('project_id', $vrtour_id)->get()->keyBy('code');

                foreach ($hotspotsJson as $hp) {
                    $position = $hp['position'];
                    $existsHotspot = $existingHotspots->has($position);
                    $existsProject = $existingProjects->has($position);
                    if (!$existsHotspot) {
                        $new_hp = new Hotspot;
                        $new_hp->vrtour_id = $vrtour_id;
                        $new_hp->potision = $position;
                        $new_hp->acreage = $hp['acreage'] ?? null;
                        $new_hp->url = $hp['url'];
                        $new_hp->opacity = $hp['opacity'];
                        $new_hp->tooltip = (!str_contains($position, 'cms_eye') && !str_contains($position, 'cms_fly')) ? $hp['tooltip'] : '';
                        $new_hp->tooltip_en = $hp['tooltip_en'] ?? null;
                        $new_hp->type = str_contains($position, 'cms_') ? 1 : (str_contains($position, 'cmss_') ? 2 : 3);
                        $new_hp->user_id = Auth::id();
                        $new_hp->save();
                    }
                    if (str_starts_with($position, 'cmss_')) {
                        $link = $link_vrtour
                            . 'vista3d/search.html?search_link='
                            . $link_vrtour
                            . '?media-index=' . $media_index
                            . '&hct=HOLDER_SELECT_LANGUAGE_CN2&trigger-overlay-name=' . $position
                            . '&focus-overlay-name=' . $position
                            . '&show-overlays-names=' . $position
                            . '&skip-loading';

                        if (!$existsProject) {
                            $translations = [
                                'vi' => $hp['tooltip'] ?? null,
                                'en' => $hp['tooltip_en'] ?? null,
                            ];
                            IndustrialProject::create([
                                'project_id'  => $vrtour_id,
                                'code'        => $position,
                                'name'        => $vrtour->name,
                                'acreage'     => $hp['acreage'] ?? null,
                                'description' => $translations,
                                'link'        => $link,
                            ]);
                        } else {
                            IndustrialProject::where('project_id', $vrtour_id)->where('code', $position)->update(['link' => $link,]);
                        }
                    }
                }
                Hotspot::where('vrtour_id', $vrtour_id)->whereNotIn('potision', $positionsFromJson)->delete();
                IndustrialProject::where('project_id', $vrtour_id)->whereNotIn('code', $positionsFromJson)->delete();
                $afterState = VrtourVersionItem::hotspotStates($vrtour_id);
                $pairs = [];
                foreach (array_unique(array_merge(array_keys($beforeState), array_keys($afterState))) as $k) {
                    $pairs[] = [$k, $beforeState[$k] ?? null, $afterState[$k] ?? null];
                }
                $version = VrtourVersion::recordHotspot($vrtour_id, $user->id, $pairs, [
                    'version_type'   => VrtourVersion::TYPE_RESET,
                    'change_summary' => 'Reset dữ liệu Hotspot',
                ]);
                $notice = $version?->pruneNotice();
                $this->writeHotspotJs($vrtour);
            }
            $hotspots = Hotspot::with(['draft', 'parent', 'investmentProductStatus'])
                ->visibleFor($user)
                ->where('vrtour_id', $vrtour_id)
                ->whereIn('type', $typeFilter)
                ->when($request->status === 'none', fn($q) => $q->whereNull('investment_product_statuses_id'))
                ->when(is_numeric($request->status), fn($q) => $q->where('investment_product_statuses_id', $request->status))
                ->orderByDesc('id')
                ->paginate(15)
                ->appends([
                    'type'   => $request->type,
                    'status' => $request->status,   // giữ bộ lọc khi bấm sang trang
                ]);
            DB::commit();
            if ($hotspots->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có hotspot nào',
                    'data' => '',
                    'pagination' => '',
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => view('backend.vrtour.hotspot._rows', compact('hotspots'))->render(),
                'pagination' => $hotspots->links('pagination::bootstrap-4')->render(),
                'notice' => $notice,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra, vui lòng thử lại',
                'data' => '',
                'pagination' => '',
            ]);
        }
    }
    public function edit($hotspot_id)
    {
        if (!Gate::allows('vr_tour/hotspot')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }
        $hotspot = Hotspot::with(['draft', 'parent', 'user',])->findOrFail($hotspot_id);
        $industrialProject = IndustrialProject::with('productType')->where('code', $hotspot->potision)->where('project_id', $hotspot->vrtour_id)->first();
        $productType = ProductType::latest('id')->get();

        $selected = old('product_type') ?: $hotspot->product_type ?: optional($industrialProject)->product_type;

        $option_product_types = ProductType::makeOptions($productType, $selected);

        $hotspot_unit = Hotspot::makeUnitOptions($hotspot->unit);

        // Trạng thái sản phẩm đầu tư
        $selectedStatus = old('investment_product_statuses_id')
            ?: $hotspot->investment_product_statuses_id
            ?: optional($industrialProject)->investment_product_statuses_id;

        $investmentStatuses = InvestmentProductStatus::orderBy('id')->get();
        $option_investment_product_statuses = InvestmentProductStatus::makeOptions($investmentStatuses, $selectedStatus);

        $parentData = [];
        $draftData  = [];

        if ($hotspot->is_draft && $hotspot->parent) {
            $parent = $hotspot->parent;
            $fields = [
                'potision'      => 'Vị trí',
                'url'           => 'Ảnh',
                'tooltip'       => 'Tooltip (VI)',
                'tooltip_en'    => 'Tooltip (EN)',
                'acreage'       => 'Diện tích',
                'unit'          => 'Đơn vị',
                'intended_use'  => 'Mục đích sử dụng',
                'product_type'  => 'Loại sản phẩm',
                'opacity'       => 'Hiển thị',
                'investment_product_statuses_id' => 'Trạng thái sản phẩm',
                'price'               => 'Giá gốc',
                'lease_price'         => 'Giá thuê',
                'sale_price'          => 'Giá bán',
                'transaction_note'     => 'Ghi chú giao dịch',
                'available_amenities' => 'Tiện ích sẵn có',
                'contact_info'        => 'Thông tin liên hệ',
            ];

            foreach ($fields as $field => $label) {
                $parentData[$label] = (string) ($parent->$field ?? '');
                $draftData[$label]  = (string) ($hotspot->$field ?? '');
            }

            // Hiển thị tên trạng thái thay vì id trong màn hình so sánh
            $statusNames = $investmentStatuses->pluck('name', 'id');
            $parentData['Trạng thái sản phẩm'] = (string) ($statusNames[$parent->investment_product_statuses_id] ?? '');
            $draftData['Trạng thái sản phẩm']  = (string) ($statusNames[$hotspot->investment_product_statuses_id] ?? '');
        }
        $allDataVrtour = $hotspot;

        return view(
            'backend.vrtour.hotspot.edit',
            compact(
                'hotspot',
                'option_product_types',
                'hotspot_unit',
                'parentData',
                'draftData',
                'option_investment_product_statuses',
                'investmentStatuses',
                'allDataVrtour'
            )
        );
    }

    public function store(Request $request, $hotspot_id)
    {
        if (!Gate::allows('vr_tour/hotspot')) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $request->validate([
            'hp_url'      => 'required',
            'hp_potision' => 'required',
            'hp_opacity'  => 'required',
            'investment_product_statuses_id' => 'nullable|exists:investment_product_statuses,id',
            'price'               => 'nullable|integer|min:0',
            'lease_price'         => 'nullable|integer|min:0',
            'sale_price'          => 'nullable|integer|min:0',
            'transaction_note'     => 'nullable|string',
            'available_amenities' => 'nullable|string',
            'contact_info'        => 'nullable|string',
        ]);

        $user = Auth::user();

        $translations = [
            'vi' => $request->hp_tooltip,
            'en' => $request->hp_tooltip_en ?? null,
        ];

        $hotspot = Hotspot::findOrFail($hotspot_id);

        if ($user->is_super_admin) {
            $main = $hotspot->parent_id ? Hotspot::findOrFail($hotspot->parent_id) : $hotspot;
            $before = VrtourVersionItem::hotspotData($main);

            $main->potision      = $request->hp_potision;
            $main->url           = $request->hp_url;
            $main->opacity       = $request->hp_opacity;
            $main->tooltip       = $request->hp_tooltip;
            $main->tooltip_en    = $request->hp_tooltip_en;
            $main->acreage       = $request->acreage;
            $main->intended_use  = $request->intended_use;
            $main->unit          = $request->unit ?? 0;
            $main->product_type  = $request->product_type;
            $main->investment_product_statuses_id = $request->investment_product_statuses_id;
            $main->price               = $request->price;
            $main->lease_price         = $request->lease_price;
            $main->sale_price          = $request->sale_price;
            $main->transaction_note     = $request->transaction_note;
            $main->available_amenities = $request->available_amenities;
            $main->contact_info        = $request->contact_info;
            $main->user_id       = $user->id;

            $main->approval_level = $main->max_approval;
            $main->status         = 'approved';
            $main->is_draft       = 0;
            $main->parent_id      = null;

            $main->save();

            if ($main->IndustrialProject) {

                IndustrialProject::updateOrCreate(
                    [
                        'project_id' => $main->vrtour_id,
                        'code'       => $main->potision
                    ],
                    [
                        'name'         => Project::find($main->vrtour_id)->name,
                        'product_type' => $main->product_type,
                        'intended_use' => $main->intended_use,
                        'unit'         => $main->unit,
                        'acreage'      => $main->acreage,
                        'description'  => $translations,
                        'investment_product_statuses_id' => $main->investment_product_statuses_id,
                        'price'               => $main->price,
                        'lease_price'         => $main->lease_price,
                        'sale_price'          => $main->sale_price,
                        'transaction_note'     => $main->transaction_note,
                        'available_amenities' => $main->available_amenities,
                        'contact_info'        => $main->contact_info,
                    ]
                );
            }

            Hotspot::where('parent_id', $main->id)->delete();
            HotspotImageColorizer::apply($main);
            $this->writeHotspotJs(Project::find($main->vrtour_id));

            $main->refresh();   // lấy url sau khi đổi màu
            $version = VrtourVersion::recordHotspot($main->vrtour_id, $user->id, [
                [$main->getKey(), $before, VrtourVersionItem::hotspotData($main)],
            ]);

            return redirect()
                ->to(route('backend_vrtour_hotspot_index') . '?vrtour=' . $main->vrtour_id . '&type=' . $main->type)
                ->with('success', 'Đã duyệt và cập nhật Hotspot')
                ->with('warning', $version?->pruneNotice());
        }

        if (!$hotspot->is_draft) {
            $draft = Hotspot::where('parent_id', $hotspot->id)->where('is_draft', 1)->first();
            if (!$draft) {
                $draft = $hotspot->replicate();
                $draft->parent_id = $hotspot->id;
                $draft->is_draft = 1;
                $draft->status = 'pending';
            }
            $draft->approval_level = $user->is_approve ? 1 : 0;
        } else {
            $draft = $hotspot;
            $draft->status = 'pending';
            $draft->approval_level = $user->is_approve ? 1 : 0;
        }

        $draft->potision      = $request->hp_potision;
        $draft->url           = $request->hp_url;
        $draft->opacity       = $request->hp_opacity;
        $draft->tooltip       = $request->hp_tooltip;
        $draft->tooltip_en    = $request->hp_tooltip_en;
        $draft->acreage       = $request->acreage;
        $draft->intended_use  = $request->intended_use;
        $draft->unit          = $request->unit ?? 0;
        $draft->product_type = $request->product_type;
        $draft->investment_product_statuses_id = $request->investment_product_statuses_id;
        $draft->price               = $request->price;
        $draft->lease_price         = $request->lease_price;
        $draft->sale_price          = $request->sale_price;
        $draft->transaction_note     = $request->transaction_note;
        $draft->available_amenities = $request->available_amenities;
        $draft->contact_info        = $request->contact_info;
        $draft->user_id       = $user->id;

        $draft->save();
        HotspotImageColorizer::apply($draft);
        return redirect()
            ->to(route('backend_vrtour_hotspot_index') .
                '?vrtour=' . $draft->vrtour_id .
                '&type=' . $draft->type)
            ->with(
                'success',
                $user->is_approve
                    ? 'Đã gửi duyệt cấp 2'
                    : 'Đã gửi duyệt cấp 1'
            );
    }

    public function reject(Request $request, Hotspot $hotspot)
    {
        $user = auth('web')->user();
        if (!($user->is_super_admin || $user->is_approve)) {
            abort(403, 'Bạn không có quyền từ chối hotspot.');
        }
        if ($hotspot->is_draft) {
            HotspotImageColorizer::discardPending($hotspot);
        }
        $hotspot->delete();
        return redirect()->route('backend_vrtour_hotspot_index', [
            "vrtour" => $hotspot->vrtour_id,
            "type" => $request->type
        ])->with(
            'success',
            'Từ chối duyệt hotspot thành công'
        );
    }
    public function approve(Request $request, Hotspot $hotspot)
    {
        $user = auth('web')->user();
        if (!($user->is_super_admin || $user->is_approve)) {
            abort(403, 'Bạn không có quyền duyệt hotspot.');
        }
        if ($user->is_super_admin) {
            if ($hotspot->parent_id) {
                $parent = Hotspot::find($hotspot->parent_id);
                if ($parent) {
                    $version = DB::transaction(function () use ($hotspot, $parent, $user) {
                        $before = VrtourVersionItem::hotspotData($parent);

                        $draftData = $hotspot->getAttributes();   // không bị $hidden che mất trường giá
                        unset($draftData['id'], $draftData['parent_id'], $draftData['created_at'], $draftData['updated_at']);

                        $parent->fill($draftData);
                        $parent->parent_id      = null;
                        $parent->is_draft       = 0;
                        $parent->status         = 'approved';
                        $parent->approval_level = $parent->max_approval;
                        $parent->save();
                        HotspotImageColorizer::apply($parent);
                        HotspotImageColorizer::discardPending($hotspot);
                        $translations = [
                            'vi' => $parent->tooltip,
                            'en' => $parent->tooltip_en,
                        ];
                        if ($parent->IndustrialProject) {

                            IndustrialProject::updateOrCreate(
                                [
                                    'project_id' => $parent->vrtour_id,
                                    'code'       => $parent->potision,
                                ],
                                [
                                    'name' => Project::find($parent->vrtour_id)->name,
                                    'product_type' => $parent->product_type,
                                    'intended_use' => $parent->intended_use,
                                    'unit' => $parent->unit ?? 0,
                                    'acreage' => $parent->acreage,
                                    'description' => $translations,
                                    'investment_product_statuses_id' => $parent->investment_product_statuses_id,
                                    'price'               => $parent->price,
                                    'lease_price'         => $parent->lease_price,
                                    'sale_price'          => $parent->sale_price,
                                    'transaction_note'     => $parent->transaction_note,
                                    'available_amenities' => $parent->available_amenities,
                                    'contact_info'        => $parent->contact_info,
                                ]
                            );
                        }
                        $this->writeHotspotJs(Project::find($parent->vrtour_id));
                        $hotspot->delete();

                        $parent->refresh();
                        return VrtourVersion::recordHotspot($parent->vrtour_id, $user->id, [
                            [$parent->getKey(), $before, VrtourVersionItem::hotspotData($parent)],
                        ]);
                    });

                    return redirect()->route('backend_vrtour_hotspot_index', [
                        'vrtour' => $hotspot->vrtour_id,
                        'type'   => $request->type,
                    ])->with('success', 'Duyệt hotspot thành công (Đã duyệt)')
                        ->with('warning', $version?->pruneNotice());
                }
            }
        }

        if ($user->is_approve) {
            if ($hotspot->approval_level < 1) {
                $hotspot->approval_level = 1;
                $hotspot->status = 'pending';
                $hotspot->save();
            }
            return redirect()->route('backend_vrtour_hotspot_index', [
                "vrtour" => $hotspot->vrtour_id,
                "type" => $request->type
            ])->with(
                'success',
                'Đã duyệt cấp 1, chờ duyệt cấp 2'
            );
        }
    }

    public function bulkUpdateStatus(Request $request)
    {
        $user = auth('web')->user();

        $data = $request->validate([
            'vrtour_id' => 'required|integer',
            'ids'       => 'required|array|min:1|max:100',
            'ids.*'     => 'integer',
            'status_id' => 'required|integer|exists:investment_product_statuses,id',
        ], [
            'ids.required'       => 'Vui lòng chọn ít nhất một lô đất',
            'status_id.required' => 'Vui lòng chọn trạng thái',
        ]);

        $project = Project::findOrFail($data['vrtour_id']);

        // Kiểm tra phạm vi dự án của người dùng
        $scope = $user->getScope('project');
        if (!empty($scope) && !in_array($project->id, $scope)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $status   = InvestmentProductStatus::findOrFail($data['status_id']);
        $statusId = (int) $status->id;
        $direct   = 0;   // đã ghi thẳng vào bản gốc (super admin)
        $queued   = 0;   // đã tạo/cập nhật bản nháp chờ duyệt
        $skipped  = [];
        $changed  = [];
        $links        = IndustrialProject::where('project_id', $project->id)->pluck('link', 'code');
        $directBefore = [];

        try {
            DB::transaction(function () use ($data, $project, $user, $statusId, $links, &$directBefore, &$direct, &$queued, &$skipped, &$changed) {
                $ids = collect($data['ids'])->map(fn($i) => (int) $i)->unique();

                // Quy về bản gốc: id nào là bản nháp thì lấy parent_id
                $requested = Hotspot::whereIn('id', $ids)->where('vrtour_id', $project->id)->get(['id', 'parent_id']);
                $rootIds = $requested->map(fn($h) => $h->parent_id ?? $h->id)->unique()->values();

                $originals = Hotspot::with('draft')->whereIn('id', $rootIds)
                    ->where('vrtour_id', $project->id)
                    ->where('type', 2)
                    ->where('is_draft', 0)
                    ->lockForUpdate()
                    ->get();

                $invalid = ($ids->count() - $requested->count()) + ($rootIds->count() - $originals->count());
                if ($invalid > 0) {
                    $skipped[] = [
                        'position' => null,
                        'reason'   => "{$invalid} mục không hợp lệ (không thuộc dự án này hoặc không phải lô đất)",
                    ];
                }

                foreach ($originals as $hotspot) {
                    $label = $this->plotLabel($hotspot);
                    $draft = $hotspot->draft;

                    // ---- Super admin: ghi thẳng bản gốc ----
                    if ($user->is_super_admin) {
                        if ($draft && $draft->status !== 'rejected') {
                            $skipped[] = ['position' => $label, 'reason' => 'Đang có bản chỉnh sửa chờ duyệt, hãy duyệt hoặc từ chối trước'];
                            continue;
                        }
                        if ((int) $hotspot->investment_product_statuses_id === $statusId) {
                            $skipped[] = ['position' => $label, 'reason' => 'Đã ở trạng thái này'];
                            continue;
                        }
                        if ($draft) {
                            $draft->delete(); // bản nháp đã bị từ chối, dọn giống hàm store
                        }
                        $directBefore[$hotspot->id] = VrtourVersionItem::hotspotData($hotspot, $links);
                        $hotspot->investment_product_statuses_id = $statusId;
                        $hotspot->user_id = $user->id;
                        $hotspot->save();

                        $industrial = IndustrialProject::where('project_id', $hotspot->vrtour_id)
                            ->where('code', $hotspot->potision)
                            ->first();
                        if ($industrial) {
                            $industrial->investment_product_statuses_id = $statusId;
                            $industrial->save();
                        }

                        $changed[] = $hotspot;   // gom lại để đổi màu ảnh sau khi commit
                        $direct++;
                        continue;
                    }

                    // ---- Người khác: đi qua bản nháp chờ duyệt ----
                    $current = $draft ? $draft->investment_product_statuses_id : $hotspot->investment_product_statuses_id;

                    if ((int) $current === $statusId) {
                        $skipped[] = [
                            'position' => $label,
                            'reason'   => $draft ? 'Bản chỉnh sửa đang chờ duyệt đã có trạng thái này' : 'Đã ở trạng thái này',
                        ];
                        continue;
                    }

                    if (!$draft) {
                        $draft = $hotspot->replicate();
                        $draft->parent_id = $hotspot->id;
                        $draft->is_draft  = 1;
                    }
                    $draft->investment_product_statuses_id = $statusId;
                    $draft->status         = 'pending';
                    $draft->approval_level = $user->is_approve ? 1 : 0;
                    $draft->user_id        = $user->id;
                    $draft->save();

                    $changed[] = $draft;   // gom lại để đổi màu ảnh sau khi commit
                    $queued++;
                }
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra, không có lô nào bị thay đổi',
            ], 500);
        }

        $imageFailed = 0;
        if (!empty($changed)) {
            try {
                $imageResults = HotspotImageColorizer::apply($changed);
                $imageFailed  = collect($imageResults)->where('ok', false)->count();
            } catch (\Throwable $e) {
                report($e);
                $imageFailed = count($changed);
            }
        }

        // Sinh lại hotspot.js đúng một lần, chỉ khi có bản gốc bị đổi
        $fileFailed = false;
        if ($direct > 0) {
            try {
                $this->writeHotspotJs($project);
            } catch (\Throwable $e) {
                report($e);
                $fileFailed = true;
            }
        }

        // Ghi 1 version, mỗi lô đổi là 1 item (after lấy sau khi đã đổi màu ảnh)
        $notice = null;
        if ($direct > 0) {
            try {
                $pairs = [];
                foreach (Hotspot::whereIn('id', array_keys($directBefore))->get() as $h) {
                    $pairs[] = [$h->id, $directBefore[$h->id], VrtourVersionItem::hotspotData($h, $links)];
                }

                $v = VrtourVersion::recordHotspot($project->id, $user->id, $pairs, [
                    'change_summary' => "Cập nhật hàng loạt trạng thái {$direct} lô",
                ]);
                $notice = $v?->pruneNotice();
            } catch (\Throwable $e) {
                report($e); // dữ liệu đã lưu, lỗi ghi version không làm hỏng thao tác
            }
        }

        $parts = [];
        if ($imageFailed > 0) {
            $parts[] = "Có {$imageFailed} lô chưa đổi được màu ảnh hotspot, hãy báo kỹ thuật";
        }
        if ($direct > 0) {
            $parts[] = "Đã cập nhật {$direct} lô sang \"{$status->name}\"";
        }
        if ($queued > 0) {
            $parts[] = "Đã gửi duyệt {$queued} lô sang \"{$status->name}\" ("
                . ($user->is_approve ? 'chờ duyệt cấp 2' : 'chờ duyệt cấp 1') . ')';
        }
        if (empty($parts)) {
            $parts[] = 'Không có lô nào được thay đổi';
        }
        if (!empty($skipped)) {
            $parts[] = 'Bỏ qua ' . count($skipped) . ' mục';
        }
        if ($fileFailed) {
            $parts[] = 'nhưng chưa ghi được file hotspot.js, hãy báo kỹ thuật';
        }

        return response()->json([
            'success' => ($direct + $queued) > 0,
            'message' => implode('. ', $parts),
            'applied' => $direct,
            'queued'  => $queued,
            'skipped' => $skipped,
            'notice' => $notice,
        ]);
    }

    private function plotLabel(Hotspot $hotspot): string
    {
        return str_starts_with($hotspot->potision, 'cmss_') ? substr($hotspot->potision, 5) : $hotspot->potision;
    }

    private function writeHotspotJs(Project $project)
    {
        $project->syncHotspotFile();
    }

    public function exportExcel(Request $request)
    {
        $user = auth('web')->user();

        $data = $request->validate([
            'vrtour_id' => 'required|integer',
            'type'      => 'nullable|in:0,1,2',
            'status'    => 'nullable|string',
            'fields'    => 'required|array|min:1',
            'fields.*'  => ['string', Rule::in(array_keys(HotspotExport::FIELDS))],
        ], [
            'fields.required' => 'Vui lòng chọn ít nhất một trường cần xuất',
        ]);

        $project = Project::findOrFail($data['vrtour_id']);

        // Phạm vi dự án của người dùng
        $scope = $user->getScope('project');
        if (!empty($scope) && !in_array($project->id, $scope)) {
            abort(403, self::MESSAGE_UNAUTHORIZED);
        }

        $typeFilter = match ((int) ($data['type'] ?? 2)) {
            0 => [1, 2],
            1 => [1, 2, 3],
            default => [2],
        };
        $status = $data['status'] ?? null;

        // Xuất theo bản gốc (is_draft = 0), cùng phạm vi với hotspot.js
        $hotspots = Hotspot::with(['investmentProductStatus', 'draft'])
            ->where('vrtour_id', $project->id)
            ->where('is_draft', 0)
            ->whereIn('type', $typeFilter)
            ->when($status === 'none', fn($q) => $q->whereNull('investment_product_statuses_id'))
            ->when(is_numeric($status), fn($q) => $q->where('investment_product_statuses_id', $status))
            ->orderBy('id')
            ->get();

        $statusText = match (true) {
            $status === 'none'   => 'Chưa có trạng thái',
            is_numeric($status)  => optional(InvestmentProductStatus::find($status))->name ?? 'Tất cả',
            default              => 'Tất cả trạng thái',
        };

        $filterText = 'Dự án: ' . $project->name . ' | Trạng thái: ' . $statusText;
        $filename   = 'lo-dat_' . Str::slug($project->vrtour_code ?: $project->name) . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new HotspotExport(
                $hotspots,
                $data['fields'],
                $project->name,
                ProductType::pluck('name', 'id'),
                $user->name,
                $filterText
            ),
            $filename
        );
    }

    private function getVacancyThreshold(): float
    {
        try {
            $setting = \App\Models\Setting::where('skey', 'hotspot_vacancy_alert_threshold')->first();
            if ($setting) {
                $raw = $setting->getTranslation('svalue', 'vi', false) ?: $setting->svalue;
                if (is_numeric($raw)) {
                    return (float) $raw;
                }
            }
        } catch (\Throwable $e) {
            // Fallback mặc định 40%
        }
        return 40.0;
    }

    /**
     * Phân loại trạng thái lô đất: vacant (trống) | negotiating (đang thương lượng) | occupied (đã lấp đầy)
     */
    private function classifyLotStatus(?string $statusName): string
    {
        if (!$statusName) {
            return 'vacant';
        }
        $lower = mb_strtolower(trim($statusName));
        if (str_contains($lower, 'trống') || str_contains($lower, 'vacant') || str_contains($lower, 'available') || str_contains($lower, 'chưa')) {
            return 'vacant';
        }
        if (str_contains($lower, 'thương lượng') || str_contains($lower, 'đàm phán') || str_contains($lower, 'negotiat') || str_contains($lower, 'giữ chỗ')) {
            return 'negotiating';
        }
        return 'occupied';
    }

    /**
     * API thống kê tỷ lệ lấp đầy theo KCN/VRTour, so sánh giữa các kỳ (tháng/quý) & cảnh báo tỷ lệ trống vượt ngưỡng
     */
    public function occupancyStats(Request $request)
    {
        $user = auth('web')->user();
        $period = $request->input('period', 'month') === 'quarter' ? 'quarter' : 'month';
        $filterProjectId = $request->filled('vrtour_id') ? (int) $request->input('vrtour_id') : null;

        $threshold = $this->getVacancyThreshold();

        $projectQuery = Project::query()->visibleFor($user);
        $scope = $user->getScope('project');
        if (!empty($scope)) {
            $projectQuery->whereIn('id', $scope);
        }
        $accessibleProjects = $projectQuery->orderBy('name')->get(['id', 'name'])->keyBy('id');
        $accessibleIds = $accessibleProjects->keys()->all();

        $targetIds = ($filterProjectId && in_array($filterProjectId, $accessibleIds, true))
            ? [$filterProjectId]
            : $accessibleIds;

        $statusMap = InvestmentProductStatus::pluck('name', 'id')->all();

        $hotspots = empty($targetIds)
            ? collect()
            : Hotspot::whereIn('vrtour_id', $targetIds)
                ->where('is_draft', 0)
                ->where('type', 2)
                ->get(['id', 'vrtour_id', 'investment_product_statuses_id', 'created_at', 'updated_at']);

        // 1. Tổng hợp hiện tại theo từng KCN / VRTour
        $byProject = [];
        foreach ($hotspots as $hs) {
            $pid = (int) $hs->vrtour_id;
            if (!isset($byProject[$pid])) {
                $byProject[$pid] = [
                    'id' => $pid,
                    'name' => $accessibleProjects[$pid]->name ?? ('Dự án #' . $pid),
                    'total' => 0,
                    'occupied' => 0,
                    'negotiating' => 0,
                    'vacant' => 0,
                ];
            }
            $byProject[$pid]['total']++;
            $cat = $this->classifyLotStatus($statusMap[$hs->investment_product_statuses_id] ?? null);
            $byProject[$pid][$cat]++;
        }

        $projectsSummary = [];
        $alerts = [];
        foreach ($byProject as $row) {
            $total = max(1, $row['total']);
            $occRate = round(($row['occupied'] / $total) * 100, 1);
            $vacRate = round(($row['vacant'] / $total) * 100, 1);
            $isAlert = $vacRate >= $threshold;
            $item = array_merge($row, [
                'occupancy_rate' => $occRate,
                'vacancy_rate' => $vacRate,
                'is_alert' => $isAlert,
            ]);
            $projectsSummary[] = $item;
            if ($isAlert) {
                $alerts[] = $item;
            }
        }

        usort($projectsSummary, fn($a, $b) => $b['vacancy_rate'] <=> $a['vacancy_rate']);
        usort($alerts, fn($a, $b) => $b['vacancy_rate'] <=> $a['vacancy_rate']);

        // 2. So sánh tỷ lệ lấp đầy giữa các kỳ (6 tháng hoặc 4 quý gần nhất)
        $periods = [];
        $totalLots = $hotspots->count();
        $bucketCount = $period === 'quarter' ? 4 : 6;

        for ($i = $bucketCount - 1; $i >= 0; $i--) {
            if ($period === 'quarter') {
                $endOfPeriod = now()->subQuarters($i)->endOfQuarter();
                $qNum = (int) ceil($endOfPeriod->month / 3);
                $label = 'Q' . $qNum . '/' . $endOfPeriod->year;
            } else {
                $endOfPeriod = now()->subMonths($i)->endOfMonth();
                $label = $endOfPeriod->format('m/Y');
            }

            // Đếm các lô đã tồn tại & được cập nhật sang trạng thái lấp đầy tính đến cuối kỳ đó
            $lotsUpToPeriod = $hotspots->filter(fn($h) => !$h->created_at || $h->created_at->lte($endOfPeriod));
            $periodTotal = $lotsUpToPeriod->count();
            if ($periodTotal === 0) {
                $periodTotal = $totalLots;
                $lotsUpToPeriod = $hotspots;
            }

            $occCount = 0;
            $vacCount = 0;
            foreach ($lotsUpToPeriod as $h) {
                $cat = $this->classifyLotStatus($statusMap[$h->investment_product_statuses_id] ?? null);
                $updatedBeforeEnd = !$h->updated_at || $h->updated_at->lte($endOfPeriod);
                if ($cat === 'occupied' && $updatedBeforeEnd) {
                    $occCount++;
                } else {
                    $vacCount++;
                }
            }

            $denom = max(1, $periodTotal);
            $periods[] = [
                'label' => $label,
                'total' => $periodTotal,
                'occupied' => $occCount,
                'vacant' => $vacCount,
                'occupancy_rate' => $periodTotal > 0 ? round(($occCount / $denom) * 100, 1) : 0,
                'vacancy_rate' => $periodTotal > 0 ? round(($vacCount / $denom) * 100, 1) : 0,
            ];
        }

        return response()->json([
            'success' => true,
            'threshold' => $threshold,
            'period' => $period,
            'projects' => $projectsSummary,
            'alerts' => $alerts,
            'periods' => $periods,
        ]);
    }

    /**
     * Lưu ngưỡng cảnh báo tỷ lệ đất trống (%)
     */
    public function updateVacancyThreshold(Request $request)
    {
        $validated = $request->validate([
            'threshold' => 'required|numeric|min:1|max:100',
        ], [
            'threshold.required' => 'Vui lòng nhập ngưỡng cảnh báo (%).',
            'threshold.min' => 'Ngưỡng tối thiểu là 1%.',
            'threshold.max' => 'Ngưỡng tối đa là 100%.',
        ]);

        $val = (string) round((float) $validated['threshold'], 1);
        $setting = \App\Models\Setting::where('skey', 'hotspot_vacancy_alert_threshold')->first();
        if (!$setting) {
            $setting = new \App\Models\Setting();
            $setting->skey = 'hotspot_vacancy_alert_threshold';
        }
        $setting->setTranslation('svalue', 'vi', $val);
        $setting->setTranslation('svalue', 'en', $val);
        $setting->save();

        return response()->json([
            'success' => true,
            'threshold' => round((float) $validated['threshold'], 1),
            'message' => 'Đã cập nhật ngưỡng cảnh báo tỷ lệ đất trống.',
        ]);
    }
}
