<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Sales;
use App\Models\SalesOrder;
use App\Models\SalesOrderDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $products = collect([
                ['kode_barang' => 'DEMO-SEMEN', 'nama_barang' => 'Semen Portland 40 Kg', 'satuan' => 'SAK', 'harga_beli_terakhir' => 50000, 'harga_jual_normal' => 65000],
                ['kode_barang' => 'DEMO-PASIR', 'nama_barang' => 'Pasir Halus', 'satuan' => 'M3', 'harga_beli_terakhir' => 180000, 'harga_jual_normal' => 250000],
                ['kode_barang' => 'DEMO-BATA', 'nama_barang' => 'Bata Merah', 'satuan' => 'PCS', 'harga_beli_terakhir' => 700, 'harga_jual_normal' => 1000],
            ])->mapWithKeys(function (array $attributes): array {
                $product = Product::firstOrCreate(
                    ['kode_barang' => $attributes['kode_barang']],
                    $attributes + [
                        'stok_awal' => 1000,
                        'sisa_stok' => 1000,
                        'limit_minimum_stok' => 10,
                    ]
                );

                return [$product->kode_barang => $product];
            });

            $sales = Sales::firstOrCreate(
                ['kode_sales' => 'DEMO-SLS'],
                ['nama_sales' => 'Sales Demo', 'status' => 'Aktif']
            );

            $transactions = [
                ['toko' => 'Toko Mawar', 'metode' => 'CASH', 'items' => [['code' => 'DEMO-SEMEN', 'qty' => 2]], 'prints' => 1],
                ['toko' => 'Toko Melati', 'metode' => 'TEMPO', 'items' => [['code' => 'DEMO-PASIR', 'qty' => 1]], 'prints' => 0],
                ['toko' => 'Toko Anggrek', 'metode' => 'CASH', 'items' => [['code' => 'DEMO-BATA', 'qty' => 100]], 'prints' => 2],
                ['toko' => 'Toko Kenanga', 'metode' => 'TEMPO', 'items' => [['code' => 'DEMO-SEMEN', 'qty' => 3], ['code' => 'DEMO-BATA', 'qty' => 50]], 'prints' => 1],
                ['toko' => 'Toko Cempaka', 'metode' => 'CASH', 'items' => [['code' => 'DEMO-PASIR', 'qty' => 2]], 'prints' => 3],
                ['toko' => 'Toko Dahlia', 'metode' => 'TEMPO', 'items' => [['code' => 'DEMO-BATA', 'qty' => 200]], 'prints' => 0],
                ['toko' => 'Toko Flamboyan', 'metode' => 'CASH', 'items' => [['code' => 'DEMO-SEMEN', 'qty' => 1], ['code' => 'DEMO-BATA', 'qty' => 25]], 'prints' => 1],
                ['toko' => 'Toko Kamboja', 'metode' => 'TEMPO', 'items' => [['code' => 'DEMO-PASIR', 'qty' => 1]], 'prints' => 2],
                ['toko' => 'Toko Teratai', 'metode' => 'CASH', 'items' => [['code' => 'DEMO-BATA', 'qty' => 150]], 'prints' => 1],
                ['toko' => 'Toko Tulip', 'metode' => 'TEMPO', 'items' => [['code' => 'DEMO-SEMEN', 'qty' => 2], ['code' => 'DEMO-PASIR', 'qty' => 1]], 'prints' => 0],
            ];

            foreach ($transactions as $index => $transaction) {
                $invoice = '#DEMO/'.now()->format('Ym').'/'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

                if (SalesOrder::where('no_invoice', $invoice)->exists()) {
                    $existingOrder = SalesOrder::where('no_invoice', $invoice)->first();
                    if ($existingOrder && (int) $existingOrder->print_count > 0 && ! DB::table('tbl_penjualan_print_history')->where('penjualan_id', $existingOrder->id)->exists()) {
                        $existingDate = optional($existingOrder->tgl_transaksi)->copy() ?? now();
                        for ($printIndex = 0; $printIndex < (int) $existingOrder->print_count; $printIndex++) {
                            DB::table('tbl_penjualan_print_history')->insert([
                                'penjualan_id' => $existingOrder->id,
                                'no_invoice' => $existingOrder->no_invoice,
                                'nama_pelanggan' => $existingOrder->nama_pelanggan,
                                'jenis_dokumen' => $printIndex === 0 ? 'NOTA' : 'FAKTUR',
                                'printer_name' => $printIndex === 0 ? 'Printer Kasir' : 'Printer Kantor',
                                'printed_by' => 'Admin',
                                'status' => 'BERHASIL',
                                'keterangan' => null,
                                'created_at' => $existingDate->copy()->addMinutes(30 + ($printIndex * 15)),
                                'updated_at' => $existingDate->copy()->addMinutes(30 + ($printIndex * 15)),
                            ]);
                        }
                    }
                    continue;
                }

                $transactionDate = now()->subDays(9 - $index)->setTime(8 + ($index % 8), 30);
                $items = collect($transaction['items'])->map(function (array $item) use ($products): array {
                    $product = $products->get($item['code']);
                    $qty = (float) $item['qty'];
                    $price = (int) $product->harga_jual_normal;

                    return [
                        'product' => $product,
                        'qty' => $qty,
                        'price' => $price,
                        'subtotal' => (int) round($qty * $price),
                    ];
                });
                $total = (int) $items->sum('subtotal');
                $isTempo = $transaction['metode'] === 'TEMPO';

                $order = SalesOrder::create([
                    'no_invoice' => $invoice,
                    'tgl_transaksi' => $transactionDate,
                    'tipe_pelanggan' => 'TOKO',
                    'nama_pelanggan' => $transaction['toko'],
                    'sales_id' => $sales->id,
                    'total_belanja' => $total,
                    'metode_bayar' => $transaction['metode'],
                    'status' => $isTempo ? 'Tempo' : 'Lunas',
                    'jatuh_tempo' => $isTempo ? $transactionDate->copy()->addDays(30) : null,
                    'cashier_name' => 'Admin',
                    'sisa_piutang' => $isTempo ? $total : 0,
                    'print_count' => $transaction['prints'],
                    'last_printed_at' => $transaction['prints'] > 0 ? $transactionDate->copy()->addHours(1) : null,
                ]);

                foreach ($items as $item) {
                    SalesOrderDetail::create([
                        'penjualan_id' => $order->id,
                        'kode_barang' => $item['product']->kode_barang,
                        'qty' => $item['qty'],
                        'qty_terkirim' => $item['qty'],
                        'harga_jual' => $item['price'],
                        'subtotal' => $item['subtotal'],
                    ]);

                    $item['product']->sisa_stok = max(0, (float) $item['product']->sisa_stok - $item['qty']);
                    $item['product']->save();
                }

                if ($transaction['prints'] > 0 && Schema::hasTable('tbl_penjualan_print_history')) {
                    for ($printIndex = 0; $printIndex < $transaction['prints']; $printIndex++) {
                        DB::table('tbl_penjualan_print_history')->insert([
                            'penjualan_id' => $order->id,
                            'no_invoice' => $order->no_invoice,
                            'nama_pelanggan' => $order->nama_pelanggan,
                            'jenis_dokumen' => $printIndex === 0 ? 'NOTA' : 'FAKTUR',
                            'printer_name' => $printIndex === 0 ? 'Printer Kasir' : 'Printer Kantor',
                            'printed_by' => 'Admin',
                            'status' => 'BERHASIL',
                            'keterangan' => null,
                            'created_at' => $transactionDate->copy()->addMinutes(30 + ($printIndex * 15)),
                            'updated_at' => $transactionDate->copy()->addMinutes(30 + ($printIndex * 15)),
                        ]);
                    }
                }
            }
        });

        $this->command?->info('10 transaksi demo berhasil dibuat (data yang sudah ada dilewati).');
    }
}
