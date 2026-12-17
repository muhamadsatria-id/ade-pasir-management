<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_alokasi_pajak')) {
            return;
        }

        Schema::create('tbl_alokasi_pajak', function (Blueprint $table): void {
            $table->id();
            $table->string('periode', 20)->index();
            $table->string('jenis_pajak', 50)->index();
            $table->decimal('dasar_pengenaan', 15, 2)->default(0);
            $table->decimal('nominal_alokasi', 15, 2)->default(0);
            $table->decimal('nominal_terbayar', 15, 2)->default(0);
            $table->date('batas_lapor_bayar')->nullable();
            $table->enum('status', ['ALOKASI', 'SUDAH_BAYAR', 'SUDAH_LAPOR'])->default('ALOKASI');
            $table->string('no_bukti_potong', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('cash_flow_id')->nullable()->constrained('tbl_cash_flow')->nullOnDelete();
            $table->timestamps();

            $table->index(['periode', 'jenis_pajak']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_alokasi_pajak');
    }
};
