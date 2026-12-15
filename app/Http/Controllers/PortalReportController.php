<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Registration;
use App\Models\Report;
use App\Models\ReportFeedback;
use App\Services\StudentWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Weekly and final reports for students (submit, revise) and supervisors (review), with a feedback thread per report. */
class PortalReportController extends Controller
{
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
        $this->decide($request, $report, $data['status'], $data['feedback'] ?? null);

        return back()->with('success', __('Saved.'));
    }

    /** Add a comment to the thread without changing the report's status. */
    public function comment(Request $request, Report $report)
    {
        $this->authorizeView($request, $report);
        $data = $request->validate(['comment' => 'required|string|max:2000']);
        ReportFeedback::create(['report_id' => $report->id, 'author_id' => $request->user()->id, 'decision' => 'comment', 'comment' => $data['comment']]);
        $recipient = $request->user()->id === $report->intern_id ? $report->registration?->supervisor_id : $report->intern_id;
        if ($recipient) {
            AppNotification::notifyUser($recipient, 'report', __('New comment on a report'), mb_substr($data['comment'], 0, 180));
        }

        return back()->with('success', __('Comment added.'));
    }

    /** A student revises a rejected report and sends it for review again. */
    public function resubmit(Request $request, Report $report)
    {
        $data = $request->validate(['notes' => 'required|string|max:5000']);
        DB::transaction(function () use ($request, $report, $data) {
            $item = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($item->intern_id === $request->user()->id, 403);
            $item->registration?->authorizeAccess($request->user(), true);
            if ($item->status !== 'rejected') {
                throw ValidationException::withMessages(['notes' => __('Only a rejected report can be revised.')]);
            }
            $item->update(['notes' => $data['notes'], 'status' => 'pending', 'submitted_at' => now()]);
            ReportFeedback::create(['report_id' => $item->id, 'author_id' => $request->user()->id, 'decision' => 'resubmitted']);
            if ($item->registration?->supervisor_id) {
                AppNotification::notifyUser($item->registration->supervisor_id, 'report', __('Report resubmitted').' · '.$item->intern->name);
            }
        });

        return back()->with('success', __('Report submitted.'));
    }

    public function decide(Request $request, Report $report, string $status, ?string $feedback = null): void
    {
        DB::transaction(function () use ($request, $report, $status, $feedback) {
            if ($report->registration_id) {
                $p = $report->registration()->lockForUpdate()->firstOrFail();
                $p->authorizeAccess($request->user(), true);
            } else {
                abort_unless($request->user()->isAdministrator(), 403);
            }
            $item = Report::lockForUpdate()->findOrFail($report->id);
            if ($item->status !== 'pending') {
                throw ValidationException::withMessages(['report' => __('Report already reviewed or not submitted.')]);
            }
            // The latest decision's feedback stays on the report for the mobile app; the thread keeps every entry.
            $item->update(['status' => $status, 'feedback' => $feedback]);
            ReportFeedback::create(['report_id' => $item->id, 'author_id' => $request->user()->id, 'decision' => $status, 'comment' => $feedback]);
            AppNotification::notifyUser($item->intern_id, 'report', __('Report').' · '.__($status), mb_substr($feedback ?? '', 0, 180));
        });
    }

    private function authorizeView(Request $request, Report $report): void
    {
        $user = $request->user();
        if ($user->isAdministrator()) {
            return;
        }
        abort_unless($report->registration_id && $report->registration, 403);
        $report->registration->authorizeAccess($user);
        abort_if($user->isSupervisor() && $report->status === 'draft', 403);
    }
}
