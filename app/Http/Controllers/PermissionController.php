<?php

namespace App\Http\Controllers;

use App\Models\RolePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionController extends Controller
{
    private function role(Request $r): string
    {
        $role = $r->input('role', $r->query('role'));

        return is_string($role) && array_key_exists($role, RolePermission::ROLES) ? $role : 'supervisor';
    }

    public function index(Request $request): View
    {
        $role = $this->role($request);
        $matrix = RolePermission::matrix($role);

        return view('permissions.index', [
            'role' => $role,
            'matrix' => $matrix,
            'saved' => RolePermission::where('role', $role)->exists(),
            'visible' => collect($matrix)->filter(fn ($actions) => $actions['view'])->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $role = $this->role($request);
        $perm = $request->input('perm', []);
        foreach (array_keys(RolePermission::MODULES) as $m) {
            $create = isset($perm[$m]['create']);
            $edit = isset($perm[$m]['edit']);
            $delete = isset($perm[$m]['delete']);
            // Every other action works through the module's pages, so it needs view.
            RolePermission::updateOrCreate(['role' => $role, 'module' => $m], [
                'can_view' => isset($perm[$m]['view']) || $create || $edit || $delete,
                'can_create' => $create, 'can_edit' => $edit, 'can_delete' => $delete]);
        }

        return redirect()->route('permissions.index', ['role' => $role])
            ->with('success', __('Permissions saved for :role.', ['role' => __(RolePermission::ROLES[$role])]));
    }
}
