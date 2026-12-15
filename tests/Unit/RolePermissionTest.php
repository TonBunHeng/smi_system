<?php

namespace Tests\Unit;

use App\Models\RolePermission;
use PHPUnit\Framework\TestCase;

class RolePermissionTest extends TestCase
{
    public function test_intern_defaults_support_the_mobile_workflow(): void
    {
        $access = RolePermission::defaults('intern');

        $this->assertTrue($access['programs']['view']);
        $this->assertTrue($access['registrations']['create']);
        $this->assertFalse($access['registrations']['edit']);
        $this->assertTrue($access['reports']['edit']);
        $this->assertTrue($access['attendance']['create']);
        $this->assertFalse($access['activity']['view']);
        $this->assertArrayNotHasKey('settings', $access);
    }

    public function test_admins_start_with_every_module_and_supervisors_cannot_import(): void
    {
        $this->assertSame(count(RolePermission::MODULES), count(array_filter(RolePermission::defaults('admin'), fn ($a) => ! in_array(false, $a, true))));
        $this->assertFalse(RolePermission::defaults('supervisor')['imports']['view']);
        $this->assertTrue(RolePermission::defaults('supervisor')['reports']['edit']);
    }
}
