<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = ['registration_id', 'work_date', 'checked_in', 'checked_out', 'method', 'corrected_by', 'corrected_at', 'note'];

    protected function casts(): array
    {
        return ['checked_in' => 'datetime', 'checked_out' => 'datetime', 'corrected_at' => 'datetime'];
    }

    public function corrector()
    {
        return $this->belongsTo(User::class, 'corrected_by');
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
