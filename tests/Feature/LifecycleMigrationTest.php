<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Runs without a wrapping transaction, as `php artisan migrate` does (see AcademicMigrationTest). */
class LifecycleMigrationTest extends TestCase
{
    use DatabaseMigrations;

    protected bool $seed = true;

    protected string $seeder = StarterSeeder::class;

    public function test_existing_placements_get_lifecycle_statuses_and_supervisor_history(): void
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Runs the migration against in-memory SQLite.');
        }
        $migration = require database_path('migrations/2026_12_16_000003_internship_lifecycle.php');
        $migration->down();
        $this->assertSame('approved', DB::table('registrations')->value('status'));

        $supervisor = User::where('role', 'supervisor')->firstOrFail();
        $student = User::create(['name' => 'Started', 'email' => 'started@example.com', 'password' => 'x', 'role' => 'intern', 'status' => 'active']);
        $other = User::create(['name' => 'Finished', 'email' => 'finished@example.com', 'password' => 'x', 'role' => 'intern', 'status' => 'active']);
        $started = DB::table('registrations')->insertGetId(['program_id' => 1, 'intern_id' => $student->id, 'supervisor_id' => $supervisor->id, 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
        $done = DB::table('registrations')->insertGetId(['program_id' => 1, 'intern_id' => $other->id, 'supervisor_id' => $supervisor->id, 'status' => 'completed', 'completed_at' => '2026-11-30 10:00:00', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('attendances')->insert(['registration_id' => $started, 'work_date' => '2026-12-01', 'checked_in' => '2026-12-01 01:30:00', 'method' => 'manual', 'created_at' => now(), 'updated_at' => now()]);
        $counts = fn () => collect(['registrations', 'attendances', 'reports'])->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
        $before = $counts();

        $migration->up();
        $this->assertSame($before, $counts(), 'Rebuilding tables on SQLite must not cascade deletes.');
        $status = DB::table('registrations')->pluck('status', 'id');
        $this->assertSame('assigned', $status[1]);
        $this->assertSame('in_progress', $status[$started]);
        $this->assertSame('completed', $status[$done]);
        $this->assertSame('2026-12-01 01:30:00', DB::table('registrations')->where('id', $started)->value('started_at'));
        $this->assertSame('2026-11-30 10:00:00', DB::table('registrations')->where('id', $done)->value('verified_at'));
        $this->assertSame(3, DB::table('supervisor_assignments')->count());
        $this->assertSame(2, DB::table('supervisor_assignments')->whereNull('ended_at')->count());
    }
}
