<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class DatabaseBackupService
{
    public function driver(): string
    {
        try {
            return (string) DB::connection()->getDriverName();
        } catch (Throwable) {
            $connection = (string) config('database.default');

            return (string) config('database.connections.'.$connection.'.driver', $connection);
        }
    }

    public function extension(): string
    {
        return $this->driver() === 'sqlite' ? 'sqlite' : 'sql';
    }

    public function create(string $target): void
    {
        $directory = dirname($target);
        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Folder tujuan backup tidak dapat dibuat.');
        }

        if ($this->driver() === 'sqlite') {
            $this->backupSqlite($target);
        } else {
            $this->backupMysql($target);
        }

        if (! is_file($target) || (int) (@filesize($target) ?: 0) <= 0) {
            throw new RuntimeException('File backup kosong atau gagal dibuat.');
        }
    }

    public function restore(string $source): void
    {
        if (! is_file($source)) {
            throw new RuntimeException('File cadangan tidak ditemukan.');
        }

        $extension = strtolower((string) pathinfo($source, PATHINFO_EXTENSION));
        $driver = $this->driver();

        if ($driver === 'sqlite') {
            if (! in_array($extension, ['sqlite', 'db'], true)) {
                throw new RuntimeException('SQLite hanya dapat dipulihkan dari file .sqlite atau .db.');
            }

            $this->restoreSqlite($source);

            return;
        }

        if ($extension !== 'sql') {
            throw new RuntimeException('MySQL hanya dapat dipulihkan dari file .sql.');
        }

        $this->validateSqlDump($source);
        $this->restoreMysql($source);
    }

    private function validateSqlDump(string $source): void
    {
        $contents = @file_get_contents($source, false, null, 0, 1048576);

        if ($contents === false || trim($contents) === '') {
            throw new RuntimeException('File SQL kosong atau tidak dapat dibaca.');
        }

        if (! preg_match('/\b(create\s+table|insert\s+into|drop\s+table)\b/i', $contents)) {
            throw new RuntimeException('File SQL tidak dikenali sebagai dump database yang valid.');
        }
    }

    private function sqliteDatabasePath(): string
    {
        try {
            $database = (string) DB::connection()->getDatabaseName();
        } catch (Throwable) {
            $connection = (string) config('database.default');
            $database = (string) config('database.connections.'.$connection.'.database', '');
        }

        if ($database === '' || $database === ':memory:') {
            throw new RuntimeException('Path database SQLite aktif tidak valid.');
        }

        return $this->resolveDatabasePath($database);
    }

    private function resolveDatabasePath(string $path): string
    {
        $path = trim($path);

        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        if (str_contains($path, '/') || str_contains($path, chr(92))) {
            return base_path($path);
        }

        return database_path($path);
    }

    private function isAbsolutePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        return $path[0] === '/'
            || (strlen($path) >= 3 && ctype_alpha($path[0]) && $path[1] === ':' && in_array($path[2], ['/', chr(92)], true))
            || str_starts_with($path, chr(92).chr(92));
    }

    private function backupSqlite(string $target): void
    {
        $database = $this->sqliteDatabasePath();

        if (! is_file($database)) {
            throw new RuntimeException('File database SQLite aktif tidak ditemukan: '.$database);
        }

        try {
            DB::connection()->statement('PRAGMA wal_checkpoint(FULL)');
        } catch (Throwable $exception) {
            report($exception);
        }

        clearstatcache(true, $database);

        if (! @copy($database, $target)) {
            throw new RuntimeException('Database SQLite tidak dapat disalin.');
        }

        clearstatcache(true, $target);

        if (! is_file($target) || (int) @filesize($target) <= 0) {
            throw new RuntimeException('File backup SQLite kosong atau gagal dibuat.');
        }
    }

    private function restoreSqlite(string $source): void
    {
        $database = $this->sqliteDatabasePath();
        $databaseDirectory = dirname($database);

        if (! is_dir($databaseDirectory) && ! @mkdir($databaseDirectory, 0775, true) && ! is_dir($databaseDirectory)) {
            throw new RuntimeException('Folder database SQLite tidak dapat dibuat.');
        }

        // Validasi cadangan secara read-only sebelum menyentuh database aktif.
        $probe = null;
        $probeOptions = [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION];
        if (defined('PDO::SQLITE_OPEN_READONLY') && defined('PDO::SQLITE_ATTR_OPEN_FLAGS')) {
            $probeOptions[\PDO::SQLITE_ATTR_OPEN_FLAGS] = \PDO::SQLITE_OPEN_READONLY;
        }

        try {
            try {
                $probe = new \PDO('sqlite:'.$source, null, null, $probeOptions);
            } catch (Throwable) {
                // Kompatibilitas dengan driver PDO SQLite yang belum mendukung open flags.
                $probe = new \PDO('sqlite:'.$source, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            }

            $integrity = $probe->query('PRAGMA integrity_check')->fetchColumn();
            if (! is_string($integrity) || strtolower(trim($integrity)) !== 'ok') {
                throw new RuntimeException('Hasil PRAGMA integrity_check: '.(is_string($integrity) ? $integrity : 'tidak ada hasil').'.');
            }

            $tables = $probe->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
            $missing = array_diff(['users', 'migrations'], $tables);
            if ($missing !== []) {
                throw new RuntimeException('Tabel inti tidak ditemukan: '.implode(', ', $missing).'.');
            }
        } catch (Throwable $exception) {
            throw new RuntimeException('File cadangan SQLite tidak valid: '.$exception->getMessage(), 0, $exception);
        } finally {
            $probe = null;
        }

        try {
            DB::connection()->statement('PRAGMA wal_checkpoint(FULL)');
        } catch (Throwable $exception) {
            report($exception);
        }
        clearstatcache(true, $database);
        DB::disconnect();

        // Salinan pengaman database aktif tepat sebelum ditimpa.
        if (is_file($database)) {
            $backupDirectory = storage_path('app'.DIRECTORY_SEPARATOR.'backups');
            if (! is_dir($backupDirectory) && ! @mkdir($backupDirectory, 0775, true) && ! is_dir($backupDirectory)) {
                DB::reconnect();

                throw new RuntimeException('Folder backup darurat tidak dapat dibuat.');
            }

            $emergencyBackup = $backupDirectory.DIRECTORY_SEPARATOR.'pre-restore-'.date('Ymd-His').'.sqlite';
            if (! @copy($database, $emergencyBackup)) {
                DB::reconnect();

                throw new RuntimeException('Backup darurat database aktif gagal dibuat.');
            }

            clearstatcache(true, $emergencyBackup);
            if (! is_file($emergencyBackup) || (int) (@filesize($emergencyBackup) ?: 0) <= 0) {
                DB::reconnect();

                throw new RuntimeException('Backup darurat database aktif kosong.');
            }
        }

        if (! @copy($source, $database)) {
            DB::reconnect();

            throw new RuntimeException('File SQLite tidak dapat dipulihkan.');
        }

        @unlink($database.'-wal');
        @unlink($database.'-shm');

        DB::reconnect();

        $exitCode = Artisan::call('migrate', ['--force' => true]);
        if ($exitCode !== 0) {
            throw new RuntimeException('Migrasi otomatis pasca-restore gagal: '.trim(Artisan::output()));
        }
    }

    private function backupMysql(string $target): void
    {
        $database = $this->databaseName();
        $output = [];
        $exitCode = 1;

        try {
            exec($this->mysqlCommand(true, $database, $target), $output, $exitCode);
        } catch (Throwable) {
            $exitCode = 1;
        }

        if ($exitCode === 0 && is_file($target) && (int) @filesize($target) > 0) {
            return;
        }

        $this->backupMysqlWithPdo($target);
    }

    private function restoreMysql(string $source): void
    {
        $database = $this->databaseName();
        $output = [];
        $exitCode = 1;

        try {
            exec($this->mysqlCommand(false, $database, $source), $output, $exitCode);
        } catch (Throwable) {
            $exitCode = 1;
        }

        if ($exitCode === 0) {
            DB::reconnect();

            return;
        }

        $this->restoreMysqlWithPdo($source);
        DB::reconnect();
    }

    private function mysqlCommand(bool $dump, string $database, string $file): string
    {
        $connection = (string) config('database.default');
        $binary = $dump ? env('MYSQLDUMP_BINARY', 'mysqldump') : env('MYSQL_BINARY', 'mysql');

        $parts = [
            escapeshellcmd((string) $binary),
            '--host='.escapeshellarg((string) config('database.connections.'.$connection.'.host', '127.0.0.1')),
            '--port='.escapeshellarg((string) config('database.connections.'.$connection.'.port', '3306')),
            '--user='.escapeshellarg((string) config('database.connections.'.$connection.'.username', 'root')),
        ];

        $password = (string) config('database.connections.'.$connection.'.password', '');
        if ($password !== '') {
            $parts[] = '--password='.escapeshellarg($password);
        }

        if ($dump) {
            $parts[] = '--single-transaction';
        }

        $parts[] = escapeshellarg($database);

        return implode(' ', $parts).($dump ? ' > ' : ' < ').escapeshellarg($file).' 2>&1';
    }

    private function databaseName(): string
    {
        $connection = (string) config('database.default');
        $database = (string) config('database.connections.'.$connection.'.database', '');

        if ($database === '') {
            try {
                $database = (string) DB::connection()->getDatabaseName();
            } catch (Throwable) {
                $database = '';
            }
        }

        if ($database === '') {
            throw new RuntimeException('Nama database tidak ditemukan.');
        }

        return $database;
    }

    private function backupMysqlWithPdo(string $target): void
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $tables = $connection->select('SHOW TABLES');

        $handle = fopen($target, 'wb');
        if ($handle === false) {
            throw new RuntimeException('File backup SQL tidak dapat dibuat.');
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tables as $tableRow) {
            $tableData = (array) $tableRow;
            $table = (string) reset($tableData);
            if ($table === '') {
                continue;
            }

            $quotedTable = $this->quoteIdentifier($table);
            $createRow = $connection->selectOne('SHOW CREATE TABLE '.$quotedTable);
            $createData = array_values((array) $createRow);
            $createSql = (string) ($createData[1] ?? '');

            fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
            fwrite($handle, $createSql.";\n\n");

            foreach ($connection->table($table)->cursor() as $row) {
                $rowData = (array) $row;
                $columns = array_map(fn (string $column): string => $this->quoteIdentifier($column), array_keys($rowData));
                $values = array_map(function ($value) use ($pdo): string {
                    if ($value === null) {
                        return 'NULL';
                    }

                    if (is_bool($value)) {
                        return $value ? '1' : '0';
                    }

                    return $pdo->quote((string) $value);
                }, array_values($rowData));

                fwrite(
                    $handle,
                    'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n"
                );
            }

            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }

    private function restoreMysqlWithPdo(string $source): void
    {
        $sql = file_get_contents($source);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('File SQL kosong atau tidak dapat dibaca.');
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($this->splitSqlStatements($sql) as $statement) {
                $statement = trim($statement);
                if ($statement === '' || str_starts_with($statement, '--') || str_starts_with($statement, '/*')) {
                    continue;
                }

                DB::unprepared($statement);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $quote = null;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($quote === null && $char === '-' && $next === '-') {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if ($quote === null && $char === '/' && $next === '*') {
                $i += 2;
                while ($i < $length - 1 && ! ($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++;

                continue;
            }

            if (($char === "'" || $char === '"') && ($i === 0 || $sql[$i - 1] !== '\\')) {
                $quote = $quote === $char ? null : ($quote ?? $char);
            }

            if ($char === ';' && $quote === null) {
                $statements[] = $buffer;
                $buffer = '';

                continue;
            }

            $buffer .= $char;
        }

        if (trim($buffer) !== '') {
            $statements[] = $buffer;
        }

        return $statements;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
