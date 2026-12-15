<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Registration;
use App\Models\User;
use App\Support\Khmer;
use App\Support\Status;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The reports offered on the report pages. Each report is a table (headings and rows) built from live records,
 * limited to the placements the user can see. Supervisors get the reports about their own students.
 */
class InstitutionalReports
{
    /** key => [title, description, administrators only, filters used] */
    private const REPORTS = [
        'placements' => ['Internship placements', 'Every placement with its company, supervisor, period, attendance and grade.', false, ['year', 'department', 'company', 'status', 'period']],
        'attendance' => ['Attendance summary', 'Days and hours attended by each student within the chosen dates.', false, ['year', 'department', 'company', 'period']],
        'results' => ['Final results', 'Grades, pass or fail and certificates of evaluated students.', false, ['year', 'department', 'company']],
        'applications' => ['Applications', 'Applications received, with their decision.', true, ['year', 'department', 'company', 'status', 'period']],
        'companies' => ['Partner companies', 'Students placed, running and completed internships, and the average grade for each company.', true, ['year', 'department']],
        'students' => ['Students', 'Student accounts with their academic details and internship status.', true, ['year', 'department']],
    ];

    public function __construct(private User $user) {}

    /** @return array<string, array{title: string, description: string, filters: array<int, string>}> */
    public function available(): array
    {
        return collect(self::REPORTS)
            ->filter(fn ($report) => ! $report[2] || $this->user->isAdministrator())
            ->map(fn ($report) => ['title' => __($report[0]), 'description' => __($report[1]), 'filters' => $report[3]])
            ->all();
    }

    /** @return array{title: string, headings: array<int, string>, rows: Collection, filters: array<string, string>} */
    public function build(string $key, array $filters): array
    {
        abort_unless(isset($this->available()[$key]), 404);
        [$headings, $rows] = $this->{$key}($filters);

        return ['title' => $this->available()[$key]['title'], 'headings' => $headings, 'rows' => $rows, 'filters' => $this->describe($filters)];
    }

