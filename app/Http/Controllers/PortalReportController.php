<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\Report;
use App\Services\ReportReview;
use App\Services\StudentWorkflow;
use Illuminate\Http\Request;

/** Weekly and final reports for students (submit, revise) and supervisors (review), with a feedback thread per report. */
class PortalReportController extends Controller
{
    public function __construct(private ReportReview $review) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $type = in_array($request->query('type'), ['weekly', 'final'], true) ? $request->query('type') : null;
        $status = in_array($request->query('status'), ['draft', 'pending', 'approved', 'rejected'], true) ? $request->query('status') : null;
        $placements = Registration::visibleTo($user)->with('intern', 'program.company')->get();
        $reports = Report::whereIn('registration_id', $placements->modelKeys())
            ->when($user->isSupervisor(), fn ($q) => $q->where('status', '!=', 'draft'))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with(['intern', 'registration.program.company'])->withCount('thread')
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('id')->paginate(20)->withQueryString();

        return view('portal.reports', compact('placements', 'reports', 'type', 'status'));
    }

    public function show(Request $request, Report $report)
    {
        $this->authorizeView($request, $report);
        $report->load(['intern', 'registration.program.company', 'registration.supervisor', 'thread.author']);

        return view('reports.show', ['report' => $report]);
    }

    public function submit(Request $request)
    {
        $request->validate(['registration_id' => 'required|integer', 'notes' => 'required|string|max:5000']);
        $request->merge(['submit' => true]);
        app(StudentWorkflow::class)->submit($request);

        return back()->with('success', __('Report submitted.'));
    }

    public function review(Request $request, Report $report)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected', 'feedback' => 'nullable|string|max:2000']);
        $this->review->decide($request->user(), $report, $data['status'], $data['feedback'] ?? null);

        return back()->with('success', __('Saved.'));
    }

    /** Add a comment to the thread without changing the report's status. */
    public function comment(Request $request, Report $report)
    {
        $this->review->authorizeView($request->user(), $report);
        $data = $request->validate(['comment' => 'required|string|max:2000']);
        $this->review->comment($request->user(), $report, $data['comment']);

        return back()->with('success', __('Comment added.'));
    }

    /** A student revises a rejected report and sends it for review again. */
    public function resubmit(Request $request, Report $report)
    {
        $data = $request->validate(['notes' => 'required|string|max:5000']);
        $this->review->resubmit($request->user(), $report, $data['notes']);

        return back()->with('success', __('Report submitted.'));
    }

    private function authorizeView(Request $request, Report $report): void
    {
        $this->review->authorizeView($request->user(), $report);
    }
}
