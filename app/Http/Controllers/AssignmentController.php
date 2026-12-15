<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Services\InternshipLifecycle;
use App\Services\StudentWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Internship placements: approved applications and direct placements, from assignment to completion. */
class AssignmentController extends Controller
{
    public const FILTERS = ['approved', 'assigned', 'in_progress', 'completed', 'cancelled'];

    public function __construct(private InternshipLifecycle $lifecycle) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $admin = $user->isAdministrator();
        $status = in_array($request->query('status'), self::FILTERS, true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));
        $rows = Registration::visibleTo($user)
            ->with(['program.company', 'intern', 'supervisor', 'cohort', 'certificate', 'evaluation'])
            ->withExists(['reports as final_approved' => fn ($x) => $x->where('type', 'final')->where('status', 'approved')])
            ->when($status, fn ($x) => $x->where('registrations.status', $status))
            ->when($admin && $q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->whereHas('intern', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%"))
                ->orWhereHas('program', fn ($p) => $p->where('title', 'like', "%{$q}%"))
                ->orWhereHas('program.company', fn ($c) => $c->where('name', 'like', "%{$q}%"))))
            ->orderByRaw("case when registrations.status in ('completed', 'cancelled') then 1 else 0 end")
            ->latest('registrations.id')->paginate(20)->withQueryString();
        $people = fn ($role) => User::where('role', $role)->where('status', 'active')->orderBy('name')->get();
        $form = $admin && $user->hasPermission('registrations', 'edit');

        return view('placements.index', [
            'rows' => $rows, 'admin' => $admin, 'status' => $status, 'form' => $form,
            'students' => $form ? $people('intern') : collect(), 'supervisors' => $form ? $people('supervisor') : collect(),
            'programs' => $form ? Program::with('company')->orderBy('title')->get() : collect(),
            'cohorts' => $form ? Cohort::latest('id')->get() : collect(),
        ]);
    }

    public function show(Request $request, Registration $placement): View
    {
        $user = $request->user();
        if (! $user->isAdministrator()) {
            $placement->authorizeAccess($user);
        }
        $placement->load(['program.company', 'intern.majorRecord', 'supervisor', 'cohort', 'certificate', 'evaluation',
            'reviewer', 'verifier', 'canceller', 'supervisorAssignments.supervisor', 'supervisorAssignments.assigner']);
        $attendance = $placement->attendance()->get();

        return view('placements.show', [
            'placement' => $placement,
            'hours' => round($attendance->sum('hours'), 1), 'days' => $attendance->count(),
            'reports' => $placement->reports()->selectRaw('type, status, count(*) as total')->groupBy('type', 'status')->get(),
            'documents' => $placement->documents()->count(),
            'supervisors' => $user->isAdministrator() ? User::where('role', 'supervisor')->where('status', 'active')->orderBy('name')->get() : collect(),
            'canEdit' => $user->isAdministrator() && $user->hasPermission('registrations', 'edit'),
        ]);
    }

    /** Place a student directly (or confirm an application) and assign the supervisor in one step. */
    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'program_id' => 'required|integer|exists:programs,id',
            'intern_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'intern')->where('status', 'active')],
            'supervisor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'supervisor')->where('status', 'active')],
            'cohort_id' => 'nullable|integer|exists:cohorts,id',
        ]);
        $actor = $request->user();
        $placement = DB::transaction(function () use ($data, $actor) {
            $program = Program::lockForUpdate()->findOrFail($data['program_id']);
            $record = Registration::lockForUpdate()->firstOrNew(['program_id' => $program->id, 'intern_id' => $data['intern_id']]);
            if (in_array($record->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['program_id' => __('This placement has ended. It cannot be assigned again.')]);
            }
            if (! $record->isActive() && ! $program->available()) {
                throw ValidationException::withMessages(['program_id' => __('Program unavailable or full.')]);
            }
            if (! $record->exists) {
                $record->fill(['status' => 'pending', 'applied_at' => today(config('iis.timezone'))])->save();
            }
            if (! $record->isActive()) {
                $this->lifecycle->approve($record, $actor);
            }
            $record->refresh()->update(['cohort_id' => $data['cohort_id'] ?? $record->cohort_id]);
            $this->lifecycle->assignSupervisor($record, User::findOrFail($data['supervisor_id']), $actor);

            return $record;
        });

        return redirect()->route('placements.show', $placement)->with('success', __('Assignment updated'));
    }

    public function complete(Request $request, Registration $placement): RedirectResponse
    {
        $certificate = $this->lifecycle->complete($placement, $request->user());

        return redirect()->route('certificates.print', $certificate);
    }

    public function cancel(Request $request, Registration $placement): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $this->lifecycle->cancel($placement, $request->user(), $data['reason']);

        return redirect()->route('placements.show', $placement)->with('success', __('Placement cancelled. Its records are kept.'));
    }

    /** Open programs a student can apply to, with their own application status. */
    public function programs(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = in_array($request->query('type'), ['full_time', 'part_time'], true) ? $request->query('type') : null;
        $open = fn () => Program::acceptingApplications();

        return view('portal.programs', [
            'programs' => $open()->with('company')
                ->withCount(['registrations as taken_count' => fn ($x) => $x->whereIn('status', Registration::ACTIVE)])
                ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('department', 'like', "%{$q}%")
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('industry', 'like', "%{$q}%"))))
                ->when($type, fn ($x) => $x->where('employment_type', $type))
                ->when($request->filled('department'), fn ($x) => $x->where('department', $request->query('department')))
                ->orderBy('end_date')->orderBy('title')->get(),
            'departments' => $open()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
            'applications' => Registration::where('intern_id', $request->user()->id)->get(['id', 'program_id', 'status'])->keyBy('program_id'),
            'current' => Registration::where('intern_id', $request->user()->id)->active()->with('program.company')->first(),
            'canApply' => $request->user()->hasPermission('registrations', 'create'),
            'today' => today(config('iis.timezone')),
        ]);
    }

    public function apply(Request $request, Program $program)
    {
        app(StudentWorkflow::class)->apply($request->user(), $program);

        return back()->with('success', __('Application sent to :company. Follow it under My Applications.', ['company' => $program->company?->name]));
    }
}
