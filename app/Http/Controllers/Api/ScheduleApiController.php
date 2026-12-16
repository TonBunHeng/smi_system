<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\Registration;
use App\Services\ScheduleService;
use App\Support\ApiFormat;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Meetings and deadlines on the user's placements. Supervisors add and cancel them. */
class ScheduleApiController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    /** Events from `from` (default: today) up to `to` (default: 60 days later), soonest first. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'placement' => 'nullable|integer']);
        $tz = config('iis.timezone');
        $from = Carbon::parse($filters['from'] ?? today($tz)->toDateString(), $tz)->startOfDay();
        $to = isset($filters['to']) ? Carbon::parse($filters['to'], $tz)->endOfDay() : $from->copy()->addDays(60)->endOfDay();
        $placements = Registration::visibleTo($request->user())->with('program', 'intern')
            ->when($filters['placement'] ?? null, fn ($q, $id) => $q->whereKey($id))->get();
        $events = Meeting::whereIn('registration_id', $placements->modelKeys())->with('registration.intern')
            ->whereBetween('starts_at', [$from->copy()->utc(), $to->copy()->utc()])->orderBy('starts_at')->get();

        return response()->json([
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'items' => $events->map(fn ($m) => ApiFormat::meeting($m) + ['student' => ApiFormat::person($m->registration?->intern)])->values(),
            // Programs that end in the period, so the calendar can show the end of the internship.
            'program_ends' => $placements->filter(fn ($p) => $p->isActive() && $p->program?->end_date
                && Carbon::parse($p->program->end_date, $tz)->between($from, $to))
                ->map(fn ($p) => ['registration_id' => $p->id, 'program' => $p->program->title, 'date' => ApiFormat::date($p->program->end_date)])->values(),
        ]);
    }

    /** registration_id, kind (meeting|deadline), title, topic?, starts_at and ends_at? as YYYY-MM-DDTHH:MM in local time. */
    public function store(Request $request): JsonResponse
    {
        return response()->json(ApiFormat::meeting($this->schedule->create($request, $request->user())), 201);
    }

    public function destroy(Request $request, Meeting $meeting): JsonResponse
    {
        $this->schedule->cancel($request->user(), $meeting);

        return response()->json(['message' => __('Deleted.')]);
    }
}
