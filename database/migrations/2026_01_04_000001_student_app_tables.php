<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('student_id', 40)->nullable()->unique()->after('email');
            $t->date('birth_date')->nullable();
            $t->string('location')->nullable();
            $t->string('major')->nullable();
            $t->string('cv_path')->nullable();
            $t->string('cv_name')->nullable();
        });
        Schema::table('programs', fn (Blueprint $t) => $t->string('employment_type', 20)->default('full_time'));
        Schema::table('reports', function (Blueprint $t) {
            $t->string('type', 20)->default('weekly');
            $t->unsignedInteger('week_number')->nullable();
            $t->date('period_start')->nullable();
            $t->date('period_end')->nullable();
        });
        Schema::table('app_notifications', fn (Blueprint $t) => $t->foreignId('user_id')->nullable()->after('id')->index());

        Schema::create('meetings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('intern_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title', 180);
            $t->string('topic', 255)->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at')->nullable();
            $t->timestamps();
        });
        Schema::create('evaluations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('intern_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('professionalism', 2, 1);
            $t->decimal('communication', 2, 1);
            $t->text('notes')->nullable();
            $t->date('evaluated_at')->nullable();
            $t->timestamps();
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $t->text('body');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('meetings');
        Schema::table('app_notifications', function (Blueprint $t) {
            $t->dropIndex(['user_id']);
            $t->dropColumn('user_id');
        });
        Schema::table('reports', fn (Blueprint $t) => $t->dropColumn(['type', 'week_number', 'period_start', 'period_end']));
        Schema::table('programs', fn (Blueprint $t) => $t->dropColumn('employment_type'));
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['student_id']);
            $t->dropColumn(['student_id', 'birth_date', 'location', 'major', 'cv_path', 'cv_name']);
        });
    }
};
