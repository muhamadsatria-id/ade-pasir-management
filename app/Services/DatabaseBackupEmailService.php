<?php

namespace App\Services;

use App\Mail\DatabaseBackupMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class DatabaseBackupEmailService
{
    public function createAndSend(): array
    {
        $settings = $this->settingsMap();
        $recipient = trim((string) ($settings['backup_email_recipient'] ?? ''));

        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email penerima backup belum diisi atau tidak valid.');
        }

        $folder = trim((string) ($settings['data_directory'] ?? ''));
        if ($folder === '' || ! is_dir($folder)) {
            $folder = storage_path('app/backups');
        }

        if (! is_dir($folder) && ! mkdir($folder, 0775, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder backup tidak dapat dibuat.');
        }

        $driver = (string) config('database.default');
        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $fileName = 'tb39_backup_' . now()->format('Ymd_His') . '.' . $extension;
        $filePath = rtrim($folder, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;

        if ($driver === 'sqlite') {
            $database = (string) config('database.connections.sqlite.database');
            if ($database === '' || ! is_file($database)) {
                throw new RuntimeException('File database SQLite aktif tidak ditemukan.');
            }

            try {
                DB::connection()->statement('PRAGMA wal_checkpoint(FULL)');
            } catch (Throwable) {
            }

            if (! copy($database, $filePath)) {
                throw new RuntimeException('File backup SQLite gagal dibuat.');
            }
        } else {
            $this->createMysqlDump($filePath);
        }

        if (! is_file($filePath) || (int) filesize($filePath) <= 0) {
            throw new RuntimeException('File backup kosong atau gagal dibuat.');
        }

        $time = now()->format('d M Y H:i:s');
        $sizeBytes = (int) filesize($filePath);
        $size = $this->humanFileSize($sizeBytes);

        Mail::to($recipient)->send(new DatabaseBackupMail($filePath, $time, $size));

        $this->saveSetting('last_backup_time', $time);
        $this->saveSetting('last_backup_size', $size);
        $this->saveSetting('last_backup_path', $filePath);
        $this->saveSetting('last_backup_email_time', $time);
        $this->saveSetting('last_backup_email_recipient', $recipient);
        $this->saveSetting('last_backup_email_status', 'Berhasil');

        return [
            'path' => $filePath,
            'time' => $time,
            'size' => $size,
            'recipient' => $recipient,
        ];
    }

    private function createMysqlDump(string $filePath): void
    {
        $connection = (string) config('database.default');
        $database = (string) config('database.connections.' . $connection . '.database', '');
        $host = (string) config('database.connections.' . $connection . '.host', '127.0.0.1');
        $port = (string) config('database.connections.' . $connection . '.port', '3306');
        $username = (string) config('database.connections.' . $connection . '.username', 'root');
        $password = (string) config('database.connections.' . $connection . '.password', '');

        $command = escapeshellcmd((string) env('MYSQLDUMP_BINARY', 'mysqldump'))
            .' --host='.escapeshellarg($host)
            .' --port='.escapeshellarg($port)
            .' --user='.escapeshellarg($username);

        if ($password !== '') {
            $command .= ' --password='.escapeshellarg($password);
        }

        $command .= ' --single-transaction '.escapeshellarg($database).' > '.escapeshellarg($filePath).' 2>&1';
        exec($command, $output, $exitCode);

        if ($exitCode !== 0 || ! is_file($filePath) || (int) filesize($filePath) <= 0) {
            throw new RuntimeException('Backup MySQL gagal dibuat.');
        }
    }

    private function humanFileSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($bytes / 1048576, 1, ',', '.').' MB';
    }

    private function settingsMap(): array
    {
        if (! Schema::hasTable('tbl_pengaturan')) {
            return [];
        }

        return DB::table('tbl_pengaturan')
            ->pluck('nilai_pengaturan', 'kunci_pengaturan')
            ->toArray();
    }

    private function saveSetting(string $key, ?string $value): void
    {
        if (! Schema::hasTable('tbl_pengaturan')) {
            return;
        }

        DB::table('tbl_pengaturan')->updateOrInsert(
            ['kunci_pengaturan' => $key],
            ['nilai_pengaturan' => $value, 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
