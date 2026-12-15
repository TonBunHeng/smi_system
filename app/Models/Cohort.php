<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cohort extends Model
{
    protected $fillable = ['academic_year', 'semester', 'department', 'major', 'batch'];

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function getLabelAttribute(): string
    {
        return implode(' · ', $this->only($this->fillable));
    }
}
