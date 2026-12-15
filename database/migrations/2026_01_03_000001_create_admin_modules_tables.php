<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('intern_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title', 180);
            $t->text('notes')->nullable();
            $t->string('file')->nullable();
            $t->string('status', 20)->default('pending'); // pending | approved | rejected
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('info'); // urgent | registration | report | company | info
            $t->string('title', 255);
            $t->string('body', 255)->nullable();
            $t->string('key', 120)->nullable()->unique();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->string('role', 20);
            $t->string('module', 30);
            $t->boolean('can_view')->default(false);
            $t->boolean('can_create')->default(false);
            $t->boolean('can_edit')->default(false);
            $t->boolean('can_delete')->default(false);
            $t->timestamps();
            $t->unique(['role', 'module']);
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('reports');
    }
};
