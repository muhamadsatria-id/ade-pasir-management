<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_transportasi', function (Blueprint $table): void {
            $table->id();
            $table->string('merek', 100);
            $table->string('nopol', 30)->unique();
            $table->decimal('uang_solar', 12, 2)->default(0);
            $table->decimal('uang_jalan', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('tbl_supir', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->text('alamat')->nullable();
            $table->string('nomor_handphone', 25)->nullable();
            $table->timestamps();
        });

        Schema::create('tbl_tujuan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_tujuan', 100)->unique();
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('tbl_transportasi_tarif', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transportasi_id')->constrained('tbl_transportasi')->cascadeOnDelete();
            $table->foreignId('tujuan_id')->constrained('tbl_tujuan')->cascadeOnDelete();
            $table->decimal('uang_solar', 12, 2)->default(0);
            $table->decimal('uang_jalan', 12, 2)->default(0);
            $table->string('catatan', 200)->nullable();
            $table->timestamps();

            $table->unique(['transportasi_id', 'tujuan_id']);
        });

        Schema::create('tbl_cash_flow', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('tipe', 30)->index();
            $table->string('keterangan', 500)->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->string('sumber', 200)->nullable();
            $table->json('detail')->nullable();
            $table->timestamps();
        });

        Schema::create('tbl_operasional_mobil', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_trip', 40)->unique();
            $table->date('tanggal')->index();
            $table->foreignId('transportasi_id')->constrained('tbl_transportasi')->restrictOnDelete();
            $table->foreignId('supir_id')->constrained('tbl_supir')->restrictOnDelete();
            $table->foreignId('tujuan_id')->constrained('tbl_tujuan')->restrictOnDelete();
            $table->decimal('uang_solar', 12, 2)->default(0);
            $table->decimal('uang_jalan', 12, 2)->default(0);
            $table->decimal('biaya_tambahan', 12, 2)->default(0);
            $table->decimal('total_biaya', 15, 2)->default(0);
            $table->string('no_referensi', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('cash_flow_id')->nullable()->constrained('tbl_cash_flow')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_operasional_mobil');
        Schema::dropIfExists('tbl_transportasi_tarif');
        Schema::dropIfExists('tbl_cash_flow');
        Schema::dropIfExists('tbl_tujuan');
        Schema::dropIfExists('tbl_supir');
        Schema::dropIfExists('tbl_transportasi');
    }
};
