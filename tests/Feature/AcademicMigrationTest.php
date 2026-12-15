<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Runs without a wrapping transaction (DatabaseMigrations), as `php artisan migrate`
 * does, so SQLite can switch off foreign keys while it rebuilds tables.
 */
class AcademicMigrationTest extends TestCase
{
    use DatabaseMigrations;

    protected bool $seed = true;

    protected string $seeder = StarterSeeder::class;

    public function test_migration_links_existing_cohort_text_and_students(): void
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Runs the migration against in-memory SQLite.');
        }
        $migration = require database_path('migrations/2026_12_16_000002_academic_structure.php');
        $migration->down();
        $cohort = DB::table('cohorts')->insertGetId(['academic_year' => '2025-2026', 'semester' => '1', 'department' => 'IT', 'major' => 'Networking', 'batch' => 'A', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cohorts')->insert(['academic_year' => '2026-2027', 'semester' => '1', 'department' => 'IT', 'major' => 'Networking', 'batch' => 'B', 'created_at' => now(), 'updated_at' => now()]);
        $student = User::where('role', 'intern')->firstOrFail();
        DB::table('users')->where('id', $student->id)->update(['major' => 'Net. (old name)']);
        // Data as it was before the lifecycle statuses existed.
        Registration::where('intern_id', $student->id)->update(['cohort_id' => $cohort, 'status' => 'approved']);

        $migration->up();
        $this->assertSame(1, DB::table('registrations')->count(), 'Rebuilding tables on SQLite must not cascade deletes.');

        $this->assertSame(2, DB::table('academic_years')->count());
        $this->assertSame('2026-2027', DB::table('academic_years')->where('is_current', true)->value('name'));
        $this->assertSame(1, DB::table('departments')->count());
        $this->assertSame(1, DB::table('majors')->count());
        $this->assertSame(0, DB::table('cohorts')->whereNull('major_id')->count());
        $student = DB::table('users')->find($student->id);
        // The old major text matches no major, so the student takes the major of the cohort they joined.
        $this->assertSame((int) DB::table('cohorts')->where('id', $cohort)->value('major_id'), (int) $student->major_id);
        $this->assertSame($cohort, (int) $student->cohort_id);
    }
}
