<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalDocumentVersion extends Model
{
    protected $table = 'legal_document_versions';

    public $timestamps = false;

    protected $fillable = [
        'legal_document_id',
        'version_number',
        'change_note',
        'snapshot',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    public function document()
    {
        return $this->belongsTo(LegalDocument::class, 'legal_document_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
