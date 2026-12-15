<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cohort;
use App\Models\Major;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CohortController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: null;

        return view('academic.cohorts', [
            'cohorts' => Cohort::withCount(['registrations', 'students'])
                ->when($year, fn ($q) => $q->where('academic_year_id', $year))
                ->orderByDesc('academic_year')->orderBy('department')->orderBy('major')->orderBy('batch')->paginate(25)->withQueryString(),
            'cohort' => new Cohort(['academic_year_id' => $year ?? AcademicYear::current()?->id]),
        ] + $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $cohort = new Cohort($this->validated($request));
        if ($this->duplicate($cohort)) {
            return back()->withInput()->withErrors(['batch' => __('This cohort already exists.')]);
        }
        $cohort->save();

        return redirect()->route('academics.index')->with('success', __('Saved.'));
    }

    public function edit(Cohort $cohort): View
    {
        return view('academic.edit', ['title' => __('Edit cohort'), 'record' => $cohort, 'form' => 'academic.forms.cohort',
            'action' => route('academics.update', $cohort), 'back' => route('academics.index')] + $this->options());
    }

    public function update(Request $request, Cohort $cohort): RedirectResponse
    {
        $cohort->fill($this->validated($request));
        if ($this->duplicate($cohort)) {
            return back()->withInput()->withErrors(['batch' => __('This cohort already exists.')]);
        }
        $cohort->save();

        return redirect()->route('academics.index')->with('success', __('Saved.'));
    }

    public function destroy(Cohort $cohort): RedirectResponse
    {
        if ($cohort->registrations()->exists() || $cohort->students()->exists()) {
            return back()->withErrors(['cohort' => __('This cohort is in use.')]);
        }
        $cohort->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function options(): array
    {
        return [
            'years' => AcademicYear::orderByDesc('name')->get(),
            'majors' => Major::with('department')->get()->sortBy(fn ($m) => $m->department->name.' '.$m->name),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'major_id' => 'required|integer|exists:majors,id',
            'semester' => 'required|string|max:20',
            'batch' => 'required|string|max:90',
        ]);
    }

    private function duplicate(Cohort $cohort): bool
    {
        return Cohort::where($cohort->only(['academic_year_id', 'major_id', 'semester', 'batch']))
            ->when($cohort->exists, fn ($q) => $q->whereKeyNot($cohort->id))->exists();
    }
}
