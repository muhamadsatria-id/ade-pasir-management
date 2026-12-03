<?php

namespace App\Http\Controllers;

use App\Models\OperasionalMobil;
use App\Models\Transportasi;
use App\Models\TransportasiTarif;
use App\Models\Tujuan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransportasiController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $transportasis = Transportasi::query()
            ->withCount('tarifTujuan')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('merek', 'like', '%'.$search.'%')
                        ->orWhere('nopol', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('nopol')
            ->paginate(12)
            ->withQueryString();

        $tujuans = Tujuan::orderBy('nama_tujuan')->get();
        $tarifMap = TransportasiTarif::with('tujuan')->get()->groupBy('transportasi_id');

        return view('pages.transportasi.index', compact('transportasis', 'tujuans', 'tarifMap', 'search'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['nopol' => strtoupper(trim((string) $request->input('nopol', '')))]);

        $validated = $request->validate([
            'merek' => ['required', 'string', 'max:100'],
            'nopol' => ['required', 'string', 'max:30', Rule::unique('tbl_transportasi', 'nopol')],
            'uang_solar' => ['nullable', 'numeric', 'min:0'],
            'uang_jalan' => ['nullable', 'numeric', 'min:0'],
        ]);

        $transportasi = Transportasi::create([
            'merek' => $validated['merek'],
            'nopol' => $validated['nopol'],
            'uang_solar' => to_float($validated['uang_solar'] ?? 0),
            'uang_jalan' => to_float($validated['uang_jalan'] ?? 0),
        ]);

        $audit->log('transportasi.create', $transportasi->nopol, 'Data transportasi ditambahkan.', [
            'merek' => $transportasi->merek,
            'uang_solar' => $transportasi->uang_solar,
            'uang_jalan' => $transportasi->uang_jalan,
        ]);

        return back()->with('success', 'Transportasi berhasil ditambahkan.');
    }

    public function update(Request $request, Transportasi $transportasi, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['nopol' => strtoupper(trim((string) $request->input('nopol', '')))]);

        $validated = $request->validate([
            'merek' => ['required', 'string', 'max:100'],
            'nopol' => ['required', 'string', 'max:30', Rule::unique('tbl_transportasi', 'nopol')->ignore($transportasi->id)],
            'uang_solar' => ['nullable', 'numeric', 'min:0'],
            'uang_jalan' => ['nullable', 'numeric', 'min:0'],
        ]);

        $sebelum = [
            'merek' => $transportasi->merek,
            'nopol' => $transportasi->nopol,
            'uang_solar' => $transportasi->uang_solar,
            'uang_jalan' => $transportasi->uang_jalan,
        ];

        $transportasi->update([
            'merek' => $validated['merek'],
            'nopol' => $validated['nopol'],
            'uang_solar' => to_float($validated['uang_solar'] ?? 0),
            'uang_jalan' => to_float($validated['uang_jalan'] ?? 0),
        ]);

        $audit->log('transportasi.update', $transportasi->nopol, 'Data transportasi diperbarui.', [
            'sebelum' => $sebelum,
            'sesudah' => $transportasi->only(['merek', 'nopol', 'uang_solar', 'uang_jalan']),
        ]);

        return back()->with('success', 'Transportasi berhasil diperbarui.');
    }

    public function destroy(Transportasi $transportasi, AuditLogger $audit): RedirectResponse
    {
        if (OperasionalMobil::where('transportasi_id', $transportasi->id)->exists()) {
            $audit->log('transportasi.delete_blocked', $transportasi->nopol, 'Penghapusan transportasi ditolak karena masih dipakai operasional.', [
                'transportasi_id' => $transportasi->id,
            ]);

            return back()->with('error', 'Transportasi tidak dapat dihapus karena masih digunakan pada data operasional mobil.');
        }

        $nopol = $transportasi->nopol;
        $transportasi->delete();

        $audit->log('transportasi.delete', $nopol, 'Data transportasi dihapus.');

        return back()->with('success', 'Transportasi berhasil dihapus.');
    }

    public function storeTarif(Request $request, Transportasi $transportasi, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'tujuan_id' => ['required', 'exists:tbl_tujuan,id'],
            'uang_solar' => ['nullable', 'numeric', 'min:0'],
            'uang_jalan' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $tarif = TransportasiTarif::updateOrCreate(
            [
                'transportasi_id' => $transportasi->id,
                'tujuan_id' => $validated['tujuan_id'],
            ],
            [
                'uang_solar' => to_float($validated['uang_solar'] ?? 0),
                'uang_jalan' => to_float($validated['uang_jalan'] ?? 0),
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        $audit->log('transportasi.tarif.save', $transportasi->nopol, 'Tarif tujuan transportasi disimpan.', [
            'tarif_id' => $tarif->id,
            'tujuan_id' => $tarif->tujuan_id,
            'uang_solar' => $tarif->uang_solar,
            'uang_jalan' => $tarif->uang_jalan,
        ]);

        return back()->with('success', 'Tarif tujuan berhasil disimpan.');
    }

    public function destroyTarif(TransportasiTarif $tarif, AuditLogger $audit): RedirectResponse
    {
        $nopol = $tarif->transportasi?->nopol;
        $tujuanId = $tarif->tujuan_id;
        $tarif->delete();

        $audit->log('transportasi.tarif.delete', $nopol, 'Tarif tujuan transportasi dihapus.', [
            'tarif_id' => $tarif->id,
            'tujuan_id' => $tujuanId,
        ]);

        return back()->with('success', 'Tarif tujuan berhasil dihapus.');
    }
}
