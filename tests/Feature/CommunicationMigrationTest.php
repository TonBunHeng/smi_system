<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Runs without a wrapping transaction, as `php artisan migrate` does (see AcademicMigrationTest). */
class CommunicationMigrationTest extends TestCase
{
    use DatabaseMigrations;

    protected bool $seed = true;

    public function test_read_shared_notifications_stay_read_for_every_administrator(): void
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Runs the migration against in-memory SQLite.');
        }
        $migration = require database_path('migrations/2026_12_16_000008_communication.php');
        $migration->down();
        DB::table('app_notifications')->delete();
        $read = DB::table('app_notifications')->insertGetId(['type' => 'company', 'title' => 'Seen', 'read_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('app_notifications')->insert(['type' => 'company', 'title' => 'Not seen', 'created_at' => now(), 'updated_at' => now()]);

        $migration->up();
        $this->assertSame(2, DB::table('notification_reads')->where('notification_id', $read)->count());
        foreach (User::whereIn('role', ['admin', 'super_admin'])->get() as $admin) {
            $this->assertSame(1, AppNotification::unreadCount($admin));
        }
    }
}
