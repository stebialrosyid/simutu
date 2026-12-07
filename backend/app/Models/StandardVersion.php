<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StandardVersion extends Model
{
    protected $fillable = [
        'standard_id', 'version_number', 'status', 'revision_reason',
        'effective_date', 'created_by', 'activated_by', 'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'effective_date' => 'date',
            'activated_at' => 'datetime',
        ];
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(StandardIndicator::class, 'standard_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }
}
