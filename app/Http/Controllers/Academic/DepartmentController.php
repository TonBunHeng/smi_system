<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('academic.departments', [
            'departments' => Department::withCount(['majors', 'cohorts', 'students'])->orderBy('name')->get(),
            'department' => new Department,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Department::create($this->validated($request));

        return redirect()->route('departments.index')->with('success', __('Saved.'));
    }

    public function edit(Department $department): View
    {
        return view('academic.edit', ['title' => __('Edit department'), 'record' => $department, 'form' => 'academic.forms.department',
            'action' => route('departments.update', $department), 'back' => route('departments.index')]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->update($this->validated($request, $department));

        return redirect()->route('departments.index')->with('success', __('Saved.'));
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->majors()->exists() || $department->cohorts()->exists() || $department->students()->exists()) {
            return back()->withErrors(['department' => __('This department is in use and cannot be deleted.')]);
        }
        $department->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function validated(Request $request, ?Department $department = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:20', Rule::unique('departments')->ignore($department)],
            'name' => ['required', 'string', 'max:90', Rule::unique('departments')->ignore($department)],
        ]);
    }
}
