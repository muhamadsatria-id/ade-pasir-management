<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_maintenance_mobil')) {
            return;
        }

        Schema::create('tbl_maintenance_mobil', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->foreignId('transportasi_id')->nullable()->constrained('tbl_transportasi')->nullOnDelete();
            $table->string('jenis_maintenance', 100);
            $table->decimal('nominal', 15, 2);
            $table->text('keterangan')->nullable();
            $table->foreignId('cash_flow_id')->nullable()->constrained('tbl_cash_flow')->nullOnDelete();
            $table->timestamps();

            $table->index('jenis_maintenance');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_maintenance_mobil');
    }
};
