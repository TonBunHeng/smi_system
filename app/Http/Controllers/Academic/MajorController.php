<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MajorController extends Controller
{
    public function index(Request $request): View
    {
        $department = $request->integer('department') ?: null;

        return view('academic.majors', [
            'majors' => Major::with('department')->withCount(['cohorts', 'students'])
                ->when($department, fn ($q) => $q->where('department_id', $department))
                ->orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'major' => new Major(['department_id' => $department]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Major::create($this->validated($request));

        return redirect()->route('majors.index')->with('success', __('Saved.'));
    }

    public function edit(Major $major): View
    {
        return view('academic.edit', ['title' => __('Edit major'), 'record' => $major, 'form' => 'academic.forms.major',
            'action' => route('majors.update', $major), 'back' => route('majors.index'), 'departments' => Department::orderBy('name')->get()]);
    }

    public function update(Request $request, Major $major): RedirectResponse
    {
        $data = $this->validated($request, $major);
        if ($data['department_id'] != $major->department_id && ($major->cohorts()->exists() || $major->students()->exists())) {
            return back()->withErrors(['department_id' => __('This major is in use; its department cannot be changed.')]);
        }
        $major->update($data);

        return redirect()->route('majors.index')->with('success', __('Saved.'));
    }

    public function destroy(Major $major): RedirectResponse
    {
        if ($major->cohorts()->exists() || $major->students()->exists()) {
            return back()->withErrors(['major' => __('This major is in use and cannot be deleted.')]);
        }
        $major->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function validated(Request $request, ?Major $major = null): array
    {
        return $request->validate([
            'department_id' => 'required|integer|exists:departments,id',
            'code' => ['nullable', 'string', 'max:20', Rule::unique('majors')->ignore($major)],
            'name' => ['required', 'string', 'max:90', Rule::unique('majors')->where('department_id', $request->integer('department_id'))->ignore($major)],
        ]);
    }
}
