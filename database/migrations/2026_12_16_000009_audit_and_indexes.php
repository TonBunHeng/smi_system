<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit details on the activity log (what changed, from which address) and indexes for the
 * filters used most often. Existing log entries keep their data with no change details.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $t) {
            $t->json('changes')->nullable()->after('reference');
            $t->string('ip', 45)->nullable()->after('changes');
            $t->index(['subject', 'reference']);
        });
        Schema::table('reports', fn (Blueprint $t) => $t->index(['status', 'type']));
        Schema::table('attendances', fn (Blueprint $t) => $t->index('work_date'));
        Schema::table('meetings', fn (Blueprint $t) => $t->index('starts_at'));
    }

    public function down(): void
    {
        Schema::table('meetings', fn (Blueprint $t) => $t->dropIndex(['starts_at']));
        Schema::table('attendances', fn (Blueprint $t) => $t->dropIndex(['work_date']));
        Schema::table('reports', fn (Blueprint $t) => $t->dropIndex(['status', 'type']));
        Schema::table('activities', function (Blueprint $t) {
            $t->dropIndex(['subject', 'reference']);
            $t->dropColumn(['changes', 'ip']);
        });
    }
};
