<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\Cohort;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Services\StudentWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    public function academics()
    {
        return view('portal.academics', ['cohorts' => Cohort::withCount('registrations')->latest('id')->get()]);
    }

    public function saveCohort(Request $request, ?Cohort $cohort = null)
    {
        $fields = $request->validate(array_fill_keys((new Cohort)->getFillable(), 'required|string|max:90'));
        if (Cohort::where($fields)->when($cohort, fn ($q) => $q->whereKeyNot($cohort->id))->exists()) {
            return back()->withErrors(['batch' => __('This cohort already exists.')]);
        }
        ($cohort ?? new Cohort)->fill($fields)->save();

        return back()->with('success', __('Saved.'));
    }

    public function deleteCohort(Cohort $cohort)
    {
        if ($cohort->registrations()->exists()) {
            return back()->withErrors(['cohort' => __('This cohort is in use.')]);
        }
        $cohort->delete();

        return back()->with('success', __('Deleted.'));
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $admin = $user->isAdministrator();
        $rows = Registration::visibleTo($user)->with(['program.company', 'intern', 'supervisor', 'cohort', 'certificate', 'evaluation'])
            ->withExists(['reports as final_approved' => fn ($q) => $q->where('type', 'final')->where('status', 'approved')])
            ->latest('id')->paginate(20);
        $people = fn ($role) => User::where('role', $role)->where('status', 'active')->orderBy('name')->get();

        return view('portal.assignments', [
            'rows' => $rows, 'admin' => $admin, 'students' => $admin ? $people('intern') : [],
            'supervisors' => $admin ? $people('supervisor') : [],
            'programs' => $admin ? Program::with('company')->orderBy('title')->get() : [],
            'cohorts' => $admin ? Cohort::latest('id')->get() : [],
        ]);
    }

    public function assign(Request $request)
    {
        $data = $request->validate([
            'program_id' => 'required|integer|exists:programs,id',
            'intern_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'intern')->where('status', 'active')],
            'supervisor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'supervisor')->where('status', 'active')],
            'cohort_id' => 'nullable|integer|exists:cohorts,id',
        ]);
        DB::transaction(function () use ($data) {
            $program = Program::lockForUpdate()->findOrFail($data['program_id']);
            $record = Registration::lockForUpdate()->firstOrNew(['program_id' => $program->id, 'intern_id' => $data['intern_id']]);
            if ($record->status === 'completed') {
                throw ValidationException::withMessages(['program_id' => __('Assignment has ended.')]);
            }
            if ($record->status !== 'approved' && ! $program->available()) {
                throw ValidationException::withMessages(['program_id' => __('Program unavailable or full.')]);
            }
            $record->fill($data + ['status' => 'approved', 'applied_at' => $record->applied_at ?? today(config('iis.timezone'))])->save();
            foreach ([$record->intern_id, $record->supervisor_id] as $id) {
                AppNotification::notifyUser($id, 'registration', __('Assignment updated').' · '.$program->title);
            }
        });

        return back()->with('success', __('Assignment updated'));
    }

    public function complete(Registration $placement)
    {
        $certificate = DB::transaction(function () use ($placement) {
            $p = Registration::lockForUpdate()->findOrFail($placement->id);
            if ($p->certificate) {
                return $p->certificate;
            }
            if ($p->status !== 'approved' || ! $p->supervisor_id || ! $p->evaluation ||
                ! $p->reports()->where(['type' => 'final', 'status' => 'approved'])->exists() ||
                $p->attendance()->whereNull('checked_out')->exists()) {
                throw ValidationException::withMessages(['assignment' => __('Assign a supervisor, close attendance, evaluate and approve a final report first.')]);
            }
            $p->update(['completed_at' => now(), 'status' => 'completed']);
            $cert = Certificate::create(['registration_id' => $p->id, 'serial' => Str::uuid()->toString(), 'details' => [
                'intern' => $p->intern->name, 'supervisor' => $p->supervisor->name, 'program' => $p->program->title,
                'company' => $p->program->company->name, 'grade' => $p->evaluation->grade, 'cohort' => $p->cohort?->label,
                'hours' => round($p->attendance->sum('hours'), 2),
            ]]);
            AppNotification::notifyUser($p->intern_id, 'info', __('Certificate issued'));

            return $cert;
        });

        return redirect()->route('certificates.print', $certificate);
    }

    public function programs(Request $request)
    {
        return view('portal.programs', [
            'programs' => Program::with('company')->acceptingApplications()->latest()->get(),
            'applications' => Registration::where('intern_id', $request->user()->id)->with('program.company')->latest('id')->get()->keyBy('program_id'),
        ]);
    }

    public function apply(Request $request, Program $program)
    {
        app(StudentWorkflow::class)->apply($request->user(), $program);

        return back()->with('success', __('Application sent.'));
    }
}
