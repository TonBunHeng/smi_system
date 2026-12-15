<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Academic years, departments and majors as records (they were free text in
 * cohorts and users.major). Cohorts and students link to them; the text
 * columns stay so existing reports and the mobile API keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $t) {
            $t->id();
            $t->string('name', 90)->unique();
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->boolean('is_current')->default(false)->index();
            $t->timestamps();
        });
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->nullable()->unique();
            $t->string('name', 90)->unique();
            $t->timestamps();
        });
        Schema::create('majors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->restrictOnDelete();
            $t->string('code', 20)->nullable()->unique();
            $t->string('name', 90);
            $t->unique(['department_id', 'name']);
            $t->timestamps();
        });
        Schema::table('cohorts', function (Blueprint $t) {
            $t->foreignId('academic_year_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('major_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('major_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('cohort_id')->nullable()->constrained()->restrictOnDelete();
        });

        $this->backfill();
    }

    /** Create records from the existing text and link cohorts and students where the match is unambiguous. */
    private function backfill(): void
    {
        $now = now();
        $id = function (string $table, array $match, array $extra = []) use ($now) {
            $existing = DB::table($table)->where($match)->value('id');

            return $existing ?? DB::table($table)->insertGetId($match + $extra + ['created_at' => $now, 'updated_at' => $now]);
        };

        foreach (DB::table('cohorts')->orderBy('id')->get() as $cohort) {
            $year = $id('academic_years', ['name' => trim($cohort->academic_year)]);
            $department = $id('departments', ['name' => trim($cohort->department)]);
            $major = $id('majors', ['department_id' => $department, 'name' => trim($cohort->major)]);
            DB::table('cohorts')->where('id', $cohort->id)->update(['academic_year_id' => $year, 'department_id' => $department, 'major_id' => $major]);
        }

        // The latest academic year by name (e.g. 2026-2027) becomes the current one.
        if (! DB::table('academic_years')->where('is_current', true)->exists()) {
            $latest = DB::table('academic_years')->orderByDesc('name')->value('id');
            $latest && DB::table('academic_years')->where('id', $latest)->update(['is_current' => true]);
        }

        // Students: link a major only when exactly one major has that name.
        foreach (DB::table('users')->where('role', 'intern')->whereNotNull('major')->where('major', '!=', '')->get(['id', 'major']) as $student) {
            $majors = DB::table('majors')->where('name', trim($student->major))->limit(2)->get(['id', 'department_id']);
            if ($majors->count() === 1) {
                DB::table('users')->where('id', $student->id)->update(['major_id' => $majors[0]->id, 'department_id' => $majors[0]->department_id]);
            }
        }

        // Students whose approved or completed placements all share one cohort join that cohort.
        $cohorts = DB::table('registrations')->whereNotNull('cohort_id')->whereIn('status', ['approved', 'completed'])
            ->select('intern_id', 'cohort_id')->distinct()->get()->groupBy('intern_id');
        foreach ($cohorts as $studentId => $rows) {
            if ($rows->count() === 1) {
                DB::table('users')->where('id', $studentId)->whereNull('cohort_id')->update(['cohort_id' => $rows[0]->cohort_id]);
                // A student without a major takes the major of the cohort they joined.
                $cohort = DB::table('cohorts')->where('id', $rows[0]->cohort_id)->first();
                if ($cohort?->major_id) {
                    DB::table('users')->where('id', $studentId)->whereNull('major_id')
                        ->update(['major_id' => $cohort->major_id, 'department_id' => $cohort->department_id]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cohort_id');
            $t->dropConstrainedForeignId('major_id');
            $t->dropConstrainedForeignId('department_id');
        });
        Schema::table('cohorts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('major_id');
            $t->dropConstrainedForeignId('department_id');
            $t->dropConstrainedForeignId('academic_year_id');
        });
        Schema::dropIfExists('majors');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('academic_years');
    }
};
