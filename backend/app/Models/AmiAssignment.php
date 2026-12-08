<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class AmiAssignment extends Model
{
    protected $fillable = ['ami_cycle_id', 'auditee_type', 'faculty_id', 'study_program_id', 'unit_id', 'lead_auditor_id', 'scope_note', 'status', 'auditee_response', 'submitted_at', 'reviewed_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function cycle(): BelongsTo { return $this->belongsTo(AmiCycle::class, 'ami_cycle_id'); }
    public function faculty(): BelongsTo { return $this->belongsTo(Faculty::class); }
    public function studyProgram(): BelongsTo { return $this->belongsTo(StudyProgram::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function leadAuditor(): BelongsTo { return $this->belongsTo(User::class, 'lead_auditor_id'); }
    public function auditors(): BelongsToMany { return $this->belongsToMany(User::class, 'ami_assignment_auditors')->withPivot('role')->withTimestamps(); }
    public function checklistItems(): HasMany { return $this->hasMany(AmiChecklistItem::class); }
    public function findings(): HasMany { return $this->hasMany(AmiFinding::class); }
}
