<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows active users with one of the given roles. A Super Admin passes
 * wherever "admin" is allowed; "super_admin" alone restricts a route to them.
 *
 * An app token of an account that was deactivated or suspended is revoked here and answered with 401, so the
 * mobile app signs out and explains why instead of failing every request with 403.
 */
class RequireActiveRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if ($user && ! $user->isActive() && $request->user()?->currentAccessToken() instanceof PersonalAccessToken) {
            $user->tokens()->delete();

            return response()->json(['message' => __('Your account is not active. Contact the internship office.'), 'code' => 'account_inactive'], 401);
        }
        $role = $user?->role;
        $allowed = in_array($role, $roles, true)
            || ($role === Role::SuperAdmin->value && in_array(Role::Admin->value, $roles, true));
        abort_unless($allowed && $user->isActive(), 403);

        return $next($request);
    }
}
