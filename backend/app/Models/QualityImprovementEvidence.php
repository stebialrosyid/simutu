<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualityImprovementEvidence extends Model
{
    protected $table = 'quality_improvement_evidences';

    protected $fillable = [
        'program_id', 'file_path', 'storage_disk', 'original_name',
        'mime_type', 'file_size', 'description', 'uploaded_by',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(QualityImprovementProgram::class, 'program_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
