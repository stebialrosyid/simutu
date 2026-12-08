<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RtmMeeting extends Model
{
    protected $fillable = ['institution_id', 'code', 'title', 'academic_year', 'meeting_date', 'location', 'status', 'agenda', 'minutes', 'conclusion', 'created_by', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['meeting_date' => 'date', 'approved_at' => 'datetime'];
    }

    public function institution(): BelongsTo { return $this->belongsTo(Institution::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function participants(): HasMany { return $this->hasMany(RtmParticipant::class, 'rtm_meeting_id'); }
    public function actions(): HasMany { return $this->hasMany(RtmAction::class, 'rtm_meeting_id'); }
}
