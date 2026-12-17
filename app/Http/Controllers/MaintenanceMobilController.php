<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\MaintenanceMobil;
use App\Models\Transportasi;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MaintenanceMobilController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $bulan = trim((string) $request->query('bulan', ''));

        $maintenances = MaintenanceMobil::query()
            ->with(['transportasi', 'cashFlow'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('jenis_maintenance', 'like', '%'.$search.'%')
                        ->orWhere('keterangan', 'like', '%'.$search.'%')
                        ->orWhereHas('transportasi', fn ($transportasi) => $transportasi->where('nopol', 'like', '%'.$search.'%')
                            ->orWhere('merek', 'like', '%'.$search.'%'));
                });
            })
            ->when($bulan !== '' && preg_match('/^\d{4}-\d{2}$/', $bulan) === 1, function ($query) use ($bulan): void {
                $query->whereRaw("strftime('%Y-%m', tanggal) = ?", [$bulan]);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $transportasis = Transportasi::query()->orderBy('nopol')->get();

        return view('pages.maintenance-mobil.index', compact('maintenances', 'transportasis', 'search', 'bulan'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge([
            'nominal' => $request->has('nominal') ? to_float($request->input('nominal')) : null,
        ]);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'transportasi_id' => ['nullable', 'integer', 'exists:tbl_transportasi,id'],
            'jenis_maintenance' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $transportasi = null;
        if (! empty($validated['transportasi_id'])) {
            $transportasi = Transportasi::query()->find($validated['transportasi_id']);
        }

        $nominal = (float) $validated['nominal'];
        $jenis = trim((string) $validated['jenis_maintenance']);
        $keteranganInput = trim((string) ($validated['keterangan'] ?? ''));
        $nopol = $transportasi?->nopol;
        $sumber = 'maintenance_mobil';

        $summaryParts = array_values(array_filter([
            'Maintenance '.$jenis,
            $nopol ? 'Nopol: '.$nopol : null,
            $keteranganInput !== '' ? $keteranganInput : null,
        ]));
        $keterangan = implode(' - ', $summaryParts);

        $maintenance = DB::transaction(function () use ($validated, $nominal, $jenis, $keterangan, $sumber, $audit): MaintenanceMobil {
            $cashFlow = CashFlow::create([
                'tanggal' => $validated['tanggal'],
                'tipe' => CashFlow::TYPE_MOBIL,
                'kategori' => CashFlow::CATEGORY_MAINTENANCE_MOBIL,
                'sub_kategori' => $jenis,
                'keterangan' => $keterangan,
                'nominal' => $nominal,
                'sumber' => $sumber,
                'detail' => [
                    'jenis_maintenance' => $jenis,
                    'transportasi_id' => $validated['transportasi_id'] ?? null,
                ],
            ]);

            $maintenance = MaintenanceMobil::create([
                'tanggal' => $validated['tanggal'],
                'transportasi_id' => $validated['transportasi_id'] ?? null,
                'jenis_maintenance' => $jenis,
                'nominal' => $nominal,
                'keterangan' => $validated['keterangan'] ?? null,
                'cash_flow_id' => $cashFlow->id,
            ]);

            $audit->log('maintenance_mobil.create', $jenis, 'Maintenance mobil dicatat dan cash flow dibuat.', [
                'maintenance_id' => $maintenance->id,
                'cash_flow_id' => $cashFlow->id,
                'nominal' => $nominal,
            ]);

            return $maintenance;
        });

        return back()->with('success', 'Maintenance mobil berhasil dicatat.');
    }

    public function destroy(MaintenanceMobil $maintenanceMobil, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($maintenanceMobil, $audit): void {
            $cashFlow = $maintenanceMobil->cashFlow;
            $id = $maintenanceMobil->id;
            $jenis = $maintenanceMobil->jenis_maintenance;

            $maintenanceMobil->delete();
            $cashFlow?->delete();

            $audit->log('maintenance_mobil.delete', $jenis, 'Maintenance mobil dan cash flow terkait dihapus.', [
                'maintenance_id' => $id,
                'cash_flow_id' => $cashFlow?->id,
            ]);
        });

        return back()->with('success', 'Maintenance mobil berhasil dihapus.');
    }
}
