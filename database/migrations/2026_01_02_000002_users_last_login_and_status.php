<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Safety net: if an earlier version of 2026_01_02_000001 was already migrated,
 * this adds the columns it was missing. Safe to run on a fresh database too.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('last_login_at')->nullable());
        }
        if (! Schema::hasColumn('users', 'avatar')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('avatar')->nullable()->after('name'));
        }
        Schema::table('users', fn (Blueprint $t) => $t->string('status', 20)->default('active')->change());
    }

    public function down(): void {}
};
