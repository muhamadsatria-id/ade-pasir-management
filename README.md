# Toko Bangunan 39 (TB39)

Aplikasi Point of Sale (POS) dan inventori untuk toko bangunan. Aplikasi ini menangani penjualan, pembelian, stok, harga khusus, piutang, penagihan, laporan, pencetakan struk/invoice, serta backup database. Dapat dijalankan sebagai aplikasi web Laravel atau sebagai aplikasi desktop melalui NativePHP/Electron.

## Teknologi

- PHP `^8.3`, Laravel `13`
- Blade + Tailwind CSS `v4` (CSS-first via `@theme`) dan Vite `7`
- SQLite sebagai database default (MySQL juga didukung), queue/cache/session memakai driver `database`
- NativePHP `^2.2` / Electron untuk build desktop
- DomPDF dan Maatwebsite Excel untuk ekspor PDF/Excel
- JavaScript vanilla di `resources/js/app.js`; aset dan font disimpan lokal (tanpa CDN)

## Fitur utama

| Area | Kemampuan |
| --- | --- |
| Dashboard | Omset hari ini, piutang berjalan, jumlah nota, grafik 7/30 hari, transaksi terbaru |
| Produk & stok | CRUD barang, import Excel, kode otomatis, sinkronisasi `stok_barang` |
| Pelanggan & master data | CRUD pelanggan, supplier, dan salesman |
| Harga khusus | Harga per pelanggan/barang, template import, preview, dan eksekusi import |
| Penjualan | Transaksi tunai/tempo, cari produk, refund, detail transaksi, riwayat cetak |
| Pencetakan | Struk dan invoice RAW ke printer, invoice ESC/P 80 kolom, surat jalan, riwayat cetak |
| Pembelian | CRUD pembelian, detail barang, pembayaran pembelian, invoice, ekspor Excel |
| Penyesuaian stok | Draft adjustment dan sinkronisasi stok per barang atau semua barang |
| Piutang & tagihan | Cicilan piutang, riwayat pembayaran, data tagihan, settlement, ekspor Excel/PDF |
| Laporan | Laporan penjualan dan inventori (tampilan, PDF, Excel) |
| Pengaturan | Mapping printer, direktori data, akun Gmail, backup email, backup/restore database, audit log |

## Persyaratan

- PHP `^8.3` dengan ekstensi SQLite, Composer, dan Node.js/npm
- MySQL opsional (untuk migrasi data dari/ke SQLite)
- Windows spooler untuk pencetakan RAW; printer dot-matrix 80 kolom untuk ESC/P

## Menjalankan secara lokal (web)

`.env` sudah tersedia di repositori dan **`.env.example` tidak ada**. Jangan menjalankan `composer setup` apa adanya, karena skrip tersebut gagal pada langkah menyalin `.env.example`. Gunakan `.env` yang ada dan jangan meng-commit perubahan kredensial di dalamnya.

```bash
composer install
npm install
```

Pastikan nilai berikut di `.env`:

```dotenv
APP_ENV=local
APP_RUNTIME=web
DB_CONNECTION=sqlite
```

`APP_ENV=local` penting agar perintah artisan yang memakai `ConfirmableTrait` (misalnya `migrate --force`) tidak menolak berjalan. Mode `web` juga mencegah aplikasi menjalankan migrasi otomatis, auto-seed, dialog NativePHP, atau pencetakan saat boot.

Buat file database SQLite bila belum ada, lalu migrasi dan seed akun admin:

```bash
# Git Bash / Linux / macOS
touch database/database.sqlite

# PowerShell (alternatif)
# New-Item -ItemType File -Path database\database.sqlite -Force

php artisan migrate
php artisan db:seed --class=UserSeeder
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000/login` dan masuk dengan:

- Username: `admin`
- Password: `password123`

Seeder di atas hanya membuat akun admin. `php artisan db:seed` tanpa argumen juga menjalankan `DemoPerbaikanSeeder`, sehingga akan menambahkan data demo ke database.

## Mode desktop (NativePHP)

Set `APP_RUNTIME=desktop` hanya untuk build/demo NativePHP:

```bash
APP_RUNTIME=desktop composer native:dev
```

