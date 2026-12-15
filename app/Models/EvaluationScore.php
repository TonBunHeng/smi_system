<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluationScore extends Model
{
    public $timestamps = false;

    protected $fillable = ['evaluation_id', 'criterion_id', 'score'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    public function criterion()
    {
        return $this->belongsTo(EvaluationCriterion::class, 'criterion_id');
    }
}
