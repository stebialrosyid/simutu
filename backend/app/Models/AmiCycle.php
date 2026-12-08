<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class AmiCycle extends Model
{
    protected $fillable = ['institution_id', 'code', 'title', 'academic_year', 'period_start', 'period_end', 'status', 'scope', 'objectives', 'created_by', 'started_at', 'completed_at'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function institution(): BelongsTo { return $this->belongsTo(Institution::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function assignments(): HasMany { return $this->hasMany(AmiAssignment::class); }
}
