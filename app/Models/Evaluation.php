<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = ['registration_id', 'technical', 'intern_id', 'supervisor_id', 'professionalism', 'communication', 'notes', 'evaluated_at'];

    protected function casts(): array
    {
        return ['professionalism' => 'float', 'communication' => 'float', 'evaluated_at' => 'date'];
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function getGradeAttribute(): float
    {
        return round(collect([$this->professionalism, $this->communication, $this->technical])->avg() * 20, 1);
    }
}
