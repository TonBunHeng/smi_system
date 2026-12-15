<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Message;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use App\Support\Export;
use App\Support\Khmer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Internship statistics (outcomes grouped by company, department, major or academic year) and system statistics. */
class StatisticsController extends Controller
{
    public const GROUPS = ['company' => 'Company', 'department' => 'Department', 'major' => 'Major', 'academic_year' => 'Academic year'];

    public function internships(Request $request): View|Response
    {
        $data = $request->validate([
            'by' => ['nullable', Rule::in(array_keys(self::GROUPS))],
            'format' => ['nullable', Rule::in(array_keys(Export::FORMATS))],
        ]);
        $by = $data['by'] ?? 'company';
        $pass = (float) config('iis.pass_mark');
        $placements = Registration::visibleTo($request->user())->placements()
            ->with(['program.company', 'intern.department', 'intern.majorRecord', 'intern.cohort.academicYear', 'cohort.academicYear', 'evaluation',
                'attendance:id,registration_id,checked_in,checked_out'])
            ->get();
        $rows = $placements->groupBy(fn (Registration $p) => match ($by) {
            'department' => $p->intern?->department?->name,
            'major' => $p->intern?->majorRecord?->name ?? $p->intern?->major,
            'academic_year' => ($p->cohort ?? $p->intern?->cohort)?->academicYear?->name,
            default => $p->program?->company?->name,
        } ?: __('Not set'))->map(function ($group, $name) use ($pass) {
            $graded = $group->map(fn ($p) => $p->evaluation?->grade)->filter(fn ($g) => $g !== null);
            $finished = $group->whereIn('status', ['completed', 'cancelled'])->count();

            return [
                'name' => $name, 'total' => $group->count(), 'running' => $group->whereIn('status', Registration::ACTIVE)->count(),
                'completed' => $group->where('status', 'completed')->count(), 'cancelled' => $group->where('status', 'cancelled')->count(),
                'rate' => $finished ? round($group->where('status', 'completed')->count() / $finished * 100) : null,
                'hours' => round($group->sum(fn ($p) => $p->attendance->sum('hours')), 1),
                'grade' => $graded->isEmpty() ? null : round($graded->avg(), 1),
                'pass' => $graded->isEmpty() ? null : round($graded->filter(fn ($g) => $g >= $pass)->count() / $graded->count() * 100),
            ];
        })->sortByDesc('total')->values();

        if (isset($data['format'])) {
            return Export::download($data['format'], __('Internship statistics').' · '.__(self::GROUPS[$by]),
                [__(self::GROUPS[$by]), __('Placements'), __('Running'), __('Completed'), __('Cancelled'), __('Completion rate').' (%)',
                    __('Hours'), __('Average grade'), __('Pass rate').' (%)'],
                $rows->map(fn ($r) => array_values($r))->all());
        }

        return view('statistics.internships', ['rows' => $rows, 'by' => $by, 'total' => $placements->count()]);
    }

    public function system(Request $request): View
    {
        $roles = User::selectRaw('role, status, count(*) as total')->groupBy('role', 'status')->get()
            ->groupBy('role')->map(fn ($r) => $r->pluck('total', 'status'));
        $months = collect(range(5, 0))->map(fn ($i) => today(config('iis.timezone'))->startOfMonth()->subMonths($i));
        $created = User::where('created_at', '>=', $months->first()->copy()->utc())->pluck('created_at')
            ->countBy(fn ($d) => $d->timezone(config('iis.timezone'))->format('Y-m'));
        $documents = Document::pluck('path');
        $disk = Storage::disk('local');

        return view('statistics.system', [
            'roles' => $roles,
            'records' => [
                'Companies' => Company::count(), 'Programs' => Program::count(), 'Applications and placements' => Registration::count(),
                'Attendance records' => Attendance::count(), 'Reports' => Report::count(), 'Evaluations' => Evaluation::count(),
                'Documents' => $documents->count(), 'Certificates' => Certificate::count(), 'Messages' => Message::count(),
                'Notifications' => AppNotification::count(), 'Announcements' => Announcement::count(), 'Activity log entries' => Activity::count(),
            ],
            'deleted' => ['Users' => User::onlyTrashed()->count(), 'Companies' => Company::onlyTrashed()->count(), 'Programs' => Program::onlyTrashed()->count(),
                'Applications and placements' => Registration::onlyTrashed()->count(), 'Documents' => Document::onlyTrashed()->count()],
            'signins' => User::where('last_login_at', '>=', now()->subDays(30))->count(),
            'activity' => Activity::where('created_at', '>=', now()->subDays(30))->count(),
            'monthly' => $months->map(fn ($m) => ['label' => Khmer::monthYear($m), 'value' => (int) ($created[$m->format('Y-m')] ?? 0)]),
            'storage' => $documents->sum(fn ($path) => $disk->exists($path) ? $disk->size($path) : 0),
            'backups' => $request->user()->isSuperAdmin() ? collect($disk->files('backups'))->filter(fn ($f) => str_ends_with($f, '.sql'))
                ->map(fn ($f) => ['time' => $disk->lastModified($f), 'size' => $disk->size($f)])->sortByDesc('time')->values() : null,
        ]);
    }
}
