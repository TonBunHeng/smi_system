<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Internship lifecycle: richer registration statuses, review / verification / cancellation details,
 * supervisor assignment history, and restricted deletes so placements are never removed by a cascade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $t) {
            $t->string('status', 20)->default('pending')->change();
            $t->timestamp('reviewed_at')->nullable()->after('applied_at');
            $t->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            $t->timestamp('started_at')->nullable()->after('reviewed_by');
            $t->timestamp('verified_at')->nullable()->after('completed_at');
            $t->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $t->timestamp('cancelled_at')->nullable()->after('verified_by');
            $t->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $t->text('cancelled_reason')->nullable()->after('cancelled_by');
            $t->index('status');
        });

        Schema::create('supervisor_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supervisor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at');
            $t->timestamp('ended_at')->nullable();
            $t->index(['registration_id', 'ended_at']);
        });

        // A placement is never deleted because its program or company was deleted.
        Schema::table('programs', function (Blueprint $t) {
            $t->dropForeign(['company_id']);
            $t->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
        });
        Schema::table('registrations', function (Blueprint $t) {
            $t->dropForeign(['program_id']);
            $t->foreign('program_id')->references('id')->on('programs')->restrictOnDelete();
        });

        // Existing approved placements with a supervisor become "assigned", or "in progress" once attendance exists.
        $started = DB::table('attendances')->select('registration_id', DB::raw('min(checked_in) as first_in'))->groupBy('registration_id')->get()->keyBy('registration_id');
        DB::table('registrations')->where('status', 'approved')->whereNotNull('supervisor_id')->orderBy('id')->each(function ($r) use ($started) {
            $first = $started[$r->id]->first_in ?? null;
            DB::table('registrations')->where('id', $r->id)->update($first ? ['status' => 'in_progress', 'started_at' => $first] : ['status' => 'assigned']);
        });
        DB::table('registrations')->where('status', 'completed')->whereNull('verified_at')->update(['verified_at' => DB::raw('completed_at')]);

        // One history row for each placement that currently has a supervisor.
        DB::table('registrations')->whereNotNull('supervisor_id')->orderBy('id')->each(function ($r) {
            DB::table('supervisor_assignments')->insert([
                'registration_id' => $r->id, 'supervisor_id' => $r->supervisor_id, 'assigned_by' => null,
                'assigned_at' => $r->created_at ?? now(), 'ended_at' => $r->status === 'completed' ? ($r->completed_at ?? $r->updated_at) : null,
            ]);
        });
    }

    public function down(): void
    {
        DB::table('registrations')->whereIn('status', ['assigned', 'in_progress'])->update(['status' => 'approved']);
        DB::table('registrations')->where('status', 'under_review')->update(['status' => 'pending']);
        DB::table('registrations')->where('status', 'cancelled')->update(['status' => 'rejected']);

        Schema::table('registrations', function (Blueprint $t) {
            $t->dropForeign(['program_id']);
            $t->foreign('program_id')->references('id')->on('programs')->cascadeOnDelete();
        });
        Schema::table('programs', function (Blueprint $t) {
            $t->dropForeign(['company_id']);
            $t->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });
        Schema::dropIfExists('supervisor_assignments');
        Schema::table('registrations', function (Blueprint $t) {
            $t->dropIndex(['status']);
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropConstrainedForeignId('verified_by');
            $t->dropConstrainedForeignId('cancelled_by');
            $t->dropColumn(['reviewed_at', 'started_at', 'verified_at', 'cancelled_at', 'cancelled_reason']);
        });
        Schema::table('registrations', function (Blueprint $t) {
            $t->enum('status', ['pending', 'approved', 'rejected', 'completed'])->default('pending')->change();
        });
    }
};
