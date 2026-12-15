<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\InternshipLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Which supervisor is responsible for each running placement, and the history of changes. */
class SupervisorAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $unassigned = $request->query('show') === 'unassigned';
        $supervisor = (int) $request->query('supervisor');
        $placements = Registration::active()->with(['intern', 'program.company', 'supervisor'])
            ->when($unassigned, fn ($q) => $q->whereNull('supervisor_id'))
            ->when($supervisor, fn ($q) => $q->where('supervisor_id', $supervisor))
            ->orderByRaw('case when supervisor_id is null then 0 else 1 end')->latest('id')
            ->paginate(25, ['*'], 'page')->withQueryString();
        $supervisors = User::where('role', 'supervisor')->where('status', 'active')
            ->withCount(['supervisedPlacements as load' => fn ($q) => $q->active()])->orderBy('name')->get();
        $history = SupervisorAssignment::with(['registration.intern', 'registration.program', 'supervisor', 'assigner'])
            ->latest('assigned_at')->latest('id')->limit(15)->get();

        return view('placements.supervisors', [
            'placements' => $placements, 'supervisors' => $supervisors, 'history' => $history,
            'unassigned' => $unassigned, 'supervisor' => $supervisor,
            'waiting' => Registration::active()->whereNull('supervisor_id')->count(),
        ]);
    }

    public function store(Request $request, InternshipLifecycle $lifecycle): RedirectResponse
    {
        $data = $request->validate([
            'registration_id' => 'required|integer|exists:registrations,id',
            'supervisor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'supervisor')->where('status', 'active')],
        ]);
        $lifecycle->assignSupervisor(Registration::findOrFail($data['registration_id']), User::findOrFail($data['supervisor_id']), $request->user());

        return back()->with('success', __('Supervisor assigned.'));
    }
}
