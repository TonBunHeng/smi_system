<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $fillable = ['program_id', 'intern_id', 'supervisor_id', 'status', 'applied_at', 'notes', 'cohort_id', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function intern()
    {
        return $this->belongsTo(User::class, 'intern_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function evaluation()
    {
        return $this->hasOne(Evaluation::class)->latestOfMany();
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->intern->name.' · '.$this->program->title.' · '.$this->program->company->name;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->whereIn('registrations.status', ['approved', 'completed']);

        return match ($user->role) {
            'admin', 'super_admin' => $query,
            'intern' => $query->where('registrations.intern_id', $user->id),
            'supervisor' => $query->where('registrations.supervisor_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function authorizeAccess(User $user, bool $writing = false): void
    {
        abort_unless(self::visibleTo($user)->whereKey($this->id)->exists(), 403);
        if ($writing) {
            abort_unless($this->status === 'approved', 422, 'Assignment has ended.');
        }
    }
}
