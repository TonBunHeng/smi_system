<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Monitoring: a feedback thread for each report, and attendance corrections that record who changed what and why.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_id')->constrained()->cascadeOnDelete();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('decision', 20)->default('comment'); // approved | rejected | comment | resubmitted
            $t->text('comment')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['report_id', 'created_at']);
        });

        Schema::table('attendances', function (Blueprint $t) {
            $t->foreignId('corrected_by')->nullable()->after('method')->constrained('users')->nullOnDelete();
            $t->timestamp('corrected_at')->nullable()->after('corrected_by');
            $t->string('note', 500)->nullable()->after('corrected_at');
        });

        // Each existing feedback text becomes the first entry of its report's thread. The reviewer is not
        // recorded on old reports, so the placement's supervisor is credited when there is one.
        DB::table('reports')->whereNotNull('feedback')->where('feedback', '!=', '')->orderBy('id')->each(function ($report) {
            $supervisor = $report->registration_id ? DB::table('registrations')->where('id', $report->registration_id)->value('supervisor_id') : null;
            DB::table('report_feedback')->insert([
                'report_id' => $report->id, 'author_id' => $supervisor, 'comment' => $report->feedback,
                'decision' => in_array($report->status, ['approved', 'rejected'], true) ? $report->status : 'comment',
                'created_at' => $report->updated_at ?? $report->submitted_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->dropConstrainedForeignId('corrected_by');
            $t->dropColumn(['corrected_at', 'note']);
        });
        Schema::dropIfExists('report_feedback');
    }
};
