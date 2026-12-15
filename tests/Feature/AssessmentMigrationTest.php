<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Runs without a wrapping transaction, as `php artisan migrate` does (see AcademicMigrationTest). */
class AssessmentMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_existing_evaluations_keep_their_grade_and_get_scores(): void
    {
        $migration = require database_path('migrations/2026_12_16_000005_assessment.php');
        $migration->down();
        $placement = DB::table('registrations')->first();
        DB::table('evaluations')->insert(['registration_id' => $placement->id, 'intern_id' => $placement->intern_id, 'professionalism' => 4, 'communication' => 3, 'technical' => 5,
            'notes' => 'Old', 'evaluated_at' => '2026-11-01', 'created_at' => now(), 'updated_at' => now()]);

        $migration->up();
        $this->assertSame(3, DB::table('evaluation_criteria')->count());
        $this->assertSame(3, DB::table('evaluation_scores')->count());
        $this->assertEquals(80, DB::table('evaluations')->value('grade'));
        $this->assertSame(80.0, Evaluation::firstOrFail()->grade);
    }
}
