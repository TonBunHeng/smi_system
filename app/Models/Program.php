<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use SoftDeletes;

    protected $fillable = ['employment_type', 'company_id', 'title', 'department', 'description', 'slots', 'start_date', 'end_date', 'status'];

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function scopeAcceptingApplications(Builder $query): Builder
    {
        return $query->where('status', 'open')->where('end_date', '>=', now(config('iis.timezone'))->toDateString())
            ->whereHas('company', fn ($q) => $q->where('status', 'active'))
            ->where('slots', '>', Registration::selectRaw('count(*)')->whereColumn('program_id', 'programs.id')->whereIn('status', Registration::ACTIVE));
    }

    public function available(): bool
    {
        return self::acceptingApplications()->whereKey($this->id)->exists();
    }
}
