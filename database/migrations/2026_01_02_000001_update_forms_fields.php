<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('logo')->nullable()->after('id');
            $t->string('contact_email', 180)->nullable()->after('contact_name');
            $t->unsignedInteger('max_interns')->nullable()->after('status');
            // add the "pending" (រង់ចាំអនុម័ត) status; enum -> string so any DB works
            $t->string('status', 20)->default('pending')->change();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('avatar')->nullable()->after('name');
            $t->timestamp('last_login_at')->nullable();
        });
        // users.status: active | pending | inactive | rejected
        Schema::table('users', function (Blueprint $t) {
            $t->string('status', 20)->default('active')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['avatar', 'last_login_at']));
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['logo', 'contact_email', 'max_interns']));
    }
};
