<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Major extends Model
{
    protected $fillable = ['department_id', 'code', 'name'];

    public function department()
    {
        return $this->belongsTo(Department::class);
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
