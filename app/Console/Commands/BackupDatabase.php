<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'iis:backup {--keep=14 : Number of most recent backups to keep}';

    protected $description = 'Write an SQL backup of the database to private storage';

    public function handle(DatabaseBackup $backup): int
    {
        $path = $backup->create();
        $removed = $backup->prune((int) $this->option('keep'));
        $this->info("Backup written to storage/app/private/{$path}");
        if ($removed) {
            $this->line("Removed {$removed} older backup(s).");
        }

        return self::SUCCESS;
    }
}
