<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Institution extends Model
{
    protected $fillable = ['name', 'institution_code', 'address', 'email', 'phone', 'logo'];

    public function faculties() { return $this->hasMany(Faculty::class); }
    public function units() { return $this->hasMany(Unit::class); }
}
