<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Registration;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    /** How long an attendance QR code stays valid. */
    private const CODE_MINUTES = 5;

    public function index(Request $request)
    {
        $user = $request->user();
        $placements = Registration::visibleTo($user)->with(['program.company', 'intern', 'attendance' => fn ($q) => $q->whereNull('checked_out')])->get();
        if ($request->is('api/*')) {
            $history = Attendance::whereIn('registration_id', $placements->modelKeys())->latest('id')->paginate(25);

            return response()->json($history->through(fn ($row) => $row->only(['registration_id', 'work_date', 'checked_in', 'checked_out', 'method', 'hours'])));
        }
        $filters = $request->validate([
            'from' => 'nullable|date', 'to' => 'nullable|date', 'placement' => 'nullable|integer', 'open' => 'nullable|boolean', 'q' => 'nullable|string|max:100',
        ]);
        $query = Attendance::whereIn('registration_id', $placements->modelKeys())
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('work_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('work_date', '<=', $to))
            ->when($filters['placement'] ?? null, fn ($q, $id) => $q->where('registration_id', $id))
            ->when($filters['open'] ?? false, fn ($q) => $q->whereNull('checked_out'))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('registration.intern', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('student_id', 'like', "%{$term}%")));
        $rows = (clone $query)->get(['checked_in', 'checked_out']);
        $history = $query->with('registration.intern', 'registration.program.company', 'corrector')->latest('work_date')->latest('id')->paginate(25)->withQueryString();

        return view('portal.attendance', [
            'placements' => $placements, 'history' => $history,
            'stats' => ['records' => $rows->count(), 'hours' => round($rows->sum('hours'), 1), 'open' => $rows->whereNull('checked_out')->count()],
            'canCorrect' => ! $user->isStudent() && $user->hasPermission('attendance', 'edit'),
            'canAdd' => $user->isAdministrator() && $user->hasPermission('attendance', 'create'),
        ]);
    }

    /** An administrator records a shift that was not captured, for example when the QR code could not be used. */
    public function store(Request $request)
    {
        $data = $this->times($request, ['registration_id' => 'required|integer|exists:registrations,id', 'work_date' => 'required|date|before_or_equal:today']);
        $placement = Registration::findOrFail($data['registration_id']);
        abort_unless($placement->isActive(), 422, __('Assignment has ended.'));
        if ($placement->attendance()->where('work_date', $data['work_date'])->exists()) {
            throw ValidationException::withMessages(['work_date' => __('This student already has a record for that day. Correct it instead.')]);
        }
        $placement->attendance()->create([
            'work_date' => $data['work_date'], 'checked_in' => $data['checked_in'], 'checked_out' => $data['checked_out'], 'method' => 'manual',
            'corrected_by' => $request->user()->id, 'corrected_at' => now(), 'note' => $data['note'],
        ]);

        return back()->with('success', __('Attendance recorded.'));
    }

    /** Correct the times of a shift. The reason and the person are kept on the record and in the activity log. */
    public function update(Request $request, Attendance $attendance)
    {
        $user = $request->user();
        if (! $user->isAdministrator()) {
            $attendance->registration->authorizeAccess($user, true);
        }
        $data = $this->times($request, [], $attendance->work_date);
        $attendance->update(['checked_in' => $data['checked_in'], 'checked_out' => $data['checked_out'],
            'corrected_by' => $user->id, 'corrected_at' => now(), 'note' => $data['note']]);

        return back()->with('success', __('Attendance corrected.'));
    }

    /** Validate check-in and check-out times entered in Cambodian time and convert them to UTC. */
    private function times(Request $request, array $rules, ?string $day = null): array
    {
        $data = $request->validate($rules + [
            'check_in' => 'required|date_format:H:i', 'check_out' => 'nullable|date_format:H:i|after:check_in', 'note' => 'required|string|max:500',
        ]);
        $day ??= $data['work_date'];
        $at = fn ($time) => $time ? Carbon::parse("$day $time", config('iis.timezone'))->utc() : null;

        return $data + ['checked_in' => $at($data['check_in']), 'checked_out' => $at($data['check_out'] ?? null)];
    }

    public function code(Request $request, Registration $placement)
    {
        $placement->authorizeAccess($request->user(), true);
        $action = $placement->attendance()->whereNull('checked_out')->exists() ? 'out' : 'in';
        $expires = now()->addMinutes(self::CODE_MINUTES);
        $url = URL::temporarySignedRoute('attendance.scan', $expires, ['placement' => $placement, 'action' => $action]);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd)))->writeString($url);
        $placement->load(['intern', 'program.company']);

        return response()->view('portal.code', compact('placement', 'action', 'url', 'svg', 'expires') + ['minutes' => self::CODE_MINUTES])
            ->header('Cache-Control', 'no-store');
    }

    public function scan(Request $request, Registration $placement)
    {
        $placement->authorizeAccess($request->user(), true);
        $action = $request->query('action');
        if ($request->isMethod('get')) {
            return view('portal.scan', ['placement' => $placement->load(['intern', 'program.company']), 'action' => $action,
                'expires' => Carbon::createFromTimestamp((int) $request->query('expires'))]);
        }

        return $this->record($request, $placement, $action, 'qr');
    }

    public function punch(Request $request, Registration $placement)
    {
        $placement->authorizeAccess($request->user(), true);
        $action = $request->validate(['action' => 'required|in:in,out'])['action'];

        return $this->record($request, $placement, $action, 'manual');
    }

    private function record(Request $request, Registration $placement, string $action, string $method)
    {
        $row = DB::transaction(function () use ($placement, $action, $method, $request) {
            $p = Registration::lockForUpdate()->findOrFail($placement->id);
            $p->authorizeAccess($request->user(), true);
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
        if ($request->is('api/*')) {
            return response()->json($row);
        }

        return redirect()->route('attendance.index')->with('success', __('Attendance recorded.'));
    }
}
