<?php

namespace App\Enums;

/**
 * User roles. The student role keeps the stored value "intern" so that the
 * mobile API, existing tokens and data stay compatible; it is shown as Student.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Student = 'intern';

    public function label(): string
    {
        return __(match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Supervisor => 'Supervisor',
            self::Student => 'Student',
        });
    }

    /** Roles that sign in to the administration panel. */
    public static function administrators(): array
    {
        return [self::SuperAdmin->value, self::Admin->value];
    }

    /** Roles that sign in to the student and supervisor portal. */
    public static function operational(): array
    {
        return [self::Supervisor->value, self::Student->value];
    }

    /** Roles a user may assign to accounts they manage. */
    public static function assignableBy(?string $actorRole): array
    {
        return $actorRole === self::SuperAdmin->value
            ? array_column(self::cases(), 'value')
            : self::operational();
    }

    public static function labelFor(?string $role): string
    {
        return self::tryFrom((string) $role)?->label() ?? (string) $role;
    }
}
