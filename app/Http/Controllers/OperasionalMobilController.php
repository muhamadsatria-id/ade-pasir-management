<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\OperasionalMobil;
use App\Models\Supir;
use App\Models\Transportasi;
use App\Models\TransportasiTarif;
use App\Models\Tujuan;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperasionalMobilController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $range = $this->parseBulan($bulan);

        $operasionalMobil = OperasionalMobil::query()
            ->with(['transportasi', 'supir', 'tujuan'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('kode_trip', 'like', '%'.$search.'%')
                        ->orWhere('no_referensi', 'like', '%'.$search.'%')
                        ->orWhereHas('supir', fn ($supir) => $supir->where('nama', 'like', '%'.$search.'%'))
                        ->orWhereHas('transportasi', fn ($transportasi) => $transportasi->where('nopol', 'like', '%'.$search.'%'));
                });
            })
            ->when($range !== null, fn ($query) => $query->whereBetween('tanggal', $range))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $transportasis = Transportasi::orderBy('nopol')->get();
        $supirs = Supir::orderBy('nama')->get();
        $tujuans = Tujuan::where('aktif', true)->orderBy('nama_tujuan')->get();
        $tarifs = TransportasiTarif::all();

        return view('pages.operasional-mobil.index', compact(
            'operasionalMobil',
            'search',
            'bulan',
            'transportasis',
            'supirs',
            'tujuans',
            'tarifs'
        ));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge([
            'uang_solar' => $request->has('uang_solar') ? to_float($request->input('uang_solar')) : null,
            'uang_jalan' => $request->has('uang_jalan') ? to_float($request->input('uang_jalan')) : null,
            'biaya_tambahan' => $request->has('biaya_tambahan') ? to_float($request->input('biaya_tambahan')) : null,
        ]);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'transportasi_id' => ['required', 'exists:tbl_transportasi,id'],
            'supir_id' => ['required', 'exists:tbl_supir,id'],
            'tujuan_id' => ['required', 'exists:tbl_tujuan,id'],
            'uang_solar' => ['required', 'numeric', 'min:0'],
            'uang_jalan' => ['required', 'numeric', 'min:0'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0'],
            'no_referensi' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string'],
        ]);

        $transportasi = Transportasi::findOrFail($validated['transportasi_id']);
        $supir = Supir::findOrFail($validated['supir_id']);
        $tujuan = Tujuan::findOrFail($validated['tujuan_id']);

        $uangSolar = to_float($validated['uang_solar']);
        $uangJalan = to_float($validated['uang_jalan']);
        $biayaTambahan = to_float($validated['biaya_tambahan'] ?? 0);
        $totalBiaya = $uangSolar + $uangJalan + $biayaTambahan;

        $kodeTrip = DB::transaction(function () use (
            $validated,
            $transportasi,
            $supir,
            $tujuan,
            $uangSolar,
            $uangJalan,
            $biayaTambahan,
            $totalBiaya,
            $audit
        ): string {
            $kodeTrip = $this->generateKodeTrip($validated['tanggal']);

            $detail = [
                'kode_trip' => $kodeTrip,
                'nopol' => $transportasi->nopol,
                'supir' => $supir->nama,
                'tujuan' => $tujuan->nama_tujuan,
                'uang_solar' => $uangSolar,
                'uang_jalan' => $uangJalan,
                'biaya_tambahan' => $biayaTambahan,
            ];

            $cashFlow = CashFlow::create([
                'tanggal' => $validated['tanggal'],
                'tipe' => CashFlow::TYPE_MOBIL,
                'keterangan' => "Trip {$kodeTrip} ({$tujuan->nama_tujuan}) - Supir: {$supir->nama}",
                'nominal' => $totalBiaya,
                'sumber' => 'Operasional Mobil - '.$transportasi->nopol,
                'detail' => $detail,
            ]);

            OperasionalMobil::create([
                'kode_trip' => $kodeTrip,
                'tanggal' => $validated['tanggal'],
                'transportasi_id' => $transportasi->id,
                'supir_id' => $supir->id,
                'tujuan_id' => $tujuan->id,
                'uang_solar' => $uangSolar,
                'uang_jalan' => $uangJalan,
                'biaya_tambahan' => $biayaTambahan,
                'total_biaya' => $totalBiaya,
                'no_referensi' => $validated['no_referensi'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'cash_flow_id' => $cashFlow->id,
            ]);

            $audit->log('operasional_mobil.create', $kodeTrip, 'Trip operasional mobil dicatat dan cash flow dibuat.', [
                'cash_flow_id' => $cashFlow->id,
                'nopol' => $transportasi->nopol,
                'total_biaya' => $totalBiaya,
            ]);

            return $kodeTrip;
        });

        return back()->with('success', 'Operasional mobil '.$kodeTrip.' berhasil dicatat.');
    }

    public function destroy(OperasionalMobil $operasionalMobil, AuditLogger $audit): RedirectResponse
    {
        $kodeTrip = $operasionalMobil->kode_trip;

        DB::transaction(function () use ($operasionalMobil, $audit, $kodeTrip): void {
            $cashFlow = $operasionalMobil->cashFlow;

            $operasionalMobil->delete();
            $cashFlow?->delete();

            $audit->log('operasional_mobil.delete', $kodeTrip, 'Trip operasional mobil dan cash flow terkait dihapus.', [
                'cash_flow_id' => $cashFlow?->id,
            ]);
        });

        return back()->with('success', 'Operasional mobil '.$kodeTrip.' berhasil dihapus.');
    }

    private function generateKodeTrip(string $tanggal): string
    {
        $prefix = 'TRP-'.Carbon::parse($tanggal)->format('Ymd').'-';

        do {
            $kodeTrip = $prefix.strtoupper(bin2hex(random_bytes(2)));
        } while (OperasionalMobil::where('kode_trip', $kodeTrip)->exists());

        return $kodeTrip;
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
