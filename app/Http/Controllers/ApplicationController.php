<?php
namespace App\Http\Controllers;
use App\Models\{AppNotification,Registration};
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ApplicationController extends Controller
{
    /** Internship applications sent from the mobile app: tabs pending / approved / rejected */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['approved', 'rejected']) ? $request->query('tab') : 'pending';
        $rows = Registration::with(['intern', 'program.company'])->where('status', $tab)->latest()->get();
        return view('applications.index', compact('rows', 'tab'));
    }

    public function approve(Registration $registration): RedirectResponse { return $this->decide($registration, 'approved', 'ត្រូវបានអនុម័ត'); }
    public function reject(Registration $registration): RedirectResponse { return $this->decide($registration, 'rejected', 'ត្រូវបានបដិសេធ'); }

    private function decide(Registration $r, string $status, string $label): RedirectResponse
    {
        $r->update(['status' => $status]);
        AppNotification::notifyUser($r->intern_id, 'registration', 'ពាក្យស្នើ ' . ($r->program?->title ?? '') . ' ' . $label);
        return back()->with('success', 'Application updated.');
    }
}
