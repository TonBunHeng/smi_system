<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents and certificates: soft deletes so removed records can be restored, document review,
 * and certificate revocation. Existing documents start as "submitted"; existing certificates stay valid.
 */
return new class extends Migration
{
    private const SOFT = ['users', 'companies', 'programs', 'registrations', 'documents'];

    public function up(): void
    {
        foreach (self::SOFT as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }
        Schema::table('documents', function (Blueprint $t) {
            $t->string('status', 20)->default('submitted')->after('path'); // submitted | verified | rejected
            $t->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $t->string('review_note', 500)->nullable()->after('reviewed_at');
        });
        Schema::table('certificates', function (Blueprint $t) {
            $t->foreignId('issued_by')->nullable()->after('details')->constrained('users')->nullOnDelete();
            $t->timestamp('revoked_at')->nullable()->after('issued_by');
            $t->foreignId('revoked_by')->nullable()->after('revoked_at')->constrained('users')->nullOnDelete();
            $t->string('revoked_reason', 500)->nullable()->after('revoked_by');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $t) {
            $t->dropConstrainedForeignId('issued_by');
            $t->dropConstrainedForeignId('revoked_by');
            $t->dropColumn(['revoked_at', 'revoked_reason']);
        });
        Schema::table('documents', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['status', 'reviewed_at', 'review_note']);
        });
        foreach (self::SOFT as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
