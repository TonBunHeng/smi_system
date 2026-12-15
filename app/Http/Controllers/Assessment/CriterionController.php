<?php

namespace App\Http\Controllers\Assessment;

use App\Http\Controllers\Controller;
use App\Models\EvaluationCriterion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The criteria supervisors score. Changes apply to new evaluations; stored grades do not change. */
class CriterionController extends Controller
{
    public function index(): View
    {
        $criteria = EvaluationCriterion::withCount('scores')->orderByDesc('active')->orderBy('sort')->orderBy('id')->get();

        return view('assessment.criteria', [
            'criteria' => $criteria, 'record' => new EvaluationCriterion(['max_score' => 5, 'weight' => 1, 'active' => true]),
            'weights' => $criteria->where('active', true)->sum('weight'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        EvaluationCriterion::create($this->validated($request) + ['sort' => (int) EvaluationCriterion::max('sort') + 1]);

        return redirect()->route('criteria.index')->with('success', __('Saved.'));
    }

    public function edit(EvaluationCriterion $criterion): View
    {
        return view('academic.edit', ['title' => __('Edit criterion'), 'record' => $criterion, 'form' => 'assessment.form',
            'action' => route('criteria.update', $criterion), 'back' => route('criteria.index')]);
    }

    public function update(Request $request, EvaluationCriterion $criterion): RedirectResponse
    {
        $data = $this->validated($request, $criterion);
        if (! $data['active'] && $criterion->active && EvaluationCriterion::where('active', true)->count() === 1) {
            return back()->withErrors(['active' => __('Keep at least one active criterion.')]);
        }
        $criterion->update($data);

        return redirect()->route('criteria.index')->with('success', __('Saved.'));
    }

    public function destroy(EvaluationCriterion $criterion): RedirectResponse
    {
        if ($criterion->scores()->exists()) {
            return back()->withErrors(['criterion' => __('This criterion has scores. Make it inactive instead of deleting it.')]);
        }
        if ($criterion->active && EvaluationCriterion::where('active', true)->count() === 1) {
            return back()->withErrors(['criterion' => __('Keep at least one active criterion.')]);
        }
        $criterion->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function validated(Request $request, ?EvaluationCriterion $criterion = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('evaluation_criteria', 'name')->ignore($criterion)],
            'description' => 'nullable|string|max:1000',
            'max_score' => 'required|numeric|min:1|max:100|decimal:0,1',
            'weight' => 'required|integer|min:1|max:100',
            'active' => 'nullable|boolean',
        ]);

        return ['active' => $request->boolean('active')] + $data;
    }
}
