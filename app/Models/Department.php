<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['code', 'name'];

    public function majors()
    {
        return $this->hasMany(Major::class);
    }

    public function cohorts()
    {
        return $this->hasMany(Cohort::class);
    }

    public function students()
    {
        return $this->hasMany(User::class)->where('role', 'intern');
    }
}
