<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SelfEvaluationResult extends Model
{
    protected $fillable = [
        'self_evaluation_id', 'standard_indicator_id', 'unit_id', 'achievement_status',
        'score', 'narrative', 'strengths', 'weaknesses', 'follow_up_plan', 'evaluated_by',
    ];

    protected function casts(): array
    {
        return ['score' => 'decimal:2'];
    }

    public function selfEvaluation(): BelongsTo
    {
        return $this->belongsTo(SelfEvaluation::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(StandardIndicator::class, 'standard_indicator_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(SelfEvaluationEvidence::class);
    }
}
