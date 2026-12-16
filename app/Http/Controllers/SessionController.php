<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $portal = $request->routeIs('portal.signin');
        $roles = $portal ? Role::operational() : Role::administrators();
        if (! Auth::attempt($credentials + ['role' => $roles, 'status' => 'active'])) {
            // Right password on the wrong sign-in page: send the person to their own page.
            $otherRoles = $portal ? Role::administrators() : Role::operational();
            if (Auth::validate($credentials + ['role' => $otherRoles, 'status' => 'active'])) {
                return redirect()->route($portal ? 'login' : 'portal.login')
                    ->withInput($request->only('email'))
                    ->with('notice', $portal
                        ? __('Administrator accounts sign in on this page. Enter your password again.')
                        : __('Student and supervisor accounts sign in on this page. Enter your password again.'));
            }
            throw ValidationException::withMessages([
                'email' => __('Sign-in failed. Check your email, password and account approval.'),
            ]);
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();

        if ($portal && ! str_contains((string) $request->session()->get('url.intended'), '/attendance/')) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $loginRoute = $request->user()->isAdministrator() ? 'login' : 'portal.login';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute);
    }
}
