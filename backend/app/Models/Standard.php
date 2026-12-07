<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class Standard extends Model
{
    protected $fillable = [
        'institution_id', 'code', 'title', 'category', 'source_type',
        'source_name', 'reference_code', 'description', 'version',
        'status', 'effective_date', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'effective_date' => 'date',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(StandardIndicator::class)->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
