<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Registration;
use App\Models\Report;
use App\Services\StudentWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortalReportController extends Controller
{
    public function index(Request $request)
    {
        $placements = Registration::visibleTo($request->user())->with('intern', 'program.company')->get();
        $reports = Report::whereIn('registration_id', $placements->modelKeys())
            ->when($request->user()->role === 'supervisor', fn ($q) => $q->where('status', '!=', 'draft'))
            ->with(['intern', 'registration.program.company'])->latest('id')->paginate(20);

        return view('portal.reports', compact('placements', 'reports'));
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
            $item->update(compact('status', 'feedback'));
            AppNotification::notifyUser($item->intern_id, 'report', __('Report').' · '.__($status), mb_substr($feedback ?? '', 0, 180));
        });
    }
}
