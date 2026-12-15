<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->string('q');
        $status = $request->string('status');

        return view('programs.index', [
            'stats' => ['open' => Program::where('status', 'open')->count(), 'closed' => Program::where('status', 'closed')->count(), 'draft' => Program::where('status', 'draft')->count(),
                'soon' => Program::where('status', 'open')->whereBetween('end_date', [today(config('iis.timezone'))->toDateString(), today(config('iis.timezone'))->addDays(7)->toDateString()])->count()],
            'programs' => Program::with('company')->withCount('registrations')
                ->when($q->isNotEmpty(), fn ($x) => $x->where('title', 'like', "%{$q}%"))
                ->when($status->isNotEmpty(), fn ($x) => $x->where('status', $status))
                ->latest()->paginate(10)->withQueryString(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('programs.index');
    }

    public function store(Request $r): RedirectResponse
    {
        Program::create($this->rules($r));

        return redirect()->route('programs.index')->with('success', 'Program created.');
    }

    public function show(Program $program): View
    {
        return view('generic.show', ['title' => 'Program', 'item' => $program->load('company')]);
    }

    public function edit(Program $program): RedirectResponse
    {
        return redirect()->route('programs.index');
    }

    public function update(Request $r, Program $program): RedirectResponse
    {
        $program->update($this->rules($r));

        return redirect()->route('programs.index');
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->registrations()->exists()) {
            return back()->withErrors(['program' => __('This program has applications or placements. Close it instead of deleting it.')]);
        }
        $program->delete();

        return redirect()->route('programs.index');
    }

    private function rules(Request $r): array
    {
        return $r->validate(['company_id' => 'required|exists:companies,id', 'title' => 'required|string|max:180', 'department' => 'nullable|string|max:120', 'description' => 'nullable|string', 'slots' => 'required|integer|min:1', 'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date', 'employment_type' => 'nullable|in:full_time,part_time', 'status' => 'required|in:draft,open,closed']);
    }
}
