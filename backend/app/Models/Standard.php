<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Standard extends Model
{
    protected $fillable = [
        'institution_id', 'code', 'title', 'category', 'source_type',
        'source_name', 'reference_code', 'description', 'version',
        'status', 'effective_date', 'created_by', 'active_version_id', 'working_version_id',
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

    public function versions(): HasMany
    {
        return $this->hasMany(StandardVersion::class)->orderByDesc('version_number');
    }

    public function activeVersion(): BelongsTo
    {
        return $this->belongsTo(StandardVersion::class, 'active_version_id');
    }

    public function workingVersion(): BelongsTo
    {
        return $this->belongsTo(StandardVersion::class, 'working_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
