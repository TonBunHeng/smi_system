<?php

namespace App\Http\Middleware;

use App\Models\RolePermission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $module, ?string $action = null): Response
    {
        $action ??= match ($request->route()->getActionMethod()) {
            'index', 'show', 'export' => 'view',
            'create', 'store' => 'create',
            'edit', 'update', 'suspend', 'approve', 'reject', 'add', 'remove', 'review', 'cancel', 'complete' => 'edit',
            'destroy', 'reset' => 'delete',
            default => abort(403),
        };

        $permissions = RolePermission::matrix($request->user()->role);
        abort_unless($permissions[$module][$action] ?? false, 403);

        if (! $request->is('api/*')) {
            view()->share('permissions', $permissions);
            view()->share('access', $permissions[$module]);
        }

        return $next($request);
    }
}
