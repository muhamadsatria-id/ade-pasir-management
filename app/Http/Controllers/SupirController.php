<?php

namespace App\Http\Controllers;

use App\Models\OperasionalMobil;
use App\Models\Supir;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupirController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $supirs = Supir::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', '%'.$search.'%')
                        ->orWhere('nomor_handphone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('pages.supir.index', compact('supirs', 'search'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string'],
            'nomor_handphone' => ['nullable', 'string', 'max:25'],
        ]);

        $supir = Supir::create($validated);

        $audit->log('supir.create', $supir->nama, 'Data supir ditambahkan.', [
            'supir_id' => $supir->id,
        ]);

        return back()->with('success', 'Supir berhasil ditambahkan.');
    }

    public function update(Request $request, Supir $supir, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string'],
            'nomor_handphone' => ['nullable', 'string', 'max:25'],
        ]);

        $sebelum = $supir->only(['nama', 'alamat', 'nomor_handphone']);
        $supir->update($validated);

        $audit->log('supir.update', $supir->nama, 'Data supir diperbarui.', [
            'sebelum' => $sebelum,
            'sesudah' => $supir->only(['nama', 'alamat', 'nomor_handphone']),
        ]);

        return back()->with('success', 'Supir berhasil diperbarui.');
    }

    public function destroy(Supir $supir, AuditLogger $audit): RedirectResponse
    {
        if (OperasionalMobil::where('supir_id', $supir->id)->exists()) {
            $audit->log('supir.delete_blocked', $supir->nama, 'Penghapusan supir ditolak karena masih dipakai operasional.', [
                'supir_id' => $supir->id,
            ]);

            return back()->with('error', 'Supir tidak dapat dihapus karena masih digunakan pada data operasional mobil.');
        }

        $nama = $supir->nama;
        $supir->delete();

        $audit->log('supir.delete', $nama, 'Data supir dihapus.');

        return back()->with('success', 'Supir berhasil dihapus.');
    }
}
