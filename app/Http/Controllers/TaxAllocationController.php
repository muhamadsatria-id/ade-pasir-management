<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\TaxAllocation;
use App\Services\FinancialReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaxAllocationController extends Controller
{
    public function index(Request $request, FinancialReportService $reportService): View
    {
        $tahun = trim((string) $request->query('tahun', now()->format('Y')));
        if (! preg_match('/^\d{4}$/', $tahun)) {
            $tahun = now()->format('Y');
        }

        $startDate = $tahun.'-01-01';
        $endDate = $tahun.'-12-31';

        $finalReport = $reportService->finalReport($startDate, $endDate);
        $gabungan = $finalReport['gabungan'] ?? [];
        $toko = $finalReport['toko'] ?? [];

        $allocations = TaxAllocation::query()
            ->where('periode', 'like', $tahun.'%')
            ->orderByDesc('periode')
            ->orderByRaw("CASE jenis_pajak WHEN 'PPH_TAHUNAN' THEN 1 WHEN 'PPH_25' THEN 2 WHEN 'PPH_21' THEN 3 WHEN 'PPH_22' THEN 4 WHEN 'PPN' THEN 5 WHEN 'PBB_P2' THEN 6 WHEN 'PKB' THEN 7 ELSE 99 END")
            ->orderByDesc('id')
            ->get();

        $totalDialokasikan = (float) $allocations->sum('nominal_alokasi');
        $totalSudahDibayar = (float) $allocations->sum('nominal_terbayar');
        $totalBelumDibayar = max(0, $totalDialokasikan - $totalSudahDibayar);

        $omzetTahunan = (float) ($gabungan['total_omzet'] ?? 0);
        $thresholdPkp = 4800000000.0;
        $statusPkp = $omzetTahunan > $thresholdPkp ? 'Melewati threshold PKP' : 'Aman (di bawah threshold PKP)';
        $isPkpRisk = $omzetTahunan > $thresholdPkp;

        return view('pages.tax-allocations.index', [
            'tahun' => $tahun,
            'allocations' => $allocations,
            'finalReport' => $finalReport,
            'gabungan' => $gabungan,
            'toko' => $toko,
            'totalDialokasikan' => $totalDialokasikan,
            'totalSudahDibayar' => $totalSudahDibayar,
            'totalBelumDibayar' => $totalBelumDibayar,
            'omzetTahunan' => $omzetTahunan,
            'thresholdPkp' => $thresholdPkp,
            'statusPkp' => $statusPkp,
            'isPkpRisk' => $isPkpRisk,
            'taxTypes' => TaxAllocation::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'dasar_pengenaan' => $request->has('dasar_pengenaan') ? to_float($request->input('dasar_pengenaan')) : null,
            'nominal_alokasi' => $request->has('nominal_alokasi') ? to_float($request->input('nominal_alokasi')) : null,
            'nominal_terbayar' => $request->has('nominal_terbayar') ? to_float($request->input('nominal_terbayar')) : null,
        ]);

        $validated = $request->validate([
            'periode' => ['required', 'string', 'max:20', 'regex:/^\d{4}(-\d{2})?$/'],
            'jenis_pajak' => ['required', 'string', Rule::in(array_keys(TaxAllocation::TYPES))],
            'dasar_pengenaan' => ['nullable', 'numeric', 'min:0'],
            'nominal_alokasi' => ['required', 'numeric', 'min:0'],
            'nominal_terbayar' => ['nullable', 'numeric', 'min:0'],
            'batas_lapor_bayar' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in([
                TaxAllocation::STATUS_ALOKASI,
                TaxAllocation::STATUS_SUDAH_BAYAR,
                TaxAllocation::STATUS_SUDAH_LAPOR,
            ])],
            'no_bukti_potong' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'catat_ke_cash_flow' => ['nullable', 'boolean'],
        ]);

        $nominalAlokasi = (float) ($validated['nominal_alokasi'] ?? 0);
        $nominalTerbayar = (float) ($validated['nominal_terbayar'] ?? 0);
        $catatKeCashFlow = (bool) ($validated['catat_ke_cash_flow'] ?? false);
        $jenisLabel = TaxAllocation::TYPES[$validated['jenis_pajak']]['label'] ?? $validated['jenis_pajak'];

        DB::transaction(function () use ($validated, $nominalAlokasi, $nominalTerbayar, $catatKeCashFlow, $jenisLabel): void {
            $cashFlowId = null;

            if ($catatKeCashFlow) {
                $nominalCashFlow = $nominalTerbayar > 0 ? $nominalTerbayar : $nominalAlokasi;
                $cashFlow = CashFlow::create([
                    'tanggal' => $validated['batas_lapor_bayar'] ?? now()->toDateString(),
                    'tipe' => CashFlow::TYPE_PAJAK,
                    'kategori' => null,
                    'sub_kategori' => $validated['jenis_pajak'],
                    'keterangan' => 'Alokasi/Pembayaran pajak: '.$jenisLabel.' ('.$validated['periode'].')',
                    'nominal' => $nominalCashFlow,
                    'sumber' => 'tax-allocation',
                    'detail' => [
                        'jenis_pajak' => $validated['jenis_pajak'],
                        'periode' => $validated['periode'],
                    ],
                ]);
                $cashFlowId = $cashFlow->id;
            }

            TaxAllocation::create([
                'periode' => $validated['periode'],
                'jenis_pajak' => $validated['jenis_pajak'],
                'dasar_pengenaan' => (float) ($validated['dasar_pengenaan'] ?? 0),
                'nominal_alokasi' => $nominalAlokasi,
                'nominal_terbayar' => $nominalTerbayar,
                'batas_lapor_bayar' => $validated['batas_lapor_bayar'] ?? null,
                'status' => $validated['status'],
                'no_bukti_potong' => $validated['no_bukti_potong'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'cash_flow_id' => $cashFlowId,
            ]);
        });

        return back()->with('success', 'Alokasi pajak berhasil disimpan.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'nominal_terbayar' => $request->has('nominal_terbayar') ? to_float($request->input('nominal_terbayar')) : null,
        ]);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                TaxAllocation::STATUS_ALOKASI,
                TaxAllocation::STATUS_SUDAH_BAYAR,
                TaxAllocation::STATUS_SUDAH_LAPOR,
            ])],
            'nominal_terbayar' => ['nullable', 'numeric', 'min:0'],
            'no_bukti_potong' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $allocation = TaxAllocation::query()->findOrFail($id);
        $allocation->update([
            'status' => $validated['status'],
            'nominal_terbayar' => (float) ($validated['nominal_terbayar'] ?? $allocation->nominal_terbayar),
            'no_bukti_potong' => $validated['no_bukti_potong'] ?? $allocation->no_bukti_potong,
            'catatan' => $validated['catatan'] ?? $allocation->catatan,
        ]);

        return back()->with('success', 'Status alokasi pajak berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $allocation = TaxAllocation::query()->findOrFail($id);

        DB::transaction(function () use ($allocation): void {
            $cashFlow = $allocation->cashFlow;
            $allocation->delete();
            $cashFlow?->delete();
        });

        return back()->with('success', 'Alokasi pajak berhasil dihapus.');
    }
}
