@extends('layouts.app')

@section('title', 'Laporan Stok Barang | Toko Bangunan 39')
@section('page_title', 'Laporan Stok Barang')
@section('active_page', 'inventory_report')

@push('styles')
<style>
tr.hidden-row {
    display: none !important;
}

.toggle-switch:checked + .toggle-label {
    background-color: #a3e635;
}

.toggle-switch:checked ~ .toggle-dot {
    transform: translateX(100%);
    background-color: #1b2814;
}
</style>
@endpush

@section('content')
<div class="flex flex-col gap-md w-full max-w-[1440px] mx-auto">
    <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline-lg text-on-surface">Laporan Stok Barang Real-Time</h1>
            <p class="font-body text-body-sm text-on-surface-variant mt-0.5 text-pretty">Data inventaris gudang diperbarui dari tabel produk dan stok berjalan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a id="btnExportExcel" href="{{ route('inventory_report.export_excel', request()->query()) }}"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded bg-surface-container-lowest text-on-surface border border-outline-variant hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined text-[18px] text-secondary" aria-hidden="true">table_view</span>
                <span class="font-label text-label-md whitespace-nowrap">Export Excel</span>
            </a>
            <a id="btnExportPdf" href="{{ route('inventory_report.export_pdf', request()->query()) }}"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded bg-surface-container-lowest text-on-surface border border-outline-variant hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined text-[18px] text-error" aria-hidden="true">picture_as_pdf</span>
                <span class="font-label text-label-md whitespace-nowrap">Export PDF</span>
            </a>
        </div>
    </section>

    <section aria-label="Ringkasan Stok Barang" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-md h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Total Jenis Barang</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">{{ number_format((int) $totalJenisBarang, 0, ',', '.') }} SKU</p>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Produk aktif terdaftar</p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-md h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Stok Tersedia</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">{{ format_qty($totalStokTersedia) }} Unit</p>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Total akumulasi stok gudang</p>
        </div>
        <div class="bg-error-container/35 border border-error/25 rounded-md p-md h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-error uppercase tracking-wider">Stok Habis / Kritis</p>
                <p class="font-headline text-headline-lg text-on-error-container tabular-nums mt-1">{{ number_format((int) $totalStokKritis, 0, ',', '.') }} Item</p>
            </div>
            <p class="font-body text-body-sm text-error">Semua stok dalam batas aman</p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-md h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Update Terakhir</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1" id="clock-display">{{ $lastUpdate->format('H:i:s') }}</p>
            </div>
            <p class="font-label text-label-sm text-secondary flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">sync</span>
                <span>Sinkronisasi real-time</span>
            </p>
        </div>
    </section>

    <section aria-label="Daftar Stok Barang" class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">
        <header class="p-md border-b border-outline-variant flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
            <form id="inventorySearchForm" method="GET" action="{{ route('inventory_report.index') }}" class="relative w-full sm:w-80 shrink-0">
                <label for="tableSearch" class="sr-only">Cari kode atau nama barang</label>
                <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                <input id="tableSearch" name="search" type="search" value="{{ $search }}" placeholder="Cari kode atau nama barang..." autocomplete="off"
                    class="w-full h-9 rounded bg-surface-container-low border border-outline-variant pl-9 pr-4 py-1.5 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
                {{-- PHASE02_INVENTORY_SEARCH_SUBMIT --}}
            </form>

            <div class="inline-flex items-center justify-between sm:justify-start gap-2 px-3.5 py-1.5 rounded-md bg-surface-container-low border border-outline-variant hover:bg-surface-container transition-colors shrink-0">
                <label class="inline-flex cursor-pointer select-none items-center gap-1.5" for="outOfStockToggle">
                    <span class="material-symbols-outlined text-[17px] text-error" aria-hidden="true">error_outline</span>
                    <span class="font-label text-label-md text-on-surface whitespace-nowrap">Tampilkan Stok Habis</span>
                </label>
                <div class="relative inline-block h-6 w-10 shrink-0">
                    <input id="outOfStockToggle" type="checkbox" name="out_of_stock" value="1" form="inventorySearchForm" @checked($onlyOutOfStock ?? false)
                        class="toggle-switch absolute z-10 block h-6 w-6 cursor-pointer appearance-none rounded-full border-4 border-outline-variant bg-white outline-none transition-transform duration-200">
                    <label for="outOfStockToggle" class="toggle-label block h-6 cursor-pointer overflow-hidden rounded-full bg-surface-variant transition-colors"></label>
                    <div class="toggle-dot pointer-events-none absolute left-0 top-0 h-6 w-6 rounded-full bg-outline-variant transition-transform duration-200"></div>
                </div>
            </div>
        </header>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse" id="inventoryTable">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th scope="col" class="px-md py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kode Barang</th>
                        <th scope="col" class="px-md py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama Barang</th>
                        <th scope="col" class="px-md py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Satuan</th>
                        <th scope="col" class="px-md py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Stok Saat Ini</th>
                        <th scope="col" class="px-md py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Status Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant" id="inventoryTableBody">
                    @forelse ($products as $item)
                        @php
                            $stock = (float) ($item->sisa_stok ?? 0);
                            $limit = (float) ($item->limit_minimum_stok ?? 0);
                            $isOut = $stock <= 0;
                            $isCritical = $stock > 0 && $limit > 0 && $stock <= $limit;

                            $rowClass = $isOut
                                ? 'hover:bg-error-container/40'
                                : ($isCritical
                                    ? 'hover:bg-warning-container/60'
                                    : 'hover:bg-surface-container-low');
                        @endphp
                        <tr class="{{ $rowClass }} transition-colors">
                            <td class="px-md py-3.5 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $item->kode_barang }}</td>
                            <td class="px-md py-3.5 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $item->nama_barang }}</td>
                            <td class="px-md py-3.5 whitespace-nowrap font-body text-body-md font-normal text-on-surface-variant">{{ $item->satuan ?? '-' }}</td>
                            <td class="px-md py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ format_qty($stock) }}</td>
                            <td class="px-md py-3.5 text-right whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                @if ($isOut)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-error-container text-on-error-container">
                                        <span class="font-label text-label-sm uppercase tracking-wider">Stok Habis</span>
                                    </span>
                                @elseif ($isCritical)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-warning-container text-on-warning-container">
                                        <span class="font-label text-label-sm uppercase tracking-wider">Kritis</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-success-container text-on-success-container">
                                        <span class="font-label text-label-sm uppercase tracking-wider">Tersedia</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-md py-12 text-center font-body text-body-md font-normal text-on-surface-variant">Belum ada data barang pada master produk.</td>
                        </tr>
                    @endforelse
                </tbody>
                {{-- PHASE02_INVENTORY_TFOOT_START --}}
                <tfoot>
                    <tr class="border-t border-outline-variant bg-surface-container-low">
                        <td colspan="3" class="px-md py-3.5 font-body text-body-md font-normal text-on-surface">Total Hasil {{ ($inventorySummary['is_filtered'] ?? false) ? 'Filter' : 'Semua Stok' }}</td>
                        <td class="px-md py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ format_qty($inventorySummary['total_stok_tersedia'] ?? 0) }}</td>
                        <td class="px-md py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ number_format((int) ($inventorySummary['total_jenis_barang'] ?? 0), 0, ',', '.') }} SKU</td>
                    </tr>
                    <!-- <tr class="bg-surface-container-lowest">
                        <td colspan="5" class="px-lg py-sm font-body text-body-md font-normal text-on-surface-variant">
                            Nilai modal stok: <strong class="text-on-surface">Rp {{ number_format((float) ($inventorySummary['total_nilai_modal'] ?? 0), 0, ',', '.') }}</strong>
                            <span class="mx-2">�</span>
                            Nilai jual normal: <strong class="text-on-surface">Rp {{ number_format((float) ($inventorySummary['total_nilai_jual'] ?? 0), 0, ',', '.') }}</strong>
                        </td>
                    </tr> -->
                </tfoot>
                {{-- PHASE02_INVENTORY_TFOOT_END --}}
            </table>
        </div>

        <footer class="px-md py-3 border-t border-outline-variant bg-surface-container-lowest flex flex-wrap items-center justify-between gap-md">
            <p class="font-body text-body-sm text-on-surface-variant tabular-nums">Menampilkan {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} dari {{ $products->total() }} barang</p>
            {{ $products->links() }}
        </footer>
    </section>
