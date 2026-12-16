<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudentWorkflow;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Sign in with an email address or a student ID. The mobile app is for students and supervisors;
     * administrators use the web system. The response's user.role tells the app which area to open.
     */
    public function login(Request $r): JsonResponse
    {
        $d = $r->validate(['login' => 'required|string', 'password' => 'required|string', 'device_name' => 'nullable|string|max:60']);
        $u = User::where('email', $d['login'])->orWhere('student_id', $d['login'])->first();
        if (! $u || ! Hash::check($d['password'], $u->password)) {
            return response()->json(['message' => __('The email, student ID or password is incorrect.'), 'code' => 'invalid_credentials'], 422);
        }
        if (! in_array($u->role, Role::operational(), true)) {
            return response()->json(['message' => __('This app is for students and supervisors. Administrators use the web system.'), 'code' => 'role_not_allowed'], 403);
        }
        if ($u->status === 'pending') {
            return response()->json(['message' => __('Your account is waiting for approval by the internship office.'), 'code' => 'account_pending'], 403);
        }
        if ($u->status !== 'active') {
            return response()->json(['message' => __('Your account is not active. Contact the internship office.'), 'code' => 'account_inactive'], 403);
        }
        $u->update(['last_login_at' => now()]);

        return response()->json(['token' => $u->createToken($d['device_name'] ?? 'android')->plainTextToken, 'user' => $this->user($u)]);
    }

    /** New student accounts start as pending until an administrator approves them. */
    public function register(Request $r): JsonResponse
    {
        app(StudentWorkflow::class)->register($r);

        return response()->json(['message' => __('Registration received. Wait for the internship office to approve your account.')], 201);
    }

    public function logout(Request $r): JsonResponse
    {
        $r->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'ok']);
    }

    /** The signed-in account, as returned at login. */
    public function me(Request $r): JsonResponse
    {
        return response()->json(['user' => $this->user($r->user())]);
    }

    /** Changing the password signs out every other device and web session; this device stays signed in. */
    public function password(Request $r): JsonResponse
    {
        $r->validate([
            'current_password' => 'required|current_password:sanctum',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);
        $user = $r->user();
        $user->forceFill(['password' => $r->input('password'), 'remember_token' => Str::random(60)])->save();
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        }

        return response()->json(['message' => __('Password updated.')]);
    }

    /** id, name, email and student_id are kept for the app versions already installed. */
    private function user(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'student_id' => $u->student_id,
            'role' => ApiFormat::role($u->role), 'avatar_url' => ApiFormat::avatar($u)];
    }
}
