<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MigrateSqliteToMysql extends Command
{
    /**
     * Tabel yang tidak ikut dimigrasikan karena bersifat sementara/runtime.
     *
     * @var list<string>
     */
    private const SKIP_TABLES = [
        'migrations',
        'cache',
        'cache_locks',
        'sessions',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    /**
     * Kunci pengaturan yang berisi path lokal desktop dan tidak boleh
     * dibawa ke server web.
     *
     * @var list<string>
     */
    private const LOCAL_PATH_KEYS = [
        'data_directory',
        'export_directory',
        'last_backup_path',
        'last_restore_path',
    ];

    /**
     * Urutan insert mengikuti dependensi foreign key di MySQL.
     *
     * @var list<string>
     */
    private const INSERT_ORDER = [
        'users',
        'tbl_supplier',
        'tbl_sales',
        'tbl_customer',
        'tbl_barang',
        'stok_barang',
        'tbl_harga_khusus',
        'tbl_penjualan',
        'tbl_penjualan_detail',
        'tbl_penjualan_refund',
        'tbl_penjualan_refund_detail',
        'tbl_piutang_cicilan',
        'tbl_pembelian',
        'tbl_pembelian_detail',
        'tbl_pembelian_payment',
        'tbl_adjustment',
        'tbl_surat_jalan',
        'tbl_surat_jalan_detail',
        'tbl_penjualan_print_history',
        'tbl_data_tagihan',
        'tbl_data_tagihan_detail',
        'tbl_pengaturan',
    ];

    protected $signature = 'db:migrate-sqlite-to-mysql
        {--source=sqlite_legacy : Nama koneksi SQLite sumber}
        {--target=mysql : Nama koneksi MySQL tujuan}
        {--dry-run : Paksa mode dry-run walau --execute dipakai}
        {--execute : Benar-benar menulis data (default dry-run)}
        {--truncate : Kosongkan tabel tujuan sebelum impor (destruktif)}
        {--chunk=500 : Jumlah baris per batch insert}';

    protected $description = 'Migrasikan data SQLite lama ke MySQL dengan dry-run dan verifikasi paritas data.';

    /**
     * @var list<string>
     */
    private array $errors = [];

    /**
     * @var list<string>
     */
    private array $warnings = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $tableMeta = [];

    public function handle(): int
    {
        $this->errors = [];
        $this->warnings = [];
        $this->tableMeta = [];

        $source = (string) $this->option('source');
        $target = (string) $this->option('target');
        $execute = (bool) $this->option('execute') && ! (bool) $this->option('dry-run');
        $truncate = (bool) $this->option('truncate');
        $chunk = max(1, (int) $this->option('chunk'));

        $sourceConfig = config("database.connections.{$source}");
        $targetConfig = config("database.connections.{$target}");

        if (! is_array($sourceConfig)) {
            $this->error("Koneksi sumber [{$source}] tidak ditemukan.");

            return self::FAILURE;
        }

        if (! is_array($targetConfig)) {
            $this->error("Koneksi tujuan [{$target}] tidak ditemukan.");

            return self::FAILURE;
        }

        if ($source === $target) {
            $this->error('Koneksi sumber dan tujuan tidak boleh sama.');

            return self::FAILURE;
        }

        if (($sourceConfig['driver'] ?? null) !== 'sqlite') {
            $this->error("Koneksi sumber [{$source}] harus memakai driver sqlite.");

            return self::FAILURE;
        }

        if (! in_array($targetConfig['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error("Koneksi tujuan [{$target}] harus memakai driver mysql atau mariadb.");

            return self::FAILURE;
        }

        $sourceDatabase = (string) ($sourceConfig['database'] ?? '');
        if ($sourceDatabase === '' || ! is_file($sourceDatabase)) {
            $this->error("File SQLite sumber tidak ditemukan: {$sourceDatabase}");

            return self::FAILURE;
        }

        try {
            DB::connection($source)->getPdo();
            DB::connection($target)->getPdo();
        } catch (Throwable $e) {
            $this->error('Tidak dapat terhubung ke database: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Sumber : '.$source.' ('.$sourceDatabase.')');
        $this->info('Tujuan : '.$target.' ('.DB::connection($target)->getDatabaseName().')');
        $this->line($execute ? 'Mode   : EKSEKUSI' : 'Mode   : DRY-RUN (tidak menulis data)');

        try {
            $sourceTables = $this->sourceTables($source);
            $tables = $this->orderedTables($sourceTables);

            if ($tables === []) {
                $this->warn('Tidak ada tabel domain yang ditemukan di SQLite.');

                return self::SUCCESS;
            }

            foreach ($tables as $table) {
                $this->inspectTable($source, $target, $table);
            }

            $this->checkForeignKeys($source, $target, $tables);
            $this->checkUniqueIndexes($source, $target, $tables);

            $this->renderTableReport();
            $this->renderWarnings();

            $targetHasData = false;
            foreach ($this->tableMeta as $meta) {
                if ((int) $meta['target_rows'] > 0) {
                    $targetHasData = true;
                    break;
                }
            }

            if ($targetHasData && ! $truncate) {
                $this->errors[] = 'Tabel tujuan sudah berisi data. Gunakan --truncate hanya pada database staging/kosong.';
            }

            if ($this->errors !== []) {
                $this->renderIssues();

                return self::FAILURE;
            }

            if (! $execute) {
                $this->newLine();
                $this->info('Dry-run selesai. Tidak ada data yang ditulis.');
                $this->line('Jalankan ulang dengan --execute pada database staging yang sudah dimigrasikan.');

                return self::SUCCESS;
            }

            $this->importTables($source, $target, $tables, $chunk, $truncate);
            $this->sanitizeLocalPaths($target);
            $verified = $this->verifyTables($source, $target, $tables);

            if (! $verified || $this->errors !== []) {
                $this->renderIssues();

                return self::FAILURE;
            }

            $this->newLine();
            $this->info('Migrasi data selesai dan verifikasi paritas lolos.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Migrasi gagal: '.$e->getMessage());

            if ($this->output->isVerbose()) {
                $this->line($e->getTraceAsString());
            }

            return self::FAILURE;
        }
    }

    /**
     * @return list<string>
     */
    private function sourceTables(string $source): array
    {
        $rows = DB::connection($source)->select(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
        );

        $tables = [];
        foreach ($rows as $row) {
            $name = (string) $row->name;
            if (in_array($name, self::SKIP_TABLES, true)) {
                continue;
            }

            $tables[] = $name;
        }

        return $tables;
    }

    /**
     * @param  list<string>  $sourceTables
     * @return list<string>
     */
    private function orderedTables(array $sourceTables): array
    {
        $ordered = array_values(array_intersect(self::INSERT_ORDER, $sourceTables));
        $remaining = array_values(array_diff($sourceTables, $ordered));

        return array_merge($ordered, $remaining);
    }

    private function inspectTable(string $source, string $target, string $table): void
    {
        if (! Schema::connection($target)->hasTable($table)) {
            $this->errors[] = "Tabel [{$table}] tidak ada di MySQL. Jalankan migrate MySQL terlebih dahulu.";

            return;
        }

        $sourceColumnRows = DB::connection($source)->select(
            'PRAGMA table_info("'.str_replace('"', '""', $table).'")'
        );
        $sourceColumns = array_map(fn ($row): string => (string) $row->name, $sourceColumnRows);

        $targetColumnRows = DB::connection($target)->select(
            'SHOW COLUMNS FROM `'.str_replace('`', '``', $table).'`'
        );
        $targetColumns = array_map(fn ($row): string => (string) $row->Field, $targetColumnRows);

        $copyColumns = array_values(array_intersect($sourceColumns, $targetColumns));
        if ($copyColumns === []) {
            $this->errors[] = "Tabel [{$table}] tidak memiliki kolom yang sama antara SQLite dan MySQL.";

            return;
        }

        $sourceOnly = array_values(array_diff($sourceColumns, $targetColumns));
        $targetOnly = array_values(array_diff($targetColumns, $sourceColumns));

        if ($sourceOnly !== []) {
            $this->warnings[] = "{$table}: kolom hanya di SQLite dan diabaikan: ".implode(', ', $sourceOnly);
        }

        $targetMeta = [];
        foreach ($targetColumnRows as $row) {
            $type = (string) $row->Type;
            $targetMeta[(string) $row->Field] = [
                'type' => $type,
                'type_lower' => strtolower($type),
                'nullable' => (string) $row->Null === 'YES',
                'default' => $row->Default,
                'extra' => strtolower((string) $row->Extra),
            ];
        }

        foreach ($targetOnly as $column) {
            $meta = $targetMeta[$column] ?? null;
            if ($meta === null) {
                continue;
            }

            $hasAutoIncrement = str_contains((string) $meta['extra'], 'auto_increment');
            if (! $meta['nullable'] && $meta['default'] === null && ! $hasAutoIncrement) {
                $this->errors[] = "{$table}.{$column} hanya ada di MySQL, NOT NULL, dan tanpa default; insert akan gagal.";
            }
        }

        $orderColumn = $this->orderColumn($sourceColumns);
        $sourceCount = (int) DB::connection($source)->table($table)->count();
        $targetCount = (int) DB::connection($target)->table($table)->count();
        $scan = $this->scanSourceTable($source, $table, $copyColumns, $targetMeta, $orderColumn);

        $this->tableMeta[$table] = [
            'copy_columns' => $copyColumns,
            'target_meta' => $targetMeta,
            'order_column' => $orderColumn,
            'source_rows' => $sourceCount,
            'target_rows' => $targetCount,
            'source_hash' => $scan['hash'],
            'source_scan_count' => $scan['count'],
            'path_keys' => $scan['path_keys'],
            'date_truncations' => $scan['date_truncations'],
        ];

        if ($scan['date_truncations'] !== []) {
            $parts = [];
            foreach ($scan['date_truncations'] as $column => $count) {
                $parts[] = $table.'.'.$column.' ('.$count.' baris)';
            }
            $this->warnings[] = 'Kolom DATE akan disimpan sebagai tanggal saja: '.implode(', ', $parts).'.';
        }

        if ($scan['count'] !== $sourceCount) {
            $this->errors[] = "{$table}: jumlah baris saat scan ({$scan['count']}) berbeda dengan count ({$sourceCount}).";
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function orderColumn(array $columns): string
    {
        if (in_array('id', $columns, true)) {
            return 'id';
        }

        if (in_array('kode_barang', $columns, true)) {
            return 'kode_barang';
        }

        return $columns[0];
    }

    /**
     * @param  list<string>  $columns
     * @param  array<string, array<string, mixed>>  $targetMeta
     * @return array{count: int, hash: string, path_keys: list<string>, date_truncations: array<string, int>}
     */
    private function scanSourceTable(
        string $source,
        string $table,
        array $columns,
        array $targetMeta,
        string $orderColumn
    ): array {
        $count = 0;
        $pathKeys = [];
        $dateTruncations = [];
        $hash = hash_init('sha256');

        foreach (DB::connection($source)->table($table)->orderBy($orderColumn)->cursor() as $row) {
            $row = (array) $row;

            foreach ($columns as $column) {
                $value = $row[$column] ?? null;
                $this->validateValue($table, $column, $value, $targetMeta[$column] ?? []);

                if (($targetMeta[$column]['type_lower'] ?? '') === 'date' && $value !== null) {
                    $string = trim((string) $value);
                    if (strlen($string) > 10 && ! str_starts_with($string, '0000-00-00')) {
                        $dateTruncations[$column] = ($dateTruncations[$column] ?? 0) + 1;
                    }
                }
            }

            if ($table === 'tbl_pengaturan') {
                $key = (string) ($row['kunci_pengaturan'] ?? '');
                if (in_array($key, self::LOCAL_PATH_KEYS, true)) {
                    $pathKeys[] = $key;
                }
            }

            $normalized = $this->normalizeRow($table, $row, $columns, $targetMeta, true);
            hash_update($hash, $this->encodeRow($normalized));
            $count++;
        }

        return [
            'count' => $count,
            'hash' => hash_final($hash),
            'path_keys' => array_values(array_unique($pathKeys)),
            'date_truncations' => $dateTruncations,
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function validateValue(string $table, string $column, mixed $value, array $meta): void
    {
        $rawType = (string) ($meta['type'] ?? '');
        $type = (string) ($meta['type_lower'] ?? strtolower($rawType));

        if ($value === null) {
            if ($type !== '' && ! ($meta['nullable'] ?? true)) {
                $this->errors[] = "{$table}.{$column}: NULL di SQLite tetapi NOT NULL di MySQL.";
            }

            return;
        }

        $string = (string) $value;
        $trimmed = trim($string);

        if (preg_match('/^enum\\((.*)\\)$/i', $rawType, $matches) === 1) {
            preg_match_all("/'((?:[^']|'')*)'/", $matches[1], $allowedMatches);
            $allowed = array_map(
                fn (string $item): string => str_replace("''", "'", $item),
                $allowedMatches[1]
            );

            if (! in_array($string, $allowed, true)) {
                $this->errors[] = "{$table}.{$column}: nilai [{$string}] tidak ada di enum MySQL (".implode(', ', $allowed).').';
            }

            return;
        }

        if ($type === 'date') {
            if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
                if (! ($meta['nullable'] ?? true)) {
                    $this->errors[] = "{$table}.{$column}: nilai tanggal kosong tetapi NOT NULL di MySQL.";
                }
            } elseif (! preg_match('/^\d{4}-\d{2}-\d{2}/', $trimmed)) {
                $this->errors[] = "{$table}.{$column}: nilai tanggal tidak valid [{$string}].";
            }

            return;
        }

        if (in_array($type, ['datetime', 'timestamp'], true)) {
            if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
                if (! ($meta['nullable'] ?? true)) {
                    $this->errors[] = "{$table}.{$column}: nilai datetime kosong tetapi NOT NULL di MySQL.";
                }
            } elseif (! preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}:\d{2}(\.\d+)?)?$/', $trimmed)) {
                $this->errors[] = "{$table}.{$column}: nilai datetime tidak valid [{$string}].";
            }

            return;
        }

        if (preg_match('/^(tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double|real)/', $type) === 1) {
            if ($trimmed === '') {
                if (! ($meta['nullable'] ?? true)) {
                    $this->errors[] = "{$table}.{$column}: nilai kosong untuk kolom angka NOT NULL.";
                }

                return;
            }

            if (! is_numeric($trimmed)) {
                $this->errors[] = "{$table}.{$column}: nilai [{$string}] bukan angka untuk kolom {$type}.";

                return;
            }

            if (str_contains($type, 'unsigned') && (float) $trimmed < 0) {
                $this->errors[] = "{$table}.{$column}: nilai negatif [{$string}] untuk kolom unsigned.";
            }

            return;
        }

        if (preg_match('/^(varchar|char)\((\d+)\)/', $type, $matches) === 1) {
            if (mb_strlen($string) > (int) $matches[2]) {
                $this->errors[] = "{$table}.{$column}: panjang ".mb_strlen($string)." melebihi batas {$matches[2]} karakter.";
            }

            return;
        }

        if (! mb_check_encoding($string, 'UTF-8')) {
            $this->errors[] = "{$table}.{$column}: teks bukan UTF-8 valid.";
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $columns
     * @param  array<string, array<string, mixed>>  $targetMeta
     * @return array<string, mixed>
     */
    private function normalizeRow(
        string $table,
        array $row,
        array $columns,
        array $targetMeta,
        bool $sanitizeLocalPaths
    ): array {
        $isPathRow = $table === 'tbl_pengaturan'
            && in_array((string) ($row['kunci_pengaturan'] ?? ''), self::LOCAL_PATH_KEYS, true);

        $normalized = [];
        foreach ($columns as $column) {
            $value = $row[$column] ?? null;

            if ($sanitizeLocalPaths && $isPathRow && $column === 'nilai_pengaturan') {
                $value = '';
            }

            $normalized[$column] = $this->normalizeValue($value, $targetMeta[$column] ?? []);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function normalizeValue(mixed $value, array $meta): mixed
    {
        if ($value === null) {
            return null;
        }

        $type = (string) ($meta['type_lower'] ?? strtolower((string) ($meta['type'] ?? '')));
        $value = (string) $value;
        $trimmed = trim($value);

        if ($type === 'date') {
            if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
                return null;
            }

            return substr($trimmed, 0, 10);
        }

        if (in_array($type, ['datetime', 'timestamp'], true)) {
            if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
                return null;
            }

            $trimmed = str_replace('T', ' ', $trimmed);
            $trimmed = preg_replace('/\.\d+$/', '', $trimmed) ?? $trimmed;

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
                return $trimmed.' 00:00:00';
            }

            return $trimmed;
        }

        if (preg_match('/^(tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double|real)/', $type) === 1) {
            if ($trimmed === '') {
                return null;
            }

            if (! is_numeric($trimmed)) {
                return $value;
            }

            if (preg_match('/^-?\d+\.\d+$/', $trimmed) === 1) {
                $trimmed = rtrim(rtrim($trimmed, '0'), '.');
            }

            return $trimmed === '-0' || $trimmed === '' ? '0' : $trimmed;
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function encodeRow(array $row): string
    {
        return (string) json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
    }

    /**
     * @param  list<string>  $tables
     */
    private function checkForeignKeys(string $source, string $target, array $tables): void
    {
        $database = DB::connection($target)->getDatabaseName();
        $foreignKeys = DB::connection($target)->select(
            'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database]
        );

        foreach ($foreignKeys as $foreignKey) {
            $child = (string) $foreignKey->TABLE_NAME;
            $parent = (string) $foreignKey->REFERENCED_TABLE_NAME;

            if (! in_array($child, $tables, true) || ! in_array($parent, $tables, true)) {
                continue;
            }

            $childColumn = (string) $foreignKey->COLUMN_NAME;
            $parentColumn = (string) $foreignKey->REFERENCED_COLUMN_NAME;

            $orphanCount = (int) DB::connection($source)
                ->table($child.' as child')
                ->leftJoin($parent.' as parent', 'child.'.$childColumn, '=', 'parent.'.$parentColumn)
                ->whereNotNull('child.'.$childColumn)
                ->whereNull('parent.'.$parentColumn)
                ->count();

            if ($orphanCount > 0) {
                $this->errors[] = "{$child}.{$childColumn}: {$orphanCount} baris yatim, tidak menemukan {$parent}.{$parentColumn}.";
            }
        }
    }

    /**
     * @param  list<string>  $tables
     */
    private function checkUniqueIndexes(string $source, string $target, array $tables): void
    {
        foreach ($tables as $table) {
            if (! Schema::connection($target)->hasTable($table)) {
                continue;
            }

            $indexes = DB::connection($target)->select(
                'SHOW INDEX FROM `'.str_replace('`', '``', $table).'`'
            );

            $groups = [];
            foreach ($indexes as $index) {
                if ((int) $index->Non_unique !== 0 || (string) $index->Key_name === 'PRIMARY') {
                    continue;
                }

                $groups[(string) $index->Key_name][(int) $index->Seq_in_index] = (string) $index->Column_name;
            }

            $checkedSignatures = [];
            foreach ($groups as $name => $columnsBySequence) {
                ksort($columnsBySequence);
                $columns = array_values($columnsBySequence);
                sort($columns);
                $signature = implode('|', $columns);

                if (isset($checkedSignatures[$signature])) {
                    continue;
                }
                $checkedSignatures[$signature] = true;

                $duplicates = DB::connection($source)
                    ->table($table)
                    ->select($columns)
                    ->selectRaw('COUNT(*) as aggregate')
                    ->groupBy($columns)
                    ->havingRaw('COUNT(*) > 1')
                    ->limit(5)
                    ->get();

                foreach ($duplicates as $duplicate) {
                    $values = [];
                    $hasNull = false;
                    foreach ($columns as $column) {
                        $value = $duplicate->{$column} ?? null;
                        if ($value === null) {
                            $hasNull = true;
                        }
                        $values[] = $column.'='.($value === null ? 'NULL' : (string) $value);
                    }

                    $message = "{$table}: duplikat untuk unique index [{$name}] (".implode(', ', $values).'), jumlah='.($duplicate->aggregate ?? '?').'.';

                    if ($hasNull) {
                        $this->warnings[] = $message.' Nilai NULL diizinkan MySQL, periksa manual.';
                    } else {
                        $this->errors[] = $message;
                    }
                }
            }
        }
    }

    private function renderTableReport(): void
    {
        $rows = [];
        foreach ($this->tableMeta as $table => $meta) {
            $rows[] = [
                $table,
                (string) $meta['source_rows'],
                (string) $meta['target_rows'],
                (string) count($meta['copy_columns']),
                $meta['path_keys'] === [] ? '-' : implode(', ', $meta['path_keys']),
                array_sum($meta['date_truncations']) > 0 ? (string) array_sum($meta['date_truncations']) : '-',
            ];
        }

        $this->newLine();
        $this->table(
            ['Tabel', 'SQLite', 'MySQL', 'Kolom', 'Path lokal dibersihkan', 'Tanggal dipotong'],
            $rows
        );
    }

    private function renderWarnings(): void
    {
        if ($this->warnings === []) {
            return;
        }

        $this->newLine();
        $this->warn('Peringatan:');
        foreach (array_unique($this->warnings) as $warning) {
            $this->line(' - '.$warning);
        }
    }

    private function renderIssues(): void
    {
        if ($this->errors !== []) {
            $this->newLine();
            $this->error('Masalah yang harus diselesaikan:');
            foreach (array_unique($this->errors) as $error) {
                $this->line(' - '.$error);
            }
        }
    }

    /**
     * @param  list<string>  $tables
     */
    private function importTables(string $source, string $target, array $tables, int $chunk, bool $truncate): void
    {
        if ($truncate) {
            $this->warn('Mengosongkan tabel tujuan karena --truncate dipakai.');
            DB::connection($target)->statement('SET FOREIGN_KEY_CHECKS=0');

            try {
                foreach (array_reverse($tables) as $table) {
                    if (Schema::connection($target)->hasTable($table)) {
                        DB::connection($target)->table($table)->truncate();
                    }
                }
            } finally {
                DB::connection($target)->statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        DB::connection($target)->beginTransaction();

        try {
            foreach ($tables as $table) {
                $meta = $this->tableMeta[$table];
                $columns = $meta['copy_columns'];
                $targetMeta = $meta['target_meta'];
                $orderColumn = $meta['order_column'];
                $buffer = [];

                foreach (DB::connection($source)->table($table)->orderBy($orderColumn)->cursor() as $row) {
                    $buffer[] = $this->normalizeRow($table, (array) $row, $columns, $targetMeta, true);

                    if (count($buffer) >= $chunk) {
                        DB::connection($target)->table($table)->insert($buffer);
                        $buffer = [];
                    }
                }

                if ($buffer !== []) {
                    DB::connection($target)->table($table)->insert($buffer);
                }

                $this->line('Diimpor: '.$table.' ('.$meta['source_rows'].' baris)');
            }

            DB::connection($target)->commit();
        } catch (Throwable $e) {
            DB::connection($target)->rollBack();
            throw $e;
        }
    }

    private function sanitizeLocalPaths(string $target): void
    {
        if (! Schema::connection($target)->hasTable('tbl_pengaturan')) {
            return;
        }

        $affected = DB::connection($target)
            ->table('tbl_pengaturan')
            ->whereIn('kunci_pengaturan', self::LOCAL_PATH_KEYS)
            ->update(['nilai_pengaturan' => '']);

        if ($affected > 0) {
            $this->line('Path lokal di tbl_pengaturan dibersihkan: '.$affected.' baris.');
        }
    }

    /**
     * @param  list<string>  $tables
     */
    private function verifyTables(string $source, string $target, array $tables): bool
    {
        $rows = [];
        $allOk = true;

        foreach ($tables as $table) {
            $meta = $this->tableMeta[$table];
            $columns = $meta['copy_columns'];
            $targetMeta = $meta['target_meta'];
            $orderColumn = $meta['order_column'];

            $sourceScan = $this->scanSourceTable($source, $table, $columns, $targetMeta, $orderColumn);
            $targetScan = $this->scanTargetTable($target, $table, $columns, $targetMeta, $orderColumn);

            $countOk = $sourceScan['count'] === $targetScan['count'];
            $hashOk = hash_equals($sourceScan['hash'], $targetScan['hash']);
            $ok = $countOk && $hashOk;
            $allOk = $allOk && $ok;

            if (! $countOk) {
                $this->errors[] = "{$table}: jumlah baris tidak sama ({$sourceScan['count']} vs {$targetScan['count']}).";
            }

            if (! $hashOk && $countOk) {
                $this->errors[] = "{$table}: checksum baris tidak sama.";
            }

            $rows[] = [
                $table,
                (string) $sourceScan['count'],
                (string) $targetScan['count'],
                $hashOk ? 'COCOK' : 'BEDA',
                $ok ? 'OK' : 'GAGAL',
            ];
        }

        $this->newLine();
        $this->table(
            ['Tabel', 'SQLite', 'MySQL', 'Hash', 'Status'],
            $rows
        );

        return $allOk;
    }

    /**
     * @param  list<string>  $columns
     * @param  array<string, array<string, mixed>>  $targetMeta
     * @return array{count: int, hash: string}
     */
    private function scanTargetTable(
        string $target,
        string $table,
        array $columns,
        array $targetMeta,
        string $orderColumn
    ): array {
        $count = 0;
        $hash = hash_init('sha256');

        foreach (DB::connection($target)->table($table)->orderBy($orderColumn)->cursor() as $row) {
            $normalized = $this->normalizeRow($table, (array) $row, $columns, $targetMeta, false);
            hash_update($hash, $this->encodeRow($normalized));
            $count++;
        }

        return [
            'count' => $count,
            'hash' => hash_final($hash),
        ];
    }
}
