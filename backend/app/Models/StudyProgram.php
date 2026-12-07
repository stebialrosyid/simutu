<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyProgram extends Model
{
    protected $fillable = [
        'faculty_id',
        'code',
        'pddikti_code',
        'name',
        'degree_level',
        'accreditation_status',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }
}
