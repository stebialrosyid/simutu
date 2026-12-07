<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faculty extends Model
{
    protected $fillable = ['institution_id', 'code', 'name'];
    public function institution() { return $this->belongsTo(Institution::class); }
    public function studyPrograms() { return $this->hasMany(StudyProgram::class); }
}
