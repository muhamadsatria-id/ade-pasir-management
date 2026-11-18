<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_penjualan_print_history')) {
            return;
        }

        Schema::create('tbl_penjualan_print_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penjualan_id')->nullable()->constrained('tbl_penjualan')->nullOnDelete();
            $table->string('no_invoice');
            $table->string('nama_pelanggan')->nullable();
            $table->string('jenis_dokumen');
            $table->string('printer_name')->nullable();
            $table->string('printed_by')->nullable();
            $table->string('status')->default('BERHASIL');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_penjualan_print_history');
    }
};
