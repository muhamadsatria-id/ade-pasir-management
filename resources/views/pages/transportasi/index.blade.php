@extends('layouts.app')

@section('title', 'Master Armada & Tujuan | Toko Bangunan 39')

@section('content')
{{-- Page Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="font-headline text-headline-lg text-on-surface">Master Armada & Tujuan</h1>
        <p class="font-body text-body-md text-on-surface-variant mt-0.5">Kelola kendaraan, tarif solar dan uang jalan per rute, serta daftar tujuan pengiriman.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors cursor-pointer"
            onclick="openTransportasiModal()">
            <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
            <span>Tambah Armada</span>
        </button>
        <button
            type="button"
            class="inline-flex items-center gap-2 px-4 py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-high transition-colors cursor-pointer"
            onclick="openTujuanModal()">
            <span class="material-symbols-outlined text-[18px] text-on-surface-variant">alt_route</span>
            <span>Kelola Tujuan</span>
        </button>
    </div>
</div>

{{-- Main Container Card --}}
<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">

    {{-- Search & Filter Header --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('transportasi.index') }}" class="relative w-full sm:w-96 shrink-0">
            <label for="search-armada" class="sr-only">Cari merek atau nomor polisi</label>
            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
            <input
                id="search-armada"
                name="search"
                value="{{ $search }}"
                placeholder="Cari merek atau nomor polisi..."
                type="search"
                autocomplete="off"
                class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
        </form>

        <p class="shrink-0 px-3 py-1 rounded-md bg-success-container text-on-success-container font-label text-label-md tabular-nums">
            Total armada: {{ $transportasis->total() }}
        </p>
    </div>

    {{-- Data Table --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left border-collapse" id="transportasiTable">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-low">
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Merek</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nopol</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Uang Solar Default</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Uang Jalan Default</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Jumlah Tarif Rute</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
                @forelse ($transportasis as $key => $transportasi)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $transportasis->firstItem() + $key }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $transportasi->merek }}</td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-secondary-container text-on-secondary-container font-mono text-mono-sm font-medium tabular-nums">{{ $transportasi->nopol }}</span>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-right font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format((float) $transportasi->uang_solar, 0, ',', '.') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-right font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format((float) $transportasi->uang_jalan, 0, ',', '.') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-right font-mono text-mono-sm font-medium tabular-nums">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-primary-container text-on-primary-container">{{ $transportasi->tarif_tujuan_count }}</span>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1">
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary hover:border-primary inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Atur Tarif Rute"
                                onclick="openTarifModal({{ $transportasi->id }}, {{ json_encode($transportasi) }}, {{ json_encode(($tarifMap[$transportasi->id] ?? collect())->values()) }})">
                                <span class="material-symbols-outlined text-[18px]">route</span>
                            </button>
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary hover:border-primary inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Ubah Data"
                                onclick="openEditTransportasiModal({{ json_encode($transportasi) }})">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                            </button>
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Hapus Armada"
                                onclick="openDeleteConfirmation({{ $transportasi->id }}, {{ json_encode($transportasi->nopol) }})">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                        Belum ada armada tercatat. Klik <strong>Tambah Armada</strong> untuk mendaftarkan kendaraan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Block --}}
    <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $transportasis->firstItem() ?? 0 }}–{{ $transportasis->lastItem() ?? 0 }} dari {{ $transportasis->total() }} armada terdaftar
        </p>
        {{ $transportasis->links() }}
    </footer>
</div>
@endsection

