# AGENTS.md

**Toko Bangunan 39 (TB39)** — Indonesian POS/inventory desktop app for a building-materials store.
Stack: Laravel 13, NativePHP (Electron), Blade, Tailwind CSS v4 (Vite), SQLite. PHP `^8.3`.
UI copy, database columns, and domain terms are Indonesian; keep new user-facing text Indonesian.

## Setup

- No `.env` or `.env.example` is committed, and `.env` is **not** gitignored (`.gitignore` line 2 is a malformed `.DS_Storeenv`). Create `.env` locally and do not commit it. `composer setup` is broken here — it copies a non-existent `.env.example`.
- Minimal `.env` for local dev: `APP_ENV=local`, `APP_DEBUG=true`, `APP_KEY=` (empty), then `php artisan key:generate`. Without `APP_ENV=local`, artisan commands using `ConfirmableTrait` prompt/abort because the default environment is `production`.
- Create the SQLite file before migrating: `touch database/database.sqlite` (gitignored via `database/.gitignore`). Defaults already point there.
- `php artisan migrate`, then `php artisan db:seed --class=UserSeeder` → login `admin` / `password123`. The same seeder runs automatically on NativePHP desktop boot (`App\Providers\NativeAppServiceProvider`), but not under `php artisan serve`/browser.

## Commands

- `composer dev` — `php artisan serve` + `queue:listen` + `pail` + `vite` concurrently.
- `npm run dev` / `npm run build` — Vite. `public/build/` is committed, so rebuild after editing `resources/css/app.css` or `resources/js/app.js`.
- `composer native:dev` — NativePHP desktop app + Vite. `nativephp/electron/` is not committed and is optional (only for customizing the Electron shell).
- `vendor/bin/pint` — Laravel Pint; there is no composer script for it.
- No CI and no `tests/` directory, even though `phpunit.xml` declares Unit/Feature suites: `composer test` / `php artisan test` fail until tests exist. Manual gates: `vendor/bin/pint --test`, `php artisan view:cache` (compiles every Blade template), `npm run build`.

## Architecture

- `routes/web.php` is the only HTTP route file; everything except `/` and `/login` is behind `auth`. No API routes.
- Auth is `username`-based (`users.username`), not email.
- Tables use Indonesian `tbl_*` names, not Laravel conventions: `tbl_barang` (products), `tbl_penjualan`/`tbl_penjualan_detail` (sales), `tbl_pembelian*` (purchases), `tbl_harga_khusus` (pricing), `tbl_piutang_cicilan` (receivables), `tbl_surat_jalan*` (delivery), `tbl_pengaturan` (settings), `stok_barang` (stock). Every model sets `$table` explicitly — read the model or migration, never infer.
- `tbl_pengaturan` is a key/value store (`kunci_pengaturan` / `nilai_pengaturan`): `printer_kasir`, `printer_kantor`, `data_directory`, `last_backup_*`. Backup/restore lives in `SettingsController` (SQLite file copy; MySQL via mysqldump/mysql with a PDO fallback).
- Migrations are the schema source of truth and are mostly incremental fixes (`*_fix_*`, `*_ensure_*`, `*_add_*`). Follow that style; do not rewrite earlier migrations.
- `database/migrations_disabled_login_duplicates_20260609_064711/` holds a deliberately disabled duplicate `users` migration. Do not move it back into `database/migrations/`.
- Printing has two paths: `EpsonEscpService` (80-column ESC/P text, no form-feed/cut) and `WindowsRawPrinterService` (RAW Windows spooler, CP437). `DesktopBridge` wraps NativePHP dialogs/printers with non-native fallbacks. `app/Services/EpsonEscpService copy.php` and `copy 2.php` are stale duplicates — ignore them.

## Frontend

- Tailwind v4 is CSS-first: design tokens live in `resources/css/app.css` (`@theme`), dark mode is the `.dark` custom variant. `tailwind.config.backup.js` is a stale artifact; do not use it.
- Reusable components: `resources/views/components/ui/` (`<x-ui.page-header>`, `<x-ui.button>`, `<x-ui.data-table>`, `<x-ui.modal>`, `<x-ui.badge>`, …). Layout: `resources/views/layouts/app.blade.php`.
- The app must stay fully offline: fonts are local (`public/fonts/`), and views must not load CDN scripts/styles.
- `resources/js/app.js` is large vanilla JS exposing global `window.*` modal helpers plus NativePHP interaction stabilizers (click/focus workarounds for Electron). Change it cautiously.
- `RESTYLE_REPORT.md` documents the visual system and manual QA checklist, but parts are stale (e.g. the theme toggle it describes is not wired up). Treat it as design history, not current behavior.

## Conventions

- Timezone `Asia/Jakarta`, locale `id`; UI numbers use `,` as decimal and `.` as thousands. `to_float()` / `format_qty()` in `app/helpers.php` handle the comma decimal — use them when parsing input.
- Queue/cache/session default to the `database` driver; `phpunit.xml` overrides them to sync/`:memory:` for tests.
- Root files that are not part of the app: `BAYAR` (empty), `resources/resources.zip`, `resources/views/dashboard.html`, `resources/views/desain.html`, `tailwind.config.backup.js`, `public/EPSON LQ-310` (binary test payload).
