<?php
namespace App\Http\Controllers;
use App\Models\{Registration,User};
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class RegistrationController extends Controller
{
    /** Account registration requests: tabs pending / approved / rejected */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['approved', 'rejected']) ? $request->query('tab') : 'pending';
        $status = ['pending' => 'pending', 'approved' => 'active', 'rejected' => 'rejected'][$tab];
        $users = User::whereIn('role', ['intern', 'supervisor'])->where('status', $status)->latest()->get();
        return view('registrations.index', compact('users', 'tab'));
    }

    public function approve(User $user): RedirectResponse { $user->update(['status' => 'active']); \App\Models\AppNotification::notify('registration', $user->name . ' ត្រូវបានអនុម័តការចុះឈ្មោះ'); return back()->with('success', 'Approved.'); }
    public function reject(User $user): RedirectResponse { $user->update(['status' => 'rejected']); return back()->with('success', 'Rejected.'); }

    public function show(Registration $registration): View { return view('generic.show', ['title' => 'Registration', 'item' => $registration->load(['program.company', 'intern', 'supervisor'])]); }
    public function update(Request $r, Registration $registration): RedirectResponse { $registration->update($r->validate(['status' => 'required|in:pending,approved,rejected,completed', 'supervisor_id' => 'nullable|exists:users,id', 'notes' => 'nullable|string'])); return back(); }
    public function destroy(Registration $registration): RedirectResponse { $registration->delete(); return back(); }
}