@push('modals')
{{-- Modal Form Master Armada (Tambah & Edit) --}}
<div class="fixed inset-0 z-50 backdrop-blur-sm bg-black/40 items-center justify-center hidden" id="transportasi-modal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl transition-all duration-300">
        <div class="px-5 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low shrink-0">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-sm bg-primary-container text-on-primary-container inline-flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[18px]" id="transportasi-modal-icon">directions_bus</span>
                </span>
                <h3 class="font-headline text-headline-md text-on-surface" id="transportasi-modal-title">Tambah Armada</h3>
            </div>
            <button class="w-9 h-9 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-error inline-flex items-center justify-center transition-colors cursor-pointer" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <form id="transportasiForm" method="POST" action="{{ route('transportasi.store') }}" class="flex min-h-0 flex-1 flex-col">
            @csrf
            <div id="transportasi-method-append"></div>

            <div class="p-5 space-y-4 overflow-y-auto min-h-0 flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="transportasi-merek" class="block font-label text-label-md text-on-surface-variant">Merek Kendaraan</label>
                        <input class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" name="merek" id="transportasi-merek" placeholder="Contoh: Isuzu Elf" type="text" required />
                    </div>
                    <div class="space-y-1">
                        <label for="transportasi-nopol" class="block font-label text-label-md text-on-surface-variant">Nomor Polisi</label>
                        <input class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" name="nopol" id="transportasi-nopol" placeholder="Contoh: B 1234 ABC" type="text" maxlength="30" required />
                    </div>
                    <div class="space-y-1">
                        <label for="transportasi-solar" class="block font-label text-label-md text-on-surface-variant">Uang Solar Default</label>
                        <input class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" name="uang_solar" id="transportasi-solar" type="text" inputmode="numeric" placeholder="0" value="0" />
                    </div>
                    <div class="space-y-1">
                        <label for="transportasi-jalan" class="block font-label text-label-md text-on-surface-variant">Uang Jalan Default</label>
                        <input class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" name="uang_jalan" id="transportasi-jalan" type="text" inputmode="numeric" placeholder="0" value="0" />
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-outline-variant bg-surface-container-low flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high transition-colors cursor-pointer" onclick="hideAllModals()">Batal</button>
                <button type="submit" class="px-4 py-2 bg-primary text-on-primary rounded font-label text-label-md inline-flex items-center gap-2 hover:bg-secondary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] text-primary-container">save</span>
                    <span id="transportasi-submit-text">Simpan Data</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Atur Tarif Per Tujuan --}}
