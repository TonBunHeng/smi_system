<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Support\Khmer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Progress of running placements: time elapsed, attendance, reports and evaluation, with placements that need attention first. */
class ProgressController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $today = today(config('iis.timezone'));
        $rows = Registration::visibleTo($request->user())->active()
            ->with(['intern', 'supervisor', 'program.company', 'evaluation', 'attendance:id,registration_id,work_date,checked_in,checked_out',
                'reports' => fn ($r) => $r->where('status', '!=', 'draft')->select('id', 'registration_id', 'type', 'status')])
            ->when($q !== '', fn ($x) => $x->whereHas('intern', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%")))
            ->get()
            ->map(fn (Registration $p) => $this->measure($p, $today));
        $attention = $rows->where('attention', true)->count();
        if ($request->boolean('attention')) {
            $rows = $rows->where('attention', true);
        }

        return view('progress.index', [
            'rows' => $rows->sortByDesc(fn ($row) => [$row->attention, $row->elapsed])->values(),
            'attention' => $attention,
        ]);
    }

    private function measure(Registration $p, Carbon $today): Registration
    {
        $start = Carbon::parse($p->program->start_date, config('iis.timezone'));
        $end = Carbon::parse($p->program->end_date, config('iis.timezone'));
        $length = max(1, $start->diffInDays($end));
        $passed = min($length, max(0, $start->diffInDays($today, false)));
        $weekly = $p->reports->where('type', 'weekly');
        $final = $p->reports->where('type', 'final')->sortByDesc('id')->first();
        $last = $p->attendance->max('work_date');

        $p->elapsed = (int) round($passed / $length * 100);
        $p->days = $p->attendance->count();
        $p->hours = round($p->attendance->sum('hours'), 1);
        $p->last_attended = $last;
        $p->weeks_due = intdiv((int) $passed, 7);
        $p->weekly_sent = $weekly->count();
        $p->weekly_approved = $weekly->where('status', 'approved')->count();
        $p->final_status = $final?->status;
        $p->issues = array_values(array_filter([
            ! $p->supervisor_id ? __('No supervisor') : null,
            $passed >= 7 && (! $last || Carbon::parse($last)->lt($today->copy()->subDays(7))) ? __('No attendance in the last 7 days') : null,
            $p->weeks_due - $p->weekly_sent >= 2 ? __(':count weekly reports missing', ['count' => Khmer::digits($p->weeks_due - $p->weekly_sent)]) : null,
            $today->gt($end) && $final?->status !== 'approved' ? __('Period ended without an approved final report') : null,
        ]));
        $p->attention = $p->issues !== [];

        return $p;
    }
}
