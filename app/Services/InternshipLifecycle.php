<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\Program;
use App\Models\Registration;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Support\Status;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The internship workflow as a state machine. Every status change goes through here so that
 * the permitted transitions, slot limits, audit columns and notifications stay consistent.
 *
 * pending → under_review → approved → assigned → in_progress → completed
 * Applications can be rejected before a placement starts; any unfinished record can be cancelled.
 */
class InternshipLifecycle
{
    public const TRANSITIONS = [
        'pending' => ['under_review', 'approved', 'rejected', 'cancelled'],
        'under_review' => ['approved', 'rejected', 'cancelled'],
        'rejected' => ['under_review', 'approved'],
        'approved' => ['assigned', 'rejected', 'cancelled'],
        'assigned' => ['in_progress', 'completed', 'cancelled'],
        'in_progress' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public static function can(Registration $registration, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$registration->status] ?? [], true);
    }

    public function review(Registration $registration, User $actor): Registration
    {
        return $this->locked($registration, function (Registration $r) {
            $this->guard($r, 'under_review');
            // A fresh review replaces any earlier decision.
            $r->update(['status' => 'under_review', 'reviewed_at' => null, 'reviewed_by' => null]);
            $this->tell($r->intern_id, $r, __('Under review'));
        });
    }

    public function approve(Registration $registration, User $actor): Registration
    {
        return $this->locked($registration, function (Registration $r, Program $program) use ($actor) {
            $this->guard($r, 'approved');
            if (! $program->available() || $r->intern->status !== 'active' || ! $r->intern->isStudent()) {
                throw ValidationException::withMessages(['status' => __('Program unavailable or full.')]);
            }
            $r->update(['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => $actor->id]);
            $this->tell($r->intern_id, $r, __('Approved'));
        });
    }

    public function reject(Registration $registration, User $actor, ?string $reason = null): Registration
    {
        return $this->locked($registration, function (Registration $r) use ($actor, $reason) {
            $this->guard($r, 'rejected');
            if ($r->supervisor_id || $this->inUse($r)) {
                throw ValidationException::withMessages(['status' => __('This assignment is in use.')]);
            }
            $r->update(['status' => 'rejected', 'reviewed_at' => now(), 'reviewed_by' => $actor->id,
                'notes' => $reason ? trim(($r->notes ? $r->notes."\n" : '').__('Reason').': '.$reason) : $r->notes]);
            $this->tell($r->intern_id, $r, __('Rejected'));
        });
    }

    /** Assign the first supervisor or hand the placement over to another one; history is kept. */
    public function assignSupervisor(Registration $registration, User $supervisor, User $actor): Registration
    {
        if (! $supervisor->isSupervisor() || $supervisor->status !== 'active') {
            throw ValidationException::withMessages(['supervisor_id' => __('Choose an active supervisor.')]);
        }

        return $this->locked($registration, function (Registration $r) use ($supervisor, $actor) {
            if (! $r->isActive()) {
                throw ValidationException::withMessages(['supervisor_id' => __('Only an approved or running placement can have a supervisor.')]);
            }
            if ((int) $r->supervisor_id === $supervisor->id && $r->status !== 'approved') {
                return;
            }
            $previous = $r->supervisor_id;
            SupervisorAssignment::where('registration_id', $r->id)->whereNull('ended_at')->update(['ended_at' => now()]);
            SupervisorAssignment::create(['registration_id' => $r->id, 'supervisor_id' => $supervisor->id,
                'assigned_by' => $actor->id, 'assigned_at' => now()]);
            $r->update(['supervisor_id' => $supervisor->id, 'status' => $r->status === 'approved' ? 'assigned' : $r->status]);
            $title = __('Assignment updated').' · '.$r->program->title;
            foreach (array_unique(array_filter([$r->intern_id, $supervisor->id, $previous])) as $id) {
                AppNotification::notifyUser($id, 'registration', $title);
            }
        });
    }

    /** The first attendance record marks an assigned placement as started. */
    public function start(Registration $registration, $at = null): void
    {
        if ($registration->status === 'assigned') {
            $registration->update(['status' => 'in_progress', 'started_at' => $registration->started_at ?? $at ?? now()]);
        }
    }

    /** An administrator verifies that the requirements are met, completes the placement and issues the certificate. */
    public function complete(Registration $registration, User $actor): Certificate
    {
        return DB::transaction(function () use ($registration, $actor) {
            $r = Registration::lockForUpdate()->findOrFail($registration->id);
            if ($r->certificate) {
                return $r->certificate;
            }
            if (! self::can($r, 'completed') || ! $r->supervisor_id || ! $r->evaluation ||
                ! $r->reports()->where(['type' => 'final', 'status' => 'approved'])->exists() ||
                $r->attendance()->whereNull('checked_out')->exists()) {
                throw ValidationException::withMessages(['assignment' => __('Assign a supervisor, close attendance, evaluate and approve a final report first.')]);
            }
            $r->update(['completed_at' => now(), 'status' => 'completed', 'verified_at' => now(), 'verified_by' => $actor->id]);
            SupervisorAssignment::where('registration_id', $r->id)->whereNull('ended_at')->update(['ended_at' => now()]);
            $certificate = Certificate::create(['registration_id' => $r->id, 'serial' => Str::uuid()->toString(), 'issued_by' => $actor->id, 'details' => [
                'intern' => $r->intern->name, 'supervisor' => $r->supervisor->name, 'program' => $r->program->title,
                'company' => $r->program->company->name, 'grade' => $r->evaluation->grade, 'cohort' => $r->cohort?->label,
                'hours' => round($r->attendance->sum('hours'), 2),
            ]]);
            AppNotification::notifyUser($r->intern_id, 'info', __('Certificate issued'));

            return $certificate;
        });
    }

    /** Stop an application or placement. Its records stay for history. */
    public function cancel(Registration $registration, User $actor, string $reason): Registration
    {
        return $this->locked($registration, function (Registration $r) use ($actor, $reason) {
            $this->guard($r, 'cancelled');
            $r->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'cancelled_reason' => $reason]);
            SupervisorAssignment::where('registration_id', $r->id)->whereNull('ended_at')->update(['ended_at' => now()]);
            foreach (array_filter([$r->intern_id, $r->supervisor_id]) as $id) {
                AppNotification::notifyUser($id, 'registration', $r->program->title.' · '.__('Cancelled'));
            }
        });
    }

    /** Run $change with the program and the registration locked, in the same order as every other writer. */
    private function locked(Registration $registration, callable $change): Registration
    {
        return DB::transaction(function () use ($registration, $change) {
            $program = Program::lockForUpdate()->findOrFail($registration->program_id);
            $r = Registration::lockForUpdate()->findOrFail($registration->id);
            $change($r, $program);

            return $r->refresh();
        });
    }

    private function guard(Registration $r, string $to): void
    {
        if (! self::can($r, $to)) {
            throw ValidationException::withMessages(['status' => __('A :from record cannot be changed to :to.', [
                'from' => mb_strtolower(Status::label($r->status)), 'to' => mb_strtolower(Status::label($to)),
            ])]);
        }
    }

    private function inUse(Registration $r): bool
    {
        return $r->attendance()->exists() || $r->reports()->exists() || $r->evaluation()->exists()
            || $r->documents()->exists() || $r->meetings()->exists();
    }

    private function tell(int $userId, Registration $r, string $status): void
    {
        AppNotification::notifyUser($userId, 'registration', $r->program->title.' · '.$status);
    }
}