</div>
@endsection

@push('scripts')
<script>
/* PHASE02_INVENTORY_SERVER_SEARCH_START
 * Search laporan stok sekarang memakai GET/server-side.
 * Efeknya: hasil tidak lagi terbatas pada 15 row page aktif, pagination dan daftar item selalu konsisten.
 */
const baseExportUrl = @json(route('inventory_report.export_pdf'));
const baseExportExcelUrl = @json(route('inventory_report.export_excel'));

function buildInventoryUrl(baseUrl, term, onlyOutOfStock) {
    const url = new URL(baseUrl, window.location.origin);

    if (term) {
        url.searchParams.set('search', term);
    }

    if (onlyOutOfStock) {
        url.searchParams.set('out_of_stock', '1');
    }

    return url.pathname + url.search;
}

function syncInventoryExportUrls() {
    const searchInput = document.getElementById('tableSearch');
    const toggle = document.getElementById('outOfStockToggle');
    const term = (searchInput ? searchInput.value : '').trim();
    const onlyOutOfStock = toggle ? toggle.checked : false;
    const pdfButton = document.getElementById('btnExportPdf');
    const excelButton = document.getElementById('btnExportExcel');

    if (pdfButton) {
        pdfButton.href = buildInventoryUrl(baseExportUrl, term, onlyOutOfStock);
    }

    if (excelButton) {
        excelButton.href = buildInventoryUrl(baseExportExcelUrl, term, onlyOutOfStock);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const searchForm = document.getElementById('inventorySearchForm');
    const searchInput = document.getElementById('tableSearch');
    const toggle = document.getElementById('outOfStockToggle');
    const clock = document.getElementById('clock-display');

    // Fungsi Eksekusi Pencarian
    function submitInventorySearch() {
        if (!searchForm) {
            return;
        }

        const term = (searchInput ? searchInput.value : '').trim();
        const onlyOutOfStock = toggle ? toggle.checked : false;
        window.location.href = buildInventoryUrl(searchForm.action, term, onlyOutOfStock);
    }

    // 1. Menangani saat Form di-Submit (Tekan Enter)
    if (searchForm) {
        searchForm.addEventListener('submit', function(event) {
            event.preventDefault(); // Mencegah reload bawaan browser
            submitInventorySearch(); // Jalankan pencarian
        });
    }

    // 2. Menangani saat Mengetik di Kolom Pencarian
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            syncInventoryExportUrls(); 
            // Oomatisasi pencarian (searchTimer) di sini SEKARANG DIHAPUS
        });
    }

    // 3. Menangani saat Toggle Stok Kosong Berubah
    if (toggle) {
        toggle.addEventListener('change', function() {
            syncInventoryExportUrls();
            submitInventorySearch(); // Jika toggle diklik, langsung cari
        });
    }

    // 4. Fitur Jam Digital (Clock)
    if (clock) {
        setInterval(function() {
            const now = new Date();
            clock.innerText = now.toLocaleTimeString('id-ID', { hour12: false });
        }, 30000);
    }

    // Sinkronisasi awal saat halaman pertama dimuat
    syncInventoryExportUrls();
});
/* PHASE02_INVENTORY_SERVER_SEARCH_END */
</script>
@endpush