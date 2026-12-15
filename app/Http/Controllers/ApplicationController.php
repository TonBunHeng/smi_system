<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Program;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /** Internship applications from the portal and mobile app: tabs pending / approved / rejected */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['approved', 'rejected']) ? $request->query('tab') : 'pending';
        $rows = Registration::with(['intern', 'program.company'])->where('status', $tab)->latest()->get();

        return view('applications.index', compact('rows', 'tab'));
    }

    public function approve(Registration $registration): RedirectResponse
    {
        return $this->decide($registration, 'approved');
    }

    public function reject(Registration $registration): RedirectResponse
    {
        return $this->decide($registration, 'rejected');
    }

    private function decide(Registration $registration, string $status): RedirectResponse
    {
        DB::transaction(function () use ($registration, $status) {
            // Lock in the same order as direct assignment to reserve the last slot once.
            $program = Program::lockForUpdate()->findOrFail($registration->program_id);
            $r = Registration::lockForUpdate()->findOrFail($registration->id);
            abort_if($r->status === 'completed', 403);
            if ($r->status === $status) {
                return;
            }
            if ($status === 'approved' && (! $program->available() || $r->intern->status !== 'active' || $r->intern->role !== 'intern')) {
                throw ValidationException::withMessages(['assignment' => __('Program unavailable or full.')]);
            }
            if ($status === 'rejected' && ($r->supervisor_id || $r->attendance()->exists() || $r->reports()->exists()
                || $r->evaluation || $r->documents()->exists() || $r->meetings()->exists())) {
                throw ValidationException::withMessages(['assignment' => __('This assignment is in use.')]);
            }
            $r->update(['status' => $status]);
            AppNotification::notifyUser($r->intern_id, 'registration', $program->title.' · '.__($status));
        });

        return back()->with('success', __('Saved.'));
    }
}
