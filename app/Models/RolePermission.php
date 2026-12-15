<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    protected $fillable = ['role', 'module', 'can_view', 'can_create', 'can_edit', 'can_delete'];

    protected function casts(): array
    {
        return ['can_view' => 'bool', 'can_create' => 'bool', 'can_edit' => 'bool', 'can_delete' => 'bool'];
    }

    public const ROLES = ['admin' => 'Admin', 'supervisor' => 'Supervisor', 'intern' => 'Intern'];

    public const ACTIONS = ['view' => 'មើល', 'create' => 'បន្ថែម', 'edit' => 'កែសម្រួល', 'delete' => 'លុប'];

    public const MODULES = ['users' => 'អ្នកប្រើប្រាស់', 'companies' => 'ក្រុមហ៊ុន/ស្ថាប័ន', 'registrations' => 'ការចុះឈ្មោះ',
        'programs' => 'កម្មវិធីកម្មសិក្សា', 'reports' => 'របាយការណ៍', 'settings' => 'ការកំណត់'];

    /** Defaults used until a role is saved for the first time. [view, create, edit, delete] */
    public static function defaults(string $role): array
    {
        $d = [
            'admin' => array_fill_keys(array_keys(self::MODULES), [1, 1, 1, 1]),
            'supervisor' => ['users' => [1, 0, 0, 0], 'companies' => [1, 1, 1, 0], 'registrations' => [1, 1, 1, 0], 'programs' => [1, 1, 1, 1], 'reports' => [1, 1, 1, 0], 'settings' => [0, 0, 0, 0]],
            'intern' => ['users' => [0, 0, 0, 0], 'companies' => [1, 0, 0, 0], 'registrations' => [1, 1, 0, 0], 'programs' => [1, 0, 0, 0], 'reports' => [1, 1, 1, 0], 'settings' => [0, 0, 0, 0]],
        ][$role] ?? [];

        return collect(self::MODULES)->map(fn ($l, $m) => array_combine(array_keys(self::ACTIONS), array_map('boolval', $d[$m] ?? [0, 0, 0, 0])))->all();
    }

    /** [module => [view,create,edit,delete => bool]] for a role. */
    public static function matrix(string $role): array
    {
        $rows = static::where('role', $role)->get()->keyBy('module');
        if ($rows->isEmpty()) {
            return self::defaults($role);
        }

        return collect(self::MODULES)->map(fn ($l, $m) => [
            'view' => (bool) ($rows[$m]->can_view ?? false), 'create' => (bool) ($rows[$m]->can_create ?? false),
            'edit' => (bool) ($rows[$m]->can_edit ?? false), 'delete' => (bool) ($rows[$m]->can_delete ?? false)])->all();
    }

    public static function allows(string $role, string $module, string $action): bool
    {
        return self::matrix($role)[$module][$action] ?? false;
    }
}
