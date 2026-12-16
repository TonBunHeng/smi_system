<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/** Check-in, check-out and corrections of attendance. Shared by the web portal and the mobile API. */
class AttendanceService
{
    /** How long an attendance QR code stays valid. */
    public const CODE_MINUTES = 5;

    /** Check in or out of a placement. Each placement allows one shift per calendar day in the institution's time zone. */
    public function record(User $user, Registration $placement, string $action, string $method): Attendance
    {
        return DB::transaction(function () use ($user, $placement, $action, $method) {
            $p = Registration::lockForUpdate()->findOrFail($placement->id);
            $p->authorizeAccess($user, true);
            $day = now(config('iis.timezone'))->toDateString();
            $open = $p->attendance()->whereNull('checked_out')->first();
            if ($action === 'out' && $open) {
                $open->update(['checked_out' => now()]);

                return $open;
            }
            if ($action !== 'in' || $open || $p->attendance()->where('work_date', $day)->exists()) {
                throw ValidationException::withMessages(['attendance' => __('Check the attendance history. Only one shift per day is allowed.')]);
            }

            return $p->attendance()->create(['work_date' => $day, 'checked_in' => now(), 'method' => $method]);
        });
    }

    /** Correct the times of a shift. The reason and the person are kept on the record and in the activity log. */
    public function correct(Request $request, User $user, Attendance $attendance): Attendance
    {
        if (! $user->isAdministrator()) {
            $attendance->registration->authorizeAccess($user, true);
        }
        $data = $this->times($request, [], $attendance->work_date);
        $attendance->update(['checked_in' => $data['checked_in'], 'checked_out' => $data['checked_out'],
            'corrected_by' => $user->id, 'corrected_at' => now(), 'note' => $data['note']]);

        return $attendance;
    }

    /** A signed link, valid for a few minutes, that the student opens (or scans) to check in or out. */
    public function code(User $user, Registration $placement): array
    {
        $placement->authorizeAccess($user, true);
        $action = $placement->attendance()->whereNull('checked_out')->exists() ? 'out' : 'in';
        $expires = now()->addMinutes(self::CODE_MINUTES);

        return ['action' => $action, 'expires' => $expires,
            'url' => URL::temporarySignedRoute('attendance.scan', $expires, ['placement' => $placement, 'action' => $action])];
    }

    /** Validate check-in and check-out times entered in the institution's time zone and convert them to UTC. */
    public function times(Request $request, array $rules, ?string $day = null): array
    {
        $data = $request->validate($rules + [
            'check_in' => 'required|date_format:H:i', 'check_out' => 'nullable|date_format:H:i|after:check_in', 'note' => 'required|string|max:500',
        ]);
        $day ??= $data['work_date'];
        $at = fn ($time) => $time ? Carbon::parse("$day $time", config('iis.timezone'))->utc() : null;

        return $data + ['checked_in' => $at($data['check_in']), 'checked_out' => $at($data['check_out'] ?? null)];
    }
}
