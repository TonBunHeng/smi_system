<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Scoring a placement against the active evaluation criteria. Shared by the web portal and the mobile API. */
class EvaluationService
{
    /** Validate the request's scores against the active criteria, then record the evaluation. */
    public function grade(Request $request, User $actor): Evaluation
    {
        $criteria = EvaluationCriterion::active()->get();
        abort_if($criteria->isEmpty(), 422, __('Add an evaluation criterion first.'));
        // Older clients send the three original scores by name; they fill the criteria with those keys.
        if (! $request->has('scores')) {
            $request->merge(['scores' => $criteria->filter(fn ($c) => $c->key && $request->has($c->key))
                ->mapWithKeys(fn ($c) => [$c->id => $request->input($c->key)])->all()]);
        }
        $rules = ['registration_id' => 'required|integer', 'notes' => 'required|string|max:3000', 'scores' => 'required|array'];
        $names = [];
        foreach ($criteria as $c) {
            $rules["scores.$c->id"] = "required|numeric|min:0|max:$c->max_score|decimal:0,1";
            $names["scores.$c->id"] = $c->name;
        }
        $data = $request->validate($rules, [], $names);
        $p = Registration::findOrFail($data['registration_id']);
        $p->authorizeAccess($actor, true);

        // The grade out of 100 is the weighted share of each criterion's maximum score.
        $score = fn ($c) => (float) $data['scores'][$c->id];
        $grade = round($criteria->sum(fn ($c) => $score($c) / $c->max_score * $c->weight) / $criteria->sum('weight') * 100, 1);
        // The original columns are still filled (out of 5) for the mobile app.
        $legacy = collect(['professionalism', 'communication', 'technical'])->mapWithKeys(function ($key) use ($criteria, $score, $grade) {
            $c = $criteria->firstWhere('key', $key);

            return [$key => round($c ? $score($c) / $c->max_score * 5 : $grade / 20, 1)];
        })->all();
        $evaluation = DB::transaction(function () use ($p, $data, $actor, $criteria, $score, $grade, $legacy) {
            $evaluation = Evaluation::create($legacy + ['registration_id' => $p->id, 'notes' => $data['notes'], 'grade' => $grade,
                'intern_id' => $p->intern_id, 'supervisor_id' => $actor->id, 'evaluated_at' => today(config('iis.timezone'))]);
            foreach ($criteria as $c) {
                $evaluation->scores()->create(['criterion_id' => $c->id, 'score' => $score($c)]);
            }

            return $evaluation;
        });
        AppNotification::notifyUser($p->intern_id, 'report', __('Evaluation posted'));

        return $evaluation;
    }
}
