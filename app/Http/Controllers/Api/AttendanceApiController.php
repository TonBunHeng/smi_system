<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Registration;
use App\Services\AttendanceService;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class AttendanceApiController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    /** Attendance on the placements the user can see, newest first, with totals for the filtered records. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['placement' => 'nullable|integer', 'from' => 'nullable|date', 'to' => 'nullable|date', 'page' => 'nullable|integer|min:1']);
        $query = Attendance::whereIn('registration_id', Registration::visibleTo($request->user())->select('registrations.id'))
            ->when($filters['placement'] ?? null, fn ($q, $id) => $q->where('registration_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('work_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('work_date', '<=', $to));
        $rows = (clone $query)->get(['checked_in', 'checked_out']);
        $page = $query->latest('work_date')->latest('id')->paginate(30);

        return response()->json(ApiFormat::page($page, fn ($a) => ApiFormat::attendance($a)) + [
            'totals' => ['days' => $rows->count(), 'hours' => round($rows->sum('hours'), 2), 'open' => $rows->whereNull('checked_out')->count()],
        ]);
    }

    /** A student checks in or out of their placement. */
    public function punch(Request $request, Registration $placement): JsonResponse
    {
        $action = $request->validate(['action' => 'required|in:in,out'])['action'];

        return response()->json(ApiFormat::attendance($this->attendance->record($request->user(), $placement, $action, 'manual')));
    }

    /** A student checks in or out with the link from a supervisor's QR code. The link is signed and expires after a few minutes. */
    public function scan(Request $request): JsonResponse
    {
        $url = $request->validate(['url' => 'required|string|max:2000'])['url'];
        $signed = Request::create($url);
        $route = rescue(fn () => Route::getRoutes()->match($signed), null, false);
        if ($route?->getName() !== 'attendance.scan' || ! URL::hasValidSignature($signed)) {
            throw ValidationException::withMessages(['url' => __('This QR code is not valid or has expired. Ask for a new code.')]);
        }
        $placement = Registration::findOrFail((int) $route->parameter('placement'));
        $action = $signed->query('action') === 'out' ? 'out' : 'in';

        return response()->json(ApiFormat::attendance($this->attendance->record($request->user(), $placement, $action, 'qr')));
    }

    /** A supervisor's QR code for a placement: the app shows `url` as a QR code until `expires_at`. */
    public function code(Request $request, Registration $placement): JsonResponse
    {
        ['action' => $action, 'url' => $url, 'expires' => $expires] = $this->attendance->code($request->user(), $placement);

        return response()->json(['action' => $action, 'url' => $url, 'expires_at' => ApiFormat::time($expires)])->header('Cache-Control', 'no-store');
    }

    /** A supervisor corrects a shift's times; the reason is required and kept on the record. */
    public function correct(Request $request, Attendance $attendance): JsonResponse
    {
        return response()->json(ApiFormat::attendance($this->attendance->correct($request, $request->user(), $attendance)));
    }
}
