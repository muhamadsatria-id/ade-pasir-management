<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_cash_flow', function (Blueprint $table): void {
            if (! Schema::hasColumn('tbl_cash_flow', 'kategori')) {
                $table->string('kategori', 100)->nullable()->after('tipe')->index();
            }

            if (! Schema::hasColumn('tbl_cash_flow', 'sub_kategori')) {
                $table->string('sub_kategori', 100)->nullable()->after('kategori');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_cash_flow', function (Blueprint $table): void {
            if (Schema::hasColumn('tbl_cash_flow', 'kategori')) {
                $table->dropIndex(['kategori']);
            }
        });

        Schema::table('tbl_cash_flow', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('tbl_cash_flow', 'sub_kategori') ? 'sub_kategori' : null,
                Schema::hasColumn('tbl_cash_flow', 'kategori') ? 'kategori' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
