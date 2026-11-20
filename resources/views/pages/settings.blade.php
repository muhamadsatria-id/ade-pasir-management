@extends('layouts.app')

@section('title', 'Pengaturan Sistem | Toko Bangunan 39')
<!-- @section('page_title', 'Pengaturan Sistem') -->
<!-- @section('active_page', 'settings') -->

@section('content')
<div class="space-y-lg">
    <div>
        <h2 class="tb-page-title">Pengaturan Sistem & Cadangan Data</h2>
        <p class="tb-page-subtitle mt-1">Atur printer, folder lokal, backup, dan restore aplikasi desktop luring.</p>
    </div>

    <div class="grid grid-cols-1 gap-lg xl:grid-cols-2">
        <section class="tb-card">
            <div class="tb-card-header">
                <div>
                    <h3 class="tb-card-title">Printer Lokal</h3>
                    <p class="tb-card-subtitle">Printer terdeteksi dari sistem operasi atau NativePHP.</p>
                </div>
                <span class="tb-status {{ $nativeAvailable ? 'tb-status-success' : 'tb-status-warning' }}">
                    {{ $nativeAvailable ? 'Aktif' : 'Mode Browser' }}
                </span>
            </div>

            <form method="POST" action="{{ route('settings.save_printers') }}" class="space-y-md p-lg">
                @csrf
                <div>
                    <label class="tb-label" for="printer_kasir_select">Printer Kasir Thermal</label>
                    <select id="printer_kasir_select" name="printer_kasir" class="tb-control">
                        <option value="">Gunakan printer default</option>
                        @foreach ($availablePrinters as $printer)
                            <option value="{{ $printer }}" @selected($printerKasir === $printer)>{{ $printer }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="tb-label" for="printer_kantor_select">Printer Kantor A4</label>
                    <select id="printer_kantor_select" name="printer_kantor" class="tb-control">
                        <option value="">Gunakan printer default</option>
                        @foreach ($availablePrinters as $printer)
                            <option value="{{ $printer }}" @selected($printerKantor === $printer)>{{ $printer }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="tb-btn tb-btn-primary"><span class="material-symbols-outlined">save</span>Simpan Printer</button>
                </div>
            </form>

            <div class="flex flex-wrap gap-sm border-t border-outline-variant p-lg">
                <form method="POST" action="{{ route('settings.test_printer') }}">
                    @csrf
                    <input type="hidden" name="printer_type" value="kasir">
                    <button type="submit" class="tb-btn tb-btn-secondary"><span class="material-symbols-outlined">receipt_long</span>Tes Printer Kasir</button>
                </form>
                <form method="POST" action="{{ route('settings.test_printer') }}">
                    @csrf
                    <input type="hidden" name="printer_type" value="kantor">
                    <button type="submit" class="tb-btn tb-btn-secondary"><span class="material-symbols-outlined">print</span>Tes Printer A4</button>
                </form>
            </div>
        </section>

        <section class="tb-card">
            <div class="tb-card-header">
                <div>
                    <h3 class="tb-card-title">Folder Data & Cadangan</h3>
                    <p class="tb-card-subtitle">Folder ini dipakai untuk backup dan ekspor. Database aktif NativePHP tetap berada pada AppData aplikasi.</p>
                </div>
            </div>
            <div class="space-y-md p-lg">
                <div>
                    <label class="tb-label">Folder Terpilih</label>
                    <div class="rounded-xl border border-outline-variant bg-surface-container-low p-md font-mono text-body-md text-on-surface">{{ $dataDirectory ?: 'Belum dipilih' }}</div>
                </div>
                <form method="POST" action="{{ route('settings.choose_directory') }}">
                    @csrf
                    <button type="submit" class="tb-btn tb-btn-primary"><span class="material-symbols-outlined">folder_open</span>Pilih Folder</button>
                </form>
                <p class="text-label-md text-on-surface-variant">Dialog pemilihan folder berjalan secara lokal dan tidak memerlukan internet.</p>
            </div>
        </section>

        <section class="tb-card xl:col-span-2">
            <div class="tb-card-header">
                <div>
                    <h3 class="tb-card-title">Backup & Restore</h3>
                    <p class="tb-card-subtitle">SQLite digunakan otomatis pada build NativePHP. MySQL tetap didukung saat mode web lokal.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-lg p-lg lg:grid-cols-2">
                <div class="rounded-xl border border-outline-variant bg-surface-container-low p-lg">
                    <div class="mb-md flex items-center gap-md">
                        <span class="material-symbols-outlined text-3xl text-primary">backup</span>
                        <div><h4 class="font-bold text-on-surface">Buat Cadangan</h4><p class="text-body-md text-on-surface-variant">Simpan salinan database ke folder terpilih.</p></div>
                    </div>
                    <form method="POST" action="{{ route('settings.backup') }}">
                        @csrf
                        <button type="submit" class="tb-btn tb-btn-primary"><span class="material-symbols-outlined">save</span>Backup Sekarang</button>
                    </form>
                </div>

                <div class="rounded-xl border border-outline-variant bg-surface-container-low p-lg">
                    <div class="mb-md flex items-center gap-md">
                        <span class="material-symbols-outlined text-3xl text-error">restore</span>
                        <div><h4 class="font-bold text-on-surface">Pulihkan Cadangan</h4><p class="text-body-md text-on-surface-variant">Pilih file lokal lalu mulai ulang aplikasi.</p></div>
                    </div>
                    <form method="POST" action="{{ route('settings.restore') }}" onsubmit="return confirm('Restore akan menimpa database aktif. Lanjutkan?')">
                        @csrf
                        <button type="submit" class="tb-btn tb-btn-danger"><span class="material-symbols-outlined">restore_page</span>Pilih dan Restore</button>
                    </form>
                </div>
            </div>

            <div class="border-t border-outline-variant p-lg">
                <div class="mb-md flex items-start gap-md">
                    <span class="material-symbols-outlined text-3xl text-primary">mail</span>
                    <div>
                        <h4 class="font-bold text-on-surface">Backup Otomatis via Email</h4>
                        <p class="text-body-md text-on-surface-variant">Kirim file database sebagai lampiran beserta waktu dan ukuran backup.</p>
                    </div>
                </div>

                <div class="mb-md rounded-xl border border-outline-variant bg-surface-container-lowest p-md">
                    <h5 class="mb-md font-bold text-on-surface">Pengaturan Akun Gmail</h5>
                    <form id="save-gmail-form" method="POST" action="{{ route('settings.save_gmail') }}" class="grid grid-cols-1 gap-md md:grid-cols-2">
                        @csrf
                        <div>
                            <label class="tb-label" for="gmail_sender">Email Gmail pengirim</label>
                            <input id="gmail_sender" name="gmail_sender" type="email"
                                value="{{ $backupEmailSender }}" class="tb-control" required>
                        </div>
                        <div>
                            <label class="tb-label" for="gmail_app_password">Gmail App Password</label>
                            <input id="gmail_app_password" name="gmail_app_password" type="password"
                                value="" class="tb-control"
                                autocomplete="new-password"
                                placeholder="{{ $backupEmailPasswordConfigured ? 'App Password sudah tersimpan — isi jika ingin mengganti' : 'Masukkan App Password Gmail' }}">
                        </div>
                        <div class="md:col-span-2">
                            <label class="tb-label" for="gmail_recipient">Email penerima backup</label>
                            <input id="gmail_recipient" name="backup_email_recipient" type="email"
                                value="{{ $backupEmailRecipient }}" class="tb-control" required>
                        </div>
                    </form>

                    <div class="mt-md flex flex-wrap items-center gap-2">
                        <button type="submit" form="save-gmail-form" class="tb-btn tb-btn-primary">
                            <span class="material-symbols-outlined">save</span>
                            Simpan Akun Gmail
                        </button>

                        <form method="POST" action="{{ route('settings.test_gmail') }}">
                            @csrf
                            <input type="hidden" name="backup_email_recipient" value="{{ $backupEmailRecipient }}">
                            <button type="submit" class="tb-btn tb-btn-secondary">
                                <span class="material-symbols-outlined">alternate_email</span>
                                Uji Pengiriman Email
                            </button>
                        </form>
                    </div>
                </div>

                <form id="save-backup-email-form" method="POST" action="{{ route('settings.save_backup_email') }}" class="grid grid-cols-1 gap-md md:grid-cols-4">
                    @csrf
                    <div>
                        <label class="tb-label">Status Otomatis</label>
                        <label class="flex h-11 items-center gap-2 rounded-xl border border-outline-variant bg-surface px-3 text-body-md text-on-surface">
                            <input type="checkbox" name="backup_auto_enabled" value="1" @checked($backupAutoEnabled)>
                            Aktifkan otomatis
                        </label>
                    </div>

                    <div>
                        <label class="tb-label" for="backup_schedule_days">Jadwal</label>
                        <select id="backup_schedule_days" name="backup_schedule_days" class="tb-control">
                            <option value="7" @selected($backupScheduleDays === 7)>Setiap 1 minggu</option>
                            <option value="14" @selected($backupScheduleDays === 14)>Setiap 2 minggu</option>
                            <option value="30" @selected($backupScheduleDays === 30)>Setiap 1 bulan</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="tb-label" for="backup_email_recipient">Email penerima</label>
                        <input id="backup_email_recipient" name="backup_email_recipient" type="email"
                            value="{{ $backupEmailRecipient }}" class="tb-control" required>
                    </div>
                </form>

                <div class="mt-md flex flex-wrap items-center gap-2">
                    <button type="submit" form="save-backup-email-form" class="tb-btn tb-btn-primary">
                        <span class="material-symbols-outlined">save</span>
                        Simpan Jadwal
                    </button>

                    <form method="POST" action="{{ route('settings.send_backup_email') }}">
                        @csrf
                        <button type="submit" class="tb-btn tb-btn-secondary">
                            <span class="material-symbols-outlined">send</span>
                            Backup & Kirim Sekarang
                        </button>
                    </form>
                </div>

            </div>

            <div class="grid grid-cols-1 gap-sm border-t border-outline-variant p-lg text-body-md md:grid-cols-2">
                <div><span class="text-on-surface-variant">Backup terakhir:</span> <strong>{{ $lastBackupTime }}</strong></div>
                <div class="truncate"><span class="text-on-surface-variant">Lokasi:</span> <strong>{{ $lastBackupPath }}</strong></div>
                <div><span class="text-on-surface-variant">Ukuran:</span> <strong>{{ $lastBackupSize }}</strong></div>
                <div><span class="text-on-surface-variant">Restore terakhir:</span> <strong>{{ $lastRestoreTime }}</strong></div>
                <div><span class="text-on-surface-variant">Jadwal berikutnya:</span> <strong>{{ $backupNextRunAt }}</strong></div>
                <div class="truncate"><span class="text-on-surface-variant">Penerima:</span> <strong>{{ $backupEmailRecipient ?: '-' }}</strong></div>
            </div>
        </section>
    </div>
</div>
@endsection
