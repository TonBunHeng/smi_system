<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Meeting;
use App\Models\Registration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Meetings and deadlines on a placement's internship schedule. Shared by the web portal and the mobile API. */
class ScheduleService
{
    /** Times are entered in the institution's time zone and stored in UTC. */
    public function create(Request $request, User $actor): Meeting
    {
        $data = $request->validate(['registration_id' => 'required|integer', 'kind' => 'required|in:meeting,deadline',
            'title' => 'required|string|max:150', 'topic' => 'nullable|string|max:190', 'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'ends_at' => 'nullable|date_format:Y-m-d\TH:i|after:starts_at']);
        $p = Registration::findOrFail($data['registration_id']);
        $p->authorizeAccess($actor, true);
        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = empty($data[$key]) ? null : Carbon::parse($data[$key], config('iis.timezone'))->utc();
        }
        $event = Meeting::create($data + ['intern_id' => $p->intern_id, 'supervisor_id' => $p->supervisor_id]);
        AppNotification::notifyUser($p->intern_id, 'info', $event->title, $event->starts_at->timezone(config('iis.timezone'))->format('Y-m-d H:i'));

        return $event;
    }

    public function cancel(User $actor, Meeting $meeting): void
    {
        $meeting->registration()->firstOrFail()->authorizeAccess($actor, true);
        $meeting->delete();
        AppNotification::notifyUser($meeting->intern_id, 'info', __('Cancelled').' · '.$meeting->title);
    }
}
