<?php

namespace App\Services;

use App\Http\Controllers\ProjectProgressController;
use App\Models\District;
use App\Models\MilestoneItem;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\ProjectVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProjectVersionService
{
    /**
     * Số phiên bản tối đa lưu giữ cho mỗi dự án (luôn đảm bảo ít nhất 5 phiên bản).
     */
    public const MAX_VERSIONS = 10;

    /**
     * Các trường đơn ngữ được lưu trong snapshot và khôi phục.
     */
    private const STANDARD_FIELDS = [
        'price'               => 'Giá',
        'area'                => 'Diện tích',
        'unit'                => 'Đơn vị tính',
        'lat'                 => 'Vĩ độ (Lat)',
        'lng'                 => 'Kinh độ (Lng)',
        'boundary'            => 'Tọa độ boundary',
        'type_number'         => 'Loại dự án',
        'industry_number'     => 'Ngành/Lĩnh vực',
        'railway_lines'       => 'Các tuyến ĐSĐT liên kết',
        'has_occupancy_rate'  => 'Bật tỷ lệ lấp đầy',
        'occupancy_rate'      => 'Tỷ lệ lấp đầy',
        'link_vrtour'         => 'Link VR360',
        'hide_vrtour'         => 'Ẩn VR Tour',
        'link_sand_table'     => 'Link Sa Bàn',
        'hide_saban'          => 'Ẩn sa bàn ảo',
        'is_invest'           => 'Trạng thái đầu tư (0,1,2)',
        'layout_id'           => 'Layout hiển thị',
        'is_pinned'           => 'Có ghim dự án',
        'pin_order'           => 'Thứ tự ghim',
        'is_hidden'           => 'Ẩn dự án',
        'banner_image'        => 'Ảnh Banner',
        'detail_image'        => 'Ảnh chi tiết',
        'location_image'      => 'Ảnh vị trí',
        'location_in_tour'    => 'Vị trí trong VR Tour',
        'advantage_images'    => 'Ảnh thế mạnh',
        'design_images'       => 'Ảnh thiết kế',
        'legal_file'          => 'Tệp đính kèm văn bản pháp quy',
        'legal_access_levels' => 'Cấp độ quyền tài liệu pháp lý',
    ];

    public static function tableReady(): bool
    {
        return Schema::hasTable('project_versions');
    }

    /**
     * Chụp toàn bộ snapshot của dự án (thông tin chung, đa ngôn ngữ, khu vực, tiến độ triển khai).
     */
    public static function captureSnapshot(Project $project): array
    {
        $attributes = [];
        foreach (array_keys(self::STANDARD_FIELDS) as $field) {
            $attributes[$field] = $project->$field;
        }

        $translations = [];
        foreach ($project->translatable as $field) {
            $translations[$field] = $project->getTranslations($field);
        }

        $districts = $project->districts()->orderBy('districts.id')->get(['districts.id', 'districts.name']);
        $districtIds = $districts->pluck('id')->map(fn($id) => (int) $id)->values()->all();
        $districtNames = $districts->pluck('name')->implode(', ');

        $progress = ProjectProgress::with(['milestones.items'])
            ->where('project_id', $project->id)
            ->first();

        return [
            'attributes'     => $attributes,
            'translations'   => $translations,
            'districts'      => $districtIds,
            'district_names' => $districtNames,
            'progress'       => ProjectProgressDiffService::snapshotFromModel($progress),
        ];
    }

    /**
     * Đảm bảo dự án có ít nhất 1 phiên bản gốc trước khi bị ghi đè lần đầu tiên.
     */
    public static function ensureBaselineVersion(Project $mainProject, ?int $actorId = null): void
    {
        if (!self::tableReady() || !$mainProject->exists || $mainProject->is_draft) {
            return;
        }

        $exists = ProjectVersion::where('project_id', $mainProject->id)->exists();
        if (!$exists) {
            self::recordVersion(
                $mainProject,
                'baseline',
                'Phiên bản gốc trước khi cập nhật',
                $actorId ?? auth('web')->id(),
                null
            );
        }
    }

    /**
     * Lưu một phiên bản mới cho dự án chính và tự động cắt tỉa giữ lại tối đa MAX_VERSIONS phiên bản gần nhất.
     */
    public static function recordVersion(
        Project $mainProject,
        string $action = 'updated',
        ?string $summary = null,
        ?int $createdBy = null,
        ?int $proposedBy = null
    ): ?ProjectVersion {
        if (!self::tableReady() || !$mainProject->exists || $mainProject->is_draft) {
            return null;
        }

        $newSnapshot = self::captureSnapshot($mainProject);

        $latest = ProjectVersion::where('project_id', $mainProject->id)
            ->orderByDesc('version_number')
            ->first();

        // Nếu không có thay đổi nào so với phiên bản gần nhất thì không tạo thêm bản ghi lịch sử
        if (
            $latest &&
            $action !== 'before_restore' &&
            !self::hasSnapshotChanged($mainProject, is_array($latest->snapshot) ? $latest->snapshot : [], $newSnapshot)
        ) {
            return null;
        }

        $nextVersion = ((int) ($latest?->version_number ?? 0)) + 1;

        $version = ProjectVersion::create([
            'project_id'     => $mainProject->id,
            'version_number' => $nextVersion,
            'created_by'     => $createdBy ?? auth('web')->id(),
            'proposed_by'    => $proposedBy,
            'action'         => $action,
            'summary'        => $summary,
            'snapshot'       => $newSnapshot,
        ]);

        // Giữ lại MAX_VERSIONS phiên bản gần nhất (luôn >= 5)
        $keepIds = ProjectVersion::where('project_id', $mainProject->id)
            ->orderByDesc('version_number')
            ->limit(self::MAX_VERSIONS)
            ->pluck('id')
            ->all();

        if (!empty($keepIds)) {
            ProjectVersion::where('project_id', $mainProject->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        }

        return $version;
    }

    /**
     * So sánh 2 snapshot của dự án và trả về các cặp trường thay đổi ['old' => [...], 'new' => [...]].
     */
    public static function buildDiffPairsBetweenSnapshots(Project $mainProject, array $hist, array $curr): array
    {
        $oldPairs = [];
        $newPairs = [];

        foreach (self::STANDARD_FIELDS as $field => $label) {
            $hVal = $hist['attributes'][$field] ?? '';
            $cVal = $curr['attributes'][$field] ?? '';
            if (is_array($hVal)) $hVal = implode(', ', $hVal);
            if (is_array($cVal)) $cVal = implode(', ', $cVal);
            if (is_bool($hVal)) $hVal = $hVal ? '1' : '0';
            if (is_bool($cVal)) $cVal = $cVal ? '1' : '0';

            $hStr = (string) $hVal;
            $cStr = (string) $cVal;
            if ($hStr !== $cStr) {
                $oldPairs[$label] = $hStr;
                $newPairs[$label] = $cStr;
            }
        }

        $hDistricts = (string) ($hist['district_names'] ?? '');
        $cDistricts = (string) ($curr['district_names'] ?? '');
        if ($hDistricts !== $cDistricts) {
            $oldPairs['Khu vực'] = $hDistricts;
            $newPairs['Khu vực'] = $cDistricts;
        }

        $locales = config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']);
        foreach ($mainProject->translatable as $field) {
            foreach ($locales as $locale => $localeName) {
                $hVal = $hist['translations'][$field][$locale] ?? '';
                $cVal = $curr['translations'][$field][$locale] ?? '';
                if (is_array($hVal) || is_object($hVal)) {
                    $hVal = json_encode($hVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
                if (is_array($cVal) || is_object($cVal)) {
                    $cVal = json_encode($cVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
                $hStr = (string) $hVal;
                $cStr = (string) $cVal;
                if ($hStr !== $cStr) {
                    $label = "{$field} ({$localeName})";
                    $oldPairs[$label] = $hStr;
                    $newPairs[$label] = $cStr;
                }
            }
        }

        $histProgress = is_array($hist['progress'] ?? null)
            ? $hist['progress']
            : ['enabled' => false, 'note' => ['vi' => '', 'en' => ''], 'milestones' => []];
        $currProgress = is_array($curr['progress'] ?? null)
            ? $curr['progress']
            : ['enabled' => false, 'note' => ['vi' => '', 'en' => ''], 'milestones' => []];

        $progressDiff = ProjectProgressDiffService::buildDiffPairs($histProgress, $currProgress);
        foreach ($progressDiff['new'] as $label => $newVal) {
            $oldPairs[$label] = $progressDiff['old'][$label] ?? '';
            $newPairs[$label] = $newVal;
        }

        return [
            'old' => $oldPairs,
            'new' => $newPairs,
        ];
    }

    public static function hasSnapshotChanged(Project $mainProject, array $oldSnapshot, array $newSnapshot): bool
    {
        $diff = self::buildDiffPairsBetweenSnapshots($mainProject, $oldSnapshot, $newSnapshot);
        return !empty($diff['new']);
    }

    /**
     * Chuẩn hoá chuỗi chứa thẻ HTML / HTML entities về thuần text để hiển thị đối chiếu dễ đọc.
     */
    public static function toPlainText(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (!preg_match('/<[a-z\/][^>]*>|&[a-z0-9#]+;/i', $value)) {
            return trim($value);
        }

        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value);
        $text = preg_replace('#<br\s*/?>#i', "\n", $text);
        $text = preg_replace('#</(p|div|li|tr|h[1-6]|blockquote)>#i', "\n", $text);
        $text = preg_replace('#<li\b[^>]*>#i', '• ', $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\xC2\xA0", "\r\n", "\r"], [' ', "\n", "\n"], $text);
        $lines = array_map(fn($line) => preg_replace('/[ \t]+/', ' ', trim($line)), explode("\n", $text));
        $text = implode("\n", $lines);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }

    /**
     * So sánh một phiên bản lịch sử với trạng thái hiện tại của dự án chính.
     * Trả về ['old' => [...], 'new' => [...]] (old = bản phiên bản lịch sử, new = bản hiện tại), đã chuẩn hoá thuần text.
     */
    public static function buildDiffPairsAgainstCurrent(Project $mainProject, ProjectVersion $version): array
    {
        $hist = is_array($version->snapshot) ? $version->snapshot : [];
        $curr = self::captureSnapshot($mainProject);

        $diff = self::buildDiffPairsBetweenSnapshots($mainProject, $hist, $curr);

        $oldClean = [];
        $newClean = [];
        foreach (array_keys($diff['new']) as $label) {
            $oldText = self::toPlainText((string) ($diff['old'][$label] ?? ''));
            $newText = self::toPlainText((string) ($diff['new'][$label] ?? ''));
            if ($oldText !== $newText) {
                $oldClean[$label] = $oldText;
                $newClean[$label] = $newText;
            }
        }

        return [
            'old' => $oldClean,
            'new' => $newClean,
        ];
    }

    /**
     * Khôi phục toàn bộ dữ liệu dự án (thông tin chung, đa ngôn ngữ, khu vực, tiến độ triển khai) về một phiên bản lịch sử.
     */
    public static function restoreVersion(Project $mainProject, ProjectVersion $version, ?int $actorId = null): Project
    {
        $actorId = $actorId ?? auth('web')->id();
        $snapshot = is_array($version->snapshot) ? $version->snapshot : [];
        $locales = config('app.locales', ['vi' => 'Tiếng Việt', 'en' => 'Tiếng Anh']);

        DB::transaction(function () use ($mainProject, $version, $snapshot, $actorId, $locales) {
            // 1. Tự động sao lưu phiên bản hiện tại trước khi ghi đè khôi phục
            self::recordVersion(
                $mainProject,
                'before_restore',
                'Sao lưu tự động trước khi khôi phục về v' . $version->version_number,
                $actorId
            );

            // 2. Khôi phục các trường đơn ngữ
            $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
            foreach (array_keys(self::STANDARD_FIELDS) as $field) {
                if (array_key_exists($field, $attrs)) {
                    $mainProject->$field = $attrs[$field];
                }
            }

            // 3. Khôi phục các trường đa ngôn ngữ (đảm bảo slug unique)
            $translations = is_array($snapshot['translations'] ?? null) ? $snapshot['translations'] : [];
            foreach ($mainProject->translatable as $field) {
                if (!isset($translations[$field]) || !is_array($translations[$field])) {
                    continue;
                }

                if ($field === 'slug') {
                    $previousSlugs = $mainProject->getTranslations('slug');
                    $slugTranslations = [];
                    foreach (array_keys($locales) as $loc) {
                        $rawSlug = (string) ($translations['slug'][$loc] ?? '');
                        if ($rawSlug === '') {
                            $rawSlug = Str::slug((string) ($translations['name'][$loc] ?? ''));
                        }
                        $slug = preg_replace('/-draft$/', '', Str::slug($rawSlug));
                        $originalSlug = $slug;
                        $counter = 1;
                        while (Project::withoutGlobalScopes()->where("slug->{$loc}", $slug)->where('id', '<>', $mainProject->id)->exists()) {
                            $slug = $originalSlug . '-' . $counter++;
                        }
                        $slugTranslations[$loc] = $slug;
                    }
                    $mainProject->setTranslations('slug', $slugTranslations);
                    $mainProject->recordOldSlugs($previousSlugs, $slugTranslations);
                    $mainProject->link = $mainProject->buildDetailUrl();
                } else {
                    $mainProject->setTranslations($field, $translations[$field]);
                }
            }

            $mainProject->status = 'approved';
            $mainProject->is_draft = false;
            $mainProject->parent_id = null;
            $mainProject->approval_level = $mainProject->max_approval;
            $mainProject->save();

            // 4. Khôi phục khu vực (chỉ giữ các district còn tồn tại trong DB)
            $districtIds = is_array($snapshot['districts'] ?? null) ? $snapshot['districts'] : [];
            $validDistrictIds = District::whereIn('id', $districtIds)->pluck('id')->all();
            $mainProject->districts()->sync($validDistrictIds);

            // 5. Khôi phục tiến độ triển khai
            $progressSnap = is_array($snapshot['progress'] ?? null) ? $snapshot['progress'] : null;
            if ($progressSnap !== null) {
                $enabled = (bool) ($progressSnap['enabled'] ?? false);
                $noteVi = (string) data_get($progressSnap, 'note.vi', '');
                $noteEn = (string) data_get($progressSnap, 'note.en', '');
                $milestones = is_array($progressSnap['milestones'] ?? null) ? $progressSnap['milestones'] : [];

                if (!$enabled && $noteVi === '' && $noteEn === '' && empty($milestones)) {
                    ProjectProgressController::deleteProgressForProject($mainProject->id);
                } else {
                    $progress = ProjectProgress::updateOrCreate(
                        ['project_id' => $mainProject->id],
                        [
                            'enabled'      => $enabled,
                            'note'         => ['vi' => $noteVi, 'en' => $noteEn],
                            'updated_by'   => $actorId,
                            'published_at' => now(),
                        ]
                    );
                    $progress->touch();

                    ProjectMilestone::where('project_id', $mainProject->id)->delete();
                    foreach (array_values($milestones) as $mIdx => $m) {
                        $ms = ProjectMilestone::create([
                            'project_id'  => $mainProject->id,
                            'order'       => $mIdx + 1,
                            'is_visible'  => (bool) ($m['is_visible'] ?? true),
                            'name'        => [
                                'vi' => (string) data_get($m, 'name.vi', ''),
                                'en' => (string) data_get($m, 'name.en', ''),
                            ],
                            'status'      => (string) ($m['status'] ?? ProjectMilestone::STATUS_TODO),
                            'explanation' => [
                                'vi' => (string) data_get($m, 'explanation.vi', ''),
                                'en' => (string) data_get($m, 'explanation.en', ''),
                            ],
                        ]);

                        foreach (array_values($m['items'] ?? []) as $iIdx => $it) {
                            MilestoneItem::create([
                                'milestone_id' => $ms->id,
                                'order'        => $iIdx + 1,
                                'content'      => [
                                    'vi' => (string) data_get($it, 'content.vi', ''),
                                    'en' => (string) data_get($it, 'content.en', ''),
                                ],
                                'time_label'   => (($it['time_label'] ?? '') !== '') ? (string) $it['time_label'] : null,
                                'status'       => (string) ($it['status'] ?? ProjectMilestone::STATUS_TODO),
                            ]);
                        }
                    }

                    ProjectProgressController::clearCache($mainProject->id);
                }
            }

            // 6. Ghi nhận phiên bản vừa khôi phục
            $mainProject->refresh();
            self::recordVersion(
                $mainProject,
                'restored',
                'Khôi phục từ phiên bản v' . $version->version_number,
                $actorId
            );
        });

        return $mainProject->fresh();
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'baseline'       => 'Bản gốc',
            'created'        => 'Tạo mới',
            'updated'        => 'Cập nhật trực tiếp',
            'approved'       => 'Duyệt đề xuất',
            'before_restore' => 'Sao lưu trước khôi phục',
            'restored'       => 'Khôi phục phiên bản',
            default          => $action,
        };
    }
}
