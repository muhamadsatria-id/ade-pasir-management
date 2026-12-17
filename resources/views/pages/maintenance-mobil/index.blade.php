@extends('layouts.app')

@section('title', 'Maintenance Mobil | TB Ade Pasir')

@section('content')
@php
    $rupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $jenisOptions = ['Ban', 'Oli', 'Cairan Rem', 'Cairan Coolant', 'Lainnya'];
    $summary = collect($jenisOptions)->mapWithKeys(fn ($jenis) => [$jenis => 0.0]);
    foreach ($maintenances as $item) {
        $jenis = trim((string) $item->jenis_maintenance);
        $nominal = (float) $item->nominal;
        if ($summary->has($jenis)) {
            $summary[$jenis] = $summary[$jenis] + $nominal;
        } else {
            $summary['Lainnya'] = $summary['Lainnya'] + $nominal;
        }
    }
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="font-headline text-headline-lg text-on-surface">Maintenance Mobil</h1>
        <p class="font-body text-body-md text-on-surface-variant mt-0.5">Catat biaya maintenance armada (ban, oli, cairan rem, coolant, dan lainnya) ke cash flow mobil.</p>
    </div>
    <button
        type="button"
        class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors cursor-pointer"
        onclick="openMaintenanceModal()">
        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
        <span>Catat Maintenance</span>
    </button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mt-4">
    @foreach ($jenisOptions as $jenis)
    <article class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 flex flex-col gap-1">
        <p class="font-label text-label-md text-on-surface-variant">{{ $jenis }}</p>
        <p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($summary[$jenis] ?? 0) }}</p>
        <p class="font-body text-body-sm text-on-surface-variant">Total periode/filter aktif</p>
    </article>
    @endforeach
</div>

<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col mt-4">
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('maintenance-mobil.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <div class="relative w-full sm:w-72 shrink-0">
                <label for="search-maintenance" class="sr-only">Cari jenis, keterangan, atau nopol</label>
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                <input
                    id="search-maintenance"
                    name="search"
                    value="{{ $search ?? '' }}"
                    placeholder="Cari jenis, keterangan, atau nopol..."
                    type="search"
                    autocomplete="off"
                    class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                >
            </div>
            <input
                id="bulan-maintenance"
                name="bulan"
                type="month"
                value="{{ $bulan ?? '' }}"
                aria-label="Filter Bulan"
                class="block h-9 rounded bg-surface-container-lowest border border-outline-variant px-3 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
            <button type="submit" class="h-9 px-4 rounded border border-outline-variant bg-surface-container-lowest text-on-surface-variant font-label text-label-md hover:bg-surface-container-high transition-colors cursor-pointer">Terapkan</button>
        </form>

        <p class="ml-auto shrink-0 text-right px-3 py-1 rounded-md bg-surface-container-high text-on-surface font-label text-label-md tabular-nums">
            Total data: ({{ $maintenances->total() }})
        </p>
    </div>

    <div class="w-full overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-low">
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Armada</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Jenis</th>
                    <th scope="col" class="px-4 py-3 min-w-[260px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Keterangan</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nominal</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
                @forelse ($maintenances as $maintenance)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm tabular-nums text-on-surface">{{ $maintenance->tanggal?->format('d/m/Y') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md text-on-surface">
                        {{ $maintenance->transportasi?->merek ?? '-' }}
                        <span class="block font-mono text-mono-sm text-on-surface-variant tabular-nums">{{ $maintenance->transportasi?->nopol ?? 'Tanpa armada' }}</span>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-secondary-container text-on-secondary-container font-label text-label-sm">{{ $maintenance->jenis_maintenance }}</span>
                    </td>
                    <td class="px-4 py-4 font-body text-body-md text-on-surface">{{ $maintenance->keterangan ?: '-' }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-right font-mono text-mono-sm font-semibold tabular-nums text-on-surface">{{ $rupiah($maintenance->nominal) }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-right">
                        <form method="POST" action="{{ route('maintenance-mobil.destroy', $maintenance) }}" class="inline-block" onsubmit="return confirm('Hapus data maintenance ini? Cash flow terkait juga akan dihapus.');">
                            @csrf
                            @method('DELETE')
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="submit" title="Hapus maintenance">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                        Belum ada data maintenance. Klik <strong>Catat Maintenance</strong> untuk menambah data.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $maintenances->firstItem() ?? 0 }}–{{ $maintenances->lastItem() ?? 0 }} dari {{ $maintenances->total() }} data
        </p>
        {{ $maintenances->links() }}
    </footer>
