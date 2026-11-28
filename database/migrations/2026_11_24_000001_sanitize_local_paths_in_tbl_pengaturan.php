<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Path lokal desktop tidak boleh dibawa ke server web. Nilai lama
     * dikosongkan agar fitur yang membaca pengaturan tetap aman.
     *
     * @var list<string>
     */
    private const LOCAL_PATH_KEYS = [
        'data_directory',
        'export_directory',
        'last_backup_path',
        'last_restore_path',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('tbl_pengaturan')) {
            return;
        }

        DB::table('tbl_pengaturan')
            ->whereIn('kunci_pengaturan', self::LOCAL_PATH_KEYS)
            ->update([
                'nilai_pengaturan' => '',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Data path lama sengaja tidak dipulihkan karena sudah tidak relevan
        // untuk deployment web.
    }
};
