<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Meeting;
use App\Models\Registration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkController extends Controller
{
    private function placements(Request $request)
    {
        return Registration::visibleTo($request->user())->with(['program.company', 'intern', 'supervisor'])->get();
    }

    public function calendar(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month = Carbon::parse(($request->month ?: now(config('iis.timezone'))->format('Y-m')).'-01', config('iis.timezone'));
        $placements = $this->placements($request);
        $events = Meeting::whereIn('registration_id', $placements->modelKeys())->with('registration.intern')
            ->where('starts_at', '>=', $month->copy()->utc())->where('starts_at', '<', $month->copy()->addMonth()->utc())->orderBy('starts_at')->get();
        $days = $events->groupBy(fn ($e) => $e->starts_at->copy()->timezone(config('iis.timezone'))->day);
        $deadlines = $placements->filter(fn ($p) => str_starts_with($p->program->end_date, $month->format('Y-m')))
            ->unique('program_id')->groupBy(fn ($p) => Carbon::parse($p->program->end_date)->day);

        return view('portal.calendar', compact('month', 'days', 'deadlines', 'placements'));
    }

    public function schedule(Request $request)
    {
        $data = $request->validate(['registration_id' => 'required|integer', 'kind' => 'required|in:meeting,deadline',
            'title' => 'required|string|max:150', 'topic' => 'nullable|string|max:190', 'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'ends_at' => 'nullable|date_format:Y-m-d\TH:i|after:starts_at']);
        $p = Registration::findOrFail($data['registration_id']);
        $p->authorizeAccess($request->user(), true);
        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = empty($data[$key]) ? null : Carbon::parse($data[$key], config('iis.timezone'))->utc();
        }
        $event = Meeting::create($data + ['intern_id' => $p->intern_id, 'supervisor_id' => $p->supervisor_id]);
        AppNotification::notifyUser($p->intern_id, 'info', $event->title, $event->starts_at->timezone(config('iis.timezone'))->format('Y-m-d H:i'));

        return redirect()->route('calendar.index', ['month' => $data['starts_at']->timezone(config('iis.timezone'))->format('Y-m')])->with('success', __('Saved.'));
    }

    public function cancel(Request $request, Meeting $meeting)
    {
        $meeting->registration()->firstOrFail()->authorizeAccess($request->user(), true);
        $meeting->delete();
        AppNotification::notifyUser($meeting->intern_id, 'info', __('Cancelled').' · '.$meeting->title);

        return back()->with('success', __('Deleted.'));
    }

    public function evaluations(Request $request)
    {
        $placements = $this->placements($request);
        $reviews = Evaluation::whereIn('registration_id', $placements->modelKeys())->with('registration.intern', 'registration.program.company', 'supervisor', 'scores')
            ->when($request->integer('assignment'), fn ($q, $id) => $q->where('registration_id', $id))->latest('id')->paginate(20)->withQueryString();

        return view('portal.evaluations', ['placements' => $placements, 'reviews' => $reviews, 'criteria' => EvaluationCriterion::active()->get()]);
    }

    public function grade(Request $request)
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
        $p->authorizeAccess($request->user(), true);

        // The grade out of 100 is the weighted share of each criterion's maximum score.
        $score = fn ($c) => (float) $data['scores'][$c->id];
        $grade = round($criteria->sum(fn ($c) => $score($c) / $c->max_score * $c->weight) / $criteria->sum('weight') * 100, 1);
        // The original columns are still filled (out of 5) for the mobile app.
        $legacy = collect(['professionalism', 'communication', 'technical'])->mapWithKeys(function ($key) use ($criteria, $score, $grade) {
            $c = $criteria->firstWhere('key', $key);

            return [$key => round($c ? $score($c) / $c->max_score * 5 : $grade / 20, 1)];
        })->all();
        DB::transaction(function () use ($p, $data, $request, $criteria, $score, $grade, $legacy) {
            $evaluation = Evaluation::create($legacy + ['registration_id' => $p->id, 'notes' => $data['notes'], 'grade' => $grade,
                'intern_id' => $p->intern_id, 'supervisor_id' => $request->user()->id, 'evaluated_at' => today(config('iis.timezone'))]);
            foreach ($criteria as $c) {
                $evaluation->scores()->create(['criterion_id' => $c->id, 'score' => $score($c)]);
            }
        });
        AppNotification::notifyUser($p->intern_id, 'report', __('Evaluation posted'));

        return back()->with('success', __('Saved.'));
    }

    public function inbox(Request $request)
    {
        return view('portal.inbox', ['items' => AppNotification::where('user_id', $request->user()->id)->latest('id')->paginate(30)]);
    }

    public function read(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