Saat aplikasi desktop dibuka, `NativeAppServiceProvider` menjalankan `native:migrate --force`, membuat akun `admin` jika belum ada, mencoba `backup:email`, lalu membuka jendela 1280x800 (minimum 1024x650). Untuk membuat installer:

```bash
php artisan native:build
```

Perubahan pada `resources/css/app.css` atau `resources/js/app.js` harus diikuti `npm run build`, karena `public/build/` ikut tersimpan di repositori.

## Perintah penting

| Perintah | Fungsi |
| --- | --- |
| `composer dev` | Server web + queue worker + Pail + Vite |
| `composer native:dev` | Aplikasi NativePHP + Vite |
| `npm run dev` / `npm run build` | Vite development/build |
| `php artisan migrate` | Migrasi skema database |
| `php artisan db:seed --class=UserSeeder` | Membuat akun admin awal |
| `php artisan view:cache` | Memvalidasi kompilasi sebagian view Blade |
| `php artisan route:list` | Daftar route HTTP |
| `php artisan backup:email --force` | Buat dan kirim backup database lewat email |
| `php artisan db:migrate-sqlite-to-mysql` | Simulasi migrasi data SQLite ke MySQL (dry-run) |
| `php artisan db:migrate-sqlite-to-mysql --execute` | Jalankan migrasi data SQLite ke MySQL |
| `vendor/bin/pint <path>` | Format file tertentu (tanpa script composer khusus) |

Untuk backup email otomatis, jadwal `backup:email` berjalan setiap pukul 02:00 (`routes/console.php`). Tanpa `--force`, perintah hanya bekerja jika `backup_auto_enabled=1` dan interval jadwal telah terlampaui.

## Variabel lingkungan

| Variabel | Keterangan |
| --- | --- |
| `APP_ENV` | Set `local` untuk pengembangan dan perintah artisan interaktif |
| `APP_RUNTIME` | `web` (default) atau `desktop` (NativePHP) |
| `DB_CONNECTION` | `sqlite` (default) atau `mysql` |
| `SQLITE_LEGACY_DATABASE` | Path database SQLite sumber untuk `db:migrate-sqlite-to-mysql` |
| `TB39_BACKUP_DIRECTORY` | Folder terkelola untuk backup; tidak pernah diambil dari input pengguna |
| `TB39_RESTORE_MAX_KB` | Batas ukuran file restore, default `51200` KB |
| `TB39_ADMIN_USERNAMES` | Daftar username admin (fallback akses pengaturan sensitif), default `admin` |
| `MAIL_*` | Konfigurasi SMTP/Gmail untuk backup email |
| `MYSQLDUMP_BINARY`, `MYSQL_BINARY` | Path executable MySQL saat backup/restore |
| `NATIVEPHP_APP_ID`, `NATIVEPHP_APP_VERSION`, `NATIVEPHP_UPDATER_*` | Identitas dan pembaruan aplikasi desktop |

## Arsitektur

### Autentikasi dan hak akses

Login memakai `username` (`users.username`), bukan email. Semua route kecuali `/` dan `/login` berada di middleware `auth`. Mutasi pengaturan sensitif (printer, direktori, Gmail, backup/restore) dilindungi middleware `sensitive.settings`: akses berasal dari kolom `role` (`owner`/`admin`) atau daftar `TB39_ADMIN_USERNAMES`. Setiap perubahan sensitif dicatat ke `tbl_audit_log` melalui `AuditLogger`.

### Database

Nama tabel memakai konvensi Indonesia dan ditetapkan eksplisit di setiap model, misalnya `tbl_barang`, `tbl_penjualan`, `tbl_penjualan_detail`, `tbl_pembelian*`, `tbl_harga_khusus`, `tbl_piutang_cicilan`, `tbl_surat_jalan*`, `tbl_data_tagihan*`, dan `stok_barang`. Skema berasal dari migrasi increment (`*_fix_*`, `*_ensure_*`, `*_add_*`); tambahkan migrasi baru, jangan menimpa migrasi lama. `tbl_pengaturan` adalah penyimpanan key/value (`kunci_pengaturan`, `nilai_pengaturan`) untuk printer, direktori, status backup, dan pengaturan Gmail.

### Runtime dan pencetakan

