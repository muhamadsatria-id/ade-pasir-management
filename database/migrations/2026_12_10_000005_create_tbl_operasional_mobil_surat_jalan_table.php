<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_operasional_mobil_surat_jalan')) {
            return;
        }

        Schema::create('tbl_operasional_mobil_surat_jalan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operasional_mobil_id')->constrained('tbl_operasional_mobil')->cascadeOnDelete();
            $table->foreignId('surat_jalan_id')->constrained('tbl_surat_jalan')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['operasional_mobil_id', 'surat_jalan_id'], 'om_sj_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_operasional_mobil_surat_jalan');
    }
};
