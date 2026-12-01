<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CnsIsccDocumentChecklistFile extends Model
{
    protected $table = 'cns_iscc_document_checklist_files';

    protected $fillable = [
        'checklist_id',
        'item_code',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    public function checklist()
    {
        return $this->belongsTo(CnsIsccDocumentChecklist::class, 'checklist_id');
    }
}
