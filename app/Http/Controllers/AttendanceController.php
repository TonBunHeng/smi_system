<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Registration;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $placements = Registration::visibleTo($request->user())->with(['program.company', 'intern', 'attendance' => fn ($q) => $q->whereNull('checked_out')])->get();
        $history = Attendance::whereIn('registration_id', $placements->modelKeys())->with('registration.intern', 'registration.program.company')
            ->latest('id')->paginate(25);
        if ($request->is('api/*')) {
            return response()->json($history->through(fn ($row) => $row->only(['registration_id', 'work_date', 'checked_in', 'checked_out', 'method', 'hours'])));
        }

        return view('portal.attendance', compact('placements', 'history'));
    }

    public function code(Request $request, Registration $placement)
    {
        $placement->authorizeAccess($request->user(), true);
        $action = $placement->attendance()->whereNull('checked_out')->exists() ? 'out' : 'in';
        $url = URL::temporarySignedRoute('attendance.scan', now()->addMinutes(5), ['placement' => $placement, 'action' => $action]);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd)))->writeString($url);

        return response()->view('portal.code', compact('placement', 'action', 'url', 'svg'))->header('Cache-Control', 'no-store');
    }

    public function scan(Request $request, Registration $placement)
    {
        $placement->authorizeAccess($request->user(), true);
        $action = $request->query('action');
        if ($request->isMethod('get')) {
            return view('portal.scan', compact('placement', 'action'));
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
