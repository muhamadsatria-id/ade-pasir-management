<?php

namespace App\Support;

use App\Models\User;

class SensitiveSettingsAccess
{
    /**
     * Menentukan apakah pengguna boleh mengubah pengaturan sensitif,
     * menjalankan backup, restore, atau mengirim email backup.
     *
     * Prioritas: kolom role (jika sudah ada) lalu allowlist username dari
     * konfigurasi. Tidak ada perubahan skema users pada fase ini.
     */
    public static function allows(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $role = strtolower(trim((string) ($user->getAttribute('role') ?? '')));
        $allowedRoles = array_map(
            static fn (string $value): string => strtolower(trim($value)),
            (array) config('runtime.sensitive_roles', ['owner', 'admin'])
        );

        if ($role !== '' && in_array($role, $allowedRoles, true)) {
            return true;
        }

        $username = strtolower(trim((string) $user->username));
        $allowedUsernames = (array) config('runtime.sensitive_usernames', ['admin']);

        return $username !== '' && in_array($username, $allowedUsernames, true);
    }
}
