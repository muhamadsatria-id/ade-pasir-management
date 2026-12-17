<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\MaintenanceMobil;
use App\Models\OperasionalMobil;
use App\Services\AuditLogger;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CashFlowController extends Controller
{
    public function index(Request $request, FinancialReportService $financialReportService): View
    {
        $search = trim((string) $request->query('search', ''));
        $tipe = trim((string) $request->query('tipe', ''));
        $tipe = in_array($tipe, [
            CashFlow::TYPE_TOKO,
            CashFlow::TYPE_MOBIL,
            CashFlow::TYPE_BIAYA,
            CashFlow::TYPE_PAJAK,
        ], true) ? $tipe : '';

        $bulan = trim((string) $request->query('bulan', now()->format('Y-m')));
        $bulan = $bulan === '' ? now()->format('Y-m') : $bulan;
        $range = $bulan === 'all' ? null : $this->parseBulan($bulan);

        $cashFlows = CashFlow::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('keterangan', 'like', '%'.$search.'%')
                        ->orWhere('sumber', 'like', '%'.$search.'%');
                });
            })
            ->when($tipe !== '', fn ($query) => $query->where('tipe', $tipe))
            ->when($range !== null, fn ($query) => $query->whereBetween('tanggal', $range))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summaryQuery = CashFlow::query()
            ->when($range !== null, fn ($query) => $query->whereBetween('tanggal', $range));

        $totalToko = (float) (clone $summaryQuery)->toko()->sum('nominal');
        $totalMobil = (float) (clone $summaryQuery)->mobil()->sum('nominal');
        $totalPajak = (float) (clone $summaryQuery)->pajak()->sum('nominal');
        $totalBiayaLainnya = (float) (clone $summaryQuery)->biaya()->sum('nominal');
        $totalKeluarInternal = $totalToko + $totalMobil + $totalPajak + $totalBiayaLainnya;

        $posCicilan = $this->posKasCicilan($range);
        $posPenjualan = $this->posKasPenjualanTunai($range);
        $posKasMasuk = $posCicilan + $posPenjualan;
        $posBayarSupplier = $this->posBayarSupplier($range);
        $saldoBersihPeriode = $posKasMasuk - ($posBayarSupplier + $totalKeluarInternal);

        $reportStartDate = $range[0] ?? '2000-01-01';
        $reportEndDate = $range[1] ?? now()->toDateString();
        $tokoCashFlow = $financialReportService->tokoReport($reportStartDate, $reportEndDate);
        $mobilCashFlow = $financialReportService->mobilReport($reportStartDate, $reportEndDate);
        $finalCashFlow = $financialReportService->finalReport($reportStartDate, $reportEndDate);

        return view('pages.cash-flow.index', compact(
            'cashFlows',
            'search',
            'tipe',
            'bulan',
            'totalToko',
            'totalMobil',
            'totalPajak',
            'totalBiayaLainnya',
            'totalKeluarInternal',
            'posCicilan',
            'posPenjualan',
            'posKasMasuk',
            'posBayarSupplier',
            'saldoBersihPeriode',
            'tokoCashFlow',
            'mobilCashFlow',
            'finalCashFlow'
        ));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['nominal' => $request->has('nominal') ? to_float($request->input('nominal')) : null]);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'tipe' => ['required', 'in:'.implode(',', [
                CashFlow::TYPE_TOKO,
                CashFlow::TYPE_MOBIL,
                CashFlow::TYPE_BIAYA,
                CashFlow::TYPE_PAJAK,
            ])],
            'kategori' => ['nullable', 'string', 'in:'.implode(',', [
                CashFlow::CATEGORY_RESTOK_BARANG,
                CashFlow::CATEGORY_SALARY_KARYAWAN,
                CashFlow::CATEGORY_OPERASIONAL_TOKO,
                CashFlow::CATEGORY_HUTANG,
                CashFlow::CATEGORY_OPERASIONAL_MOBIL,
                CashFlow::CATEGORY_MAINTENANCE_MOBIL,
                CashFlow::CATEGORY_LAINNYA,
            ])],
            'sub_kategori' => ['nullable', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'sumber' => ['nullable', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $cashFlow = CashFlow::create([
            'tanggal' => $validated['tanggal'],
            'tipe' => $validated['tipe'],
            'kategori' => $validated['kategori'] ?? null,
            'sub_kategori' => $validated['sub_kategori'] ?? null,
            'nominal' => to_float($validated['nominal']),
            'sumber' => $validated['sumber'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        $audit->log('cash_flow.create', $cashFlow->tipe, 'Arus kas internal ditambahkan.', [
            'cash_flow_id' => $cashFlow->id,
            'tanggal' => $cashFlow->tanggal?->toDateString(),
            'nominal' => $cashFlow->nominal,
        ]);

        return back()->with('success', 'Arus kas berhasil ditambahkan.');
    }

    public function destroy(CashFlow $cashFlow, AuditLogger $audit): RedirectResponse
    {
        if (OperasionalMobil::where('cash_flow_id', $cashFlow->id)->exists()) {
            $audit->log('cash_flow.delete_blocked', $cashFlow->tipe, 'Penghapusan arus kas ditolak karena berasal dari operasional mobil.', [
                'cash_flow_id' => $cashFlow->id,
            ]);

            return back()->with('error', 'Arus kas dari operasional mobil harus dihapus melalui menu Log Operasional Mobil.');
        }

        if (MaintenanceMobil::where('cash_flow_id', $cashFlow->id)->exists()) {
            $audit->log('cash_flow.delete_blocked', $cashFlow->tipe, 'Penghapusan arus kas ditolak karena berasal dari maintenance mobil.', [
                'cash_flow_id' => $cashFlow->id,
            ]);

            return back()->with('error', 'Arus kas dari maintenance mobil harus dihapus melalui menu Maintenance Mobil.');
        }

        $id = $cashFlow->id;
        $cashFlow->delete();

        $audit->log('cash_flow.delete', $cashFlow->tipe, 'Arus kas internal dihapus.', [
            'cash_flow_id' => $id,
        ]);

        return back()->with('success', 'Arus kas berhasil dihapus.');
    }

    private function posKasCicilan(?array $range): float
    {
        if (! Schema::hasTable('tbl_piutang_cicilan')) {
            return 0.0;
        }

        $query = DB::table('tbl_piutang_cicilan')
            ->when($range !== null, fn ($dbQuery) => $dbQuery->whereBetween('tgl_bayar', $range));

        return (float) $query->sum('nominal');
    }

    private function posKasPenjualanTunai(?array $range): float
    {
        if (! Schema::hasTable('tbl_penjualan')) {
            return 0.0;
        }

        $hasRefund = Schema::hasColumn('tbl_penjualan', 'refund_total');
        $hasSisaPiutang = Schema::hasColumn('tbl_penjualan', 'sisa_piutang');
        $netPenjualan = $hasRefund
            ? 'CASE WHEN COALESCE(p.total_belanja, 0) > COALESCE(p.refund_total, 0) THEN COALESCE(p.total_belanja, 0) - COALESCE(p.refund_total, 0) ELSE 0 END'
            : 'COALESCE(p.total_belanja, 0)';

        $query = DB::table('tbl_penjualan as p')
            ->when($range !== null, fn ($dbQuery) => $dbQuery->whereBetween(DB::raw('DATE(p.tgl_transaksi)'), $range))
            ->where(function ($dbQuery) use ($hasSisaPiutang): void {
                $dbQuery->whereRaw("UPPER(COALESCE(p.metode_bayar, '')) = ?", ['CASH']);

                if ($hasSisaPiutang) {
                    $dbQuery->orWhereRaw('COALESCE(p.sisa_piutang, 0) = 0');
                }
            });

        if (Schema::hasTable('tbl_piutang_cicilan')) {
            $query->whereNotExists(function ($subQuery): void {
                $subQuery->select(DB::raw(1))
                    ->from('tbl_piutang_cicilan as c')
                    ->whereRaw('c.penjualan_id = p.id');
            });
        }

        return (float) $query->sum(DB::raw($netPenjualan));
    }

    private function posBayarSupplier(?array $range): float
    {
        if (! Schema::hasTable('tbl_pembelian_payment')) {
            return 0.0;
        }

        $query = DB::table('tbl_pembelian_payment')
            ->when($range !== null, fn ($dbQuery) => $dbQuery->whereBetween('payment_date', $range));

        return (float) $query->sum('amount');
    }

    private function parseBulan(string $bulan): ?array
    {
        if ($bulan === '' || $bulan === 'all' || ! preg_match('/^(\d{4})-(\d{2})$/', $bulan, $parts)) {
            return null;
        }

        $year = (int) $parts[1];
        $month = (int) $parts[2];

        if (! checkdate($month, 1, $year)) {
            return null;
        }

        return [
            Carbon::create($year, $month, 1)->startOfMonth()->toDateString(),
            Carbon::create($year, $month, 1)->endOfMonth()->toDateString(),
        ];
    }
}
