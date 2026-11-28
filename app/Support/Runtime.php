<?php

namespace App\Support;

class Runtime
{
    public const MODE_WEB = 'web';

    public const MODE_DESKTOP = 'desktop';

    public static function mode(): string
    {
        $mode = strtolower((string) config('runtime.mode', self::MODE_WEB));

        return $mode === self::MODE_DESKTOP ? self::MODE_DESKTOP : self::MODE_WEB;
    }

    public static function isDesktop(): bool
    {
        return self::mode() === self::MODE_DESKTOP;
    }

    public static function isWeb(): bool
    {
        return ! self::isDesktop();
    }

    /**
     * Folder backup terkelola server. Operator boleh mengarahkan lewat
     * TB39_BACKUP_DIRECTORY, tetapi pengguna web tidak pernah bisa memilih path.
     */
    public static function backupDirectory(): string
    {
        $configured = trim((string) config('runtime.backup_directory', ''));

        if ($configured !== '') {
            return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured), DIRECTORY_SEPARATOR);
        }

        return storage_path('app'.DIRECTORY_SEPARATOR.'backups');
    }

    public static function exportDirectory(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'exports');
    }

    public static function restoreDirectory(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'restore');
    }

    /**
     * Label aman untuk ditampilkan di UI tanpa membocorkan path absolut server.
     */
    public static function backupDirectoryLabel(): string
    {
        return self::isWeb()
            ? 'Penyimpanan terkelola server (storage/app/backups)'
            : self::backupDirectory();
    }
}
