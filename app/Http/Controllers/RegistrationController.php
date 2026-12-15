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
    /** Web sign-up states shown as tabs, mapped to the account status. */
    private const TABS = ['pending' => 'pending', 'approved' => 'active', 'rejected' => 'rejected'];

    /** Account registration requests from students and supervisors. */
    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'pending';
        $q = trim((string) $request->query('q', ''));
        $role = in_array($request->query('role'), ['intern', 'supervisor'], true) ? $request->query('role') : null;
        $people = fn () => User::whereIn('role', ['intern', 'supervisor'])->when($role, fn ($x) => $x->where('role', $role));
        $counts = $people()->whereIn('status', self::TABS)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('registrations.index', [
            'tab' => $tab,
            'counts' => collect(self::TABS)->map(fn ($status) => (int) ($counts[$status] ?? 0)),
            'users' => $people()->with(['cohort', 'majorRecord'])->where('status', self::TABS[$tab])
                ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%")))
                ->when($tab === 'pending', fn ($x) => $x->oldest(), fn ($x) => $x->latest())
                ->paginate(25)->withQueryString(),
            'canViewUsers' => $request->user()->hasPermission('users'),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        abort_if($user->isAdministrator(), 403);
        if (! in_array($user->status, ['pending', 'rejected'], true)) {
            return back()->withErrors(['user' => __('Only pending or rejected registrations can be approved.')]);
        }
        $user->update(['status' => 'active']);
        AppNotification::notifyUser($user->id, 'registration', __('Account approved.'));
        AppNotification::notify('registration', __(':name\'s registration was approved.', ['name' => $user->name]));

        return back()->with('success', __('Registration approved: :name', ['name' => $user->name]));
    }

    public function reject(User $user): RedirectResponse
    {
        abort_if($user->isAdministrator(), 403);
        if ($user->status !== 'pending') {
            return back()->withErrors(['user' => __('Only pending registrations can be rejected. Suspend active accounts from the account page.')]);
        }
        $user->update(['status' => 'rejected']);

        return back()->with('success', __('Registration rejected: :name', ['name' => $user->name]));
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
