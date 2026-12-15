<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment: configurable evaluation criteria, a score per criterion, and the grade stored with each
 * evaluation so that later changes to the criteria do not rewrite earlier results.
 */
return new class extends Migration
{
    private const LEGACY = [
        'professionalism' => ['Professionalism', 'Attendance, punctuality and conduct at work.'],
        'communication' => ['Communication', 'Clear spoken and written communication with the team.'],
        'technical' => ['Technical skills', 'Quality of the work and use of the skills of the field.'],
    ];

    public function up(): void
    {
        Schema::create('evaluation_criteria', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->nullable()->unique(); // the legacy evaluation column this criterion fills
            $t->string('name', 120)->unique();
            $t->text('description')->nullable();
            $t->decimal('max_score', 5, 1)->default(5);
            $t->unsignedSmallInteger('weight')->default(1);
            $t->boolean('active')->default(true)->index();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('evaluation_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('criterion_id')->constrained('evaluation_criteria')->restrictOnDelete();
            $t->decimal('score', 5, 1);
            $t->unique(['evaluation_id', 'criterion_id']);
        });
        Schema::table('evaluations', function (Blueprint $t) {
            $t->decimal('grade', 5, 1)->nullable()->after('technical');
        });

        $ids = [];
        $sort = 0;
        foreach (self::LEGACY as $key => [$name, $description]) {
            $ids[$key] = DB::table('evaluation_criteria')->insertGetId(['key' => $key, 'name' => $name, 'description' => $description,
                'max_score' => 5, 'weight' => 1, 'active' => true, 'sort' => ++$sort, 'created_at' => now(), 'updated_at' => now()]);
        }
        // Existing evaluations keep their grade (the average of the three scores out of 5, times 20).
        DB::table('evaluations')->orderBy('id')->each(function ($e) use ($ids) {
            $scores = array_filter(['professionalism' => $e->professionalism, 'communication' => $e->communication, 'technical' => $e->technical], fn ($v) => $v !== null);
            foreach ($scores as $key => $score) {
                DB::table('evaluation_scores')->insert(['evaluation_id' => $e->id, 'criterion_id' => $ids[$key], 'score' => $score]);
            }
            DB::table('evaluations')->where('id', $e->id)->update(['grade' => $scores ? round(array_sum($scores) / count($scores) * 20, 1) : null]);
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', fn (Blueprint $t) => $t->dropColumn('grade'));
        Schema::dropIfExists('evaluation_scores');
        Schema::dropIfExists('evaluation_criteria');
    }
};
