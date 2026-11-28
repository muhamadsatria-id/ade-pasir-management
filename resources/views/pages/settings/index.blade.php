@extends('layouts.app')

@section('title', 'Pengaturan Sistem | Toko Bangunan 39')
<!-- @section('page_title', 'Pengaturan Sistem') -->
<!-- @section('active_page', 'settings') -->

@section('content')
<div class="flex flex-col gap-xl w-full max-w-[1440px] mx-auto">
    <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline-lg text-on-surface tracking-tight">Pengaturan Sistem &amp; Cadangan Data</h1>
            <!-- <p class="font-body text-body-md text-on-surface-variant mt-1">.</p> -->
        </div>
    </section>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-lg items-stretch">
        <section aria-labelledby="heading-printer-folder" class="bg-surface-container-lowest border border-outline-variant rounded-md p-xl flex flex-col justify-between gap-xl">
            <div class="flex flex-col gap-lg">
                <div class="flex items-center justify-between gap-md pb-md border-b border-outline-variant">
                    <div>
                        <h2 id="heading-printer-folder" class="font-headline text-headline-md text-on-surface">Printer Lokal</h2>
                        <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Konfigurasi perangkat cetak kasir dan dokumen kantor.</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md shrink-0 {{ $nativeAvailable ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' }}">
                        <span class="font-label text-label-sm">{{ $nativeAvailable ? 'Aktif' : 'Mode Browser' }}</span>
                    </span>
                </div>

                <form id="printer-settings-form" method="POST" action="{{ route('settings.save_printers') }}" class="flex flex-col gap-md">
                    @csrf
                    <div>
                        <label class="block font-label text-label-sm text-on-surface-variant uppercase tracking-wider mb-1.5" for="printer_kasir_select">Printer Kasir Thermal</label>
                        <select id="printer_kasir_select" name="printer_kasir" class="w-full rounded bg-surface-container-low border border-outline-variant text-on-surface font-body text-body-md px-3 py-2 focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">Gunakan printer default</option>
                            @foreach ($availablePrinters as $printer)
                                <option value="{{ $printer }}" @selected($printerKasir === $printer)>{{ $printer }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-label text-label-sm text-on-surface-variant uppercase tracking-wider mb-1.5" for="printer_kantor_select">Printer Kantor A4</label>
                        <select id="printer_kantor_select" name="printer_kantor" class="w-full rounded bg-surface-container-low border border-outline-variant text-on-surface font-body text-body-md px-3 py-2 focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">Gunakan printer default</option>
                            @foreach ($availablePrinters as $printer)
                                <option value="{{ $printer }}" @selected($printerKantor === $printer)>{{ $printer }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('settings.test_printer') }}">
                            @csrf
                            <input type="hidden" name="printer_type" value="kasir">
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low transition-colors">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">receipt_long</span>
                                <span class="font-label text-label-md">Tes Printer Kasir</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('settings.test_printer') }}">
                            @csrf
                            <input type="hidden" name="printer_type" value="kantor">
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-surface-container-lowest border border-outline-variant text-on-surface hover:bg-surface-container-low transition-colors">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">print</span>
                                <span class="font-label text-label-md">Tes Printer A4</span>
                            </button>
                        </form>
                    </div>

                    <button type="submit" form="printer-settings-form" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-primary text-on-primary hover:bg-secondary transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
                        <span class="font-label text-label-md">Simpan</span>
                    </button>
                </div>
            </div>

            <div class="border-t border-outline-variant"></div>

            <div class="flex flex-col gap-md">
                <div>
                    <h3 class="font-headline text-headline-md text-on-surface">Folder Data &amp; Cadangan</h3>
                    <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Tentukan direktori lokal untuk menyimpan file cadangan database.</p>
                </div>

                <div>
                    <label class="block font-label text-label-sm text-on-surface-variant uppercase tracking-wider mb-1.5">Folder Terpilih</label>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <div class="flex-1 rounded bg-surface-container-low border border-outline-variant px-3 py-2 font-mono text-mono-sm text-on-surface-variant truncate">{{ $dataDirectory ?: 'Belum dipilih' }}</div>
                        <form method="POST" action="{{ route('settings.choose_directory') }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded bg-primary text-on-primary hover:bg-secondary transition-colors">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">folder_open</span>
                                <span class="font-label text-label-md">Pilih Folder</span>
                            </button>
                        </form>
                    </div>
                    <p class="font-body text-body-sm text-on-surface-variant mt-2">Dialog pemilihan folder berjalan secara lokal dan tidak memerlukan internet.</p>
                </div>
            </div>
        </section>

        <section aria-labelledby="heading-backup-restore" class="bg-surface-container-lowest border border-outline-variant rounded-md p-xl flex flex-col justify-between gap-lg">
            <div class="flex flex-col gap-lg">
                <div class="pb-md border-b border-outline-variant">
                    <h2 id="heading-backup-restore" class="font-headline text-headline-md text-on-surface">Backup &amp; Restore</h2>
                    <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Kelola salinan cadangan dan pemulihan database lokal.</p>
                </div>

                <div class="rounded-md bg-surface-container-low border border-outline-variant p-lg flex flex-col sm:flex-row sm:items-center justify-between gap-md">
                    <div>
                        <h3 class="font-headline text-title-md text-on-surface">Buat Cadangan</h3>
                        <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Simpan salinan database ke folder terpilih.</p>
                    </div>
                    <form method="POST" action="{{ route('settings.backup') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded bg-primary text-on-primary hover:bg-secondary transition-colors">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">backup</span>
                            <span class="font-label text-label-md">Backup Sekarang</span>
                        </button>
                    </form>
                </div>

                <div class="rounded-md bg-surface-container-low border border-outline-variant p-lg flex flex-col gap-md">
                    <div>
                        <h3 class="font-headline text-title-md text-on-surface">Pulihkan Cadangan</h3>
                        <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Pilih file lokal lalu mulai ulang aplikasi.</p>
                    </div>

                    <form method="POST" action="{{ route('settings.restore') }}" enctype="multipart/form-data" onsubmit="return confirm('Restore akan menimpa database aktif. Lanjutkan?')">
                        @csrf
                        <div>
                            <label class="block font-label text-label-sm text-on-surface-variant uppercase tracking-wider mb-1.5" for="restore_file">File Cadangan</label>
                            <label for="restore_file" class="flex items-center gap-2 w-full rounded bg-surface-container-lowest border border-outline-variant px-2.5 py-1.5 cursor-pointer hover:border-primary transition-colors">
                                <span class="px-2.5 py-1 rounded-sm bg-surface-container text-on-surface font-label text-label-md shrink-0">Pilih File</span>
                                <span id="backup-file-name" class="font-body text-body-sm text-on-surface-variant truncate">Belum ada file dipilih</span>
                                <input id="restore_file" name="restore_file" type="file" accept=".sql,.sqlite,.db" class="sr-only" required>
                            </label>
                            <p class="font-body text-body-sm text-on-surface-variant mt-1.5">Format yang didukung: .sqlite, .db, atau .sql sesuai driver database aktif.</p>
                        </div>

                        <div class="flex items-center justify-end pt-0.5">
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-error text-on-error hover:opacity-90 transition-opacity">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">restore_page</span>
                                <span class="font-label text-label-md">Pilih dan Restore</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- <div class="border-t border-outline-variant p-lg">
                    <div class="mb-md flex items-start gap-md">
                        <div>
                            <h4 class="font-bold text-on-surface">Backup Otomatis via Email</h4>
                        </div>
                    </div>

                    <div class="mb-md rounded-md border border-outline-variant bg-surface-container-lowest p-md">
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
                            <label class="flex h-11 items-center gap-2 rounded-md border border-outline-variant bg-surface px-3 text-body-md text-on-surface">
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

                </div> -->
            </div>

            <div class="border-t border-outline-variant pt-lg grid grid-cols-1 sm:grid-cols-2 gap-x-lg gap-y-2">
                <div class="flex flex-col gap-1.5">
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Backup terakhir: <span class="font-mono text-mono-sm text-on-surface font-medium whitespace-nowrap">{{ $lastBackupTime }}</span>
                    </p>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Ukuran: <span class="font-label text-label-md text-on-surface tabular-nums">{{ $lastBackupSize }}</span>
                    </p>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Jadwal berikutnya: <span class="font-label text-label-md text-on-surface">{{ $backupNextRunAt }}</span>
                    </p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Lokasi: <span class="font-mono text-mono-sm text-on-surface truncate block">{{ $lastBackupPath }}</span>
                    </p>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Restore terakhir: <span class="font-mono text-mono-sm text-on-surface font-medium whitespace-nowrap">{{ $lastRestoreTime }}</span>
                    </p>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Penerima: <span class="font-label text-label-md text-on-surface">{{ $backupEmailRecipient ?: '-' }}</span>
                    </p>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('restore_file');
        const fileName = document.getElementById('backup-file-name');
        if (!input || !fileName) return;

        input.addEventListener('change', function () {
            const hasFile = input.files && input.files.length > 0;
            fileName.textContent = hasFile ? input.files[0].name : 'Belum ada file dipilih';
            fileName.classList.toggle('text-on-surface', hasFile);
            fileName.classList.toggle('text-on-surface-variant', !hasFile);
        });
    });
</script>
@endpush
