<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_penjualan', function (Blueprint $table): void {
            if (! Schema::hasColumn('tbl_penjualan', 'channel')) {
                $table->enum('channel', ['TOKO', 'MOBIL'])->default('TOKO')->after('tipe_pelanggan');
            }

            if (! Schema::hasColumn('tbl_penjualan', 'ongkos_mobil')) {
                $table->unsignedBigInteger('ongkos_mobil')->default(0)->after('total_belanja');
            }
        });

        Schema::table('tbl_penjualan', function (Blueprint $table): void {
            if (Schema::hasColumn('tbl_penjualan', 'channel')) {
                $table->index('channel', 'tbl_penjualan_channel_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_penjualan', function (Blueprint $table): void {
            if (Schema::hasColumn('tbl_penjualan', 'channel')) {
                $table->dropIndex('tbl_penjualan_channel_index');
            }
        });

        Schema::table('tbl_penjualan', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('tbl_penjualan', 'ongkos_mobil') ? 'ongkos_mobil' : null,
                Schema::hasColumn('tbl_penjualan', 'channel') ? 'channel' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
