# AGENTS.md

# UI Redesign Guidelines (Code-Only / Token-Efficient)

## Strict Rules
1. **CODE-ONLY INSPECTION:** ONLY use `list_projects`, `list_screens`, and `get_screen_code` from Stitch MCP. **NEVER** call `get_screen_image` or take browser screenshots to save context tokens.
2. **PRESERVE BACKEND & LOGIC:** Do not modify controllers, routes, queries, API endpoints, form actions, validation rules, `name=""` attributes, or dynamic bindings (`{{ }}`, `@foreach`, `@if`, React props/state).
3. **REUSE COMPONENTS:** Extract repeated UI patterns (sidebar, topbar, stat cards, data tables, status badges, modals) once into shared partials/components instead of duplicating Tailwind classes on every page.
4. **EXTRAPOLATE CONSISTENTLY:** Style any un-designed pages using the exact CSS variables/Tailwind classes extracted from the Stitch code.

**Toko Bangunan 39 (TB39)** — Indonesian POS/inventory desktop app for a building-materials store. Stack: Laravel 13, NativePHP (Electron), Blade, Tailwind CSS v4 (Vite), SQLite (MySQL also supported). PHP `^8.3`. UI copy, database columns, and domain terms are Indonesian; keep new user-facing text Indonesian.

## Setup and runtime modes

- `.env` is tracked in this repo and `.env.example` does not exist; `composer setup` fails at its copy step. Work from the existing `.env` and do not stage it — it already contains an `APP_KEY`.
- Keep `APP_ENV=local`: without it, artisan commands using `ConfirmableTrait` (e.g. `migrate --force`) prompt/abort because the default environment is `production`.
- The SQLite file must exist before migrating: `touch database/database.sqlite` (gitignored via `database/.gitignore`). Then `php artisan migrate` and `php artisan db:seed --class=UserSeeder` → login `admin` / `password123`.
- `config/runtime.php` defaults to `web`; set `APP_RUNTIME=desktop` only for NativePHP builds. In web mode `NativeAppServiceProvider` skips migrate/auto-seed/`backup:email` at boot, and `DesktopBridge`/printer services skip NativePHP dialogs and printing; desktop boot runs `native:migrate` + seed + email backup so existing `nativephp.sqlite` files get new tables.
- `php artisan backup:email` is defined in `routes/console.php` and scheduled daily at 02:00. Without `--force` it no-ops unless `backup_auto_enabled=1` and the interval has elapsed.

## Commands

- `composer dev` — serve + queue:listen + pail + vite. `composer native:dev` — NativePHP app + vite.
- `npm run dev` / `npm run build` — Vite. `public/build/` is tracked, so rebuild after editing `resources/css/app.css` or `resources/js/app.js`.
- No `tests/` directory (though `phpunit.xml` declares Unit/Feature suites): `composer test` / `php artisan test` fail. Available checks: `php artisan view:cache`, `php artisan route:list`, `npm run build`.
- Laravel Pint has no composer script. Full `vendor/bin/pint --test` is currently red with pre-existing issues (including stale `EpsonEscpService copy*.php`); lint only the files you touched with `vendor/bin/pint <paths>`.

## Architecture

