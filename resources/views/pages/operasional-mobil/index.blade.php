@extends('layouts.app')

@section('title', 'Log Operasional Mobil | TB Ade Pasir')

@section('content')
{{-- Page Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="font-headline text-headline-lg text-on-surface">Log Operasional Mobil</h1>
        <p class="font-body text-body-md text-on-surface-variant mt-0.5">Catat perjalanan armada dan biaya solar, uang jalan, serta biaya tambahan per trip.</p>
    </div>
    <button
        type="button"
        class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors cursor-pointer"
        onclick="openTripModal()">
        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
        <span>Catat Perjalanan Baru</span>
    </button>
</div>

{{-- Main Container Card --}}
<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">

    {{-- Search & Filter Header --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('operasional-mobil.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <div class="relative w-full sm:w-80 shrink-0">
                <label for="search-trip" class="sr-only">Cari kode trip, referensi, supir, atau nopol</label>
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                <input
                    id="search-trip"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari kode trip, referensi, supir, atau nopol..."
                    type="search"
                    autocomplete="off"
                    class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                >
            </div>
            <input
                id="bulan-trip"
                name="bulan"
                type="month"
                value="{{ $bulan }}"
                title="Filter Bulan"
                aria-label="Filter Bulan"
                class="block h-9 rounded bg-surface-container-lowest border border-outline-variant px-3 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
            <button type="submit" class="h-9 px-4 rounded border border-outline-variant bg-surface-container-lowest text-on-surface-variant font-label text-label-md hover:bg-surface-container-high transition-colors cursor-pointer">Terapkan</button>
        </form>

        <p class="ml-auto shrink-0 text-right px-3 py-1 rounded-md bg-success-container text-on-success-container font-label text-label-md tabular-nums">
            Total trip: ({{ $operasionalMobil->total() }})
        </p>
    </div>

    {{-- Data Table --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left border-collapse" id="tripTable">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-low">
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kode Trip</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</th>
                    <th scope="col" class="px-4 py-3 min-w-[160px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Armada</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Supir</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tujuan</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Rincian Biaya</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Total Biaya</th>
                    <th scope="col" class="px-4 py-3 min-w-[180px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Surat Jalan</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No. Referensi</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
                @forelse ($operasionalMobil as $trip)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $trip->kode_trip }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md text-on-surface">{{ $trip->tanggal?->format('d/m/Y') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md text-on-surface">
                        {{ $trip->transportasi?->merek ?? '-' }}
                        <span class="block font-mono text-mono-sm text-on-surface-variant tabular-nums">{{ $trip->transportasi?->nopol ?? '-' }}</span>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md text-on-surface">{{ $trip->supir?->nama ?? '-' }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md text-on-surface">{{ $trip->tujuan?->nama_tujuan ?? '-' }}</td>
                    <td class="px-4 py-4">
                        <div class="space-y-0.5 font-mono text-mono-sm text-on-surface-variant tabular-nums">
                            <div>Solar: Rp {{ number_format((float) $trip->uang_solar, 0, ',', '.') }}</div>
                            <div>Jalan: Rp {{ number_format((float) $trip->uang_jalan, 0, ',', '.') }}</div>
                            <div>Tambahan: Rp {{ number_format((float) $trip->biaya_tambahan, 0, ',', '.') }}</div>
                        </div>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-right font-mono text-mono-sm font-semibold tabular-nums text-on-surface">Rp {{ number_format((float) $trip->total_biaya, 0, ',', '.') }}</td>
                    <td class="px-4 py-4">
                        @php $linkedSuratJalans = $trip->suratJalans ?? collect(); @endphp
                        @if ($linkedSuratJalans->isEmpty())
                            <span class="font-body text-body-sm text-on-surface-variant">-</span>
                        @else
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($linkedSuratJalans as $sj)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-surface-container-high text-on-surface font-mono text-mono-sm tabular-nums" title="{{ $sj->no_invoice ? 'Invoice: '.$sj->no_invoice : '' }}">
                                        {{ $sj->no_surat_jalan }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md text-on-surface-variant">{{ $trip->no_referensi ?: '-' }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-right">
                        <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Hapus trip dan cash flow terkait"
                            onclick="openTripDeleteConfirmation({{ $trip->id }}, {{ json_encode($trip->kode_trip) }})">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                        Belum ada perjalanan tercatat pada periode ini. Klik <strong>Catat Perjalanan Baru</strong> untuk menambah trip.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Block --}}
    <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $operasionalMobil->firstItem() ?? 0 }}–{{ $operasionalMobil->lastItem() ?? 0 }} dari {{ $operasionalMobil->total() }} trip
        </p>
        {{ $operasionalMobil->links() }}
    </footer>
</div>
@endsection

@push('modals')
{{-- Modal Catat Perjalanan Baru --}}
<div class="fixed inset-0 z-50 backdrop-blur-sm bg-black/40 items-center justify-center hidden" id="trip-modal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl transition-all duration-300">
        <div class="px-5 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low shrink-0">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-sm bg-primary-container text-on-primary-container inline-flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[18px]">route</span>
                </span>
                <h3 class="font-headline text-headline-md text-on-surface">Catat Perjalanan Baru</h3>
            </div>
            <button class="w-9 h-9 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-error inline-flex items-center justify-center transition-colors cursor-pointer" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <form id="tripForm" method="POST" action="{{ route('operasional-mobil.store') }}" class="flex min-h-0 flex-1 flex-col">
            @csrf

            <div class="p-5 space-y-4 bg-surface-container-lowest overflow-y-auto hide-scrollbar min-h-0 flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="trip-tanggal" class="block font-label text-label-md text-on-surface-variant">Tanggal</label>
                    <input name="tanggal" id="trip-tanggal" type="date" value="{{ now()->toDateString() }}" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                </div>
                <div class="space-y-1">
                    <label for="trip-referensi" class="block font-label text-label-md text-on-surface-variant">No. Referensi</label>
                    <input name="no_referensi" id="trip-referensi" type="text" maxlength="100" placeholder="Opsional" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                </div>
                <div class="space-y-1">
                    <label for="trip-transportasi" class="block font-label text-label-md text-on-surface-variant">Armada</label>
                    <select name="transportasi_id" id="trip-transportasi" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="">Pilih armada</option>
                        @forelse ($transportasis as $transportasi)
                        <option value="{{ $transportasi->id }}" data-solar="{{ $transportasi->uang_solar }}" data-jalan="{{ $transportasi->uang_jalan }}">{{ $transportasi->merek }} - {{ $transportasi->nopol }}</option>
                        @empty
                        <option value="" disabled>Belum ada armada</option>
                        @endforelse
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="trip-supir" class="block font-label text-label-md text-on-surface-variant">Supir</label>
                    <select name="supir_id" id="trip-supir" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="">Pilih supir</option>
                        @forelse ($supirs as $supir)
                        <option value="{{ $supir->id }}">{{ $supir->nama }}</option>
                        @empty
                        <option value="" disabled>Belum ada supir</option>
                        @endforelse
                    </select>
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label for="trip-tujuan" class="block font-label text-label-md text-on-surface-variant">Tujuan</label>
                    <select name="tujuan_id" id="trip-tujuan" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="">Pilih tujuan</option>
                        @forelse ($tujuans as $tujuan)
                        <option value="{{ $tujuan->id }}">{{ $tujuan->nama_tujuan }}</option>
                        @empty
                        <option value="" disabled>Belum ada tujuan aktif</option>
                        @endforelse
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="trip-solar" class="block font-label text-label-md text-on-surface-variant">Uang Solar</label>
                    <input name="uang_solar" id="trip-solar" type="text" inputmode="numeric" placeholder="0" value="0" required class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                </div>
                <div class="space-y-1">
                    <label for="trip-jalan" class="block font-label text-label-md text-on-surface-variant">Uang Jalan</label>
                    <input name="uang_jalan" id="trip-jalan" type="text" inputmode="numeric" placeholder="0" value="0" required class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label for="trip-tambahan" class="block font-label text-label-md text-on-surface-variant">Biaya Tambahan</label>
                    <input name="biaya_tambahan" id="trip-tambahan" type="text" inputmode="numeric" placeholder="0" value="0" class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label for="trip-surat-jalan" class="block font-label text-label-md text-on-surface-variant">Surat Jalan yang Diantar (opsional)</label>
                    <select name="surat_jalan_ids[]" id="trip-surat-jalan" multiple size="4" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary min-h-[120px]">
                        @foreach (($suratJalans ?? collect()) as $sj)
                            <option value="{{ $sj->id }}">
                                {{ $sj->no_surat_jalan }}{{ $sj->no_invoice ? ' — '.$sj->no_invoice : '' }}{{ $sj->nama_pelanggan ? ' — '.$sj->nama_pelanggan : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="font-body text-body-sm text-on-surface-variant">Pilih satu atau lebih surat jalan (tahan Ctrl/Cmd untuk multi-pilih).</p>
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label for="trip-catatan" class="block font-label text-label-md text-on-surface-variant">Catatan</label>
                    <textarea name="catatan" id="trip-catatan" rows="2" placeholder="Opsional" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary resize-none"></textarea>
                </div>
                </div>

                <div class="p-3 rounded bg-primary-container text-on-primary-container flex items-center justify-between gap-4">
                    <span class="font-label text-label-md">Total Biaya</span>
                    <span id="tripTotalPreview" class="font-mono text-headline-md font-semibold tabular-nums">Rp 0</span>
                </div>
                <p class="font-body text-body-sm text-on-surface-variant">Tarif rute terisi otomatis bila tersedia; bila tidak, tarif default armada yang dipakai.</p>
            </div>

            <div class="px-5 py-3.5 border-t border-outline-variant bg-surface-container-low flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high transition-colors cursor-pointer" onclick="hideAllModals()">Batal</button>
                <button type="submit" class="px-4 py-2 bg-primary text-on-primary rounded font-label text-label-md inline-flex items-center gap-2 hover:bg-secondary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] text-primary-container">save</span>
                    <span>Simpan Trip</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Trip --}}
<div class="fixed inset-0 z-[70] hidden items-center justify-center p-4 backdrop-blur-sm bg-black/40" id="tripDeleteModal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden shadow-2xl">
        <div class="px-5 py-4 border-b border-outline-variant flex items-center gap-2 shrink-0">
            <span class="material-symbols-outlined text-[24px]">warning</span>
            <h3 class="font-headline text-headline-md text-on-surface">Hapus Trip</h3>
        </div>

        <form id="tripDeleteForm" method="POST" action="" class="flex min-h-0 flex-1 flex-col">
            @csrf
            @method('DELETE')
            <p class="p-5 font-body text-body-sm text-on-surface-variant overflow-y-auto min-h-0 flex-1" id="tripDeleteSummary">Menghapus trip ini juga akan menghapus entri Cash Flow terkait.</p>
            <div class="px-5 py-3.5 border-t border-outline-variant bg-surface-container-low flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high cursor-pointer" onclick="hideAllModals()">Batal</button>
                <button type="submit" class="px-4 py-2 rounded bg-error text-on-error font-label text-label-md hover:brightness-110 transition-all cursor-pointer">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const tripBaseUrl = @json(url('/operasional-mobil'));
const tarifData = @json($tarifs);
const armadaDefaults = @json($transportasis->map(fn ($item) => ['id' => $item->id, 'uang_solar' => (float) $item->uang_solar, 'uang_jalan' => (float) $item->uang_jalan]));

const tripModalIds = ['trip-modal', 'tripDeleteModal'];

function parseRupiahDigits(val) {
    return String(val ?? '').replace(/[.,]00$/, '').replace(/\D/g, '');
}

function formatRupiahInput(val) {
    const digits = parseRupiahDigits(val);
    return digits === '' ? '' : Number(digits).toLocaleString('id-ID');
}

function bindRupiahField(inputEl) {
    const format = function () {
        inputEl.value = formatRupiahInput(inputEl.value);
    };

    inputEl.addEventListener('input', format);
    inputEl.addEventListener('focus', format);
    inputEl.addEventListener('paste', function () {
        window.setTimeout(format, 0);
    });
}

document.querySelectorAll('.js-rupiah-input').forEach(bindRupiahField);

function hideAllModals() {
    tripModalIds.forEach(function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });
    document.body.style.overflow = '';
}

function showModal(id) {
    hideAllModals();
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function numberValue(id) {
    const value = Number(parseRupiahDigits(document.getElementById(id)?.value) || 0);
    return Number.isFinite(value) && value > 0 ? value : 0;
}

function updateTripPreview() {
    const total = numberValue('trip-solar') + numberValue('trip-jalan') + numberValue('trip-tambahan');
    document.getElementById('tripTotalPreview').textContent = 'Rp ' + total.toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

function applyTarif() {
    const transportasiId = Number(document.getElementById('trip-transportasi')?.value);
    const tujuanId = Number(document.getElementById('trip-tujuan')?.value);
    if (!transportasiId) {
        updateTripPreview();
        return;
    }

    const defaults = armadaDefaults.find(function (item) { return Number(item.id) === transportasiId; }) || {};
    const tarif = tujuanId
        ? tarifData.find(function (item) {
            return Number(item.transportasi_id) === transportasiId && Number(item.tujuan_id) === tujuanId;
        })
        : null;

    document.getElementById('trip-solar').value = formatRupiahInput(tarif ? (tarif.uang_solar ?? 0) : (defaults.uang_solar ?? 0));
    document.getElementById('trip-jalan').value = formatRupiahInput(tarif ? (tarif.uang_jalan ?? 0) : (defaults.uang_jalan ?? 0));
    updateTripPreview();
}

window.openTripModal = function () {
    const form = document.getElementById('tripForm');
    form.reset();
    document.getElementById('trip-tanggal').value = '{{ now()->toDateString() }}';
    document.getElementById('trip-solar').value = '0';
    document.getElementById('trip-jalan').value = '0';
    document.getElementById('trip-tambahan').value = '0';
    updateTripPreview();
    showModal('trip-modal');
};

window.openTripDeleteConfirmation = function (id, kodeTrip) {
    document.getElementById('tripDeleteForm').action = `${tripBaseUrl}/${id}`;
    document.getElementById('tripDeleteSummary').textContent = `Hapus trip ${kodeTrip}? Entri Cash Flow yang dibuat otomatis untuk trip ini juga akan dihapus.`;
    showModal('tripDeleteModal');
};

document.getElementById('trip-transportasi')?.addEventListener('change', applyTarif);
document.getElementById('trip-tujuan')?.addEventListener('change', applyTarif);
['trip-solar', 'trip-jalan', 'trip-tambahan'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('input', updateTripPreview);
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') hideAllModals();
});

document.querySelectorAll('form[method="POST" i]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.querySelectorAll('.js-rupiah-input').forEach(function (input) {
            input.value = parseRupiahDigits(input.value) || (input.required ? '0' : '');
        });

        form.dataset.submitting = 'true';
        const isDelete = Boolean(form.querySelector('input[name="_method"][value="DELETE"]'));
        const progressText = isDelete ? 'Menghapus...' : 'Menyimpan...';

        Array.from(form.elements).forEach(function (control) {
            if (control.type !== 'submit') return;
            control.disabled = true;
            control.classList.add('opacity-60', 'cursor-not-allowed');
            if (control.tagName === 'INPUT') {
                control.value = progressText;
                return;
            }
            const label = control.querySelector('span:last-child');
            if (label) label.textContent = progressText;
            else control.textContent = progressText;
        });
    });
});
</script>
@endpush
