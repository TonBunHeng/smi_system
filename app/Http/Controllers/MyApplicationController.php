<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Services\InternshipLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A student's own applications. Applications not yet decided can be withdrawn. */
class MyApplicationController extends Controller
{
    public function __construct(private InternshipLifecycle $lifecycle) {}

    public function index(Request $request): View
    {
        return view('applications.mine', ['rows' => Registration::where('intern_id', $request->user()->id)
            ->with(['program.company', 'supervisor', 'canceller'])->latest('id')->get()]);
    }

    public function cancel(Request $request, Registration $application): RedirectResponse
    {
        abort_unless($application->intern_id === $request->user()->id, 404);
        if (! in_array($application->status, Registration::OPEN, true)) {
            return back()->withErrors(['status' => __('Only applications that are still being reviewed can be withdrawn.')]);
        }
        $reason = trim((string) ($request->validate(['reason' => 'nullable|string|max:500'])['reason'] ?? ''));
        $this->lifecycle->cancel($application, $request->user(), $reason !== '' ? $reason : __('Withdrawn by the student'));

        return back()->with('success', __('Application withdrawn.'));
    }
}
