<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

class StandardIndicatorMapping extends Model
{
    protected $fillable = [
        'standard_indicator_id', 'source_type', 'source_name',
        'reference_code', 'reference_title', 'study_program_code',
    ];

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(StandardIndicator::class, 'standard_indicator_id');
    }
}
