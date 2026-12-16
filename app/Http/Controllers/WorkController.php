<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Meeting;
use App\Models\Registration;
use App\Services\EvaluationService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
        $event = app(ScheduleService::class)->create($request, $request->user());

        return redirect()->route('calendar.index', ['month' => $event->starts_at->timezone(config('iis.timezone'))->format('Y-m')])->with('success', __('Saved.'));
    }

    public function cancel(Request $request, Meeting $meeting)
    {
        app(ScheduleService::class)->cancel($request->user(), $meeting);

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
        app(EvaluationService::class)->grade($request, $request->user());

        return back()->with('success', __('Saved.'));
    }
}
