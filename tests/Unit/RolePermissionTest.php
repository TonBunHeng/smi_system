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
        $this->assertFalse($access['settings']['view']);
    }
}
