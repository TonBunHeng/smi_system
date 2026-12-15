<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Services\InternshipLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Internship applications sent from the portal and the mobile app, reviewed by administrators. */
class ApplicationController extends Controller
{
    public const TABS = ['pending', 'under_review', 'rejected', 'cancelled'];

    public function __construct(private InternshipLifecycle $lifecycle) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'pending';
        $q = trim((string) $request->query('q', ''));
        $rows = Registration::with(['intern.majorRecord', 'program.company', 'reviewer'])->where('status', $tab)
            ->when($tab === 'cancelled', fn ($x) => $x->whereNull('reviewed_at'))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->whereHas('intern', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%"))
                ->orWhereHas('program', fn ($p) => $p->where('title', 'like', "%{$q}%"))))
            ->oldest('applied_at')->oldest('id')->paginate(25)->withQueryString();
        $counts = Registration::whereIn('status', self::TABS)->where(fn ($x) => $x->where('status', '!=', 'cancelled')->orWhereNull('reviewed_at'))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('applications.index', compact('rows', 'tab', 'counts'));
    }

    public function review(Request $request, Registration $registration): RedirectResponse
    {
        $this->lifecycle->review($registration, $request->user());

        return back()->with('success', __('The application is now under review.'));
    }

    public function approve(Request $request, Registration $registration): RedirectResponse
    {
        $this->lifecycle->approve($registration, $request->user());

        return back()->with('success', __('Application approved. Assign a supervisor to start the placement.'));
    }

    public function reject(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['reason' => 'nullable|string|max:1000']);
        $this->lifecycle->reject($registration, $request->user(), $data['reason'] ?? null);

        return back()->with('success', __('Application rejected.'));
    }

    public function cancel(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $this->lifecycle->cancel($registration, $request->user(), $data['reason']);

        return back()->with('success', __('Cancelled.'));
    }
}
