<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Plain SQL backups written through the application's own database connection,
 * so they work without the mysqldump binary. Supports MySQL/MariaDB and SQLite.
 * Files are stored on the private local disk under backups/.
 */
class DatabaseBackup
{
    public const DIRECTORY = 'backups';

    public function create(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("Backups are not supported for the {$driver} driver.");
        }

        $disk = Storage::disk('local');
        $path = self::DIRECTORY.'/iis-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sql';
        $disk->makeDirectory(self::DIRECTORY);
        $handle = fopen($disk->path($path), 'wb');
        if (! $handle) {
            throw new RuntimeException('Could not open the backup file for writing.');
        }

        try {
            $mysql = $driver !== 'sqlite';
            fwrite($handle, '-- Internship Information System backup, '.now()->toIso8601String()."\n");
            fwrite($handle, $mysql ? "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n" : "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n");

            foreach ($this->tables($driver) as $table) {
                fwrite($handle, $this->createStatement($driver, $table).";\n");
                $quoted = $connection->getQueryGrammar()->wrapTable($table);
                $key = $this->orderColumn($table);
                $query = DB::table($table);
                $key ? $query->orderBy($key) : $query->orderByRaw('1');
                foreach ($query->cursor() as $row) {
                    $values = array_map(fn ($value) => $this->literal($value), (array) $row);
                    fwrite($handle, "INSERT INTO {$quoted} VALUES (".implode(', ', $values).");\n");
                }
                fwrite($handle, "\n");
            }
            fwrite($handle, $mysql ? "SET FOREIGN_KEY_CHECKS=1;\n" : "COMMIT;\n");
        } finally {
            fclose($handle);
        }

        return $path;
    }

    /** Keep the newest $keep backups; returns how many were deleted. */
    public function prune(int $keep): int
    {
        $old = $this->list()->slice(max(1, $keep));
        $old->each(fn ($file) => Storage::disk('local')->delete($file['path']));

        return $old->count();
    }

    /** Newest first (names start with the timestamp): [path, name, size, modified]. */
    public function list()
    {
        $disk = Storage::disk('local');

        return collect($disk->files(self::DIRECTORY))
            ->filter(fn ($file) => str_ends_with($file, '.sql'))
            ->map(fn ($file) => ['path' => $file, 'name' => basename($file), 'size' => $disk->size($file), 'modified' => $disk->lastModified($file)])
            ->sortByDesc('name')->values();
    }

    private function tables(string $driver): array
    {
        if ($driver === 'sqlite') {
            return DB::table('sqlite_master')->where('type', 'table')->where('name', 'not like', 'sqlite_%')->orderBy('name')->pluck('name')->all();
        }

        return collect(DB::select('SHOW FULL TABLES WHERE Table_type = ?', ['BASE TABLE']))
            ->map(fn ($row) => array_values((array) $row)[0])->sort()->values()->all();
    }

    private function createStatement(string $driver, string $table): string
    {
        $wrapped = DB::connection()->getQueryGrammar()->wrapTable($table);
        if ($driver === 'sqlite') {
            $sql = DB::table('sqlite_master')->where('type', 'table')->where('name', $table)->value('sql');

            return "DROP TABLE IF EXISTS {$wrapped};\n{$sql}";
        }
        $row = (array) DB::selectOne("SHOW CREATE TABLE {$wrapped}");

        return "DROP TABLE IF EXISTS {$wrapped};\n".array_values($row)[1];
    }

    private function orderColumn(string $table): ?string
    {
        $columns = DB::getSchemaBuilder()->getColumnListing($table);

        return in_array('id', $columns, true) ? 'id' : ($columns[0] ?? null);
    }

    private function literal(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            default => DB::connection()->getPdo()->quote((string) $value),
        };
    }
}
