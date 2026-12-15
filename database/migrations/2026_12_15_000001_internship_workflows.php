<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cohorts', function (Blueprint $t) {
            $t->id();
            foreach (['academic_year', 'semester', 'department', 'major', 'batch'] as $column) {
                $t->string($column, 90);
            }
            $t->unique(['academic_year', 'semester', 'department', 'major', 'batch'], 'cohort_details');
            $t->timestamps();
        });
        Schema::table('registrations', function (Blueprint $t) {
            $t->foreignId('cohort_id')->nullable()->constrained()->restrictOnDelete();
            $t->dateTime('completed_at')->nullable();
        });
        foreach (['meetings', 'reports', 'evaluations'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->foreignId('registration_id')->nullable()->constrained()->restrictOnDelete();
                if ($table === 'meetings') {
                    $t->string('kind', 20)->default('meeting');
                }
                if ($table === 'evaluations') {
                    $t->decimal('technical', 2, 1)->nullable();
                }
                if ($table === 'reports') {
                    $t->text('feedback')->nullable();
                }
            });
        }
        // Only attach legacy reports where both the intern and company identify one placement.
        DB::table('reports')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $ids = DB::table('registrations')->join('programs', 'programs.id', '=', 'registrations.program_id')
                    ->where('intern_id', $row->intern_id)->where('company_id', $row->company_id)
                    ->whereIn('registrations.status', ['approved', 'completed'])->limit(2)->pluck('registrations.id');
                if ($ids->count() === 1) {
                    DB::table('reports')->where('id', $row->id)->update(['registration_id' => $ids->first()]);
                }
            }
        });
        Schema::table('messages', fn (Blueprint $t) => $t->foreignId('to_user_id')->nullable()->constrained('users')->cascadeOnDelete());
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->constrained()->restrictOnDelete();
            $t->date('work_date');
            $t->dateTime('checked_in');
            $t->dateTime('checked_out')->nullable();
            $t->string('method', 12);
            $t->unique(['registration_id', 'work_date']);
            $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->constrained()->restrictOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('kind', 30);
            $t->string('name');
            $t->string('path');
            $t->timestamps();
        });
        Schema::create('certificates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->unique()->constrained()->restrictOnDelete();
            $t->uuid('serial')->unique();
            $t->json('details');
            $t->timestamps();
        });
        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor_id')->nullable()->index();
            $t->string('action', 50);
            $t->string('subject', 60);
            $t->string('reference', 100);
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['activities', 'certificates', 'documents', 'attendances'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('messages', fn (Blueprint $t) => $t->dropConstrainedForeignId('to_user_id'));
        foreach (['reports' => 'feedback', 'meetings' => 'kind', 'evaluations' => 'technical'] as $table => $column) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->dropConstrainedForeignId('registration_id');
                $t->dropColumn($column);
            });
        }
        Schema::table('registrations', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cohort_id');
            $t->dropColumn('completed_at');
        });
        Schema::dropIfExists('cohorts');
    }
};
