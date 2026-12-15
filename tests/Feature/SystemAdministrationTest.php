<?php

namespace Tests\Feature;

use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    public function test_backup_command_writes_restorable_sql_and_prunes_old_files(): void
    {
        Storage::fake('local');
        for ($i = 0; $i < 3; $i++) {
            $this->travel(1)->seconds();
            $this->artisan('iis:backup', ['--keep' => 2])->assertSuccessful();
        }
        $files = Storage::disk('local')->files('backups');
        $this->assertCount(2, $files);
        $sql = Storage::disk('local')->get($files[0]);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('admin@example.com', $sql);
    }
}
