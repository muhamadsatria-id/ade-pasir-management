<?php

/*
|--------------------------------------------------------------------------
| Mode Runtime Aplikasi
|--------------------------------------------------------------------------
|
| Aplikasi dapat berjalan sebagai web (cPanel) atau desktop (NativePHP).
| Default sengaja diarahkan ke "web" agar build hosting tidak pernah
| menjalankan auto-seed, backup saat boot, dialog native, atau perintah OS.
| Set APP_RUNTIME=desktop hanya pada build NativePHP.
|
*/

$nativeFlag = filter_var(env('NATIVEPHP_RUNNING', false), FILTER_VALIDATE_BOOLEAN);
$configuredMode = strtolower(trim((string) env('APP_RUNTIME', $nativeFlag ? 'desktop' : 'web')));

if (! in_array($configuredMode, ['web', 'desktop'], true)) {
    $configuredMode = 'web';
}

$sensitiveUsernames = array_values(array_filter(array_map(
    static fn (string $username): string => strtolower(trim($username)),
    explode(',', (string) env('TB39_ADMIN_USERNAMES', 'admin'))
)));

return [
    'mode' => $configuredMode,

    /*
    | Pengguna yang boleh mengakses pengaturan sensitif, backup, restore,
    | dan konfigurasi email. Dipakai sebagai fallback jika tabel users
    | belum memiliki kolom role.
    */
    'sensitive_usernames' => $sensitiveUsernames !== [] ? $sensitiveUsernames : ['admin'],

    /*
    | Peran yang dianggap admin/owner. Hanya berlaku jika kolom role
    | tersedia pada tabel users.
    */
    'sensitive_roles' => ['owner', 'admin'],

    /*
    | Folder terkelola server. Tidak pernah diisi dari input pengguna.
    */
    'backup_directory' => env('TB39_BACKUP_DIRECTORY'),

    /*
    | Batas ukuran file restore (KB). Dipakai controller sebelum impor.
    */
    'restore_max_kilobytes' => (int) env('TB39_RESTORE_MAX_KB', 51200),
];
