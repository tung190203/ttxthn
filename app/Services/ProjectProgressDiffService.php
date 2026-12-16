<?php

namespace App\Services;

use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;

class ProjectProgressDiffService
{
    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            ProjectMilestone::STATUS_DONE  => 'Hoàn thành',
            ProjectMilestone::STATUS_DOING => 'Đang triển khai',
            ProjectMilestone::STATUS_TODO  => 'Chưa bắt đầu',
            default                        => (string) ($status ?? ''),
        };
    }

    public static function snapshotFromModel(?ProjectProgress $progress): array
    {
        if (!$progress) {
            return [
                'enabled'    => false,
                'note'       => ['vi' => '', 'en' => ''],
                'milestones' => [],
            ];
        }

        $milestones = $progress->relationLoaded('milestones')
            ? $progress->milestones
            : $progress->milestones()->with('items')->get();

        $normalizedMilestones = [];
        foreach ($milestones->values() as $idx => $m) {
            $items = $m->relationLoaded('items') ? $m->items : $m->items()->get();
            $normalizedItems = [];

            foreach ($items->values() as $iIdx => $item) {
                $normalizedItems[] = [
                    'order'      => $iIdx + 1,
                    'content'    => [
                        'vi' => trim((string) ($item->getTranslation('content', 'vi', false) ?? '')),
                        'en' => trim((string) ($item->getTranslation('content', 'en', false) ?? '')),
                    ],
                    'time_label' => trim((string) ($item->time_label ?? '')),
                    'status'     => (string) ($item->status ?? ProjectMilestone::STATUS_TODO),
                ];
            }

            $normalizedMilestones[] = [
                'order'       => $idx + 1,
                'is_visible'  => (bool) $m->is_visible,
                'name'        => [
                    'vi' => trim((string) ($m->getTranslation('name', 'vi', false) ?? '')),
                    'en' => trim((string) ($m->getTranslation('name', 'en', false) ?? '')),
                ],
                'status'      => (string) ($m->status ?? ProjectMilestone::STATUS_TODO),
                'explanation' => [
                    'vi' => trim((string) ($m->getTranslation('explanation', 'vi', false) ?? '')),
                    'en' => trim((string) ($m->getTranslation('explanation', 'en', false) ?? '')),
                ],
                'items'       => $normalizedItems,
            ];
        }

        return [
            'enabled'    => (bool) $progress->enabled,
            'note'       => [
                'vi' => trim((string) ($progress->getTranslation('note', 'vi', false) ?? '')),
                'en' => trim((string) ($progress->getTranslation('note', 'en', false) ?? '')),
            ],
            'milestones' => $normalizedMilestones,
        ];
    }

    public static function snapshotFromPayload(bool $enabled, string $noteVi, string $noteEn, array $cleanMilestones): array
    {
        $normalizedMilestones = [];
        foreach (array_values($cleanMilestones) as $idx => $m) {
            $normalizedItems = [];
            foreach (array_values($m['items'] ?? []) as $iIdx => $item) {
                $normalizedItems[] = [
                    'order'      => $iIdx + 1,
                    'content'    => [
                        'vi' => trim((string) data_get($item, 'content.vi', '')),
                        'en' => trim((string) data_get($item, 'content.en', '')),
                    ],
                    'time_label' => trim((string) ($item['time_label'] ?? '')),
                    'status'     => (string) ($item['status'] ?? ProjectMilestone::STATUS_TODO),
                ];
            }

            $normalizedMilestones[] = [
                'order'       => $idx + 1,
                'is_visible'  => (bool) ($m['is_visible'] ?? true),
                'name'        => [
                    'vi' => trim((string) data_get($m, 'name.vi', '')),
                    'en' => trim((string) data_get($m, 'name.en', '')),
                ],
                'status'      => (string) ($m['status'] ?? ProjectMilestone::STATUS_TODO),
                'explanation' => [
                    'vi' => trim((string) data_get($m, 'explanation.vi', '')),
                    'en' => trim((string) data_get($m, 'explanation.en', '')),
                ],
                'items'       => $normalizedItems,
            ];
        }

        return [
            'enabled'    => $enabled,
            'note'       => [
                'vi' => trim($noteVi),
                'en' => trim($noteEn),
            ],
            'milestones' => $normalizedMilestones,
        ];
    }

    /**
     * Format một mốc tiến độ thành chuỗi văn bản nhiều dòng dễ đọc để hiển thị diff side-by-side.
     */
    public static function formatMilestone(?array $milestone): string
    {
        if (!$milestone) {
            return '';
        }

        $lines = [];
        $lines[] = 'Hiển thị: ' . (!empty($milestone['is_visible']) ? 'Có' : 'Ẩn');
        $lines[] = 'Tên mốc (Tiếng Việt): ' . ($milestone['name']['vi'] ?? '');

        if (($milestone['name']['en'] ?? '') !== '') {
            $lines[] = 'Tên mốc (Tiếng Anh): ' . $milestone['name']['en'];
        }

        $lines[] = 'Trạng thái: ' . self::statusLabel($milestone['status'] ?? null);

        if (($milestone['explanation']['vi'] ?? '') !== '') {
            $lines[] = 'Giải trình (Tiếng Việt): ' . $milestone['explanation']['vi'];
        }
        if (($milestone['explanation']['en'] ?? '') !== '') {
            $lines[] = 'Giải trình (Tiếng Anh): ' . $milestone['explanation']['en'];
        }

        $items = $milestone['items'] ?? [];
        if (!empty($items)) {
            $lines[] = 'Nội dung con:';
            foreach (array_values($items) as $iIdx => $item) {
                $statusText = self::statusLabel($item['status'] ?? null);
                $timeText = ($item['time_label'] ?? '') !== '' ? ' (' . $item['time_label'] . ')' : '';
                $contentVi = $item['content']['vi'] ?? '';
                $contentEn = $item['content']['en'] ?? '';
                $itemLine = ($iIdx + 1) . '. [' . $statusText . ']' . $timeText . ' ' . $contentVi;
                if ($contentEn !== '') {
                    $itemLine .= ' | EN: ' . $contentEn;
                }
                $lines[] = $itemLine;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Trả về các cặp trường thay đổi giữa snapshot cũ và mới:
     * ['old' => [label => text], 'new' => [label => text]]
     */
    public static function buildDiffPairs(array $oldSnapshot, array $newSnapshot): array
    {
        $oldPairs = [];
        $newPairs = [];

        $oldEnabled = !empty($oldSnapshot['enabled']) ? 'Bật' : 'Tắt';
        $newEnabled = !empty($newSnapshot['enabled']) ? 'Bật' : 'Tắt';
        if ($oldEnabled !== $newEnabled) {
            $oldPairs['Tiến độ - Hiển thị tiến độ'] = $oldEnabled;
            $newPairs['Tiến độ - Hiển thị tiến độ'] = $newEnabled;
        }

        $oldNoteVi = (string) data_get($oldSnapshot, 'note.vi', '');
        $newNoteVi = (string) data_get($newSnapshot, 'note.vi', '');
        if ($oldNoteVi !== $newNoteVi) {
            $oldPairs['Tiến độ - Thuyết minh (Tiếng Việt)'] = $oldNoteVi;
            $newPairs['Tiến độ - Thuyết minh (Tiếng Việt)'] = $newNoteVi;
        }

        $oldNoteEn = (string) data_get($oldSnapshot, 'note.en', '');
        $newNoteEn = (string) data_get($newSnapshot, 'note.en', '');
        if ($oldNoteEn !== $newNoteEn) {
            $oldPairs['Tiến độ - Thuyết minh (Tiếng Anh)'] = $oldNoteEn;
            $newPairs['Tiến độ - Thuyết minh (Tiếng Anh)'] = $newNoteEn;
        }

        $oldMilestones = array_values($oldSnapshot['milestones'] ?? []);
        $newMilestones = array_values($newSnapshot['milestones'] ?? []);
        $maxCount = max(count($oldMilestones), count($newMilestones));

        for ($i = 0; $i < $maxCount; $i++) {
            $om = $oldMilestones[$i] ?? null;
            $nm = $newMilestones[$i] ?? null;

            if (self::shouldSkipMilestoneDiff($om, $nm)) {
                continue;
            }

            $oldText = self::formatMilestone($om);
            $newText = self::formatMilestone($nm);

            if ($oldText !== $newText) {
                $label = 'Tiến độ - Mốc ' . ($i + 1);
                $oldPairs[$label] = $oldText;
                $newPairs[$label] = $newText;
            }
        }

        return [
            'old' => $oldPairs,
            'new' => $newPairs,
        ];
    }

    /**
     * Tạo properties cho Spatie ActivityLog (tương thích với _activity_log_table, ActivityLogExport và HomeController).
     * Trả về null nếu không có thay đổi nào.
     */
    public static function buildActivityProperties(array $oldSnapshot, array $newSnapshot, ?string $summaryPrefix = null): ?array
    {
        $diff = self::buildDiffPairs($oldSnapshot, $newSnapshot);

        if (empty($diff['new'])) {
            return null;
        }

        $changedNames = self::extractChangedMilestoneNames($oldSnapshot, $newSnapshot);
        $prefix = $summaryPrefix ?: 'Cập nhật tiến độ';

        if (!empty($changedNames)) {
            $summary = $prefix . ': ' . implode(', ', array_slice($changedNames, 0, 3));
            if (count($changedNames) > 3) {
                $summary .= ' (+' . (count($changedNames) - 3) . ' mốc khác)';
            }
        } elseif (isset($diff['new']['Tiến độ - Hiển thị tiến độ'])) {
            $summary = $prefix . ' (' . $diff['new']['Tiến độ - Hiển thị tiến độ'] . ' hiển thị)';
        } else {
            $summary = $prefix . ' dự án';
        }

        $attributes = array_merge(
            ['project_progress' => $summary],
            $diff['new']
        );

        $old = array_merge(
            ['project_progress' => ''],
            $diff['old']
        );

        return [
            'attributes' => $attributes,
            'old'        => $old,
        ];
    }

    /**
     * Tạo payload thay đổi chi tiết để lưu vào AuditLog.
     */
    public static function buildAuditChanges(array $oldSnapshot, array $newSnapshot, string $publishedAtIso): array
    {
        $oldMilestones = array_values($oldSnapshot['milestones'] ?? []);
        $newMilestones = array_values($newSnapshot['milestones'] ?? []);
        $maxCount = max(count($oldMilestones), count($newMilestones));

        $milestoneChanges = [];
        for ($i = 0; $i < $maxCount; $i++) {
            $om = $oldMilestones[$i] ?? null;
            $nm = $newMilestones[$i] ?? null;

            if (self::shouldSkipMilestoneDiff($om, $nm)) {
                continue;
            }

            if (!$om && $nm) {
                $milestoneChanges[] = [
                    'order'          => $i + 1,
                    'name'           => $nm['name']['vi'] ?? '',
                    'change'         => 'added',
                    'is_visible_to'  => (bool) ($nm['is_visible'] ?? true),
                    'status_to'      => $nm['status'] ?? '',
                    'explanation_to' => $nm['explanation']['vi'] ?? '',
                    'items_count_to' => count($nm['items'] ?? []),
                ];
            } elseif ($om && !$nm) {
                $milestoneChanges[] = [
                    'order'            => $i + 1,
                    'name'             => $om['name']['vi'] ?? '',
                    'change'           => 'removed',
                    'is_visible_from'  => (bool) ($om['is_visible'] ?? true),
                    'status_from'      => $om['status'] ?? '',
                    'explanation_from' => $om['explanation']['vi'] ?? '',
                    'items_count_from' => count($om['items'] ?? []),
                ];
            } elseif ($om && $nm && self::formatMilestone($om) !== self::formatMilestone($nm)) {
                $milestoneChanges[] = [
                    'order'            => $i + 1,
                    'name'             => $nm['name']['vi'] ?? '',
                    'change'           => 'updated',
                    'name_from'        => $om['name']['vi'] ?? '',
                    'name_to'          => $nm['name']['vi'] ?? '',
                    'is_visible_from'  => (bool) ($om['is_visible'] ?? true),
                    'is_visible_to'    => (bool) ($nm['is_visible'] ?? true),
                    'status_from'      => $om['status'] ?? '',
                    'status_to'        => $nm['status'] ?? '',
                    'explanation_from' => $om['explanation']['vi'] ?? '',
                    'explanation_to'   => $nm['explanation']['vi'] ?? '',
                    'items_count_from' => count($om['items'] ?? []),
                    'items_count_to'   => count($nm['items'] ?? []),
                ];
            }
        }

        $diff = self::buildDiffPairs($oldSnapshot, $newSnapshot);

        return [
            'enabled_from'      => (bool) ($oldSnapshot['enabled'] ?? false),
            'enabled_to'        => (bool) ($newSnapshot['enabled'] ?? false),
            'note_vi_changed'   => data_get($oldSnapshot, 'note.vi', '') !== data_get($newSnapshot, 'note.vi', ''),
            'note_en_changed'   => data_get($oldSnapshot, 'note.en', '') !== data_get($newSnapshot, 'note.en', ''),
            'published_at'      => $publishedAtIso,
            'milestone_changes' => $milestoneChanges,
            'diff_old'          => $diff['old'],
            'diff_new'          => $diff['new'],
        ];
    }

    private static function extractChangedMilestoneNames(array $oldSnapshot, array $newSnapshot): array
    {
        $oldMilestones = array_values($oldSnapshot['milestones'] ?? []);
        $newMilestones = array_values($newSnapshot['milestones'] ?? []);
        $maxCount = max(count($oldMilestones), count($newMilestones));

        $names = [];
        for ($i = 0; $i < $maxCount; $i++) {
            $om = $oldMilestones[$i] ?? null;
            $nm = $newMilestones[$i] ?? null;
            if (self::shouldSkipMilestoneDiff($om, $nm)) {
                continue;
            }
            if (self::formatMilestone($om) !== self::formatMilestone($nm)) {
                $name = ($nm['name']['vi'] ?? '') ?: ($om['name']['vi'] ?? ('Mốc ' . ($i + 1)));
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Bỏ qua mốc khỏi nội dung so sánh thay đổi nếu cả bản gốc lẫn bản mới đều đang ẩn
     * (ví dụ: mốc tạo mới ở trạng thái ẩn, hoặc mốc vốn ẩn vẫn giữ ẩn).
     * Chỉ đưa vào thay đổi khi mốc đang bật hoặc chuyển đổi giữa bật <-> ẩn.
     */
    private static function shouldSkipMilestoneDiff(?array $om, ?array $nm): bool
    {
        $oldVisible = $om !== null && !empty($om['is_visible']);
        $newVisible = $nm !== null && !empty($nm['is_visible']);

        return !$oldVisible && !$newVisible;
    }
}