    private function placements(array $f): array
    {
        $rows = $this->registrations($f)->placements()
            ->with(['intern.department', 'intern.majorRecord', 'program.company', 'supervisor', 'evaluation', 'attendance:id,registration_id,checked_in,checked_out'])
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('registrations.status', $s))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->whereHas('program', fn ($p) => $p->where('end_date', '>=', $d)))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->whereHas('program', fn ($p) => $p->where('start_date', '<=', $d)))
            ->orderBy('id')->get()
            ->map(fn (Registration $r) => [
                $r->intern?->name, $r->intern?->student_id, $r->intern?->department?->name, $r->intern?->majorRecord?->name ?? $r->intern?->major,
                $r->program?->title, $r->program?->company?->name, $r->supervisor?->name, Status::label($r->status),
                $this->day($r->program?->start_date), $this->day($r->program?->end_date),
                $r->attendance->count(), round($r->attendance->sum('hours'), 1), $r->evaluation?->grade,
            ]);

        return [[__('Student'), __('Student ID'), __('Department'), __('Major'), __('Program'), __('Company'), __('Supervisor'), __('Status'),
            __('Start date'), __('End date'), __('Days attended'), __('Hours'), __('Grade')], $rows];
    }

    private function attendance(array $f): array
    {
        $from = $f['from'] ?? today(config('iis.timezone'))->startOfMonth()->toDateString();
        $to = $f['to'] ?? today(config('iis.timezone'))->toDateString();
        $range = fn ($q) => $q->whereBetween('work_date', [$from, $to]);
        $rows = $this->registrations($f)->placements()->whereHas('attendance', $range)
            ->with(['intern', 'program.company', 'attendance' => $range])
            ->orderBy('id')->get()
            ->map(fn (Registration $r) => [
                $r->intern?->name, $r->intern?->student_id, $r->program?->title, $r->program?->company?->name,
                $r->attendance->count(), round($r->attendance->sum('hours'), 1), $r->attendance->whereNull('checked_out')->count(),
                $r->attendance->whereNotNull('corrected_at')->count(),
                $this->day($r->attendance->min('work_date')), $this->day($r->attendance->max('work_date')),
            ]);

        return [[__('Student'), __('Student ID'), __('Program'), __('Company'), __('Days attended'), __('Hours'), __('Without check-out'),
            __('Corrected'), __('First day'), __('Last day')], $rows];
    }

    private function results(array $f): array
    {
        $pass = (float) config('iis.pass_mark');
        $rows = $this->registrations($f)->placements()->whereHas('evaluation')
            ->with(['intern', 'program.company', 'supervisor', 'evaluation', 'certificate'])
            ->orderBy('id')->get()
            ->map(fn (Registration $r) => [
                $r->intern?->name, $r->intern?->student_id, $r->program?->title, $r->program?->company?->name, $r->supervisor?->name,
                $r->evaluation->grade, Evaluation::band($r->evaluation->grade), $r->evaluation->grade >= $pass ? __('Pass') : __('Fail'),
                $r->certificate?->serial, $r->certificate ? ($r->certificate->isValid() ? __('Valid') : __('Revoked')) : '',
            ]);

        return [[__('Student'), __('Student ID'), __('Program'), __('Company'), __('Supervisor'), __('Grade'), __('Band'), __('Result'),
            __('Certificate'), __('Certificate status')], $rows];
    }

    private function applications(array $f): array
    {
        $rows = $this->registrations($f)->with(['intern', 'program.company', 'reviewer'])
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('registrations.status', $s))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('applied_at', '>=', $d))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('applied_at', '<=', $d))
            ->orderBy('id')->get()
            ->map(fn (Registration $r) => [
                $r->intern?->name, $r->intern?->student_id, $r->program?->title, $r->program?->company?->name,
                $this->day($r->applied_at ?? $r->created_at), Status::label($r->status), $r->reviewer?->name, $this->day($r->reviewed_at),
                $r->status === 'cancelled' ? $r->cancelled_reason : null,
            ]);

        return [[__('Student'), __('Student ID'), __('Program'), __('Company'), __('Applied on'), __('Status'), __('Reviewed by'),
            __('Reviewed on'), __('Reason')], $rows];
    }

    private function companies(array $f): array
    {
        $placements = $this->registrations($f)->placements()->with(['program:id,company_id', 'evaluation'])->get()
            ->groupBy(fn ($r) => $r->program?->company_id);
        $rows = Company::withCount('programs')->orderBy('name')->get()->map(function (Company $c) use ($placements) {
            $own = $placements->get($c->id, collect());
            $grade = $own->map(fn ($r) => $r->evaluation?->grade)->filter(fn ($g) => $g !== null)->avg();

            return [$c->name, $c->industry, Status::label($c->status), $c->programs_count, $own->count(),
                $own->whereIn('status', Registration::ACTIVE)->count(), $own->where('status', 'completed')->count(),
                $grade === null ? null : round($grade, 1)];
        });

        return [[__('Company'), __('Industry'), __('Status'), __('Programs'), __('Students placed'), __('Running'), __('Completed'), __('Average grade')], $rows];
    }

    private function students(array $f): array
    {
        $rows = User::where('role', 'intern')->with(['department', 'majorRecord', 'cohort', 'placements' => fn ($q) => $q->latest('id')])
            ->when($f['department'] ?? null, fn ($q, $d) => $q->where('department_id', $d))
            ->when($f['year'] ?? null, fn ($q, $y) => $q->whereHas('cohort', fn ($c) => $c->where('academic_year_id', $y)))
            ->orderBy('name')->get()
            ->map(fn (User $u) => [
                $u->name, $u->student_id, $u->email, $u->phone, $u->department?->name, $u->majorRecord?->name ?? $u->major, $u->cohort?->label,
                Status::label($u->status), $u->placements->first() ? Status::label($u->placements->first()->status) : __('No application'),
            ]);

        return [[__('Student'), __('Student ID'), __('Email'), __('Phone'), __('Department'), __('Major'), __('Cohort'), __('Account status'),
            __('Internship status')], $rows];
    }

    /** Placements the user can see, filtered by academic year (the placement's cohort, else the student's), department and company. */
    private function registrations(array $f): Builder
    {
        $base = $this->user->isAdministrator() ? Registration::query() : Registration::visibleTo($this->user);

        return $base
            ->when($f['year'] ?? null, fn ($q, $year) => $q->where(fn ($w) => $w
                ->whereHas('cohort', fn ($c) => $c->where('academic_year_id', $year))
                ->orWhere(fn ($n) => $n->whereNull('registrations.cohort_id')->whereHas('intern.cohort', fn ($c) => $c->where('academic_year_id', $year)))))
            ->when($f['department'] ?? null, fn ($q, $d) => $q->whereHas('intern', fn ($u) => $u->where('department_id', $d)))
            ->when($f['company'] ?? null, fn ($q, $c) => $q->whereHas('program', fn ($p) => $p->where('company_id', $c)));
    }

    private function day($value): ?string
    {
        return $value ? Carbon::parse($value)->timezone(config('iis.timezone'))->format('Y-m-d') : null;
    }

    /** Labels of the filters in use, for the printed page. */
    private function describe(array $f): array
    {
        return array_filter([
            __('Academic year') => isset($f['year']) ? AcademicYear::find($f['year'])?->name : null,
            __('Department') => isset($f['department']) ? Department::find($f['department'])?->name : null,
            __('Company') => isset($f['company']) ? Company::find($f['company'])?->name : null,
            __('Status') => isset($f['status']) ? Status::label($f['status']) : null,
            __('From') => isset($f['from']) ? Khmer::date($f['from']) : null,
            __('To') => isset($f['to']) ? Khmer::date($f['to']) : null,
        ]);
    }
}
