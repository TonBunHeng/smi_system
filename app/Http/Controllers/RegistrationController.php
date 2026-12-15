<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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

    public function approve(User $user): RedirectResponse
    {
        abort_if($user->isAdministrator(), 403);
        $user->update(['status' => 'active']);
        AppNotification::notifyUser($user->id, 'registration', __('Account approved.'));
        AppNotification::notify('registration', $user->name.' ត្រូវបានអនុម័តការចុះឈ្មោះ');

        return back()->with('success', 'Approved.');
    }

    public function reject(User $user): RedirectResponse
    {
        abort_if($user->isAdministrator(), 403);
        $user->update(['status' => 'rejected']);

        return back()->with('success', 'Rejected.');
    }

    public function show(Registration $registration): RedirectResponse
    {
        return redirect()->route('placements.show', $registration);
    }

    public function update(Request $r, Registration $registration): RedirectResponse
    {
        abort_if($registration->status === 'completed', 403);
        $registration->update($r->validate(['status' => 'prohibited', 'supervisor_id' => 'prohibited', 'notes' => 'nullable|string|max:3000']));

        return back();
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        // Only undecided or rejected applications without any records can be removed; everything else is history.
        abort_unless(in_array($registration->status, ['pending', 'under_review', 'rejected'], true), 403);
        abort_if($registration->supervisor_id || $registration->attendance()->exists() || $registration->reports()->exists(), 403);
        $registration->delete();

        return back();
    }
}
