<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Evaluation;
use App\Models\Meeting;
use App\Models\Registration;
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
        $reviews = Evaluation::whereIn('registration_id', $placements->modelKeys())->with('registration.intern', 'registration.program.company')->latest('id')->paginate(20);

        return view('portal.evaluations', compact('placements', 'reviews'));
    }

    public function grade(Request $request)
    {
        $data = $request->validate(['registration_id' => 'required|integer', 'notes' => 'required|string|max:3000'] +
            array_fill_keys(['technical', 'professionalism', 'communication'], 'required|numeric|between:0,5|decimal:0,1'));
        $p = Registration::findOrFail($data['registration_id']);
        $p->authorizeAccess($request->user(), true);
        Evaluation::create($data + ['intern_id' => $p->intern_id, 'supervisor_id' => $request->user()->id, 'evaluated_at' => today(config('iis.timezone'))]);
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