<div class="fixed inset-0 z-50 backdrop-blur-sm bg-black/40 items-center justify-center hidden" id="tarif-modal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl transition-all duration-300">
        <div class="px-5 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low shrink-0">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-sm bg-primary-container text-on-primary-container inline-flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[18px]">route</span>
                </span>
                <div>
                    <h3 class="font-headline text-headline-md text-on-surface">Atur Tarif Rute</h3>
                    <p class="font-mono text-mono-sm text-on-surface-variant tabular-nums" id="tarif-nopol"></p>
                </div>
            </div>
            <button class="w-9 h-9 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-error inline-flex items-center justify-center transition-colors cursor-pointer" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div class="p-5 space-y-4 overflow-y-auto hide-scrollbar min-h-0 flex-1">
            <div class="space-y-2">
                <p class="font-label text-label-md text-on-surface-variant">Tarif rute terdaftar</p>
                <div id="tarifList" class="border border-outline-variant rounded overflow-hidden divide-y divide-outline-variant"></div>
            </div>

            <form id="tarifForm" method="POST" action="#" class="pt-4 border-t border-outline-variant space-y-4">
                @csrf
                <p class="font-headline text-headline-md text-on-surface">Tambah atau Perbarui Tarif</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="tarif-tujuan" class="block font-label text-label-md text-on-surface-variant">Tujuan</label>
                        <select name="tujuan_id" id="tarif-tujuan" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                            @foreach ($tujuans as $tujuan)
                            <option value="{{ $tujuan->id }}">{{ $tujuan->nama_tujuan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="tarif-catatan" class="block font-label text-label-md text-on-surface-variant">Catatan</label>
                        <input name="catatan" id="tarif-catatan" type="text" maxlength="200" placeholder="Opsional" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                    </div>
                    <div class="space-y-1">
                        <label for="tarif-solar" class="block font-label text-label-md text-on-surface-variant">Uang Solar</label>
                        <input name="uang_solar" id="tarif-solar" type="text" inputmode="numeric" placeholder="0" value="0" class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                    </div>
                    <div class="space-y-1">
                        <label for="tarif-jalan" class="block font-label text-label-md text-on-surface-variant">Uang Jalan</label>
                        <input name="uang_jalan" id="tarif-jalan" type="text" inputmode="numeric" placeholder="0" value="0" class="js-rupiah-input w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <button type="button" class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high transition-colors cursor-pointer" onclick="hideAllModals()">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-primary text-on-primary rounded font-label text-label-md inline-flex items-center gap-2 hover:bg-secondary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[18px] text-primary-container">save</span>
                        <span>Simpan Tarif</span>
                    </button>
                </div>
            </form>
        </div>

        <form id="tarifDeleteForm" method="POST" action="#" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

{{-- Modal Kelola Master Tujuan --}}
<div class="fixed inset-0 z-50 backdrop-blur-sm bg-black/40 items-center justify-center hidden" id="tujuan-modal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl transition-all duration-300">
        <div class="px-5 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low shrink-0">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-sm bg-primary-container text-on-primary-container inline-flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[18px]">alt_route</span>
                </span>
                <h3 class="font-headline text-headline-md text-on-surface">Kelola Master Tujuan</h3>
            </div>
            <button class="w-9 h-9 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-error inline-flex items-center justify-center transition-colors cursor-pointer" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div class="p-5 space-y-4 overflow-y-auto hide-scrollbar min-h-0 flex-1">
            <div class="border border-outline-variant rounded overflow-hidden divide-y divide-outline-variant">
                @forelse ($tujuans as $tujuan)
                <div class="p-3 flex flex-wrap items-center justify-between gap-3 bg-surface-container-lowest">
                    <div class="min-w-0">
                        <p class="font-body text-body-md font-medium text-on-surface">{{ $tujuan->nama_tujuan }}</p>
                        <p class="font-body text-body-sm text-on-surface-variant truncate">{{ $tujuan->keterangan ?: 'Tanpa keterangan' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md {{ $tujuan->aktif ? 'bg-success-container text-on-success-container' : 'bg-surface-container-high text-on-surface-variant' }} font-label text-label-sm">
                            {{ $tujuan->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Ubah Tujuan"
                            onclick="openEditTujuanModal({{ json_encode($tujuan) }})">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                        </button>
                        <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Hapus Tujuan"
                            onclick="hapusTujuan({{ $tujuan->id }}, {{ json_encode($tujuan->nama_tujuan) }})">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                        </button>
                    </div>
                </div>
                @empty
                <div class="p-4 text-center font-body text-body-sm text-on-surface-variant">Belum ada tujuan terdaftar.</div>
                @endforelse
            </div>

            <form id="tujuanForm" method="POST" action="{{ route('tujuan.store') }}" class="pt-4 border-t border-outline-variant space-y-4">
                @csrf
                <div id="tujuan-method-append"></div>
                <p class="font-headline text-headline-md text-on-surface" id="tujuan-form-title">Tambah Tujuan</p>

                <div class="grid grid-cols-1 gap-4">
                    <div class="space-y-1">
                        <label for="tujuan-nama" class="block font-label text-label-md text-on-surface-variant">Nama Tujuan</label>
                        <input name="nama_tujuan" id="tujuan-nama" type="text" maxlength="100" required placeholder="Contoh: Gresik" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                    </div>
                    <div class="space-y-1">
                        <label for="tujuan-keterangan" class="block font-label text-label-md text-on-surface-variant">Keterangan</label>
                        <textarea name="keterangan" id="tujuan-keterangan" rows="2" placeholder="Opsional" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary resize-none"></textarea>
                    </div>
                    <label for="tujuan-aktif" class="inline-flex items-center gap-2 font-label text-label-md text-on-surface-variant cursor-pointer">
                        <input type="checkbox" name="aktif" id="tujuan-aktif" value="1" checked class="w-4 h-4 rounded border-outline-variant text-primary focus:ring-primary" />
                        Tujuan aktif
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <button type="button" class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high transition-colors cursor-pointer" onclick="hideAllModals()">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-primary text-on-primary rounded font-label text-label-md inline-flex items-center gap-2 hover:bg-secondary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[18px] text-primary-container">save</span>
                        <span id="tujuan-submit-text">Simpan Tujuan</span>
                    </button>
                </div>
            </form>
        </div>

        <form id="tujuanDeleteForm" method="POST" action="#" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Armada --}}
<div class="fixed inset-0 z-[70] hidden items-center justify-center p-4 backdrop-blur-sm bg-black/40" id="confirmDeleteModal">
    <div class="tb-modal-panel bg-surface-container-lowest border border-outline-variant rounded-lg w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden shadow-2xl absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2">
        <div class="px-5 py-4 border-b border-outline-variant flex items-center gap-2 shrink-0">
            <span class="material-symbols-outlined text-[24px]">warning</span>
            <h3 class="font-headline text-headline-md text-on-surface">Hapus Armada</h3>
        </div>

        <form id="deleteForm" method="POST" action="" class="flex min-h-0 flex-1 flex-col">
            @csrf
            @method('DELETE')
            <p class="p-5 font-body text-body-sm text-on-surface-variant overflow-y-auto min-h-0 flex-1" id="deleteSummaryText">Apakah Anda yakin ingin menghapus armada ini?</p>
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
const transportasiBaseUrl = @json(url('/transportasi'));
const tujuanBaseUrl = @json(url('/tujuan'));
const tujuanOptions = @json($tujuans->map(fn ($item) => ['id' => $item->id, 'nama' => $item->nama_tujuan]));

let activeTarifs = [];

const modalIds = ['transportasi-modal', 'tarif-modal', 'tujuan-modal', 'confirmDeleteModal'];

function hideAllModals() {
    modalIds.forEach(function (id) {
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

function rupiah(value) {
    return 'Rp ' + Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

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

function resetTransportasiForm() {
    const form = document.getElementById('transportasiForm');
    form.action = `${transportasiBaseUrl}`;
    form.reset();
    document.getElementById('transportasi-method-append').innerHTML = '';
    document.getElementById('transportasi-modal-title').textContent = 'Tambah Armada';
    document.getElementById('transportasi-modal-icon').textContent = 'directions_bus';
    document.getElementById('transportasi-submit-text').textContent = 'Simpan Data';
    document.getElementById('transportasi-merek').value = '';
    document.getElementById('transportasi-nopol').value = '';
    document.getElementById('transportasi-solar').value = '';
    document.getElementById('transportasi-jalan').value = '';
}

window.openTransportasiModal = function () {
    resetTransportasiForm();
    showModal('transportasi-modal');
    setTimeout(function () { document.getElementById('transportasi-merek')?.focus(); }, 50);
};

window.openEditTransportasiModal = function (data) {
    if (!data) return;
    resetTransportasiForm();
    document.getElementById('transportasi-modal-title').textContent = 'Ubah Data Armada';
    document.getElementById('transportasi-modal-icon').textContent = 'edit_note';
    document.getElementById('transportasi-submit-text').textContent = 'Perbarui Data';
    document.getElementById('transportasiForm').action = `${transportasiBaseUrl}/${data.id}`;
    document.getElementById('transportasi-method-append').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('transportasi-merek').value = data.merek || '';
    document.getElementById('transportasi-nopol').value = data.nopol || '';
    document.getElementById('transportasi-solar').value = formatRupiahInput(data.uang_solar);
    document.getElementById('transportasi-jalan').value = formatRupiahInput(data.uang_jalan);
    showModal('transportasi-modal');
};

window.openDeleteConfirmation = function (id, nopol) {
    const form = document.getElementById('deleteForm');
    form.action = `${transportasiBaseUrl}/${id}`;
    document.getElementById('deleteSummaryText').textContent = `Hapus armada ${nopol}? Data tarif rutenya juga akan dihapus.`;
    showModal('confirmDeleteModal');
};

function tarifNama(tujuanId) {
    const found = tujuanOptions.find(function (item) { return Number(item.id) === Number(tujuanId); });
    return found ? found.nama : '-';
}

function renderTarifList() {
    const container = document.getElementById('tarifList');
    container.innerHTML = '';

    if (!activeTarifs.length) {
        const empty = document.createElement('div');
        empty.className = 'p-3 text-center font-body text-body-sm text-on-surface-variant';
        empty.textContent = 'Belum ada tarif rute untuk armada ini.';
        container.appendChild(empty);
        return;
    }

    activeTarifs.forEach(function (tarif) {
        const row = document.createElement('div');
        row.className = 'p-3 flex flex-wrap items-center justify-between gap-3 bg-surface-container-lowest';

        const info = document.createElement('div');
        info.className = 'min-w-0';
        info.innerHTML = '<p class="font-body text-body-md font-medium text-on-surface"></p>' +
            '<p class="font-mono text-mono-sm text-on-surface-variant tabular-nums"></p>';
        info.querySelector('p').textContent = tarifNama(tarif.tujuan_id);
        info.querySelectorAll('p')[1].textContent = `Solar ${rupiah(tarif.uang_solar)} · Jalan ${rupiah(tarif.uang_jalan)}` +
            (tarif.catatan ? ` · ${tarif.catatan}` : '');

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer';
        remove.title = 'Hapus Tarif';
        remove.innerHTML = '<span class="material-symbols-outlined text-[18px]">delete</span>';
        remove.addEventListener('click', function () { hapusTarif(tarif.id); });

        row.appendChild(info);
        row.appendChild(remove);
        container.appendChild(row);
    });
}

window.openTarifModal = function (id, transportasi, tarifs) {
    activeTarifs = Array.isArray(tarifs) ? tarifs : [];

    document.getElementById('tarif-nopol').textContent = transportasi.nopol || '';
    document.getElementById('tarifForm').action = `${transportasiBaseUrl}/${id}/tarif`;
    document.getElementById('tarifForm').reset();
    document.getElementById('tarifDeleteForm').action = '#';

    const tujuanSelect = document.getElementById('tarif-tujuan');
    if (activeTarifs.length) {
        tujuanSelect.value = String(activeTarifs[0].tujuan_id);
        applyTarifValues();
    } else if (tujuanSelect.options.length) {
        tujuanSelect.selectedIndex = 0;
        document.getElementById('tarif-solar').value = formatRupiahInput(transportasi.uang_solar);
        document.getElementById('tarif-jalan').value = formatRupiahInput(transportasi.uang_jalan);
        document.getElementById('tarif-catatan').value = '';
    }

    renderTarifList();
    showModal('tarif-modal');
};

function applyTarifValues() {
    const tujuanId = Number(document.getElementById('tarif-tujuan')?.value);
    const tarif = activeTarifs.find(function (item) { return Number(item.tujuan_id) === tujuanId; });
    document.getElementById('tarif-solar').value = formatRupiahInput(tarif ? (tarif.uang_solar ?? 0) : 0);
    document.getElementById('tarif-jalan').value = formatRupiahInput(tarif ? (tarif.uang_jalan ?? 0) : 0);
    document.getElementById('tarif-catatan').value = tarif ? (tarif.catatan || '') : '';
}

document.getElementById('tarif-tujuan')?.addEventListener('change', applyTarifValues);

window.hapusTarif = function (id) {
    if (!window.confirm('Hapus tarif rute ini?')) return;
    const form = document.getElementById('tarifDeleteForm');
    form.action = `${transportasiBaseUrl}/tarif/${id}`;
    form.requestSubmit();
};

function resetTujuanForm() {
    const form = document.getElementById('tujuanForm');
    form.action = tujuanBaseUrl;
    form.reset();
    document.getElementById('tujuan-method-append').innerHTML = '';
    document.getElementById('tujuan-form-title').textContent = 'Tambah Tujuan';
    document.getElementById('tujuan-submit-text').textContent = 'Simpan Tujuan';
    document.getElementById('tujuan-nama').value = '';
    document.getElementById('tujuan-keterangan').value = '';
    document.getElementById('tujuan-aktif').checked = true;
}

window.openTujuanModal = function () {
    resetTujuanForm();
    showModal('tujuan-modal');
    setTimeout(function () { document.getElementById('tujuan-nama')?.focus(); }, 50);
};

window.openEditTujuanModal = function (data) {
    if (!data) return;
    resetTujuanForm();
    document.getElementById('tujuan-form-title').textContent = 'Ubah Tujuan';
    document.getElementById('tujuan-submit-text').textContent = 'Perbarui Tujuan';
    document.getElementById('tujuanForm').action = `${tujuanBaseUrl}/${data.id}`;
    document.getElementById('tujuan-method-append').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('tujuan-nama').value = data.nama_tujuan || '';
    document.getElementById('tujuan-keterangan').value = data.keterangan || '';
    document.getElementById('tujuan-aktif').checked = Boolean(data.aktif);
    showModal('tujuan-modal');
};

window.hapusTujuan = function (id, nama) {
    if (!window.confirm(`Hapus tujuan ${nama}?`)) return;
    const form = document.getElementById('tujuanDeleteForm');
    form.action = `${tujuanBaseUrl}/${id}`;
    form.requestSubmit();
};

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
