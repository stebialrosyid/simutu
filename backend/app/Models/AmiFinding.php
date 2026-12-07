<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\MorphMany;

class AmiFinding extends Model
{
    protected $fillable = ['ami_assignment_id', 'ami_checklist_item_id', 'finding_code', 'finding_type', 'title', 'description', 'requirement_reference', 'root_cause', 'corrective_action', 'action_owner_id', 'due_date', 'status', 'verification_notes', 'verified_by', 'verified_at', 'created_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'verified_at' => 'datetime'];
    }

    public function assignment(): BelongsTo { return $this->belongsTo(AmiAssignment::class, 'ami_assignment_id'); }
    public function checklistItem(): BelongsTo { return $this->belongsTo(AmiChecklistItem::class, 'ami_checklist_item_id'); }
    public function actionOwner(): BelongsTo { return $this->belongsTo(User::class, 'action_owner_id'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function evidences(): MorphMany { return $this->morphMany(AmiEvidence::class, 'evidenceable'); }
}
