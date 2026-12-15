<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    use SoftDeletes;

    /** Every lifecycle status, in workflow order. */
    public const STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'assigned', 'in_progress', 'completed', 'cancelled'];

    /** Applications still waiting for a decision. */
    public const OPEN = ['pending', 'under_review'];

    /** Running placements: they hold a program slot and accept attendance, reports and documents. */
    public const ACTIVE = ['approved', 'assigned', 'in_progress'];

    /** Placements that went ahead, running or finished. */
    public const PLACED = ['approved', 'assigned', 'in_progress', 'completed'];

    protected $fillable = ['program_id', 'intern_id', 'supervisor_id', 'status', 'applied_at', 'notes', 'cohort_id', 'completed_at',
        'reviewed_at', 'reviewed_by', 'started_at', 'verified_at', 'verified_by', 'cancelled_at', 'cancelled_by', 'cancelled_reason'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'reviewed_at' => 'datetime', 'started_at' => 'datetime',
            'verified_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    /** The status the mobile app understands: pending, approved, rejected or completed. */
    public function apiStatus(): string
    {
        return match (true) {
            in_array($this->status, self::ACTIVE, true) => 'approved',
            $this->status === 'completed' => 'completed',
            in_array($this->status, ['rejected', 'cancelled'], true) => 'rejected',
            default => 'pending',
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('registrations.status', self::ACTIVE);
    }

    /** Placements that went ahead, including ones cancelled after approval (their records are kept). */
    public function scopePlacements(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereIn('registrations.status', self::PLACED)
            ->orWhere(fn ($c) => $c->where('registrations.status', 'cancelled')->whereNotNull('registrations.reviewed_at')));
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function supervisorAssignments()
    {
        return $this->hasMany(SupervisorAssignment::class)->latest('assigned_at')->latest('id');
    }

    // Historical records still show people, programs and companies that were removed later.
    public function program()
    {
        return $this->belongsTo(Program::class)->withTrashed();
    }

    public function intern()
    {
        return $this->belongsTo(User::class, 'intern_id')->withTrashed();
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withTrashed();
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
        $query->placements();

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
            abort_unless($this->isActive(), 422, 'Assignment has ended.');
        }
    }
}
