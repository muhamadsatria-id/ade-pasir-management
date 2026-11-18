<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_penjualan', function (Blueprint $table): void {
            if (! Schema::hasColumn('tbl_penjualan', 'print_count')) {
                $table->unsignedInteger('print_count')->default(0)->after('cashier_name');
            }

            if (! Schema::hasColumn('tbl_penjualan', 'last_printed_at')) {
                $table->dateTime('last_printed_at')->nullable()->after('print_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_penjualan', function (Blueprint $table): void {
            if (Schema::hasColumn('tbl_penjualan', 'last_printed_at')) {
                $table->dropColumn('last_printed_at');
            }

            if (Schema::hasColumn('tbl_penjualan', 'print_count')) {
                $table->dropColumn('print_count');
            }
        });
    }
};
