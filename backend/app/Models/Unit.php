<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['institution_id', 'code', 'name', 'unit_type'];
    public function institution() { return $this->belongsTo(Institution::class); }
}
