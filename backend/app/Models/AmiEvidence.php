<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AmiEvidence extends Model
{
    protected $table = 'ami_evidences';

    protected $fillable = ['file_path', 'original_name', 'mime_type', 'file_size', 'description', 'uploaded_by', 'storage_disk'];

    public function evidenceable(): MorphTo { return $this->morphTo(); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
