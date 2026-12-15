<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        return view('academic.years', ['years' => AcademicYear::withCount('cohorts')->orderByDesc('name')->get(), 'year' => new AcademicYear]);
    }

    public function store(Request $request): RedirectResponse
    {
        $year = AcademicYear::create($this->validated($request));
        $request->boolean('is_current') && $year->makeCurrent();

        return redirect()->route('academic-years.index')->with('success', __('Saved.'));
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('academic.edit', ['title' => __('Edit academic year'), 'record' => $academicYear, 'form' => 'academic.forms.year',
            'action' => route('academic-years.update', $academicYear), 'back' => route('academic-years.index')]);
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update($this->validated($request, $academicYear));
        $request->boolean('is_current') && $academicYear->makeCurrent();

        return redirect()->route('academic-years.index')->with('success', __('Saved.'));
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->cohorts()->exists()) {
            return back()->withErrors(['year' => __('This academic year has cohorts and cannot be deleted.')]);
        }
        $academicYear->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function validated(Request $request, ?AcademicYear $year = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:90', Rule::unique('academic_years')->ignore($year)],
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after:starts_on',
        ]);
    }
}
