<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AppNotification;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->string('q');
        $role = $request->string('role');
        $visible = Role::assignableBy($request->user()->role);

        return view('users.index', ['roles' => $visible, 'users' => User::query()
            ->whereIn('role', $visible)
            ->when($q->isNotEmpty(), fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%")))
            ->when($role->isNotEmpty(), fn ($x) => $x->where('role', $role))
            ->latest()->paginate(15)->withQueryString()]);
    }

    public function store(Request $r): RedirectResponse
    {
        $data = $this->validated($r);
        $data['password'] = $r->filled('password') ? $r->password : Str::random(12);
        $data['status'] = 'active';
        if ($r->hasFile('avatar')) {
            $data['avatar'] = $r->file('avatar')->store('avatars', 'public');
        }
        $user = User::create($data);
        AppNotification::notify('registration', __('Account created').' · '.$user->name.' · '.$user->role_label);
        if ($r->boolean('send_invite')) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return redirect()->route('users.index')->with('success', __('User created.'));
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($request->user()->canManageAccount($user), 403);
        $managed = Registration::where('supervisor_id', $user->id)->distinct()->count('intern_id');
        $activity = Registration::where('supervisor_id', $user->id)->orWhere('intern_id', $user->id)->count();
        $workDays = (int) $user->created_at->diffInWeekdays(now(), true);
        $recent = User::whereIn('role', ['supervisor', 'intern'])->latest()->first();
        $approved = User::where('status', 'active')->whereIn('role', ['intern', 'supervisor'])->where('updated_at', '>=', now()->subDays(7))->count();

        return view('users.show', compact('user', 'managed', 'activity', 'workDays', 'recent', 'approved'));
    }

    public function suspend(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()) || ! auth()->user()->canManageAccount($user), 403);
        if (! in_array($user->status, ['active', 'inactive'], true)) {
            return back()->withErrors(['user' => __('Review the account request first.')]);
        }
        $user->update(['status' => $user->isActive() ? 'inactive' : 'active']);

        return back()->with('success', __('User status updated.'));
    }

    public function update(Request $r, User $user): RedirectResponse
    {
        abort_unless($r->user()->canManageAccount($user), 403);
        $data = $this->validated($r, $user);
        if ($r->filled('password')) {
            $data['password'] = $r->password;
        } else {
            unset($data['password']);
        }
        // Pending and rejected requests keep their status until they are reviewed.
        if (in_array($user->status, ['active', 'inactive'], true)) {
            $data['status'] = $r->boolean('is_active') ? 'active' : 'inactive';
        }
        if ($user->is($r->user()) && ($data['role'] !== $user->role || ($data['status'] ?? 'active') !== 'active')) {
            return back()->withErrors(['role' => __('You cannot deactivate your own account or change your own role.')]);
        }
        if ($r->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $r->file('avatar')->store('avatars', 'public');
        }
        $user->update($data);

        return redirect()->route('users.index')->with('success', __('User updated.'));
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()) || ! auth()->user()->canManageAccount($user), 403);
        if (Registration::whereIn('status', ['approved', 'completed'])->where(fn ($q) => $q->where('intern_id', $user->id)->orWhere('supervisor_id', $user->id))->exists()) {
            return back()->withErrors(['user' => __('This assignment is in use.')]);
        }
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
        if ($user->cv_path) {
            Storage::disk('local')->delete($user->cv_path);
        }
        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('users.index')->with('success', __('User deleted.'));
    }

    private function validated(Request $r, ?User $user = null): array
    {
        return $r->validate([
            'avatar' => 'nullable|image|max:2048',
            'name' => 'required|string|max:180',
            'email' => 'required|email|unique:users,email'.($user ? ','.$user->id : ''),
            'phone' => 'nullable|string|max:40',
            'role' => ['required', Rule::in(Role::assignableBy($r->user()->role))],
            'password' => 'nullable|string|min:8',
        ]);
    }
}