</div>
@endsection

@push('modals')
<div class="fixed inset-0 z-50 backdrop-blur-sm bg-black/40 items-center justify-center hidden" id="maintenance-modal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl transition-all duration-300">
        <div class="px-5 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low shrink-0">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-sm bg-primary-container text-on-primary-container inline-flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[18px]">build</span>
                </span>
                <h3 class="font-headline text-headline-md text-on-surface">Catat Maintenance Mobil</h3>
            </div>
            <button class="w-9 h-9 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-error inline-flex items-center justify-center transition-colors cursor-pointer" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('maintenance-mobil.store') }}" class="flex min-h-0 flex-1 flex-col">
            @csrf
            <div class="p-5 space-y-4 bg-surface-container-lowest overflow-y-auto hide-scrollbar min-h-0 flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="maintenance-tanggal" class="block font-label text-label-md text-on-surface-variant">Tanggal</label>
                        <input name="tanggal" id="maintenance-tanggal" type="date" value="{{ now()->toDateString() }}" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                    </div>
                    <div class="space-y-1">
                        <label for="maintenance-armada" class="block font-label text-label-md text-on-surface-variant">Armada (opsional)</label>
                        <select name="transportasi_id" id="maintenance-armada" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">Tanpa armada</option>
                            @foreach ($transportasis as $transportasi)
                            <option value="{{ $transportasi->id }}">{{ $transportasi->merek }} - {{ $transportasi->nopol }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="maintenance-jenis" class="block font-label text-label-md text-on-surface-variant">Jenis maintenance</label>
                        <select name="jenis_maintenance" id="maintenance-jenis" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                            @foreach ($jenisOptions as $jenis)
                            <option value="{{ $jenis }}">{{ $jenis }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="maintenance-nominal" class="block font-label text-label-md text-on-surface-variant">Nominal (Rp)</label>
                        <input name="nominal" id="maintenance-nominal" type="number" min="1" step="1" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                    </div>
                </div>
                <div class="space-y-1">
                    <label for="maintenance-keterangan" class="block font-label text-label-md text-on-surface-variant">Keterangan</label>
                    <textarea name="keterangan" id="maintenance-keterangan" rows="3" placeholder="Contoh: ganti oli mesin + filter" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2.5 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary"></textarea>
                </div>
                <p class="font-body text-body-sm text-on-surface-variant">Data ini otomatis membuat entri cash flow kategori <span class="font-label">maintenance_mobil</span>.</p>
            </div>
            <div class="px-5 py-4 border-t border-outline-variant bg-surface-container-low flex justify-end gap-3 shrink-0">
                <button class="px-4 py-2 text-body-md font-medium text-on-surface-variant hover:bg-surface-container-high rounded transition-colors cursor-pointer" type="button" onclick="hideAllModals()">Batal</button>
                <button class="px-5 py-2 bg-primary text-on-primary font-label text-label-lg rounded hover:bg-secondary transition-colors cursor-pointer inline-flex items-center gap-2" type="submit">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
    function openMaintenanceModal() {
        const modal = document.getElementById('maintenance-modal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function hideAllModals() {
        const modal = document.getElementById('maintenance-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') hideAllModals();
    });
</script>
@endpush
