<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QualityImprovementProgram extends Model
{
    protected $fillable = [
        'institution_id', 'code', 'title', 'problem_statement', 'improvement_plan',
        'source_type', 'source_id', 'source_label', 'standard_id', 'standard_indicator_id',
        'baseline', 'target', 'success_indicator', 'responsible_user_id', 'start_date',
        'due_date', 'status', 'progress_notes', 'result_description',
        'effectiveness_evaluation', 'target_achieved', 'evaluated_by', 'evaluated_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'target_achieved' => 'boolean',
            'evaluated_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo { return $this->belongsTo(Institution::class); }
    public function standard(): BelongsTo { return $this->belongsTo(Standard::class); }
    public function indicator(): BelongsTo { return $this->belongsTo(StandardIndicator::class, 'standard_indicator_id'); }
    public function responsible(): BelongsTo { return $this->belongsTo(User::class, 'responsible_user_id'); }
    public function evaluator(): BelongsTo { return $this->belongsTo(User::class, 'evaluated_by'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function progressEntries(): HasMany { return $this->hasMany(QualityImprovementProgress::class, 'quality_improvement_program_id')->latest(); }
}
