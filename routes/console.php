<?php

use Illuminate\Foundation\Inspiring;
use App\Services\DatabaseBackupEmailService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('backup:email {--force : Kirim meskipun belum jatuh tempo}', function (DatabaseBackupEmailService $service) {
    if (! $this->option('force') && Schema::hasTable('tbl_pengaturan')) {
        $enabled = DB::table('tbl_pengaturan')
            ->where('kunci_pengaturan', 'backup_auto_enabled')
            ->value('nilai_pengaturan');
        if ($enabled !== '1') {
            $this->info('Backup otomatis belum diaktifkan.');
            return Command::SUCCESS;
        }

        $lastTime = DB::table('tbl_pengaturan')
            ->where('kunci_pengaturan', 'last_backup_email_time')
            ->value('nilai_pengaturan');
        $days = (int) (DB::table('tbl_pengaturan')
            ->where('kunci_pengaturan', 'backup_schedule_days')
            ->value('nilai_pengaturan') ?: 14);

        if ($lastTime) {
            try {
                if (Carbon::parse((string) $lastTime)->addDays(max(1, $days))->isFuture()) {
                    $this->info('Belum waktunya backup email.');
                    return Command::SUCCESS;
                }
            } catch (\Throwable) {
            }
        }
    }

    try {
        $result = $service->createAndSend();
        $days = (int) (Schema::hasTable('tbl_pengaturan')
            ? DB::table('tbl_pengaturan')->where('kunci_pengaturan', 'backup_schedule_days')->value('nilai_pengaturan')
            : 14) ?: 14;

        DB::table('tbl_pengaturan')->updateOrInsert(
            ['kunci_pengaturan' => 'backup_next_run_at'],
            ['nilai_pengaturan' => now()->addDays($days)->format('d M Y H:i:s'), 'updated_at' => now(), 'created_at' => now()]
        );

        $this->info('Backup berhasil dikirim ke '.$result['recipient']);
        return Command::SUCCESS;
    } catch (\Throwable $exception) {
        if (Schema::hasTable('tbl_pengaturan')) {
            DB::table('tbl_pengaturan')->updateOrInsert(
                ['kunci_pengaturan' => 'last_backup_email_status'],
                ['nilai_pengaturan' => 'Gagal', 'updated_at' => now(), 'created_at' => now()]
            );
            DB::table('tbl_pengaturan')->updateOrInsert(
                ['kunci_pengaturan' => 'last_backup_email_error'],
                ['nilai_pengaturan' => $exception->getMessage(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        Log::error('Backup database via email gagal.', ['message' => $exception->getMessage()]);
        $this->error($exception->getMessage());
        return Command::FAILURE;
    }
})->purpose('Membuat backup database dan mengirimnya melalui email');

Schedule::command('backup:email')->dailyAt('02:00');
