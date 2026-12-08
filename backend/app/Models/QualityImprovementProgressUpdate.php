<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

class QualityImprovementProgressUpdate extends Model
{
    protected $fillable = ['program_id', 'progress_date', 'progress_percent', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['progress_date' => 'date', 'progress_percent' => 'integer'];
    }

    public function program(): BelongsTo { return $this->belongsTo(QualityImprovementProgram::class, 'program_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
