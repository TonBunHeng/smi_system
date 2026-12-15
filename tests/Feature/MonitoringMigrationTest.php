<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Runs without a wrapping transaction, as `php artisan migrate` does (see AcademicMigrationTest). */
class MonitoringMigrationTest extends TestCase
{
    use DatabaseMigrations;

    protected bool $seed = true;

    public function test_existing_report_feedback_becomes_the_first_thread_entry(): void
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Runs the migration against in-memory SQLite.');
        }
        $migration = require database_path('migrations/2026_12_16_000004_monitoring.php');
        $migration->down();
        DB::table('reports')->where('type', 'final')->update(['feedback' => 'Well documented']);
        $attendance = DB::table('attendances')->count();

        $migration->up();
        $entry = DB::table('report_feedback')->first();
        $this->assertSame(1, DB::table('report_feedback')->count());
        $this->assertSame('Well documented', $entry->comment);
        $this->assertSame('approved', $entry->decision);
        $this->assertSame(DB::table('registrations')->value('supervisor_id'), $entry->author_id);
        $this->assertSame($attendance, DB::table('attendances')->count());
    }
}
