<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['registration_id', 'feedback', 'intern_id', 'company_id', 'title', 'notes', 'file', 'status', 'submitted_at', 'type', 'week_number', 'period_start', 'period_end'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'period_start' => 'date', 'period_end' => 'date'];
    }

    public function intern()
    {
        return $this->belongsTo(User::class, 'intern_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
