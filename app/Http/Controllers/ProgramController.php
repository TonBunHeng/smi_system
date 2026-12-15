<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Program;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    private const STATUSES = ['draft', 'open', 'closed'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $today = today(config('iis.timezone'));
        $soon = fn ($x) => $x->where('status', 'open')->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()]);

        return view('programs.index', [
            'stats' => [
                'open' => Program::where('status', 'open')->count(),
                'draft' => Program::where('status', 'draft')->count(),
                'closed' => Program::where('status', 'closed')->count(),
                'soon' => $soon(Program::query())->count(),
            ],
            'programs' => Program::with('company')
                ->withCount(['registrations as placed_count' => fn ($x) => $x->whereIn('status', Registration::PLACED),
                    'registrations as waiting_count' => fn ($x) => $x->whereIn('status', Registration::OPEN)])
                ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('department', 'like', "%{$q}%")
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$q}%"))))
                ->when($status, fn ($x) => $x->where('status', $status))
                ->when($request->query('soon'), $soon)
                ->when($request->filled('company'), fn ($x) => $x->where('company_id', $request->integer('company')))
                ->latest('start_date')->latest('id')->paginate(15)->withQueryString(),
            'companies' => $this->companies(),
            'companyFilter' => Company::withTrashed()->has('programs')->orderBy('name')->get(['id', 'name']),
            'departments' => $this->departments(),
            'record' => new Program(['status' => 'draft', 'employment_type' => 'full_time', 'slots' => 1]),
            'soonUntil' => $today->copy()->addDays(7),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('programs.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $program = Program::create($this->validated($request));

        return redirect()->route('programs.show', $program)->with('success', __('Program created.'));
    }

    public function show(Program $program): View
    {
        $counts = $program->registrations()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $sum = fn (array $statuses) => (int) collect($statuses)->sum(fn ($s) => $counts[$s] ?? 0);
        $active = $sum(Registration::ACTIVE);

        return view('programs.show', [
            'program' => $program->load('company'),
            'counts' => ['placed' => $sum(Registration::PLACED), 'waiting' => $sum(Registration::OPEN), 'completed' => $sum(['completed']),
                'remaining' => max(0, $program->slots - $active)],
            'registrations' => $program->registrations()->with(['intern', 'supervisor'])->latest()->get(),
            'accepting' => $program->available(),
            'canViewPlacements' => request()->user()->hasPermission('registrations'),
        ]);
    }

    public function edit(Program $program): View
    {
        return view('academic.edit', ['title' => __('Edit program'), 'record' => $program, 'form' => 'programs.form',
            'action' => route('programs.update', $program), 'back' => route('programs.show', $program), 'companies' => $this->companies($program), 'departments' => $this->departments()]);
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $program->update($this->validated($request));

        return redirect()->route('programs.show', $program)->with('success', __('Program updated.'));
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->registrations()->exists()) {
            return back()->withErrors(['program' => __('This program has applications or placements. Close it instead of deleting it.')]);
        }
        $program->delete();

        return redirect()->route('programs.index')->with('success', __('Program deleted.'));
    }

    /** Active partner companies, plus the program's current company when editing. */
    private function companies(?Program $program = null)
    {
        return Company::where('status', 'active')
            ->when($program, fn ($x) => $x->orWhere('id', $program->company_id))
            ->orderBy('name')->get(['id', 'name', 'status']);
    }

    /** Suggestions for the department field: departments on record and those already used by programs. */
    private function departments()
    {
        return Department::orderBy('name')->pluck('name')
            ->merge(Program::whereNotNull('department')->distinct()->pluck('department'))
            ->unique()->sort()->values();
    }

    private function validated(Request $r): array
    {
        return $r->validate([
            'company_id' => 'required|exists:companies,id',
            'title' => 'required|string|max:180',
            'department' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:5000',
            'slots' => 'required|integer|min:1|max:1000',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'employment_type' => 'required|in:full_time,part_time',
            'status' => 'required|in:'.implode(',', self::STATUSES),
        ]);
    }
}
