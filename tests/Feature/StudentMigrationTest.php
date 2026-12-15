<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_schema_can_be_rolled_back_and_reapplied_on_sqlite(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            $this->markTestSkipped('This rollback check uses in-memory SQLite.');
        }

        $migration = require database_path('migrations/2026_01_04_000001_student_app_tables.php');
        // Later migrations index these columns; roll back in reverse order, as migrate:rollback does.
        $communication = require database_path('migrations/2026_12_16_000008_communication.php');
        $audit = require database_path('migrations/2026_12_16_000009_audit_and_indexes.php');
        $audit->down();
        $communication->down();
        $migration->down();
        $this->assertFalse(Schema::hasColumn('users', 'student_id'));
        $this->assertFalse(Schema::hasColumn('app_notifications', 'user_id'));
        $migration->up();
        $communication->up();
        $audit->up();
        $this->assertTrue(Schema::hasIndex('users', ['student_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('app_notifications', ['user_id']));
    }
}
