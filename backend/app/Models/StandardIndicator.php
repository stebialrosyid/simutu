<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class StandardIndicator extends Model
{
    protected $fillable = [
        'standard_id', 'code', 'statement', 'target',
        'measurement_unit', 'evidence_required', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'evidence_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(StandardIndicatorMapping::class);
    }
}
