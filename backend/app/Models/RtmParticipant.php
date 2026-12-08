<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RtmParticipant extends Model
{
    protected $fillable = ['rtm_meeting_id', 'user_id', 'name', 'position', 'attendance'];

    public function meeting(): BelongsTo { return $this->belongsTo(RtmMeeting::class, 'rtm_meeting_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
