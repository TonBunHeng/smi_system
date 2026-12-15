<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The original enum only allowed admin, intern and supervisor.
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('intern')->change();
            $t->index(['role', 'status']);
        });

        // The longest-standing administrator becomes the first Super Admin.
        if (! DB::table('users')->where('role', 'super_admin')->exists()) {
            $first = DB::table('users')->where('role', 'admin')->where('status', 'active')->orderBy('id')->value('id')
                ?? DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
            if ($first) {
                DB::table('users')->where('id', $first)->update(['role' => 'super_admin']);
            }
        }
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['role', 'status']);
        });
    }
};
