<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cohort;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Student groups: which students belong to each cohort. */
class StudentGroupController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: AcademicYear::current()?->id;

        return view('academic.groups', [
            'groups' => Cohort::withCount('students')->when($year, fn ($q) => $q->where('academic_year_id', $year))
                ->orderBy('department')->orderBy('major')->orderBy('batch')->get(),
            'years' => AcademicYear::orderByDesc('name')->get(),
            'year' => $year,
            'ungrouped' => User::where('role', 'intern')->whereNull('cohort_id')->count(),
        ]);
    }

    public function show(Cohort $cohort): View
    {
        return view('academic.group', [
            'cohort' => $cohort,
            'members' => $cohort->students()->orderBy('name')->get(),
            'candidates' => User::where('role', 'intern')->whereIn('status', ['active', 'pending'])->whereNull('cohort_id')
                ->orderByRaw('major_id = ? desc', [$cohort->major_id ?? 0])->orderBy('name')->get(),
        ]);
    }

    public function add(Request $request, Cohort $cohort): RedirectResponse
    {
        $data = $request->validate([
            'students' => 'required|array|min:1|max:200',
            'students.*' => ['integer', Rule::exists('users', 'id')->where('role', 'intern')->whereNull('cohort_id')],
        ]);
        // Students take the cohort's major and department.
        User::whereIn('id', $data['students'])->get()->each(fn (User $student) => $student->update([
            'cohort_id' => $cohort->id, 'major_id' => $cohort->major_id ?? $student->major_id,
        ]));

        return back()->with('success', __('Students added to the group.'));
    }

    public function remove(Cohort $cohort, User $student): RedirectResponse
    {
        abort_unless($student->cohort_id === $cohort->id, 404);
        $student->update(['cohort_id' => null]);

        return back()->with('success', __('Student removed from the group.'));
    }
}
