<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StudentWorkflow;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function register(Request $request)
    {
        app(StudentWorkflow::class)->register($request);

        return redirect()->route('portal.login')->with('success', __('Registration received. Please wait for admin approval.'));
    }

    public function forgot(Request $request)
    {
        $email = $request->validate(['email' => 'required|email']);
        Password::sendResetLink($email);

        return back()->with('success', __('If the account exists, a reset link will be sent.'));
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => 'required|string|min:8|confirmed']);
        $loginRoute = 'login';
        $result = Password::reset($data, function (User $user, string $password) use (&$loginRoute) {
            if (! $user->isAdministrator()) {
                $loginRoute = 'portal.login';
            }
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            event(new PasswordReset($user));
        });

        return $result === Password::PASSWORD_RESET
            ? redirect()->route($loginRoute)->with('success', __('Password updated.'))
            : back()->withErrors(['email' => __($result)]);
    }

    public function verify(Request $request, User $id, string $hash)
    {
        abort_unless(hash_equals(sha1($id->getEmailForVerification()), $hash), 403);
        if (! $id->hasVerifiedEmail() && $id->markEmailAsVerified()) {
            event(new Verified($id));
        }

        return redirect($request->user() ? '/' : ($id->isAdministrator() ? '/login' : '/portal/login'))->with('success', __('Email verified.'));
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return back()->with('success', __('Email verified.'));
        }

        // One link a minute per account, with a clear message instead of a 429 page.
        $key = 'verification-link:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->with('verification_sent', true)->withErrors([
                'email' => __('A link was just sent. You can ask for another in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
        RateLimiter::hit($key, 60);
        $user->sendEmailVerificationNotification();

        return back()->with('verification_sent', true)->with('success', __('Check your email for a verification link.'));
    }

    public function preferences(Request $request)
    {
        $prefs = $request->validate(['language' => 'sometimes|in:km,en']);
        $request->session()->put($prefs);

        return back();
    }
}
