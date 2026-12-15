<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = ['registration_id', 'work_date', 'checked_in', 'checked_out', 'method'];

    protected function casts(): array
    {
        return ['checked_in' => 'datetime', 'checked_out' => 'datetime'];
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function getHoursAttribute(): float
    {
        return $this->checked_out ? round($this->checked_in->diffInSeconds($this->checked_out) / 3600, 2) : 0;
    }
}
