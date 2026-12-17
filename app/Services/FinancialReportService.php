<?php

namespace App\Services;

use App\Models\CashFlow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinancialReportService
{
    /**
     * @return array<string, mixed>
     */
    public function tokoReport(string $startDate, string $endDate): array
    {
        $sales = $this->salesSummary($startDate, $endDate, 'TOKO');
        $cashIn = $this->cashInSummary($startDate, $endDate, 'TOKO');

        $restokPembayaranSupplier = $this->sumPurchasePayments($startDate, $endDate);
        $restokManualCashFlow = $this->sumCashFlowByCategory($startDate, $endDate, CashFlow::CATEGORY_RESTOK_BARANG);
        $salaryKaryawan = $this->sumCashFlowByCategory($startDate, $endDate, CashFlow::CATEGORY_SALARY_KARYAWAN);
        $hutang = $this->sumCashFlowByCategory($startDate, $endDate, CashFlow::CATEGORY_HUTANG);
        $operasionalToko = $this->sumCashFlowByCategory($startDate, $endDate, CashFlow::CATEGORY_OPERASIONAL_TOKO);
        $operasionalTokoItems = $this->cashFlowItemsByCategory($startDate, $endDate, CashFlow::CATEGORY_OPERASIONAL_TOKO);

        $biayaLainnya = $this->sumNonMobilOtherCashFlow($startDate, $endDate);
        $biayaLainnyaItems = $this->nonMobilOtherCashFlowItems($startDate, $endDate);

        // restok_barang_total menjumlahkan pembayaran supplier (basis kas aktual) + entri manual kategori restok.
        // Keduanya dipisah agar potensi double input manual tetap terlihat.
        $totalPengeluaranToko = $restokPembayaranSupplier
            + $restokManualCashFlow
            + $salaryKaryawan
            + $hutang
            + $operasionalToko
            + $biayaLainnya;

        return [
            'period' => ['start_date' => $startDate, 'end_date' => $endDate],
            'channel' => 'TOKO',
            'omzet_kotor' => $sales['gross_sales'],
            'net_sales' => $sales['net_sales'],
            'total_hpp' => $sales['total_hpp'],
            'laba_kotor_penjualan' => $sales['gross_profit'],
            'total_refund' => $sales['total_refund'],
            'kas_masuk' => $cashIn['total'],
            'kas_masuk_tunai' => $cashIn['cash_sales'],
            'kas_masuk_cicilan' => $cashIn['receivable_payments'],
            'pengeluaran' => [
                'restok_barang_pembayaran_supplier' => $restokPembayaranSupplier,
                'restok_barang_manual_cashflow' => $restokManualCashFlow,
                'restok_barang_total' => $restokPembayaranSupplier + $restokManualCashFlow,
                'salary_karyawan' => $salaryKaryawan,
                'hutang' => $hutang,
                'operasional_toko' => $operasionalToko,
                'operasional_toko_items' => $operasionalTokoItems,
                'biaya_lainnya' => $biayaLainnya,
                'biaya_lainnya_items' => $biayaLainnyaItems,
            ],
            'total_pengeluaran_toko' => $totalPengeluaranToko,
            'laba_bersih_cash_flow' => $cashIn['total'] - $totalPengeluaranToko,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function mobilReport(string $startDate, string $endDate): array
    {
        $sales = $this->salesSummary($startDate, $endDate, 'MOBIL');
        $cashIn = $this->cashInSummary($startDate, $endDate, 'MOBIL');

        $operasional = $this->operasionalMobilSummary($startDate, $endDate);
        $maintenance = $this->maintenanceMobilSummary($startDate, $endDate);

        $totalPengeluaranMobil = $operasional['total'] + $maintenance['total'];
        $profitMobil = $sales['gross_profit'] - $totalPengeluaranMobil;

        return [
            'period' => ['start_date' => $startDate, 'end_date' => $endDate],
            'channel' => 'MOBIL',
            'omzet_kotor' => $sales['gross_sales'],
            'net_sales' => $sales['net_sales'],
            'total_ongkos_mobil' => $sales['total_ongkos_mobil'],
            'total_hpp' => $sales['total_hpp'],
            'laba_kotor_mobil' => $sales['gross_profit'],
            'total_refund' => $sales['total_refund'],
            'kas_masuk' => $cashIn['total'],
            'kas_masuk_tunai' => $cashIn['cash_sales'],
            'kas_masuk_cicilan' => $cashIn['receivable_payments'],
            'pengeluaran' => [
                'operasional_mobil' => $operasional,
                'maintenance_mobil' => $maintenance,
            ],
            'total_pengeluaran_mobil' => $totalPengeluaranMobil,
            'profit_mobil' => $profitMobil,
            'laba_bersih_cash_flow' => $cashIn['total'] - $totalPengeluaranMobil,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function finalReport(string $startDate, string $endDate): array
    {
        $toko = $this->tokoReport($startDate, $endDate);
        $mobil = $this->mobilReport($startDate, $endDate);

        $biayaUmumPajak = $this->sumUnassignedGeneralCashFlow($startDate, $endDate);

        $totalOmzet = (float) $toko['net_sales'] + (float) $mobil['net_sales'];
        $totalHpp = (float) $toko['total_hpp'] + (float) $mobil['total_hpp'];
        $totalLabaKotor = (float) $toko['laba_kotor_penjualan'] + (float) $mobil['laba_kotor_mobil'];
        $totalKasMasuk = (float) $toko['kas_masuk'] + (float) $mobil['kas_masuk'];
        $totalPengeluaran = (float) $toko['total_pengeluaran_toko'] + (float) $mobil['total_pengeluaran_mobil'] + $biayaUmumPajak['total'];
        $labaBersihCashFlowFinal = $totalKasMasuk - $totalPengeluaran;

        return [
            'period' => ['start_date' => $startDate, 'end_date' => $endDate],
            'toko' => $toko,
            'mobil' => $mobil,
            'gabungan' => [
                'total_omzet' => $totalOmzet,
                'total_hpp' => $totalHpp,
                'total_laba_kotor' => $totalLabaKotor,
                'total_kas_masuk' => $totalKasMasuk,
                'total_pengeluaran' => $totalPengeluaran,
                'laba_bersih_cash_flow_final' => $labaBersihCashFlowFinal,
            ],
            'biaya_umum_pajak' => $biayaUmumPajak,
        ];
    }

    /**
     * @return array{gross_sales: float, net_sales: float, total_refund: float, total_hpp: float, gross_profit: float, total_ongkos_mobil: float}
     */
    private function salesSummary(string $startDate, string $endDate, ?string $channel = null): array
    {
        if (! Schema::hasTable('tbl_penjualan')) {
            return [
                'gross_sales' => 0.0,
                'net_sales' => 0.0,
                'total_refund' => 0.0,
                'total_hpp' => 0.0,
                'gross_profit' => 0.0,
                'total_ongkos_mobil' => 0.0,
            ];
        }

        $hasRefundTotal = Schema::hasColumn('tbl_penjualan', 'refund_total');
        $hasChannel = Schema::hasColumn('tbl_penjualan', 'channel');
        $hasOngkosMobil = Schema::hasColumn('tbl_penjualan', 'ongkos_mobil');

        $netSalesExpr = $hasRefundTotal
            ? 'CASE WHEN COALESCE(p.total_belanja, 0) > COALESCE(p.refund_total, 0) THEN COALESCE(p.total_belanja, 0) - COALESCE(p.refund_total, 0) ELSE 0 END'
            : 'COALESCE(p.total_belanja, 0)';
        $refundExpr = $hasRefundTotal ? 'COALESCE(p.refund_total, 0)' : '0';
        $ongkosExpr = $hasOngkosMobil ? 'COALESCE(p.ongkos_mobil, 0)' : '0';

        $query = DB::table('tbl_penjualan as p')
            ->whereBetween(DB::raw('DATE(p.tgl_transaksi)'), [$startDate, $endDate]);

        if ($channel !== null && $hasChannel) {
            $query->where('p.channel', $channel);
        } elseif ($channel !== null && ! $hasChannel) {
            // Data lama sebelum migrasi channel: anggap semua TOKO.
            if ($channel !== 'TOKO') {
                $query->whereRaw('1 = 0');
            }
        }

        $row = $query->selectRaw("COALESCE(SUM(COALESCE(p.total_belanja, 0)), 0) as gross_sales")
            ->selectRaw("COALESCE(SUM({$netSalesExpr}), 0) as net_sales")
            ->selectRaw("COALESCE(SUM({$refundExpr}), 0) as total_refund")
            ->selectRaw("COALESCE(SUM({$ongkosExpr}), 0) as total_ongkos_mobil")
            ->first();

        $totalHpp = $this->sumHpp($startDate, $endDate, $channel);
        $netSales = (float) ($row->net_sales ?? 0);

        return [
            'gross_sales' => (float) ($row->gross_sales ?? 0),
            'net_sales' => $netSales,
            'total_refund' => (float) ($row->total_refund ?? 0),
            'total_hpp' => $totalHpp,
            'gross_profit' => $netSales - $totalHpp,
            'total_ongkos_mobil' => (float) ($row->total_ongkos_mobil ?? 0),
        ];
    }

    private function sumHpp(string $startDate, string $endDate, ?string $channel = null): float
    {
        if (! Schema::hasTable('tbl_penjualan') || ! Schema::hasTable('tbl_penjualan_detail')) {
            return 0.0;
        }

        $hasChannel = Schema::hasColumn('tbl_penjualan', 'channel');
        $hasDetailRefund = Schema::hasColumn('tbl_penjualan_detail', 'qty_refund');
        $hasHargaModal = Schema::hasColumn('tbl_penjualan_detail', 'harga_modal');
        $hasHargaBeliBarang = Schema::hasTable('tbl_barang') && Schema::hasColumn('tbl_barang', 'harga_beli_terakhir');

        $qtyNetExpr = $hasDetailRefund
            ? 'CASE WHEN COALESCE(d.qty, 0) > COALESCE(d.qty_refund, 0) THEN COALESCE(d.qty, 0) - COALESCE(d.qty_refund, 0) ELSE 0 END'
            : 'COALESCE(d.qty, 0)';

        $modalUnitParts = [];
        if ($hasHargaModal) {
            $modalUnitParts[] = 'NULLIF(d.harga_modal, 0)';
        }
        if ($hasHargaBeliBarang) {
            $modalUnitParts[] = 'b.harga_beli_terakhir';
        }
        $modalUnitParts[] = '0';
        $modalUnitExpr = 'COALESCE('.implode(', ', $modalUnitParts).', 0)';

        $query = DB::table('tbl_penjualan_detail as d')
            ->join('tbl_penjualan as p', 'p.id', '=', 'd.penjualan_id');

        if ($hasHargaBeliBarang) {
            $query->leftJoin('tbl_barang as b', 'b.kode_barang', '=', 'd.kode_barang');
        }

        $query->whereBetween(DB::raw('DATE(p.tgl_transaksi)'), [$startDate, $endDate]);

        if ($channel !== null && $hasChannel) {
            $query->where('p.channel', $channel);
        } elseif ($channel !== null && ! $hasChannel) {
            if ($channel !== 'TOKO') {
                $query->whereRaw('1 = 0');
            }
        }

        return (float) $query->selectRaw("COALESCE(SUM(({$qtyNetExpr}) * ({$modalUnitExpr})), 0) as total_hpp")->value('total_hpp');
    }

    /**
     * @return array{cash_sales: float, receivable_payments: float, total: float}
     */
    private function cashInSummary(string $startDate, string $endDate, ?string $channel = null): array
    {
        $cashSales = $this->sumCashSales($startDate, $endDate, $channel);
        $receivablePayments = $this->sumReceivablePayments($startDate, $endDate, $channel);

        return [
            'cash_sales' => $cashSales,
            'receivable_payments' => $receivablePayments,
            'total' => $cashSales + $receivablePayments,
        ];
    }

    private function sumCashSales(string $startDate, string $endDate, ?string $channel = null): float
    {
        if (! Schema::hasTable('tbl_penjualan')) {
            return 0.0;
        }

        $hasRefund = Schema::hasColumn('tbl_penjualan', 'refund_total');
        $hasSisaPiutang = Schema::hasColumn('tbl_penjualan', 'sisa_piutang');
        $hasChannel = Schema::hasColumn('tbl_penjualan', 'channel');
        $netPenjualan = $hasRefund
            ? 'CASE WHEN COALESCE(p.total_belanja, 0) > COALESCE(p.refund_total, 0) THEN COALESCE(p.total_belanja, 0) - COALESCE(p.refund_total, 0) ELSE 0 END'
            : 'COALESCE(p.total_belanja, 0)';

        $query = DB::table('tbl_penjualan as p')
            ->whereBetween(DB::raw('DATE(p.tgl_transaksi)'), [$startDate, $endDate])
            ->where(function ($dbQuery) use ($hasSisaPiutang): void {
                $dbQuery->whereRaw("UPPER(COALESCE(p.metode_bayar, '')) = ?", ['CASH']);

                if ($hasSisaPiutang) {
                    $dbQuery->orWhereRaw('COALESCE(p.sisa_piutang, 0) = 0');
                }
            });

        if ($channel !== null && $hasChannel) {
            $query->where('p.channel', $channel);
        } elseif ($channel !== null && ! $hasChannel) {
            if ($channel !== 'TOKO') {
                $query->whereRaw('1 = 0');
            }
        }

        if (Schema::hasTable('tbl_piutang_cicilan')) {
            $query->whereNotExists(function ($subQuery): void {
                $subQuery->select(DB::raw(1))
                    ->from('tbl_piutang_cicilan as c')
                    ->whereColumn('c.penjualan_id', 'p.id');
            });
        }

        return (float) $query->sum(DB::raw($netPenjualan));
    }

    private function sumReceivablePayments(string $startDate, string $endDate, ?string $channel = null): float
    {
        if (! Schema::hasTable('tbl_piutang_cicilan')) {
            return 0.0;
        }

        $hasChannel = Schema::hasTable('tbl_penjualan') && Schema::hasColumn('tbl_penjualan', 'channel');

        $query = DB::table('tbl_piutang_cicilan as c')
            ->whereBetween('c.tgl_bayar', [$startDate, $endDate]);

        if ($channel !== null && $hasChannel) {
            $query->join('tbl_penjualan as p', 'p.id', '=', 'c.penjualan_id')
                ->where('p.channel', $channel);
        } elseif ($channel !== null && ! $hasChannel) {
            if ($channel !== 'TOKO') {
                $query->whereRaw('1 = 0');
            }
        }

        return (float) $query->sum('c.nominal');
    }

    private function sumPurchasePayments(string $startDate, string $endDate): float
    {
        if (! Schema::hasTable('tbl_pembelian_payment')) {
            return 0.0;
        }

        return (float) DB::table('tbl_pembelian_payment')
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->sum('amount');
    }

    private function sumCashFlowByCategory(string $startDate, string $endDate, string $category): float
    {
        if (! Schema::hasTable('tbl_cash_flow') || ! Schema::hasColumn('tbl_cash_flow', 'kategori')) {
            return 0.0;
        }

        return (float) DB::table('tbl_cash_flow')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where('kategori', $category)
            ->sum('nominal');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cashFlowItemsByCategory(string $startDate, string $endDate, string $category): array
    {
        if (! Schema::hasTable('tbl_cash_flow') || ! Schema::hasColumn('tbl_cash_flow', 'kategori')) {
            return [];
        }

        return DB::table('tbl_cash_flow')
            ->select(['id', 'tanggal', 'tipe', 'kategori', 'sub_kategori', 'keterangan', 'nominal', 'sumber'])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where('kategori', $category)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    private function sumNonMobilOtherCashFlow(string $startDate, string $endDate): float
    {
        if (! Schema::hasTable('tbl_cash_flow')) {
            return 0.0;
        }

        $query = DB::table('tbl_cash_flow')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereIn('tipe', [CashFlow::TYPE_TOKO, CashFlow::TYPE_BIAYA, CashFlow::TYPE_PAJAK]);

        if (Schema::hasColumn('tbl_cash_flow', 'kategori')) {
            $excluded = [
                CashFlow::CATEGORY_RESTOK_BARANG,
                CashFlow::CATEGORY_SALARY_KARYAWAN,
                CashFlow::CATEGORY_HUTANG,
                CashFlow::CATEGORY_OPERASIONAL_TOKO,
                CashFlow::CATEGORY_OPERASIONAL_MOBIL,
                CashFlow::CATEGORY_MAINTENANCE_MOBIL,
            ];

            // Kategori NULL dikecualikan karena sudah dihitung sebagai biaya_umum_pajak
            // (sumUnassignedGeneralCashFlow) pada finalReport.
            $query->whereNotNull('kategori')
                ->whereNotIn('kategori', $excluded);
        }

        return (float) $query->sum('nominal');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function nonMobilOtherCashFlowItems(string $startDate, string $endDate): array
    {
        if (! Schema::hasTable('tbl_cash_flow')) {
            return [];
        }

        $query = DB::table('tbl_cash_flow')
            ->select(['id', 'tanggal', 'tipe', 'kategori', 'sub_kategori', 'keterangan', 'nominal', 'sumber'])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereIn('tipe', [CashFlow::TYPE_TOKO, CashFlow::TYPE_BIAYA, CashFlow::TYPE_PAJAK]);

        if (Schema::hasColumn('tbl_cash_flow', 'kategori')) {
            $excluded = [
                CashFlow::CATEGORY_RESTOK_BARANG,
                CashFlow::CATEGORY_SALARY_KARYAWAN,
                CashFlow::CATEGORY_HUTANG,
                CashFlow::CATEGORY_OPERASIONAL_TOKO,
                CashFlow::CATEGORY_OPERASIONAL_MOBIL,
                CashFlow::CATEGORY_MAINTENANCE_MOBIL,
            ];

            // Kategori NULL dikecualikan karena sudah dihitung sebagai biaya_umum_pajak
            // (sumUnassignedGeneralCashFlow) pada finalReport.
            $query->whereNotNull('kategori')
                ->whereNotIn('kategori', $excluded);
        }

        return $query->orderBy('tanggal')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function operasionalMobilSummary(string $startDate, string $endDate): array
    {
        if (! Schema::hasTable('tbl_operasional_mobil')) {
            return [
                'total' => 0.0,
                'total_uang_solar' => 0.0,
                'total_uang_jalan' => 0.0,
                'total_biaya_tambahan' => 0.0,
                'items' => [],
            ];
        }

        $query = DB::table('tbl_operasional_mobil as om')
            ->leftJoin('tbl_transportasi as t', 't.id', '=', 'om.transportasi_id')
            ->leftJoin('tbl_supir as s', 's.id', '=', 'om.supir_id')
            ->leftJoin('tbl_tujuan as tj', 'tj.id', '=', 'om.tujuan_id')
            ->select([
                'om.id',
                'om.kode_trip',
                'om.tanggal',
                'om.uang_solar',
                'om.uang_jalan',
                'om.biaya_tambahan',
                'om.total_biaya',
                'om.no_referensi',
                'om.catatan',
                't.nopol as nopol',
                't.merek as merek',
                's.nama as nama_supir',
                'tj.nama_tujuan',
            ])
            ->whereBetween('om.tanggal', [$startDate, $endDate])
            ->orderBy('om.tanggal')
            ->orderBy('om.id');

        $items = $query->get()->map(fn ($row) => (array) $row)->all();

        return [
            'total' => (float) array_sum(array_map(fn ($row) => (float) ($row['total_biaya'] ?? 0), $items)),
            'total_uang_solar' => (float) array_sum(array_map(fn ($row) => (float) ($row['uang_solar'] ?? 0), $items)),
            'total_uang_jalan' => (float) array_sum(array_map(fn ($row) => (float) ($row['uang_jalan'] ?? 0), $items)),
            'total_biaya_tambahan' => (float) array_sum(array_map(fn ($row) => (float) ($row['biaya_tambahan'] ?? 0), $items)),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function maintenanceMobilSummary(string $startDate, string $endDate): array
    {
        if (! Schema::hasTable('tbl_maintenance_mobil')) {
            return [
                'total' => 0.0,
                'by_jenis' => [
                    'Ban' => 0.0,
                    'Oli' => 0.0,
                    'Cairan Rem' => 0.0,
                    'Cairan Coolant' => 0.0,
                    'Lainnya' => 0.0,
                ],
                'items' => [],
            ];
        }

        $rows = DB::table('tbl_maintenance_mobil as mm')
            ->leftJoin('tbl_transportasi as t', 't.id', '=', 'mm.transportasi_id')
            ->select([
                'mm.id',
                'mm.tanggal',
                'mm.transportasi_id',
                'mm.jenis_maintenance',
                'mm.nominal',
                'mm.keterangan',
                't.nopol as nopol',
                't.merek as merek',
            ])
            ->whereBetween('mm.tanggal', [$startDate, $endDate])
            ->orderBy('mm.tanggal')
            ->orderBy('mm.id')
            ->get();

        $byJenis = [
            'Ban' => 0.0,
            'Oli' => 0.0,
            'Cairan Rem' => 0.0,
            'Cairan Coolant' => 0.0,
            'Lainnya' => 0.0,
        ];

        foreach ($rows as $row) {
            $jenis = trim((string) ($row->jenis_maintenance ?? 'Lainnya'));
            $nominal = (float) ($row->nominal ?? 0);
            if (! array_key_exists($jenis, $byJenis)) {
                $byJenis['Lainnya'] += $nominal;
            } else {
                $byJenis[$jenis] += $nominal;
            }
        }

        return [
            'total' => (float) $rows->sum(fn ($row) => (float) ($row->nominal ?? 0)),
            'by_jenis' => $byJenis,
            'items' => $rows->map(fn ($row) => (array) $row)->all(),
        ];
    }

    /**
     * @return array{total: float, items: array<int, array<string, mixed>>}
     */
    private function sumUnassignedGeneralCashFlow(string $startDate, string $endDate): array
    {
        if (! Schema::hasTable('tbl_cash_flow')) {
            return ['total' => 0.0, 'items' => []];
        }

        $query = DB::table('tbl_cash_flow')
            ->select(['id', 'tanggal', 'tipe', 'kategori', 'sub_kategori', 'keterangan', 'nominal', 'sumber'])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where(function ($q): void {
                $q->whereIn('tipe', [CashFlow::TYPE_TOKO, CashFlow::TYPE_BIAYA, CashFlow::TYPE_PAJAK]);

                if (Schema::hasColumn('tbl_cash_flow', 'kategori')) {
                    $q->whereNull('kategori');
                }
            });

        // Entri umum/pajak yang belum punya kategori dan bukan bagian operasional mobil/maintenance
        // (operasional mobil/maintenance mobil sudah dihitung dari tabel sumbernya).
        $items = $query->orderBy('tanggal')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();

        return [
            'total' => (float) array_sum(array_map(fn ($row) => (float) ($row['nominal'] ?? 0), $items)),
            'items' => $items,
        ];
    }
}
