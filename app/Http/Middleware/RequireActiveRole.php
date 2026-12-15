<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows active users with one of the given roles. A Super Admin passes
 * wherever "admin" is allowed; "super_admin" alone restricts a route to them.
 */
class RequireActiveRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $role = $user?->role;
        $allowed = in_array($role, $roles, true)
            || ($role === Role::SuperAdmin->value && in_array(Role::Admin->value, $roles, true));
        abort_unless($allowed && $user->isActive(), 403);

        return $next($request);
    }
}
