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
        return array_key_exists($r->input('role', $r->query('role')), RolePermission::ROLES) ? $r->input('role', $r->query('role')) : 'supervisor';
    }

    public function index(Request $request): View
    {
        $role = $this->role($request);

        return view('permissions.index', ['role' => $role, 'matrix' => RolePermission::matrix($role)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $role = $this->role($request);
        $perm = $request->input('perm', []);
        foreach (array_keys(RolePermission::MODULES) as $m) {
            RolePermission::updateOrCreate(['role' => $role, 'module' => $m], [
                'can_view' => isset($perm[$m]['view']), 'can_create' => isset($perm[$m]['create']),
                'can_edit' => isset($perm[$m]['edit']), 'can_delete' => isset($perm[$m]['delete'])]);
        }

        return redirect()->route('permissions.index', ['role' => $role])->with('success', 'Permissions saved.');
    }
}
