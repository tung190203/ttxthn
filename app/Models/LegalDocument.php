<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    protected $table = 'legal_documents';

    public const LEVELS = [
        'central' => 'Trung ương',
        'city' => 'Thành phố Hà Nội',
        'sector' => 'Sở / Ngành',
    ];

    public const DOC_TYPES = [
        'law' => 'Luật',
        'resolution' => 'Nghị quyết',
        'decree' => 'Nghị định',
        'decision' => 'Quyết định',
        'circular' => 'Thông tư',
        'directive' => 'Chỉ thị',
        'other' => 'Văn bản khác',
    ];

    public const DOWNLOAD_PERMISSIONS = [
        'public' => 'Công khai (Ai cũng tải được)',
        'logged_in' => 'Đăng nhập (Nhà đầu tư / Cán bộ)',
        'internal' => 'Nội bộ (Chỉ quản trị CMS)',
    ];

    protected $fillable = [
        'doc_number',
        'title',
        'slug',
        'level',
        'doc_type',
        'issuing_agency',
        'issued_date',
        'effective_date',
        'expired_date',
        'status',
        'replaced_by_id',
        'download_permission',
        'summary',
        'extracted_text',
        'ocr_warning',
        'ai_doc_id',
        'ai_sync_status',
        'ai_synced_at',
        'ai_sync_error',
        'file_path',
        'file_name',
        'file_size',
        'file_ext',
        'view_count',
        'download_count',
        'version_number',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'effective_date' => 'date',
        'expired_date' => 'date',
        'ai_synced_at' => 'datetime',
    ];

    public function replacedBy()
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    public function replaces()
    {
        return $this->hasMany(self::class, 'replaced_by_id');
    }

    public function versions()
    {
        return $this->hasMany(LegalDocumentVersion::class, 'legal_document_id')->orderByDesc('version_number');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function getDocTypeLabelAttribute(): string
    {
        return self::DOC_TYPES[$this->doc_type] ?? $this->doc_type;
    }

    public function getPermissionLabelAttribute(): string
    {
        return self::DOWNLOAD_PERMISSIONS[$this->download_permission] ?? $this->download_permission;
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if ($this->status !== 'active' || !$this->expired_date) {
            return false;
        }
        $days = now()->startOfDay()->diffInDays($this->expired_date, false);
        return $days >= 0 && $days <= 30;
    }

    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->expired_date) {
            return null;
        }
        return (int) now()->startOfDay()->diffInDays($this->expired_date, false);
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes <= 0) {
            return '—';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