Satu codebase melayani dua mode. `App\Support\Runtime` dan `DesktopBridge` menyediakan fallback aman di mode web, sementara mode desktop memakai dialog/printer NativePHP. Pencetakan RAW mendukung jalur ESC/P 80 kolom (`EpsonEscpService`) dan Windows RAW spooler (`WindowsRawPrinterService`). Invoice dicetak RAW-only melalui `/sales/{id}/print-escp` ke printer `printer_kantor` dan mengembalikan JSON; halaman invoice tidak memakai `window.print()`.

### Backup dan restore

`DatabaseBackupService` menyalin file SQLite (dengan pemeriksaan integritas dan backup darurat sebelum restore) atau memakai `mysqldump`/`mysql` dengan fallback PDO untuk MySQL. Di mode web, lokasi backup/restore dibatasi pada direktori terkelola `storage/app/*` atau `TB39_BACKUP_DIRECTORY`. `DatabaseBackupEmailService` mengirim backup melalui email dan menyimpan statusnya di `tbl_pengaturan`.

### Frontend

View dikelompokkan di `resources/views/pages/<domain>/` dengan layout `resources/views/layouts/app.blade.php`. Komponen yang dapat dipakai ulang ada di `resources/views/components/ui/` (`page-header`, `button`, `data-table`, `modal`, `badge`, `stat-card`, dan lain-lain). Token warna/tipografi ada di `resources/css/app.css`; dark mode memakai variant `.dark`. Semua aset harus tetap offline (font lokal di `public/fonts/`).

## Struktur direktori

```text
app/
  Console/Commands/     Perintah artisan kustom (backup email, migrasi SQLite→MySQL)
  Http/Controllers/     Controller domain (sales, purchase, reporting, settings, ...)
  Models/               Model Eloquent dengan nama tabel eksplisit
  Services/             Backup, email, printer, audit, DesktopBridge
  Support/              Runtime, SensitiveSettingsAccess
config/                 Konfigurasi Laravel, runtime.php, nativephp.php
database/migrations/    Skema database (incremental)
database/seeders/       UserSeeder, DemoPerbaikanSeeder, SalesDemoSeeder
resources/views/pages/  Halaman per domain (sales, purchase, pricing, reports, ...)
resources/views/components/ui/  Komponen Blade reusable
resources/css/          Token Tailwind v4 dan gaya aplikasi
resources/js/app.js     Modal helper dan stabilisator interaksi Electron
routes/web.php          Seluruh route HTTP aplikasi
routes/console.php      Command backup:email dan jadwalnya
```

## Catatan pengembangan

- Belum ada direktori `tests/`, sehingga `composer test` / `php artisan test` belum dapat dijalankan. Pemeriksaan yang tersedia: `php artisan view:cache`, `php artisan route:list`, dan `npm run build`.
- `php artisan list` saat ini dapat gagal karena `native:migrate:fresh` terdaftar dengan beberapa nama; gunakan perintah spesifik seperti `php artisan migrate` atau `php artisan route:list`.
- `backup:email` didefinisikan dua kali (class `SendDatabaseBackup` dan closure di `routes/console.php`) dengan perilaku mirip.
- `DeliveryController`, model `DeliveryOrder`, dan view `pages/delivery/` tersedia, tetapi route surat jalan belum terdaftar di `routes/web.php`.
- Beberapa nama file view tidak sejalan dengan nama view yang direferensikan controller (`print_history` vs `print-history`, `refund_print` vs `refund-print`); `view:cache` tidak menyelesaikan nama tersebut.
- Artefak yang sengaja dibiarkan: `nativephp/electron/dist/`, `public/EPSON LQ-310`, `tailwind.config.backup.js`, dan duplikat `app/Services/EpsonEscpService copy*.php`.
- `RESTYLE_REPORT.md` adalah catatan sejarah desain; sebagian isinya sudah usang dan bukan spesifikasi perilaku saat ini.
- Konvensi waktu: `Asia/Jakarta` dan locale `id`. Angka memakai `.` sebagai pemisah ribuan dan `,` sebagai desimal; gunakan `to_float()` / `format_qty()` dari `app/helpers.php` saat membaca input.
- Lihat `AGENTS.md` untuk aturan pengembangan dan perubahan UI yang lebih rinci.
