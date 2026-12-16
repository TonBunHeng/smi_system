<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Document;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use App\Support\Khmer;
use App\Support\PlacementProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The home page of each role, built from live records. */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return match (true) {
            $user->isAdministrator() => $this->administrator($user),
            $user->isStudent() => $this->student($user),
            default => $this->supervisor($user),
        };
    }

    private function administrator(User $user): View
    {
        $today = today(config('iis.timezone'));
        $status = Registration::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $sum = fn (array $keys) => collect($keys)->sum(fn ($key) => (int) ($status[$key] ?? 0));
        $progress = PlacementProgress::for($user);
        $can = fn (string $module) => $user->hasPermission($module);

        // Work waiting for an administrator, each linked to the page where it is done.
        $tasks = array_values(array_filter([
            $can('registrations') ? [__('Student accounts awaiting approval'), User::where('role', 'intern')->where('status', 'pending')->count(), route('registrations.index'), 'warning'] : null,
            $can('registrations') ? [__('Applications awaiting a decision'), $sum(Registration::OPEN), route('registrations.applications'), 'warning'] : null,
            $can('registrations') ? [__('Approved students without a supervisor'), Registration::where('status', 'approved')->whereNull('supervisor_id')->count(), route('assignments.index', ['status' => 'approved']), 'info'] : null,
            $can('registrations') ? [__('Placements needing attention'), $progress->where('attention', true)->count(), route('progress.index', ['attention' => 1]), 'danger'] : null,
            $can('reports') ? [__('Reports awaiting review'), Report::where('status', 'pending')->count(), route('reports.index', ['status' => 'pending']), 'info'] : null,
            $can('documents') ? [__('Documents awaiting review'), Document::where('status', 'submitted')->count(), route('documents.index', ['status' => 'submitted']), 'info'] : null,
        ]));

        $months = collect(range(5, 0))->map(fn ($i) => $today->copy()->startOfMonth()->subMonths($i));
        $applied = Registration::where('created_at', '>=', $months->first()->copy()->utc())->pluck('created_at')
            ->countBy(fn ($date) => $date->timezone(config('iis.timezone'))->format('Y-m'));

        // Each figure and list shows only when the administrator may open the module it comes from.
        return view('dashboard.admin', [
            'can' => collect(['users', 'registrations', 'companies', 'programs'])->mapWithKeys(fn ($m) => [$m => $can($m)])->all(),
            'stats' => [
                'students' => User::where('role', 'intern')->where('status', 'active')->count(),
                'active' => $sum(Registration::ACTIVE),
                'open' => $sum(Registration::OPEN),
                'completed' => (int) ($status['completed'] ?? 0),
                'companies' => Company::where('status', 'active')->count(),
                'programs' => Program::acceptingApplications()->count(),
            ],
            'tasks' => $tasks,
            'byStatus' => collect(Registration::STATUSES)->mapWithKeys(fn ($key) => [$key => (int) ($status[$key] ?? 0)]),
            'monthly' => $months->map(fn (Carbon $m) => ['label' => Khmer::monthYear($m), 'value' => (int) ($applied[$m->format('Y-m')] ?? 0)]),
            'deadlines' => Program::with('company')->where('status', 'open')
                ->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
                ->withCount(['registrations as placed_count' => fn ($q) => $q->whereIn('status', Registration::ACTIVE)])
                ->orderBy('end_date')->limit(6)->get(),
            'recent' => Registration::with(['intern', 'program'])->latest('id')->limit(6)->get(),
            'attention' => $progress->where('attention', true)->take(5),
        ]);
    }

    private function student(User $user): View
    {
        $placements = Registration::where('intern_id', $user->id)->with(['program.company', 'supervisor', 'evaluation', 'certificate'])->latest('id')->get();
        $current = $placements->first(fn ($p) => $p->isActive());
        if ($current) {
            $current->load(['attendance:id,registration_id,work_date,checked_in,checked_out',
                'reports' => fn ($r) => $r->where('status', '!=', 'draft')->select('id', 'registration_id', 'type', 'status')]);
            PlacementProgress::measure($current);
            $current->checked_in_today = $current->attendance->contains(fn ($a) => Carbon::parse($a->work_date)->isSameDay(today(config('iis.timezone'))));
        }
        $completed = $placements->firstWhere('status', 'completed');

        $todo = array_values(array_filter([
            $current && ! $current->checked_in_today && $current->status !== 'approved' ? [__('Record today’s attendance'), route('attendance.index')] : null,
            ($n = Report::where('intern_id', $user->id)->where('status', 'rejected')->count()) ? [trans_choice(':count report needs changes|:count reports need changes', $n, ['count' => Khmer::digits($n)]), route('submissions.index')] : null,
            ($n = Document::whereIn('registration_id', $placements->pluck('id'))->where('status', 'rejected')->count()) ? [trans_choice(':count document was rejected|:count documents were rejected', $n, ['count' => Khmer::digits($n)]), route('documents.index', ['status' => 'rejected'])] : null,
            ! $placements->contains(fn ($p) => in_array($p->status, [...Registration::OPEN, ...Registration::PLACED], true)) ? [__('Apply for an internship program'), route('opportunities.index')] : null,
        ]));

        return view('dashboard.student', [
            'user' => $user->loadMissing(['majorRecord', 'cohort']),
            'current' => $current,
            'completed' => $completed,
            'applications' => $placements->whereIn('status', Registration::OPEN)->values(),
            'todo' => $todo,
            'events' => Meeting::where('intern_id', $user->id)->where('starts_at', '>=', now())->orderBy('starts_at')->limit(4)->get(),
            'notices' => Announcement::visibleTo($user)->latest('published_at')->limit(3)->get(),
        ]);
    }

    private function supervisor(User $user): View
    {
        $rows = PlacementProgress::for($user);
        $ids = $rows->pluck('id');
        $today = today(config('iis.timezone'));

        return view('dashboard.supervisor', [
            'rows' => $rows,
            'stats' => [
                'students' => $rows->count(),
                'present' => Attendance::whereIn('registration_id', $ids)->whereDate('work_date', $today->toDateString())->count(),
                'reports' => Report::whereIn('registration_id', $ids)->where('status', 'pending')->count(),
                'documents' => Document::whereIn('registration_id', $ids)->where('status', 'submitted')->count(),
                'attention' => $rows->where('attention', true)->count(),
                'evaluations' => $rows->filter(fn ($p) => ! $p->evaluation && $p->elapsed >= 80)->count(),
            ],
            'events' => Meeting::where('supervisor_id', $user->id)->where('starts_at', '>=', now())->with('registration.intern')->orderBy('starts_at')->limit(5)->get(),
            'notices' => Announcement::visibleTo($user)->latest('published_at')->limit(3)->get(),
        ]);
    }
}
