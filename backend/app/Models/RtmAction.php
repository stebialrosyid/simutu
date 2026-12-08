<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RtmAction extends Model
{
    protected $fillable = ['rtm_meeting_id', 'ami_finding_id', 'title', 'decision', 'description', 'responsible_user_id', 'due_date', 'status', 'progress_notes', 'completed_at', 'verified_by', 'verified_at', 'created_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function meeting(): BelongsTo { return $this->belongsTo(RtmMeeting::class, 'rtm_meeting_id'); }
    public function amiFinding(): BelongsTo { return $this->belongsTo(AmiFinding::class, 'ami_finding_id'); }
    public function responsible(): BelongsTo { return $this->belongsTo(User::class, 'responsible_user_id'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
