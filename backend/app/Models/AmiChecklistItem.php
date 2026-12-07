<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class AmiChecklistItem extends Model
{
    protected $fillable = ['ami_assignment_id', 'standard_version_id', 'standard_indicator_id', 'standard_code', 'indicator_code', 'indicator_statement', 'assessment_status', 'auditor_notes', 'evidence_summary', 'assessed_by', 'assessed_at'];

    protected function casts(): array
    {
        return ['assessed_at' => 'datetime'];
    }

    public function assignment(): BelongsTo { return $this->belongsTo(AmiAssignment::class, 'ami_assignment_id'); }
    public function standardVersion(): BelongsTo { return $this->belongsTo(StandardVersion::class); }
    public function indicator(): BelongsTo { return $this->belongsTo(StandardIndicator::class, 'standard_indicator_id'); }
    public function assessor(): BelongsTo { return $this->belongsTo(User::class, 'assessed_by'); }
    public function evidences(): HasMany { return $this->hasMany(AmiEvidence::class, 'evidenceable_id')->where('evidenceable_type', self::class); }
}
