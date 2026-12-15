<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;

/**
 * Role × module permission matrix. Super Admins bypass it; the Super Admin
 * configures it for admins, supervisors and students. Modules without a saved
 * row fall back to the defaults below, so new modules work on existing data.
 */
class RolePermission extends Model
{
    protected $fillable = ['role', 'module', 'can_view', 'can_create', 'can_edit', 'can_delete'];

    protected function casts(): array
    {
        return ['can_view' => 'bool', 'can_create' => 'bool', 'can_edit' => 'bool', 'can_delete' => 'bool'];
    }

    /** Roles whose permissions can be configured. */
    public const ROLES = ['admin' => 'Admin', 'supervisor' => 'Supervisor', 'intern' => 'Student'];

    public const ACTIONS = ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'];

    public const MODULES = [
        'users' => 'Students & supervisors',
        'academics' => 'Academic management',
        'companies' => 'Companies',
        'programs' => 'Internship programs',
        'registrations' => 'Applications & placements',
        'attendance' => 'Attendance',
        'schedule' => 'Internship schedule',
        'reports' => 'Weekly & final reports',
        'evaluations' => 'Evaluations',
        'documents' => 'Documents',
        'certificates' => 'Certificates',
        'communication' => 'Messages & announcements',
        'analytics' => 'Reports & analytics',
        'imports' => 'Excel / CSV import',
        'activity' => 'Activity logs',
    ];

    protected static function booted(): void
    {
        $forget = fn (self $row) => app()->forgetInstance('iis.permissions.'.$row->role);
        static::saved($forget);
        static::deleted($forget);
    }

    /** [view, create, edit, delete] for each role until the Super Admin saves the role. */
    private const DEFAULTS = [
        'admin' => [],
        'supervisor' => [
            'users' => [1, 0, 0, 0], 'companies' => [1, 1, 1, 0], 'programs' => [1, 1, 1, 1], 'registrations' => [1, 1, 1, 0],
            'attendance' => [1, 1, 1, 0], 'schedule' => [1, 1, 1, 1], 'reports' => [1, 1, 1, 0], 'evaluations' => [1, 1, 1, 0],
            'documents' => [1, 1, 1, 1], 'certificates' => [1, 0, 0, 0], 'communication' => [1, 1, 0, 0], 'analytics' => [1, 0, 0, 0],
        ],
        'intern' => [
            'companies' => [1, 0, 0, 0], 'programs' => [1, 0, 0, 0], 'registrations' => [1, 1, 0, 0], 'attendance' => [1, 1, 0, 0],
            'schedule' => [1, 0, 0, 0], 'reports' => [1, 1, 1, 0], 'evaluations' => [1, 0, 0, 0], 'documents' => [1, 1, 0, 1],
            'certificates' => [1, 0, 0, 0], 'communication' => [1, 1, 0, 0],
        ],
    ];

    public static function defaults(string $role): array
    {
        $grants = self::DEFAULTS[$role] ?? null;

        return collect(self::MODULES)->map(function ($label, $module) use ($grants) {
            // Admins start with full access to every module.
            $flags = $grants === [] ? [1, 1, 1, 1] : ($grants[$module] ?? [0, 0, 0, 0]);

            return array_combine(array_keys(self::ACTIONS), array_map('boolval', $flags));
        })->all();
    }

    /** [module => [view, create, edit, delete => bool]] for a role. */
    public static function matrix(string $role): array
    {
        if ($role === Role::SuperAdmin->value) {
            return collect(self::MODULES)->map(fn () => array_fill_keys(array_keys(self::ACTIONS), true))->all();
        }
        // Read once per request; saving or deleting a row clears it.
        $key = 'iis.permissions.'.$role;
        if (! app()->bound($key)) {
            app()->instance($key, static::where('role', $role)->get()->keyBy('module'));
        }
        $rows = app($key);

        return collect(self::defaults($role))->map(fn ($default, $module) => isset($rows[$module]) ? [
            'view' => $rows[$module]->can_view, 'create' => $rows[$module]->can_create,
            'edit' => $rows[$module]->can_edit, 'delete' => $rows[$module]->can_delete,
        ] : $default)->all();
    }

    public static function allows(string $role, string $module, string $action): bool
    {
        return self::matrix($role)[$module][$action] ?? false;
    }
}
