<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AppNotification;
use App\Models\Cohort;
use App\Models\Major;
use App\Models\Registration;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $visible = Role::assignableBy($request->user()->role);
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'role' => ['nullable', Rule::in($visible)],
            'status' => 'nullable|in:active,inactive,pending,rejected',
        ]);
        $q = $filters['q'] ?? null;

        // The all-accounts page opens with a count per role and the accounts awaiting approval.
        $summary = ($filters['role'] ?? null) ? null : User::whereIn('role', $visible)
            ->selectRaw("role, sum(case when status = 'pending' then 1 else 0 end) as pending, count(*) as total")
            ->groupBy('role')->get()->keyBy('role')->toBase();

        return view('users.index', [
            'summary' => $summary,
            'roles' => $visible,
            'role' => $filters['role'] ?? null,
            'users' => User::query()->with(['majorRecord', 'cohort', 'department'])
                ->when(($filters['role'] ?? null) === 'supervisor', fn ($x) => $x->withCount(['supervisedPlacements as load' => fn ($q) => $q->active()]))
                ->whereIn('role', $visible)
                ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%")))
                // The Administrators page lists every administrator, Super Admins included where visible.
                ->when($filters['role'] ?? null, fn ($x, $role) => $x->whereIn('role', $role === 'admin' ? array_intersect(['admin', 'super_admin'], $visible) : [$role]))
                ->when($filters['status'] ?? null, fn ($x, $status) => $x->where('status', $status))
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $role = in_array($request->query('role'), Role::assignableBy($request->user()->role), true) ? $request->query('role') : null;

        return view('users.form', ['user' => new User(['role' => $role, 'status' => 'active'])] + $this->academicOptions());
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($request->user()->canManageAccount($user), 403);

        return view('users.form', compact('user') + $this->academicOptions());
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

        return redirect()->route('users.index', ['role' => $user->role])->with('success', __('User created.'));
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($request->user()->canManageAccount($user), 403);
        $placements = Registration::with(['program.company', 'intern', 'supervisor'])
            ->where(fn ($q) => $q->where('intern_id', $user->id)->orWhere('supervisor_id', $user->id))
            ->latest('id')->get();

        return view('users.show', compact('user', 'placements'));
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

        return redirect()->route('users.show', $user)->with('success', __('User updated.'));
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()) || ! auth()->user()->canManageAccount($user), 403);
        $placed = Registration::whereIn('status', [...Registration::PLACED, 'cancelled'])
            ->where(fn ($q) => $q->where('intern_id', $user->id)->orWhere('supervisor_id', $user->id))->exists();
        if ($placed || SupervisorAssignment::where('supervisor_id', $user->id)->exists()) {
            return back()->withErrors(['user' => __('This assignment is in use.')]);
        }
        // The account is soft-deleted so the Super Admin can restore it; its files are kept until it is purged.
        DB::transaction(function () use ($user) {
            Registration::where('intern_id', $user->id)->whereIn('status', Registration::OPEN)->update([
                'status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => auth()->id(), 'cancelled_reason' => __('Account deleted'),
            ]);
            $user->tokens()->delete();
            $user->delete();
        });

        return redirect()->route('users.index', ['role' => $user->role])->with('success', __('User deleted.'));
    }

    private function academicOptions(): array
    {
        return [
            'majors' => Major::with('department')->get()->sortBy(fn ($m) => $m->department->name.' '.$m->name),
            'cohorts' => Cohort::orderByDesc('academic_year')->orderBy('major')->orderBy('batch')->get(),
        ];
    }

    private function validated(Request $r, ?User $user = null): array
    {
        $data = $r->validate([
            'avatar' => 'nullable|image|max:2048',
            'name' => 'required|string|max:180',
            'email' => ['required', 'email', 'max:180', Rule::unique('users')->ignore($user)],
            'phone' => 'nullable|string|max:40',
            'role' => ['required', Rule::in(Role::assignableBy($r->user()->role))],
            'password' => 'nullable|string|min:8',
            'student_id' => ['nullable', 'string', 'max:40', Rule::unique('users')->ignore($user)],
            'major_id' => 'nullable|integer|exists:majors,id',
            'cohort_id' => 'nullable|integer|exists:cohorts,id',
        ]);
        // Academic details apply to students only; a student in a group takes the group's major.
        if ($data['role'] !== Role::Student->value) {
            $data = array_merge($data, ['student_id' => null, 'major_id' => null, 'cohort_id' => null, 'department_id' => null]);
        } elseif (! empty($data['cohort_id'])) {
            $data['major_id'] = Cohort::find($data['cohort_id'])->major_id ?? $data['major_id'] ?? null;
        }
        if (empty($data['major_id'])) {
            $data['department_id'] = null;
        }

        return $data;
    }
}
