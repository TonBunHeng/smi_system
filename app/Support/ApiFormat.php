<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Meeting;
use App\Models\Registration;
use App\Models\Report;
use App\Models\ReportFeedback;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * JSON shapes for the mobile API, so every endpoint describes a record the same way.
 * Date-times are ISO 8601 in the institution's time zone; dates are YYYY-MM-DD.
 */
class ApiFormat
{
    /** The role names used by the mobile app. */
    public static function role(?string $role): ?string
    {
        return $role === 'intern' ? 'student' : $role;
    }

    public static function time($value): ?string
    {
        if (! $value) {
            return null;
        }
        $at = $value instanceof CarbonInterface ? $value : Carbon::parse($value);

        return $at->copy()->timezone(config('iis.timezone'))->toIso8601String();
    }

    public static function date($value): ?string
    {
        if (! $value) {
            return null;
        }

        return ($value instanceof CarbonInterface ? $value : Carbon::parse($value))->toDateString();
    }

    /** The uploaded photo's URL, or null so the app can show the person's initials. */
    public static function avatar(User $user): ?string
    {
        return $user->avatar ? $user->avatar_url : null;
    }

    /** {items, meta} for a paginated list. */
    public static function page(LengthAwarePaginator $page, callable $map): array
    {
        return ['items' => collect($page->items())->map($map)->values(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()]];
    }

    /** A person, with contact details only where the viewer works with them. */
    public static function person(?User $user, bool $contact = false): ?array
    {
        if (! $user) {
            return null;
        }

        return ['id' => $user->id, 'name' => $user->name, 'role' => self::role($user->role), 'avatar_url' => self::avatar($user)]
            + ($user->role === 'intern' ? ['student_id' => $user->student_id] : [])
            + ($contact ? ['email' => $user->email, 'phone' => $user->phone] : []);
    }

    public static function account(User $user): array
    {
        $user->loadMissing(['department', 'majorRecord', 'cohort']);

        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => self::role($user->role),
            'student_id' => $user->student_id, 'phone' => $user->phone, 'location' => $user->location,
            'birth_date' => self::date($user->birth_date), 'avatar_url' => self::avatar($user),
            'department' => $user->department?->name, 'major' => $user->majorRecord?->name ?? $user->major, 'cohort' => $user->cohort?->label,
            'email_verified' => $user->hasVerifiedEmail()];
    }

    /** A placement summary for lists. */
    public static function placement(Registration $p): array
    {
        return ['id' => $p->id, 'status' => $p->status, 'status_label' => Status::label($p->status), 'active' => $p->isActive(),
            'program' => ['id' => $p->program?->id, 'title' => $p->program?->title, 'start_date' => self::date($p->program?->start_date),
                'end_date' => self::date($p->program?->end_date), 'employment_type' => $p->program?->employment_type],
            'company' => ['id' => $p->program?->company?->id, 'name' => $p->program?->company?->name, 'address' => $p->program?->company?->address],
            'student' => self::person($p->intern), 'supervisor' => self::person($p->supervisor),
            'applied_on' => self::date($p->applied_at ?? $p->created_at), 'started_at' => self::time($p->started_at), 'completed_at' => self::time($p->completed_at)];
    }

    /** Progress figures from PlacementProgress::measure(). */
    public static function progress(Registration $p): array
    {
        return ['elapsed_percent' => $p->elapsed, 'days_left' => $p->days_left, 'days_attended' => $p->days, 'hours' => $p->hours,
            'last_attended' => self::date($p->last_attended), 'weekly_due' => $p->weeks_due, 'weekly_sent' => $p->weekly_sent,
            'weekly_approved' => $p->weekly_approved, 'final_status' => $p->final_status, 'issues' => $p->issues, 'attention' => $p->attention];
    }

    public static function report(Report $r, bool $withStudent = false): array
    {
        return ['id' => $r->id, 'registration_id' => $r->registration_id, 'type' => $r->type, 'week_number' => $r->week_number,
            'title' => $r->title ?: $r->heading, 'notes' => $r->notes, 'status' => $r->status, 'status_label' => Status::label($r->status),
            'feedback' => $r->feedback, 'period_start' => self::date($r->period_start), 'period_end' => self::date($r->period_end),
            'submitted_at' => self::time($r->submitted_at)]
            + ($withStudent ? ['student' => self::person($r->intern)] : []);
    }

    public static function feedback(ReportFeedback $f): array
    {
        return ['id' => $f->id, 'decision' => $f->decision, 'comment' => $f->comment, 'author' => self::person($f->author), 'created_at' => self::time($f->created_at)];
    }

    public static function attendance(Attendance $a): array
    {
        return ['id' => $a->id, 'registration_id' => $a->registration_id, 'work_date' => self::date($a->work_date),
            'checked_in' => self::time($a->checked_in), 'checked_out' => self::time($a->checked_out), 'hours' => (float) $a->hours,
            'method' => $a->method, 'corrected' => $a->corrected_at !== null, 'note' => $a->note];
    }

    public static function meeting(Meeting $m): array
    {
        return ['id' => $m->id, 'registration_id' => $m->registration_id, 'kind' => $m->kind, 'title' => $m->title, 'topic' => $m->topic,
            'starts_at' => self::time($m->starts_at), 'ends_at' => self::time($m->ends_at)];
    }

    public static function document(Document $d): array
    {
        return ['id' => $d->id, 'registration_id' => $d->registration_id, 'kind' => $d->kind, 'kind_label' => __(Document::KINDS[$d->kind] ?? $d->kind),
            'name' => $d->name, 'status' => $d->status, 'status_label' => Status::label($d->status), 'review_note' => $d->review_note,
            'uploaded_by' => self::person($d->uploader), 'uploaded_at' => self::time($d->created_at), 'reviewed_at' => self::time($d->reviewed_at)];
    }

    public static function evaluation(Evaluation $e): array
    {
        $e->loadMissing(['scores', 'supervisor']);

        return ['id' => $e->id, 'registration_id' => $e->registration_id, 'grade' => $e->grade, 'band' => Evaluation::band($e->grade),
            'passed' => $e->grade >= config('iis.pass_mark'), 'notes' => $e->notes, 'evaluated_on' => self::date($e->evaluated_at),
            'supervisor' => self::person($e->supervisor),
            'scores' => $e->scores->map(fn ($s) => ['criterion_id' => $s->criterion_id, 'name' => $s->criterion?->name,
                'score' => $s->score, 'max_score' => $s->criterion?->max_score, 'weight' => $s->criterion?->weight])->values()];
    }

    public static function certificate(Certificate $c): array
    {
        return ['id' => $c->id, 'registration_id' => $c->registration_id, 'serial' => $c->serial, 'valid' => $c->isValid(),
            'issued_at' => self::time($c->created_at), 'revoked_at' => self::time($c->revoked_at), 'revoked_reason' => $c->revoked_reason,
            'details' => $c->details, 'verify_url' => $c->verifyUrl()];
    }

    public static function announcement(Announcement $a): array
    {
        return ['id' => $a->id, 'title' => $a->title, 'body' => $a->body, 'audience' => self::role($a->audience),
            'published_at' => self::time($a->published_at), 'author' => $a->author?->name];
    }
}
