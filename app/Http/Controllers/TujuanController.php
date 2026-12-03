<?php

namespace App\Http\Controllers;

use App\Models\OperasionalMobil;
use App\Models\Tujuan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TujuanController extends Controller
{
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tujuan' => ['required', 'string', 'max:100', Rule::unique('tbl_tujuan', 'nama_tujuan')],
            'keterangan' => ['nullable', 'string'],
        ]);

        $tujuan = Tujuan::create([
            'nama_tujuan' => $validated['nama_tujuan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        $audit->log('tujuan.create', $tujuan->nama_tujuan, 'Data tujuan ditambahkan.', [
            'aktif' => $tujuan->aktif,
        ]);

        return redirect()->route('transportasi.index')->with('success', 'Tujuan berhasil ditambahkan.');
    }

    public function update(Request $request, Tujuan $tujuan, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tujuan' => ['required', 'string', 'max:100', Rule::unique('tbl_tujuan', 'nama_tujuan')->ignore($tujuan->id)],
            'keterangan' => ['nullable', 'string'],
        ]);

        $sebelum = $tujuan->only(['nama_tujuan', 'keterangan', 'aktif']);

        $tujuan->update([
            'nama_tujuan' => $validated['nama_tujuan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        $audit->log('tujuan.update', $tujuan->nama_tujuan, 'Data tujuan diperbarui.', [
            'sebelum' => $sebelum,
            'sesudah' => $tujuan->only(['nama_tujuan', 'keterangan', 'aktif']),
        ]);

        return redirect()->route('transportasi.index')->with('success', 'Tujuan berhasil diperbarui.');
    }

    public function destroy(Tujuan $tujuan, AuditLogger $audit): RedirectResponse
    {
        if (OperasionalMobil::where('tujuan_id', $tujuan->id)->exists()) {
            $audit->log('tujuan.delete_blocked', $tujuan->nama_tujuan, 'Penghapusan tujuan ditolak karena masih dipakai operasional.', [
                'tujuan_id' => $tujuan->id,
            ]);

            return redirect()->route('transportasi.index')->with('error', 'Tujuan tidak dapat dihapus karena masih digunakan pada data operasional mobil.');
        }

        $namaTujuan = $tujuan->nama_tujuan;
        $tujuan->delete();

        $audit->log('tujuan.delete', $namaTujuan, 'Data tujuan dihapus.');

        return redirect()->route('transportasi.index')->with('success', 'Tujuan berhasil dihapus.');
    }
}
