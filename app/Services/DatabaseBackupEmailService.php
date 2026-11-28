<?php

namespace App\Services;

use App\Mail\DatabaseBackupMail;
use App\Support\Runtime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DatabaseBackupEmailService
{
    public function __construct(private readonly DatabaseBackupService $backup)
    {
    }

    public function createAndSend(): array
    {
        $settings = $this->settingsMap();
        $recipient = trim((string) ($settings['backup_email_recipient'] ?? ''));

        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email penerima backup belum diisi atau tidak valid.');
        }

        $folder = Runtime::backupDirectory();
        if (! is_dir($folder) && ! @mkdir($folder, 0775, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder backup tidak dapat dibuat.');
        }

        $extension = $this->backup->extension();
        $fileName = 'tb39_backup_'.now()->format('Ymd_His').'.'.$extension;
        $filePath = rtrim($folder, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$fileName;

        try {
            $this->backup->create($filePath);

            $time = now()->format('d M Y H:i:s');
            $size = $this->humanFileSize((int) (@filesize($filePath) ?: 0));

            Mail::to($recipient)->send(new DatabaseBackupMail($filePath, $time, $size));

            $this->saveSetting('last_backup_time', $time);
            $this->saveSetting('last_backup_size', $size);
            // Simpan nama file saja, bukan path absolut server.
            $this->saveSetting('last_backup_path', $fileName);
            $this->saveSetting('last_backup_email_time', $time);
            $this->saveSetting('last_backup_email_recipient', $recipient);
            $this->saveSetting('last_backup_email_status', 'Berhasil');

            return [
                'file' => $fileName,
                'path' => $fileName,
                'time' => $time,
                'size' => $size,
                'recipient' => $recipient,
            ];
        } finally {
            @unlink($filePath);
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
