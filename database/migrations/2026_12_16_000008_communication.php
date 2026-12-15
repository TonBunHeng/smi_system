<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Communication: announcements, a read state per administrator on the shared notification feed,
 * and indexes for unread counts. Shared notifications already marked read stay read for every
 * current administrator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('title', 180);
            $t->text('body');
            $t->string('audience', 20)->default('all'); // all | intern | supervisor | admin
            $t->timestamp('published_at')->nullable()->index(); // null = draft
            $t->timestamp('notified_at')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('notification_reads', function (Blueprint $t) {
            $t->foreignId('notification_id')->constrained('app_notifications')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('read_at');
            $t->primary(['notification_id', 'user_id']);
        });
        Schema::table('messages', fn (Blueprint $t) => $t->index(['to_user_id', 'read_at']));
        Schema::table('app_notifications', fn (Blueprint $t) => $t->index(['user_id', 'read_at']));

        $admins = DB::table('users')->whereIn('role', ['admin', 'super_admin'])->pluck('id');
        DB::table('app_notifications')->whereNull('user_id')->whereNotNull('read_at')->select('id', 'read_at')
            ->chunkById(200, function ($rows) use ($admins) {
                $reads = [];
                foreach ($rows as $row) {
                    foreach ($admins as $admin) {
                        $reads[] = ['notification_id' => $row->id, 'user_id' => $admin, 'read_at' => $row->read_at];
                    }
                }
                foreach (array_chunk($reads, 500) as $chunk) {
                    DB::table('notification_reads')->insert($chunk);
                }
            });
    }

    public function down(): void
    {
        Schema::table('app_notifications', fn (Blueprint $t) => $t->dropIndex(['user_id', 'read_at']));
        Schema::table('messages', fn (Blueprint $t) => $t->dropIndex(['to_user_id', 'read_at']));
        Schema::dropIfExists('notification_reads');
        Schema::dropIfExists('announcements');
    }
};
