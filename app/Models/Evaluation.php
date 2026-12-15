<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = ['registration_id', 'technical', 'intern_id', 'supervisor_id', 'professionalism', 'communication', 'notes', 'evaluated_at', 'grade'];

    protected function casts(): array
    {
        return ['professionalism' => 'float', 'communication' => 'float', 'evaluated_at' => 'date'];
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class)->with('criterion');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /** The grade out of 100 as stored when the evaluation was made (older records fall back to the three equal scores). */
    public function getGradeAttribute($value): float
    {
        if ($value !== null) {
            return round((float) $value, 1);
        }

        return round(collect([$this->professionalism, $this->communication, $this->technical])->filter(fn ($v) => $v !== null)->avg() * 20, 1);
    }

    /** The result band for a grade, from config('iis.grades'). */
    public static function band(?float $grade): ?string
    {
        if ($grade === null) {
            return null;
        }
        foreach (config('iis.grades') as $letter => $minimum) {
            if ($grade >= $minimum) {
                return $letter;
            }
        }

        return array_key_last(config('iis.grades'));
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
