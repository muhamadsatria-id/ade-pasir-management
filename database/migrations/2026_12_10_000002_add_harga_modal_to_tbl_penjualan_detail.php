<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_penjualan_detail', function (Blueprint $table): void {
            if (! Schema::hasColumn('tbl_penjualan_detail', 'harga_modal')) {
                $table->unsignedBigInteger('harga_modal')->default(0)->after('harga_jual');
            }
        });

        if (
            Schema::hasTable('tbl_penjualan_detail')
            && Schema::hasTable('tbl_barang')
            && Schema::hasColumn('tbl_penjualan_detail', 'harga_modal')
            && Schema::hasColumn('tbl_penjualan_detail', 'kode_barang')
            && Schema::hasColumn('tbl_barang', 'kode_barang')
            && Schema::hasColumn('tbl_barang', 'harga_beli_terakhir')
        ) {
            DB::statement("
                UPDATE tbl_penjualan_detail
                SET harga_modal = COALESCE(
                    (
                        SELECT tbl_barang.harga_beli_terakhir
                        FROM tbl_barang
                        WHERE tbl_barang.kode_barang = tbl_penjualan_detail.kode_barang
                        LIMIT 1
                    ),
                    0
                )
                WHERE COALESCE(harga_modal, 0) = 0
            ");
        }
    }

    public function down(): void
    {
        Schema::table('tbl_penjualan_detail', function (Blueprint $table): void {
            if (Schema::hasColumn('tbl_penjualan_detail', 'harga_modal')) {
                $table->dropColumn('harga_modal');
            }
        });
    }
};
