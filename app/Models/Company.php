<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = ['logo', 'name', 'industry', 'contact_name', 'contact_email', 'email', 'phone', 'address', 'status', 'max_interns', 'description'];

    public function programs()
    {
        return $this->hasMany(Program::class);
    }

    public function registrations()
    {
        return $this->hasManyThrough(Registration::class, Program::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }
}
