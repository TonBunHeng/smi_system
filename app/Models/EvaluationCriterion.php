<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A criterion supervisors score when they evaluate a student, with its maximum score and relative weight. */
class EvaluationCriterion extends Model
{
    protected $table = 'evaluation_criteria';

    protected $fillable = ['key', 'name', 'description', 'max_score', 'weight', 'active', 'sort'];

    protected function casts(): array
    {
        return ['max_score' => 'float', 'weight' => 'integer', 'active' => 'boolean', 'sort' => 'integer'];
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class, 'criterion_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true)->orderBy('sort')->orderBy('id');
    }
}
