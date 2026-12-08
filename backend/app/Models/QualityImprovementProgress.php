<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualityImprovementProgress extends Model
{
    protected $fillable = ['quality_improvement_program_id', 'user_id', 'note'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(QualityImprovementProgram::class, 'quality_improvement_program_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
