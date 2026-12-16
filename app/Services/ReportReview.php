<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Report;
use App\Models\ReportFeedback;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Reviewing, commenting on and resubmitting weekly and final reports. Shared by the web portal and the mobile API. */
class ReportReview
{
    /** Who may read a report: administrators, the student, and the placement's supervisor once it is submitted. */
    public function authorizeView(User $user, Report $report): void
    {
        if ($user->isAdministrator()) {
            return;
        }
        abort_unless($report->registration_id && $report->registration, 403);
        $report->registration->authorizeAccess($user);
        abort_if($user->isSupervisor() && $report->status === 'draft', 403);
    }

    /** Approve or reject a pending report. The decision and its feedback are added to the thread. */
    public function decide(User $actor, Report $report, string $status, ?string $feedback = null): Report
    {
        return DB::transaction(function () use ($actor, $report, $status, $feedback) {
            if ($report->registration_id) {
                $p = $report->registration()->lockForUpdate()->firstOrFail();
                $p->authorizeAccess($actor, true);
            } else {
                abort_unless($actor->isAdministrator(), 403);
            }
            $item = Report::lockForUpdate()->findOrFail($report->id);
            if ($item->status !== 'pending') {
                throw ValidationException::withMessages(['report' => __('Report already reviewed or not submitted.')]);
            }
            // The latest decision's feedback stays on the report for the mobile app; the thread keeps every entry.
            $item->update(['status' => $status, 'feedback' => $feedback]);
            ReportFeedback::create(['report_id' => $item->id, 'author_id' => $actor->id, 'decision' => $status, 'comment' => $feedback]);
            AppNotification::notifyUser($item->intern_id, 'report', __('Report').' · '.__($status), mb_substr($feedback ?? '', 0, 180));

            return $item;
        });
    }

    /** Add a comment to the thread without changing the report's status. */
    public function comment(User $author, Report $report, string $comment): ReportFeedback
    {
        $this->authorizeView($author, $report);
        $entry = ReportFeedback::create(['report_id' => $report->id, 'author_id' => $author->id, 'decision' => 'comment', 'comment' => $comment]);
        $recipient = $author->id === $report->intern_id ? $report->registration?->supervisor_id : $report->intern_id;
        if ($recipient) {
            AppNotification::notifyUser($recipient, 'report', __('New comment on a report'), mb_substr($comment, 0, 180));
        }

        return $entry;
    }

    /** A student revises a rejected report and sends it for review again. */
    public function resubmit(User $student, Report $report, string $notes): Report
    {
        return DB::transaction(function () use ($student, $report, $notes) {
            $item = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($item->intern_id === $student->id, 403);
            $item->registration?->authorizeAccess($student, true);
            if ($item->status !== 'rejected') {
                throw ValidationException::withMessages(['notes' => __('Only a rejected report can be revised.')]);
            }
            $item->update(['notes' => $notes, 'status' => 'pending', 'submitted_at' => now()]);
            ReportFeedback::create(['report_id' => $item->id, 'author_id' => $student->id, 'decision' => 'resubmitted']);
            if ($item->registration?->supervisor_id) {
                AppNotification::notifyUser($item->registration->supervisor_id, 'report', __('Report resubmitted').' · '.$item->intern->name);
            }

            return $item;
        });
    }
}
