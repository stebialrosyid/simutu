<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelfEvaluationEvidence extends Model
{
    protected $table = 'self_evaluation_evidences';

    protected $fillable = [
        'self_evaluation_result_id', 'file_path', 'original_name',
        'mime_type', 'file_size', 'description', 'uploaded_by', 'storage_disk',
    ];

    public function result(): BelongsTo
    {
        return $this->belongsTo(SelfEvaluationResult::class, 'self_evaluation_result_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
