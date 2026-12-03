<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupEmailService;
use App\Services\DatabaseBackupService;
use App\Services\DesktopBridge;
use App\Support\Runtime;
use App\Support\SensitiveSettingsAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SettingsController extends Controller
{
    public function index(Request $request, DesktopBridge $desktop): View
    {
        $settings = $this->settingsMap();
        $this->applyMailSettings($settings);
        $canManageSensitiveSettings = SensitiveSettingsAccess::allows($request->user());
        $auditLogs = collect();

        if ($canManageSensitiveSettings && Schema::hasTable('tbl_audit_log')) {
            $auditLogs = AuditLog::query()
                ->latest('id')
                ->limit(10)
                ->get();
        }

        return view('pages.settings.index', [
            'availablePrinters' => $desktop->printers(),
            'nativeAvailable' => $desktop->available(),
            'runtimeMode' => Runtime::mode(),
            'canManageSensitiveSettings' => $canManageSensitiveSettings,
            'printerKasir' => $settings['printer_kasir'] ?? '',
            'printerKantor' => $settings['printer_kantor'] ?? '',
            'managedBackupDirectory' => Runtime::backupDirectoryLabel(),
            'dataDirectory' => $settings['data_directory'] ?? '',
            'lastBackupTime' => $settings['last_backup_time'] ?? '-',
            'lastBackupSize' => $settings['last_backup_size'] ?? '-',
            'lastBackupPath' => $settings['last_backup_path'] ?? '-',
            'lastRestoreTime' => $settings['last_restore_time'] ?? '-',
            'lastRestorePath' => $settings['last_restore_path'] ?? '-',
            'backupAutoEnabled' => ($settings['backup_auto_enabled'] ?? '0') === '1',
            'backupScheduleDays' => (int) ($settings['backup_schedule_days'] ?? 14),
            'backupEmailRecipient' => $settings['backup_email_recipient'] ?? 'muhamadsatria.dev@gmail.com',
            'backupEmailSender' => (string) config('mail.from.address', ''),
            'backupEmailPasswordConfigured' => filled(config('mail.mailers.smtp.password')),
            'backupNextRunAt' => $settings['backup_next_run_at'] ?? '-',
            'lastBackupEmailTime' => $settings['last_backup_email_time'] ?? '-',
            'lastBackupEmailStatus' => $settings['last_backup_email_status'] ?? '-',
            'lastBackupEmailError' => $settings['last_backup_email_error'] ?? '',
            'auditLogs' => $auditLogs,
        ]);
    }

    public function saveGmailAccount(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'gmail_sender' => ['required', 'email', 'max:255'],
            'gmail_app_password' => ['nullable', 'string', 'max:255'],
            'backup_email_recipient' => ['required', 'email', 'max:255'],
        ]);

        $this->saveSetting('gmail_sender', $validated['gmail_sender']);
        $this->saveSetting('backup_email_recipient', $validated['backup_email_recipient']);

        if (filled($validated['gmail_app_password'] ?? null)) {
            $this->saveSetting('gmail_app_password', $validated['gmail_app_password']);
        }

        $this->applyMailSettings($this->settingsMap());
        $audit->log('settings.gmail.save', $validated['gmail_sender'], 'Akun Gmail diperbarui.');

        return back()->with('success', 'Akun Gmail berhasil disimpan.');
    }

    public function testGmailConnection(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->applyMailSettings($this->settingsMap());

        $recipient = trim((string) $request->input('backup_email_recipient', ''));
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['backup_email' => 'Email penerima untuk uji koneksi tidak valid.']);
        }

        try {
            Mail::raw(
                "Ini adalah email uji koneksi Gmail untuk aplikasi TB Ade Pasir.\n\nWaktu uji: ".now()->format('d M Y H:i:s'),
                function ($message) use ($recipient): void {
                    $message->to($recipient)->subject('Uji Koneksi Email Backup TB Ade Pasir');
                }
            );
        } catch (Throwable $exception) {
            Log::warning('Uji koneksi Gmail gagal.', ['message' => $exception->getMessage()]);
            $audit->log('settings.gmail.test', $recipient, 'Uji koneksi email gagal.', [
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors(['backup_email' => 'Uji koneksi Gmail gagal: '.$exception->getMessage()]);
        }

        $audit->log('settings.gmail.test', $recipient, 'Uji koneksi email berhasil.');

        return back()->with('success', 'Email uji berhasil dikirim ke '.$recipient.'.');
    }

    public function saveBackupEmailSettings(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'backup_auto_enabled' => ['nullable', 'boolean'],
            'backup_schedule_days' => ['required', 'integer', 'in:7,14,30'],
            'backup_email_recipient' => ['required', 'email', 'max:255'],
        ], [
            'backup_email_recipient.required' => 'Email penerima wajib diisi.',
            'backup_email_recipient.email' => 'Format email penerima tidak valid.',
        ]);

        $enabled = ($validated['backup_auto_enabled'] ?? false) ? '1' : '0';
        $this->saveSetting('backup_auto_enabled', $enabled);
        $this->saveSetting('backup_schedule_days', (string) $validated['backup_schedule_days']);
        $this->saveSetting('backup_email_recipient', $validated['backup_email_recipient']);
        $this->saveSetting('backup_next_run_at', now()->addDays((int) $validated['backup_schedule_days'])->format('d M Y H:i:s'));

        $audit->log('settings.backup_email.save', $validated['backup_email_recipient'], 'Pengaturan backup email diperbarui.', [
            'enabled' => $enabled === '1',
            'schedule_days' => (int) $validated['backup_schedule_days'],
        ]);

        return back()->with('success', 'Pengaturan backup email berhasil disimpan.');
    }

    public function triggerBackupEmail(DatabaseBackupEmailService $backupEmail, AuditLogger $audit): RedirectResponse
    {
        set_time_limit(0);

        try {
            $result = $backupEmail->createAndSend();
            $interval = (int) ($this->settingsMap()['backup_schedule_days'] ?? 14);
            $this->saveSetting('backup_next_run_at', now()->addDays(max(1, $interval))->format('d M Y H:i:s'));

            $audit->log('backup.email.trigger', $result['file'] ?? null, 'Backup database dibuat dan dikirim via email.', [
                'recipient' => $result['recipient'],
                'size' => $result['size'],
            ]);

            return back()->with('success', 'Backup berhasil dibuat dan dikirim ke '.$result['recipient'].' pada '.$result['time'].'.');
        } catch (Throwable $exception) {
            $this->saveSetting('last_backup_email_status', 'Gagal');
            $this->saveSetting('last_backup_email_error', $exception->getMessage());
            Log::error('Backup database email gagal.', ['message' => $exception->getMessage()]);
            $audit->log('backup.email.trigger', null, 'Backup database email gagal.', [
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors(['backup_email' => 'Backup email gagal: '.$exception->getMessage()]);
        }
    }

    public function chooseDirectory(DesktopBridge $desktop, AuditLogger $audit): RedirectResponse
    {
        if (Runtime::isWeb()) {
            return back()->withErrors(['data_directory' => 'Pemilihan folder hanya tersedia di aplikasi desktop.']);
        }

        $folder = $desktop->selectExportFolder(
            'Pilih Folder Data TB Ade Pasir',
            $this->settingsMap()['data_directory'] ?? null
        );

        if ($folder === null) {
            return back()->withErrors(['data_directory' => 'Pemilihan folder dibatalkan atau gagal.']);
        }

        $this->saveSetting('data_directory', $folder);
        $audit->log('settings.directory.choose', $folder, 'Folder data diperbarui.');

        return back()->with('success', 'Folder data berhasil diperbarui.');
    }

    public function savePrinterMapping(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'printer_kasir' => ['nullable', 'string', 'max:255'],
            'printer_kantor' => ['nullable', 'string', 'max:255'],
        ]);

        $this->saveSetting('printer_kasir', $validated['printer_kasir'] ?? null);
        $this->saveSetting('printer_kantor', $validated['printer_kantor'] ?? null);

        $audit->log('settings.printer.save', null, 'Pemetaan printer diperbarui.', [
            'printer_kasir' => $validated['printer_kasir'] ?? null,
            'printer_kantor' => $validated['printer_kantor'] ?? null,
        ]);

        return back()->with('success', 'Pengaturan printer berhasil disimpan.');
    }

    public function testPrinter(Request $request, DesktopBridge $desktop, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'printer_type' => ['required', 'in:kasir,kantor'],
        ]);

        if (Runtime::isWeb()) {
            return back()->withErrors([
                'printer' => 'Tes printer langsung hanya tersedia di aplikasi desktop. Pada mode web, cetak akan diarahkan ke agen cetak lokal.',
            ]);
        }

        $settings = $this->settingsMap();
        $isReceipt = $validated['printer_type'] === 'kasir';
        $printerName = $settings[$isReceipt ? 'printer_kasir' : 'printer_kantor'] ?? null;

        $html = view('prints.printer-test', [
            'title' => $isReceipt ? 'TEST PRINTER KASIR' : 'TEST PRINTER KANTOR',
            'paper' => $isReceipt ? 'receipt' : 'a4',
            'printerName' => $printerName ?: 'Printer Default',
        ])->render();

        $printed = $desktop->printHtml(
            $html,
            $printerName,
            $isReceipt
                ? ['pageSize' => ['width' => 80000, 'height' => 75000], 'landscape' => false]
                : ['pageSize' => ['width' => 210000, 'height' => 90000], 'landscape' => false]
        );

        if (! $printed) {
            return back()->withErrors([
                'printer' => 'NativePHP belum aktif atau printer tidak dapat diakses.',
            ]);
        }

        $audit->log('settings.printer.test', $validated['printer_type'], 'Halaman uji printer dikirim.');

        return back()->with('success', 'Halaman uji berhasil dikirim ke printer.');
    }

    public function triggerBackup(DatabaseBackupService $backup, AuditLogger $audit): BinaryFileResponse|RedirectResponse
    {
        set_time_limit(0);

        $fileName = 'tb39_backup_'.now()->format('Ymd_His').'.'.$backup->extension();
        $filePath = Runtime::backupDirectory().DIRECTORY_SEPARATOR.$fileName;

        try {
            $backup->create($filePath);

            $size = $this->humanFileSize((int) (@filesize($filePath) ?: 0));
            $time = now()->format('d M Y H:i:s');

            // Simpan label relatif, bukan path absolut server.
            $this->saveSetting('last_backup_time', $time);
            $this->saveSetting('last_backup_size', $size);
            $this->saveSetting('last_backup_path', $fileName);

            $audit->log('backup.trigger', $fileName, 'Backup database dibuat dan diunduh.', [
                'size' => $size,
            ]);

            return response()
                ->download($filePath, $fileName, ['Content-Type' => 'application/octet-stream'])
                ->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            Log::error('Backup database gagal.', ['message' => $exception->getMessage()]);
            $audit->log('backup.trigger', $fileName, 'Backup database gagal.', [
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors(['backup' => 'Backup gagal: '.$exception->getMessage()]);
        }
    }

    public function triggerRestore(Request $request, DatabaseBackupService $backup, AuditLogger $audit): RedirectResponse
    {
        set_time_limit(0);

        $uploadedFile = $request->file('restore_file');
        $uploadError = ($uploadedFile && method_exists($uploadedFile, 'getErrorMessage'))
            ? trim((string) $uploadedFile->getErrorMessage())
            : '';

        $maxKilobytes = max(1024, (int) config('runtime.restore_max_kilobytes', 51200));

        $validated = $request->validate([
            'restore_file' => ['required', 'file', 'max:'.$maxKilobytes, 'extensions:sql,sqlite,db'],
        ], [
            'restore_file.required' => 'Pilih file cadangan yang akan dipulihkan.',
            'restore_file.file' => 'File cadangan tidak valid.',
            'restore_file.uploaded' => 'File cadangan gagal diunggah. Pastikan ukurannya tidak melebihi batas unggah aplikasi.'
                .($uploadError !== '' ? ' Detail: '.$uploadError : ''),
            'restore_file.max' => 'Ukuran file cadangan terlalu besar.',
            'restore_file.extensions' => 'File cadangan harus berekstensi .sql, .sqlite, atau .db.',
        ]);

        $driver = $backup->driver();
        $extension = strtolower((string) $validated['restore_file']->getClientOriginalExtension());
        $allowed = $driver === 'sqlite' ? ['sqlite', 'db'] : ['sql'];

        if (! in_array($extension, $allowed, true)) {
            return back()->withErrors([
                'restore' => $driver === 'sqlite'
                    ? 'Database SQLite hanya dapat dipulihkan dari file .sqlite atau .db.'
                    : 'Database MySQL hanya dapat dipulihkan dari file .sql.',
            ]);
        }

        $directory = Runtime::restoreDirectory();
        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            return back()->withErrors(['restore' => 'Folder sementara restore tidak dapat dibuat.']);
        }

        $safeName = 'restore_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(4)).'.'.$extension;
        $originalName = basename((string) $validated['restore_file']->getClientOriginalName());
        $validated['restore_file']->move($directory, $safeName);
        $uploadedPath = $directory.DIRECTORY_SEPARATOR.$safeName;

        $maintenanceEnabled = false;

        try {
            Artisan::call('down');
            $maintenanceEnabled = true;

            $backup->restore($uploadedPath);

            $time = now()->format('d M Y H:i:s');

            // Simpan nama file asli saja; tidak menyimpan path absolut apa pun.
            $this->saveSetting('last_restore_time', $time);
            $this->saveSetting('last_restore_path', $originalName);

            $audit->log('restore.trigger', $originalName, 'Restore database berhasil.', [
                'driver' => $driver,
            ]);

            // Migrasi pasca-restore sudah selesai di DatabaseBackupService::restoreSqlite().
            // Session lama berasal dari database sebelum restore, jadi dibuang dan token dibuat ulang.
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return back()->with('success', 'Restore berhasil. Silakan muat ulang halaman atau login kembali bila diperlukan.');
        } catch (Throwable $exception) {
            Log::error('Restore database gagal.', ['message' => $exception->getMessage()]);
            $audit->log('restore.trigger', null, 'Restore database gagal.', [
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors(['restore' => 'Restore gagal: '.$exception->getMessage()]);
        } finally {
            @unlink($uploadedPath);

            if ($maintenanceEnabled) {
                try {
                    Artisan::call('up');
                } catch (Throwable $exception) {
                    Log::warning('Gagal menonaktifkan maintenance mode setelah restore.', [
                        'message' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }

    private function applyMailSettings(array $settings): void
    {
        if (! empty($settings['gmail_sender'])) {
            config([
                'mail.from.address' => $settings['gmail_sender'],
                'mail.mailers.smtp.username' => $settings['gmail_sender'],
            ]);
        }

        if (! empty($settings['gmail_app_password'])) {
            config(['mail.mailers.smtp.password' => $settings['gmail_app_password']]);
        }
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

    private function humanFileSize(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return number_format($bytes, $unit === 'B' ? 0 : 2, ',', '.').' '.$unit;
            }
            $bytes = (int) round($bytes / 1024);
        }

        return $bytes.' B';
    }
}
