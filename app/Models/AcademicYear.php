<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'starts_on', 'ends_on', 'is_current'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];
    }

    public function cohorts()
    {
        return $this->hasMany(Cohort::class);
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first();
    }

    /** Make this the only current academic year. */
    public function makeCurrent(): void
    {
        DB::transaction(function () {
            static::whereKeyNot($this->id)->where('is_current', true)->update(['is_current' => false]);
            $this->update(['is_current' => true]);
        });
    }
}
