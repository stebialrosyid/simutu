<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SelfEvaluation extends Model
{
    protected $fillable = [
        'institution_id', 'scope_type', 'scope_id', 'academic_year_id', 'title', 'period_start', 'period_end',
        'status', 'review_notes', 'created_by', 'reviewed_by', 'submitted_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'scope_id')->where('scope_type', 'faculty');
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'scope_id')->where('scope_type', 'study_program');
    }

    public function scopeUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'scope_id')->where('scope_type', 'unit');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(SelfEvaluationResult::class);
    }
}
