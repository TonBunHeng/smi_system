<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Registration;
use App\Services\AttendanceService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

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
        $data = $this->attendance->times($request, ['registration_id' => 'required|integer|exists:registrations,id', 'work_date' => 'required|date|before_or_equal:today']);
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
        $this->attendance->correct($request, $request->user(), $attendance);

        return back()->with('success', __('Attendance corrected.'));
    }

    public function code(Request $request, Registration $placement)
    {
        ['action' => $action, 'url' => $url, 'expires' => $expires] = $this->attendance->code($request->user(), $placement);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd)))->writeString($url);
        $placement->load(['intern', 'program.company']);

        return response()->view('portal.code', compact('placement', 'action', 'url', 'svg', 'expires') + ['minutes' => AttendanceService::CODE_MINUTES])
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
        $row = $this->attendance->record($request->user(), $placement, $action, $method);
        if ($request->is('api/*')) {
            return response()->json($row);
        }

        return redirect()->route('attendance.index')->with('success', __('Attendance recorded.'));
    }
}