- `routes/web.php` is the only HTTP route file; everything except `/` and `/login` is behind `auth`. Auth is `username`-based (`users.username`), not email. `routes/console.php` owns `backup:email` and its schedule.
- Tables use Indonesian `tbl_*` names, not Laravel conventions: `tbl_barang` (products), `tbl_penjualan`/`tbl_penjualan_detail` (sales), `tbl_pembelian*` (purchases), `tbl_harga_khusus` (pricing), `tbl_piutang_cicilan` (receivables), `tbl_surat_jalan*` (delivery), `tbl_pengaturan` (settings), `stok_barang` (stock). Every model sets `$table` explicitly — read the model or migration, never infer.
- `tbl_pengaturan` is a key/value store (`kunci_pengaturan` / `nilai_pengaturan`) for `printer_kasir`, `printer_kantor`, `data_directory`, `last_backup_*`, and Gmail/backup-email settings. Backup/restore lives in `DatabaseBackupService` (SQLite file copy; MySQL via mysqldump/mysql with a PDO fallback). Web mode uses managed `storage/app/*` directories or `TB39_BACKUP_DIRECTORY`, never a user-chosen path; restore cap is `TB39_RESTORE_MAX_KB` (default 51200).
- Migrations are the schema source of truth and are mostly incremental fixes (`*_fix_*`, `*_ensure_*`, `*_add_*`). Add a new migration; do not rewrite earlier ones. `database/migrations_disabled_login_duplicates_20260609_064711/` is deliberately disabled — do not reactivate it.
- `sensitive.settings` middleware gates settings mutations (printers, directory, Gmail, backup/restore). Access comes from the `role` column or `TB39_ADMIN_USERNAMES`; changes are recorded in `tbl_audit_log` via `AuditLogger`.
- `php artisan db:migrate-sqlite-to-mysql` copies legacy SQLite data to MySQL: dry-run by default, `--execute` writes, `--truncate` is destructive. Migrate the MySQL schema first; it reads the `sqlite_legacy` connection (`SQLITE_LEGACY_DATABASE`) and blanks local path settings in `tbl_pengaturan`.
- Printing has two paths: `EpsonEscpService` (80-column ESC/P text, no form-feed/cut) and `WindowsRawPrinterService` (RAW Windows spooler, CP437). `DesktopBridge` wraps NativePHP dialogs/printers with non-native/web fallbacks. `app/Services/EpsonEscpService copy.php` and `copy 2.php` are stale duplicates.
- Invoice printing is RAW-only: `/sales/{id}/print-escp` sends ESC/P to `printer_kantor` and returns JSON; `printInvoiceDirect` has no HTML/NativePHP print fallback. `pages.sales.invoice` uses `fetch` to that endpoint — do not reintroduce `window.print()` or `prints.partials.record-after-print` there.

## Frontend

- Views are grouped by domain in `resources/views/pages/<domain>/` (`index`, `pdf`, `invoice`, `print`, `detail`); `data_tagihan/` is likewise. Route and controller names were not renamed with that move. `view:cache` does not resolve view names: `SalesController` references `pages.sales.print_history` / `refund_print`, but the files are `print-history.blade.php` / `refund-print.blade.php`.
- Tailwind v4 is CSS-first: design tokens live in `resources/css/app.css` (`@theme`), dark mode is the `.dark` custom variant. `tailwind.config.backup.js` is stale; do not use it. Views must stay fully offline: local fonts in `public/fonts/`, no CDN scripts/styles.
- Reusable components: `resources/views/components/ui/` (`<x-ui.page-header>`, `<x-ui.button>`, `<x-ui.data-table>`, `<x-ui.modal>`, `<x-ui.badge>`, …); layout: `resources/views/layouts/app.blade.php`.
- `resources/js/app.js` is large vanilla JS exposing global `window.*` modal helpers plus NativePHP interaction stabilizers (click/focus workarounds for Electron). Change it cautiously.
- `RESTYLE_REPORT.md` documents the visual system and manual QA checklist, but parts are stale (e.g. the theme toggle it describes is not wired up). Treat it as design history, not current behavior.

## Conventions

- Timezone `Asia/Jakarta`, locale `id`; UI numbers use `,` as decimal and `.` as thousands. `to_float()` / `format_qty()` in `app/helpers.php` handle comma decimals — use them when parsing input.
- Queue/cache/session default to the `database` driver; `phpunit.xml` overrides them to sync/`:memory:` for tests.
- Generated/stray artifacts to leave alone: `nativephp/electron/dist/` (built installer and unpacked app, untracked), `public/EPSON LQ-310` (binary test payload), `tailwind.config.backup.js`.
