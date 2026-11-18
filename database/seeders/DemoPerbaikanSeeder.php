<?php

namespace Database\Seeders;

use App\Models\DataTagihan;
use App\Models\DataTagihanDetail;
use App\Models\Product;
use App\Models\Sales;
use App\Models\SalesOrder;
use App\Models\SalesOrderDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoPerbaikanSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);
        $this->call(SalesDemoSeeder::class);

        DB::transaction(function (): void {
            $sales = Sales::where('kode_sales', 'DEMO-SLS')->first();

            if (! $sales) {
                $sales = Sales::create([
                    'kode_sales' => 'DEMO-SLS',
                    'nama_sales' => 'Sales Demo',
                    'status' => 'Aktif',
                ]);
            }

            $product = Product::firstOrCreate(
                ['kode_barang' => 'DEMO-SEMEN'],
                [
                    'nama_barang' => 'Semen Portland 40 Kg',
                    'satuan' => 'SAK',
                    'harga_beli_terakhir' => 50000,
                    'harga_jual_normal' => 65000,
                    'stok_awal' => 1000,
                    'sisa_stok' => 1000,
                    'limit_minimum_stok' => 10,
                ]
            );

            $tempoOrders = [
                ['invoice' => '#DEMO-TAGIHAN/001', 'toko' => 'Toko Mawar', 'nominal' => 195000, 'days' => 30],
                ['invoice' => '#DEMO-TAGIHAN/002', 'toko' => 'Toko Mawar', 'nominal' => 130000, 'days' => 24],
                ['invoice' => '#DEMO-TAGIHAN/003', 'toko' => 'Toko Melati', 'nominal' => 250000, 'days' => 18],
                ['invoice' => '#DEMO-TAGIHAN/004', 'toko' => 'Toko Kenanga', 'nominal' => 245000, 'days' => 12],
                ['invoice' => '#DEMO-TAGIHAN/005', 'toko' => 'Toko Dahlia', 'nominal' => 200000, 'days' => 8],
                ['invoice' => '#DEMO-TAGIHAN/006', 'toko' => 'Toko Mawar', 'nominal' => 65000, 'days' => 4],
            ];

            foreach ($tempoOrders as $index => $data) {
                $transactionDate = now()->subDays($data['days'])->setTime(9, 15);
                $order = SalesOrder::firstOrCreate(
                    ['no_invoice' => $data['invoice']],
                    [
                        'tgl_transaksi' => $transactionDate,
                        'tipe_pelanggan' => 'TOKO',
                        'nama_pelanggan' => $data['toko'],
                        'sales_id' => $sales->id,
                        'total_belanja' => $data['nominal'],
                        'metode_bayar' => 'TEMPO',
                        'status' => 'Tempo',
                        'jatuh_tempo' => $transactionDate->copy()->addDays(30),
                        'cashier_name' => 'Admin',
                        'sisa_piutang' => $data['nominal'],
                        'print_count' => $index % 3,
                        'last_printed_at' => $index % 3 > 0 ? $transactionDate->copy()->addHour() : null,
                    ]
                );

                if (! SalesOrderDetail::where('penjualan_id', $order->id)->exists()) {
                    SalesOrderDetail::create([
                        'penjualan_id' => $order->id,
                        'kode_barang' => $product->kode_barang,
                        'qty' => max(1, (int) round($data['nominal'] / 65000)),
                        'qty_terkirim' => max(1, (int) round($data['nominal'] / 65000)),
                        'harga_jual' => 65000,
                        'subtotal' => $data['nominal'],
                    ]);
                }
            }

            $dibawa = DataTagihan::firstOrCreate(
                ['no_do' => 'DT/DEMO/001'],
                [
                    'tgl_dt' => now()->subDays(2)->toDateString(),
                    'sales_id' => $sales->id,
                    'salesman_name' => $sales->nama_sales,
                    'total_tagihan' => 0,
                    'total_bayar' => 0,
                    'status' => 'DIBAWA',
                    'catatan' => 'Data demo pengelompokan toko dan urutan invoice.',
                    'created_by' => 'Admin',
                ]
            );

            $dibawaDetails = [
                ['invoice' => '#DEMO-TAGIHAN/001', 'toko' => 'Toko Mawar', 'days' => 30],
                ['invoice' => '#DEMO-TAGIHAN/002', 'toko' => 'Toko Mawar', 'days' => 24],
                ['invoice' => '#DEMO-TAGIHAN/003', 'toko' => 'Toko Melati', 'days' => 18],
                ['invoice' => '#DEMO-TAGIHAN/004', 'toko' => 'Toko Kenanga', 'days' => 12],
            ];

            $dibawa->details()->delete();
            $totalDibawa = 0;

            foreach ($dibawaDetails as $detail) {
                $order = SalesOrder::where('no_invoice', $detail['invoice'])->first();
                $nominal = (int) ($order?->sisa_piutang ?? 0);
                $totalDibawa += $nominal;

                DataTagihanDetail::create([
                    'data_tagihan_id' => $dibawa->id,
                    'penjualan_id' => $order->id,
                    'no_invoice' => $order->no_invoice,
                    'tgl_inv' => $order->tgl_transaksi->toDateString(),
                    'tgl_jatuh_tempo' => $order->jatuh_tempo?->toDateString(),
                    'nama_toko' => $detail['toko'],
                    'nominal_tagihan' => $nominal,
                    'bayar' => 0,
                    'metode_bayar' => null,
                    'status' => 'DIBAWA',
                ]);
            }

            $dibawa->update([
                'total_tagihan' => $totalDibawa,
                'total_bayar' => 0,
                'status' => 'DIBAWA',
            ]);

            $selesai = DataTagihan::firstOrCreate(
                ['no_do' => 'DT/DEMO/002'],
                [
                    'tgl_dt' => now()->subDay()->toDateString(),
                    'sales_id' => $sales->id,
                    'salesman_name' => $sales->nama_sales,
                    'total_tagihan' => 0,
                    'total_bayar' => 0,
                    'status' => 'SELESAI',
                    'catatan' => 'Data demo lembar tagihan yang sudah disetorkan.',
                    'created_by' => 'Admin',
                ]
            );

            $selesai->details()->delete();
            $totalSelesaiTagihan = 0;
            $totalSelesaiBayar = 0;

            foreach ([
                ['invoice' => '#DEMO-TAGIHAN/005', 'bayar' => 200000],
                ['invoice' => '#DEMO-TAGIHAN/006', 'bayar' => 65000],
            ] as $detail) {
                $order = SalesOrder::where('no_invoice', $detail['invoice'])->first();
                $nominal = (int) ($order?->sisa_piutang ?? 0);
                $bayar = (int) $detail['bayar'];
                $totalSelesaiTagihan += $nominal;
                $totalSelesaiBayar += $bayar;

                DataTagihanDetail::create([
                    'data_tagihan_id' => $selesai->id,
                    'penjualan_id' => $order->id,
                    'no_invoice' => $order->no_invoice,
                    'tgl_inv' => $order->tgl_transaksi->toDateString(),
                    'tgl_jatuh_tempo' => $order->jatuh_tempo?->toDateString(),
                    'nama_toko' => $order->nama_pelanggan,
                    'nominal_tagihan' => $nominal,
                    'bayar' => $bayar,
                    'metode_bayar' => $bayar > 100000 ? 'TRANSFER' : 'CASH',
                    'status' => 'LUNAS',
                ]);
            }

            $selesai->update([
                'total_tagihan' => $totalSelesaiTagihan,
                'total_bayar' => $totalSelesaiBayar,
                'status' => 'SELESAI',
            ]);

            if (Schema::hasTable('tbl_penjualan_print_history')) {
                $printOrders = SalesOrder::whereIn('no_invoice', array_column($tempoOrders, 'invoice'))->get();

                foreach ($printOrders as $index => $order) {
                    if (! DB::table('tbl_penjualan_print_history')->where('penjualan_id', $order->id)->exists()) {
                        DB::table('tbl_penjualan_print_history')->insert([
                            'penjualan_id' => $order->id,
                            'no_invoice' => $order->no_invoice,
                            'nama_pelanggan' => $order->nama_pelanggan,
                            'jenis_dokumen' => $index % 2 === 0 ? 'NOTA' : 'FAKTUR',
                            'printer_name' => $index % 2 === 0 ? 'Printer Kasir' : 'Printer Kantor',
                            'printed_by' => 'Admin',
                            'status' => 'BERHASIL',
                            'keterangan' => 'Data dummy perbaikan sistem',
                            'created_at' => now()->subMinutes(120 - ($index * 15)),
                            'updated_at' => now()->subMinutes(120 - ($index * 15)),
                        ]);
                    }
                }
            }
        });

        $this->command?->info('Data demo perbaikan berhasil dibuat untuk transaksi, history print, dan data tagihan.');
    }
}
