<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupEmailService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendDatabaseBackup extends Command
{
    protected $signature = 'backup:email {--force : Kirim backup meskipun jadwal belum jatuh tempo}';

    protected $description = 'Membuat backup database dan mengirimnya melalui email';

    public function handle(DatabaseBackupEmailService $service): int
    {
        if (! $this->option('force') && ! $this->isDue()) {
            $this->info('Belum waktunya backup email.');
            return self::SUCCESS;
        }

        try {
            $result = $service->createAndSend();
            $this->saveSetting('backup_next_run_at', now()->addDays((int) $this->setting('backup_schedule_days', 14))->format('d M Y H:i:s'));
            $this->info('Backup berhasil dikirim ke '.$result['recipient']);
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->saveSetting('last_backup_email_status', 'Gagal');
            $this->saveSetting('last_backup_email_error', $exception->getMessage());
            Log::error('Backup database via email gagal.', ['message' => $exception->getMessage()]);
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }

    private function isDue(): bool
    {
        if (! Schema::hasTable('tbl_pengaturan') || $this->setting('backup_auto_enabled', '0') !== '1') {
            return false;
        }

        $lastTime = $this->setting('last_backup_email_time');
        $intervalDays = max(1, (int) $this->setting('backup_schedule_days', 14));

        if (! $lastTime) {
            return true;
        }

        try {
            $last = Carbon::parse($lastTime);
        } catch (\Throwable) {
            return true;
        }

        return $last->copy()->addDays($intervalDays)->lte(now());
    }

    private function setting(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('tbl_pengaturan')) {
            return $default;
        }

        return DB::table('tbl_pengaturan')->where('kunci_pengaturan', $key)->value('nilai_pengaturan') ?? $default;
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
