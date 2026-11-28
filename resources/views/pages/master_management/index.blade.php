@extends('layouts.app')

@section('title', 'Master Management - Toko Bangunan 39')

@section('content')
<style>
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
    .custom-scrollbar::-webkit-scrollbar { width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e6dc; border-radius: 10px; }
    .tab-active {
        background: var(--color-surface-container-lowest);
        color: var(--color-primary);
        border-color: var(--color-outline-variant);
        font-weight: 500;
    }
    .tab-count {
        background: var(--color-surface-container-lowest);
        color: var(--color-on-surface-variant);
    }
    .tab-active .tab-count {
        background: var(--color-primary);
        color: var(--color-on-primary);
    }
    body.modal-open { overflow: hidden; }
</style>

<div class="flex flex-col gap-6 text-on-surface">
    <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-headline text-headline-lg text-on-surface">Master Management</h1>
            <p class="font-body text-body-md text-on-surface-variant mt-0.5">Kelola direktori supplier material dan data sales lapangan dalam satu pusat data.</p>
        </div>
    </section>

    <section aria-label="Direktori Supplier dan Sales" class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">
        <div class="px-4 py-3.5 border-b border-outline-variant bg-surface-container-low flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div role="tablist" aria-label="Kategori Master Management" class="inline-flex items-center p-1 rounded bg-surface-container border border-outline-variant gap-1">
                <button class="px-3.5 py-1.5 rounded border border-transparent inline-flex items-center gap-2 transition-colors {{ $activeTab === 'supplier' ? 'tab-active' : 'text-on-surface-variant hover:text-on-surface' }}" id="tabSupplierBtn" onclick="switchTab('supplier')" type="button" role="tab" aria-selected="{{ $activeTab === 'supplier' ? 'true' : 'false' }}">
                    <span class="font-label text-label-md">Data Supplier</span>
                    <span class="tab-count inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-md font-label text-label-sm tabular-nums">{{ $suppliers->total() }}</span>
                </button>
                <button class="px-3.5 py-1.5 rounded border border-transparent inline-flex items-center gap-2 transition-colors {{ $activeTab === 'sales' ? 'tab-active' : 'text-on-surface-variant hover:text-on-surface' }}" id="tabSalesBtn" onclick="switchTab('sales')" type="button" role="tab" aria-selected="{{ $activeTab === 'sales' ? 'true' : 'false' }}">
                    <span class="font-label text-label-md">Data Sales Lapangan</span>
                    <span class="tab-count inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-md font-label text-label-sm tabular-nums">{{ $sales->total() }}</span>
                </button>
            </div>

            <div class="flex items-center justify-end gap-3 flex-1 w-full md:w-auto">
                <div id="controlsSupplier" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto {{ $activeTab === 'supplier' ? '' : 'hidden' }}">
                    <form method="GET" action="{{ route('master-management.index') }}" id="supplierSearchForm" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <input type="hidden" name="tab" value="supplier">
                        <div class="relative w-full sm:w-64">
                            <label for="supplierSearch" class="sr-only">Cari nama atau PIC</label>
                            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                            <input
                                id="supplierSearch"
                                name="search"
                                value="{{ $activeTab === 'supplier' ? $search : '' }}"
                                placeholder="Cari nama atau PIC..."
                                type="search"
                                autocomplete="off"
                                class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            >
                        </div>
                    </form>
                    <button class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors shrink-0 cursor-pointer" onclick="openCreateSupplierModal()" type="button">
                        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
                        <span>Tambah Supplier</span>
                    </button>
                </div>

                <div id="controlsSales" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto {{ $activeTab === 'sales' ? '' : 'hidden' }}">
                    <form method="GET" action="{{ route('master-management.index') }}" id="salesSearchForm" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <input type="hidden" name="tab" value="sales">
                        <div class="relative w-full sm:w-64">
                            <label for="salesSearch" class="sr-only">Cari kode atau nama sales</label>
                            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                            <input
                                id="salesSearch"
                                name="search"
                                value="{{ $activeTab === 'sales' ? $search : '' }}"
                                placeholder="Cari kode atau nama sales..."
                                type="search"
                                autocomplete="off"
                                class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            >
                        </div>
                    </form>
                    <button class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors shrink-0 cursor-pointer" onclick="openCreateSalesModal()" type="button">
                        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
                        <span>Tambah Sales</span>
                    </button>
                </div>
            </div>
        </div>

    <div class="flex flex-col {{ $activeTab === 'supplier' ? '' : 'hidden' }}" id="sectionSupplier">
        <div class="w-full overflow-x-auto custom-scrollbar">
            <table class="w-full text-left border-collapse" id="supplierTable">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th scope="col" class="px-4 py-3 w-14 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                        <th scope="col" class="px-4 py-3 min-w-[230px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama PT/Distributor</th>
                        <th scope="col" class="px-4 py-3 min-w-[260px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Alamat</th>
                        <th scope="col" class="px-4 py-3 min-w-[150px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama PIC</th>
                        <th scope="col" class="px-4 py-3 min-w-[150px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nomor HP</th>
                        <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse($suppliers as $key => $sup)
                        <tr class="hover:bg-surface-container-low transition-colors group">
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $suppliers->firstItem() + $key }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $sup->nama_supplier }}</td>
                            <td class="px-4 py-4 font-body text-body-md font-normal text-on-surface-variant" title="{{ $sup->alamat }}">{{ $sup->alamat }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $sup->nama_pic }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $sup->no_hp }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                <div class="flex justify-end items-center gap-1">
                                    <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary hover:border-primary inline-flex items-center justify-center transition-colors cursor-pointer" title="Edit Supplier" type="button" data-fetch-url="{{ route('master-management.supplier.show', $sup->id) }}" data-update-url="{{ route('master-management.supplier.update', $sup->id) }}" onclick="openEditSupplierModal(this)">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('master-management.supplier.destroy', $sup->id) }}" class="inline delete-form" data-label="supplier {{ $sup->nama_supplier }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" title="Hapus Supplier" type="submit">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                                Belum ada data supplier. Klik tombol Tambah Supplier untuk membuat data pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
            <p class="font-body text-body-sm text-on-surface-variant tabular-nums">Menampilkan {{ $suppliers->firstItem() ?? 0 }}–{{ $suppliers->lastItem() ?? 0 }} dari {{ $suppliers->total() }} supplier</p>
            {{ $suppliers->links() }}
        </footer>
    </div>

    <div class="flex flex-col {{ $activeTab === 'sales' ? '' : 'hidden' }}" id="sectionSales" role="tabpanel" aria-labelledby="tabSalesBtn">
        <div class="w-full overflow-x-auto custom-scrollbar">
            <table class="w-full text-left border-collapse" id="salesTable">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th scope="col" class="px-4 py-3 w-14 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                        <th scope="col" class="px-4 py-3 min-w-[150px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kode Sales</th>
                        <th scope="col" class="px-4 py-3 min-w-[200px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama Lengkap</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Status</th>
                        <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse($sales as $key => $sls)
                        <tr class="hover:bg-surface-container-low transition-colors group">
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $sales->firstItem() + $key }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $sls->kode_sales }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $sls->nama_sales }}</td>
                            <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                @if($sls->status === 'Aktif')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-success-container text-on-success-container"><span class="font-label text-label-sm">Aktif</span></span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-error-container text-on-error-container"><span class="font-label text-label-sm">Nonaktif</span></span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                <div class="flex justify-end items-center gap-1">
                                    <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary hover:border-primary inline-flex items-center justify-center transition-colors cursor-pointer" title="Edit Sales" type="button" data-fetch-url="{{ route('master-management.sales.show', $sls->id) }}" data-update-url="{{ route('master-management.sales.update', $sls->id) }}" onclick="openEditSalesModal(this)">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('master-management.sales.destroy', $sls->id) }}" class="inline delete-form" data-label="sales {{ $sls->nama_sales }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" title="Hapus Sales" type="submit">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                                Belum ada data sales. Klik tombol Tambah Sales untuk membuat data pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
            <p class="font-body text-body-sm text-on-surface-variant tabular-nums">Menampilkan {{ $sales->firstItem() ?? 0 }}–{{ $sales->lastItem() ?? 0 }} dari {{ $sales->total() }} sales</p>
            {{ $sales->links() }}
        </footer>
    </div>
</div>

@endsection

{{-- Modal dirender di stack luar <main> agar backdrop tidak terpotong scroll container. --}}
@push('modals')
<div class="fixed inset-0 z-[100] hidden items-center justify-center p-4 w-screen h-screen" id="modalSupplier">
    <div class="fixed inset-0 bg-black/55" onclick="toggleModal('modalSupplier', false)"></div>
    <div class="relative w-full max-w-[520px] bg-surface-container-lowest rounded-lg shadow-2xl overflow-hidden border border-outline-variant transform transition-all duration-300">
        <div class="flex items-center justify-between px-lg py-md border-b border-outline-variant">
            <h3 class="font-headline text-headline-md text-on-surface" id="titleModalSupplier">Tambah Supplier Baru</h3>
            <button class="w-9 h-9 inline-flex items-center justify-center rounded-sm border border-outline-variant text-on-surface-variant hover:text-primary hover:bg-surface-container-low transition-colors" onclick="toggleModal('modalSupplier', false)" type="button"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form id="formSupplier" method="POST" action="{{ route('master-management.supplier.store') }}" data-form-type="supplier">
            @csrf
            <div id="supplierMethodContainer"></div>
            <div class="p-lg space-y-md">
                <div class="space-y-sm">
                    <label class="block font-label text-label-md text-on-surface-variant">Nama PT/Distributor</label>
                    <input class="w-full bg-white border border-outline-variant rounded px-4 py-2.5 font-body focus:border-primary focus:ring-1 focus:ring-primary outline-none" name="nama_supplier" id="nama_supplier" placeholder="Masukkan nama perusahaan" required type="text"/>
                </div>
                <div class="space-y-sm">
                    <label class="block font-label text-label-md text-on-surface-variant">Alamat</label>
                    <textarea class="w-full bg-white border border-outline-variant rounded px-4 py-2.5 font-body focus:border-primary focus:ring-1 focus:ring-primary outline-none resize-none" name="alamat" id="alamat" placeholder="Alamat lengkap operasional..." rows="3" required></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
                    <div class="space-y-sm">
                        <label class="block font-label text-label-md text-on-surface-variant">Nama PIC</label>
                        <input class="w-full bg-white border border-outline-variant rounded px-4 py-2.5 font-body focus:border-primary focus:ring-1 focus:ring-primary outline-none" name="nama_pic" id="nama_pic" placeholder="Nama Penanggung Jawab" required type="text"/>
                    </div>
                    <div class="space-y-sm">
                        <label class="block font-label text-label-md text-on-surface-variant">Nomor HP</label>
                        <input class="w-full bg-white border border-outline-variant rounded px-4 py-2.5 font-body focus:border-primary focus:ring-1 focus:ring-primary outline-none" name="no_hp" id="no_hp" placeholder="08xx-xxxx-xxxx" required type="tel"/>
                    </div>
                </div>
            </div>
            <div class="px-lg py-md bg-surface-container-low flex items-center justify-end gap-3">
                <button class="px-6 py-2.5 font-label text-label-md text-on-surface-variant hover:bg-surface-container-high rounded" onclick="toggleModal('modalSupplier', false)" type="button">Batal</button>
                <button class="px-8 py-2.5 bg-primary text-on-primary font-label text-label-md rounded shadow hover:brightness-110 active:scale-95 transition-all" type="submit">Simpan Supplier</button>
            </div>
        </form>
    </div>
</div>

<div class="fixed inset-0 z-[100] hidden items-center justify-center p-4 w-screen h-screen" id="modalSales">
    <div class="fixed inset-0 bg-black/55" onclick="toggleModal('modalSales', false)"></div>
    <div class="relative w-full max-w-[440px] bg-surface-container-lowest rounded-lg shadow-2xl overflow-hidden border border-outline-variant transform transition-all duration-300">
        <div class="flex items-center justify-between px-lg py-md border-b border-outline-variant">
            <h3 class="font-headline text-headline-md text-on-surface" id="titleModalSales">Tambah Sales Baru</h3>
            <button class="w-9 h-9 inline-flex items-center justify-center rounded-sm border border-outline-variant text-on-surface-variant hover:text-primary hover:bg-surface-container-low transition-colors" onclick="toggleModal('modalSales', false)" type="button"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form id="formSales" method="POST" action="{{ route('master-management.sales.store') }}" data-form-type="sales">
            @csrf
            <div id="salesMethodContainer"></div>
            <div class="p-lg space-y-md">
                {{-- Kode Sales: dibuat otomatis oleh sistem --}}
                <input type="hidden" id="kode_sales" value="{{ $nextKodeSales }}">
                <div class="space-y-sm">
                    <label class="block font-label text-label-md text-on-surface-variant">Nama Lengkap Sales</label>
                    <input class="w-full bg-white border border-outline-variant rounded px-4 py-2.5 font-body focus:border-primary focus:ring-1 focus:ring-primary outline-none" name="nama_sales" id="nama_sales" placeholder="Masukkan nama lengkap" required type="text"/>
                </div>
                <div class="space-y-sm">
                    <label class="block font-label text-label-md text-on-surface-variant">Status</label>
                    <select class="w-full bg-white border border-outline-variant rounded px-4 py-2.5 font-body focus:border-primary focus:ring-1 focus:ring-primary outline-none" name="status" id="status" required>
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="px-lg py-md bg-surface-container-low flex items-center justify-end gap-3">
                <button class="px-6 py-2.5 font-label text-label-md text-on-surface-variant hover:bg-surface-container-high rounded" onclick="toggleModal('modalSales', false)" type="button">Batal</button>
                <button class="px-8 py-2.5 bg-primary text-on-primary font-label text-label-md rounded shadow hover:brightness-110 active:scale-95 transition-all" type="submit">Simpan Data Sales</button>
            </div>
        </form>
    </div>
</div>

<div class="fixed inset-0 z-[120] hidden items-center justify-center p-4 w-screen h-screen" id="confirmSubmitModal">
    <div class="fixed inset-0 bg-black/55"></div>
    <div class="relative w-full max-w-md rounded-lg bg-surface-container-lowest border border-outline-variant shadow-2xl overflow-hidden">
        <div class="p-lg border-b border-outline-variant flex items-center gap-3">
            <div class="w-10 h-10 rounded-md bg-primary/10 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined">verified</span>
            </div>
            <div>
                <h3 class="font-headline text-headline-md text-on-surface">Konfirmasi Eksekusi Data</h3>
                <p class="font-body text-body-md text-on-surface-variant">Validasi lapis kedua sebelum masuk database.</p>
            </div>
        </div>
        <div class="p-lg space-y-md">
            <p class="font-body-lg text-body-lg text-on-surface" id="confirmSubmitText">Apakah Anda yakin ingin menyimpan data ini?</p>
            <div class="rounded-md bg-surface-container-low border border-outline-variant p-md text-on-surface-variant font-body text-body-md" id="confirmSubmitDetail">Data akan ditulis ke database MySQL toko.</div>
        </div>
        <div class="px-lg py-md bg-surface-container-low flex justify-end gap-3">
            <button class="px-5 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-high font-label text-label-md" type="button" onclick="closeSubmitConfirmation()">Periksa Lagi</button>
            <button class="px-6 py-2.5 rounded bg-primary text-on-primary font-label text-label-md shadow hover:brightness-110 active:scale-95" type="button" onclick="executePendingFormSubmit()">Ya, Kirim</button>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    let pendingSubmitForm = null;

    // Ganti fungsi switchTab lama Anda dengan ini:
window.switchTab = function(tab) {
    const sectionSupplier = document.getElementById('sectionSupplier');
    const sectionSales = document.getElementById('sectionSales');
    const tabSupplierBtn = document.getElementById('tabSupplierBtn');
    const tabSalesBtn = document.getElementById('tabSalesBtn');
    
    // Selector untuk kontrol tombol kanan
    const controlsSupplier = document.getElementById('controlsSupplier');
    const controlsSales = document.getElementById('controlsSales');

    if (tab === 'supplier') {
        // Tampilkan konten Supplier, sembunyikan Sales
        if (sectionSupplier) sectionSupplier.classList.remove('hidden');
        if (sectionSales) sectionSales.classList.add('hidden');
        
        // SINKRONISASI TOMBOL KANAN: Tampilkan Supplier, sembunyikan Sales
        if (controlsSupplier) controlsSupplier.classList.remove('hidden');
        if (controlsSales) controlsSales.classList.add('hidden');

        if (tabSupplierBtn) {
            tabSupplierBtn.classList.add('tab-active');
            tabSupplierBtn.classList.remove('text-on-surface-variant');
        }
        if (tabSalesBtn) {
            tabSalesBtn.classList.remove('tab-active');
            tabSalesBtn.classList.add('text-on-surface-variant');
        }
        window.history.replaceState(null, '', updateQueryStringParameter(window.location.href, 'tab', 'supplier'));
    } else {
        // Tampilkan konten Sales, sembunyikan Supplier
        if (sectionSupplier) sectionSupplier.classList.add('hidden');
        if (sectionSales) sectionSales.classList.remove('hidden');

        // SINKRONISASI TOMBOL KANAN: Tampilkan Sales, sembunyikan Supplier
        if (controlsSupplier) controlsSupplier.classList.add('hidden');
        if (controlsSales) controlsSales.classList.remove('hidden');

        if (tabSalesBtn) {
            tabSalesBtn.classList.add('tab-active');
            tabSalesBtn.classList.remove('text-on-surface-variant');
        }
        if (tabSupplierBtn) {
            tabSupplierBtn.classList.remove('tab-active');
            tabSupplierBtn.classList.add('text-on-surface-variant');
        }
        window.history.replaceState(null, '', updateQueryStringParameter(window.location.href, 'tab', 'sales'));
    }
}

    function updateQueryStringParameter(uri, key, value) {
        const url = new URL(uri, window.location.origin);
        url.searchParams.set(key, value);
        return url.pathname + url.search;
    }

    function toggleModal(id, show) {
        const modal = document.getElementById(id);
        const body = document.body;

        if (!modal) return;

        if (show) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            body.classList.add('modal-open');
        } else {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            body.classList.remove('modal-open');
        }
    }

    function setFormLoading(form, isLoading) {
        const inputs = form.querySelectorAll('input, textarea, select, button');
        inputs.forEach(function (input) {
            input.disabled = isLoading;
        });
    }

    function openCreateSupplierModal() {
        const form = document.getElementById('formSupplier');
        document.getElementById('titleModalSupplier').textContent = 'Tambah Supplier Baru';
        document.getElementById('supplierMethodContainer').innerHTML = '';
        form.action = '{{ route('master-management.supplier.store') }}';
        form.reset();
        toggleModal('modalSupplier', true);
    }

    async function openEditSupplierModal(button) {
        const form = document.getElementById('formSupplier');
        const fetchUrl = button.getAttribute('data-fetch-url');
        const updateUrl = button.getAttribute('data-update-url');

        document.getElementById('titleModalSupplier').textContent = 'Edit Data Supplier';
        document.getElementById('supplierMethodContainer').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        form.action = updateUrl;
        form.reset();
        toggleModal('modalSupplier', true);
        setFormLoading(form, true);

        try {
            const response = await fetch(fetchUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal memuat data supplier.');
            }

            const data = await response.json();
            document.getElementById('nama_supplier').value = data.nama_supplier || '';
            document.getElementById('alamat').value = data.alamat || '';
            document.getElementById('nama_pic').value = data.nama_pic || '';
            document.getElementById('no_hp').value = data.no_hp || '';
        } catch (error) {
            alert(error.message);
            toggleModal('modalSupplier', false);
        } finally {
            setFormLoading(form, false);
        }
    }

    function openCreateSalesModal() {
        const form = document.getElementById('formSales');
        document.getElementById('titleModalSales').textContent = 'Tambah Sales Baru';
        document.getElementById('salesMethodContainer').innerHTML = '';
        form.action = '{{ route('master-management.sales.store') }}';
        form.reset();
        document.getElementById('kode_sales').value = '{{ $nextKodeSales }}';
        document.getElementById('status').value = 'Aktif';
        toggleModal('modalSales', true);
    }

    async function openEditSalesModal(button) {
        const form = document.getElementById('formSales');
        const fetchUrl = button.getAttribute('data-fetch-url');
        const updateUrl = button.getAttribute('data-update-url');

        document.getElementById('titleModalSales').textContent = 'Edit Data Sales';
        document.getElementById('salesMethodContainer').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        form.action = updateUrl;
        form.reset();
        toggleModal('modalSales', true);
        setFormLoading(form, true);

        try {
            const response = await fetch(fetchUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal memuat data sales.');
            }

            const data = await response.json();
            document.getElementById('kode_sales').value = data.kode_sales || '';
            document.getElementById('nama_sales').value = data.nama_sales || '';
            document.getElementById('status').value = data.status || 'Aktif';
        } catch (error) {
            alert(error.message);
            toggleModal('modalSales', false);
        } finally {
            setFormLoading(form, false);
        }
    }

    function openSubmitConfirmation(form) {
        pendingSubmitForm = form;
        const formType = form.getAttribute('data-form-type');
        const confirmText = document.getElementById('confirmSubmitText');
        const confirmDetail = document.getElementById('confirmSubmitDetail');

        if (formType === 'supplier') {
            const supplierName = document.getElementById('nama_supplier').value || 'supplier baru';
            const picName = document.getElementById('nama_pic').value || 'PIC belum diisi';
            confirmText.textContent = 'Apakah Anda yakin ingin mengeksekusi data supplier ini ke database MySQL?';
            confirmDetail.textContent = 'Supplier: ' + supplierName + ' | PIC: ' + picName + '. Pastikan nama, alamat, dan nomor kontak sudah benar.';
        } else {
            const salesName = document.getElementById('nama_sales').value || 'sales baru';
            const salesStatus = document.getElementById('status').value || 'Aktif';
            confirmText.textContent = 'Apakah Anda yakin ingin mengeksekusi data sales ini ke database MySQL?';
            confirmDetail.textContent = 'Sales: ' + salesName + ' | Status: ' + salesStatus + '. Pastikan data personil lapangan sudah benar.';
        }

        toggleModal('confirmSubmitModal', true);
    }

    function closeSubmitConfirmation() {
        pendingSubmitForm = null;
        toggleModal('confirmSubmitModal', false);
    }

    function executePendingFormSubmit() {
        if (!pendingSubmitForm) {
            toggleModal('confirmSubmitModal', false);
            return;
        }

        const form = pendingSubmitForm;
        pendingSubmitForm = null;
        form.dataset.confirmedSubmit = 'true';
        form.submit();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const activeTab = '{{ $activeTab }}';
        switchTab(activeTab);

        const supplierForm = document.getElementById('formSupplier');
        const salesForm = document.getElementById('formSales');

        if (supplierForm) {
            supplierForm.addEventListener('submit', function (event) {
                if (supplierForm.dataset.confirmedSubmit === 'true') return;
                event.preventDefault();
                openSubmitConfirmation(supplierForm);
            });
        }

        if (salesForm) {
            salesForm.addEventListener('submit', function (event) {
                if (salesForm.dataset.confirmedSubmit === 'true') return;
                event.preventDefault();
                openSubmitConfirmation(salesForm);
            });
        }

        document.querySelectorAll('.delete-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const label = form.getAttribute('data-label') || 'data ini';
                const approved = confirm('Hapus ' + label + '? Data yang terhapus tidak bisa dikembalikan.');
                if (!approved) {
                    event.preventDefault();
                }
            });
        });
    });
</script>
@endpush

<script id="MASTER_MANAGEMENT_CLICK_FIX_FALLBACK">
    window.addEventListener('load', function () {
        if (typeof window.toggleModal !== 'function') {
            window.toggleModal = function (id, show) {
                const modal = document.getElementById(id);
                if (!modal) return;
                if (show) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.classList.add('modal-open');
                } else {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    document.body.classList.remove('modal-open');
                }
            };
        }

        if (typeof window.switchTab !== 'function') {
            window.switchTab = function (tab) {
                const sectionSupplier = document.getElementById('sectionSupplier');
                const sectionSales = document.getElementById('sectionSales');
                const tabSupplierBtn = document.getElementById('tabSupplierBtn');
                const tabSalesBtn = document.getElementById('tabSalesBtn');

                if (!sectionSupplier || !sectionSales || !tabSupplierBtn || !tabSalesBtn) return;

                if (tab === 'supplier') {
                    sectionSupplier.classList.remove('hidden');
                    sectionSales.classList.add('hidden');
                    tabSupplierBtn.classList.add('tab-active');
                    tabSupplierBtn.classList.remove('text-on-surface-variant');
                    tabSalesBtn.classList.remove('tab-active');
                    tabSalesBtn.classList.add('text-on-surface-variant');
                } else {
                    sectionSupplier.classList.add('hidden');
                    sectionSales.classList.remove('hidden');
                    tabSalesBtn.classList.add('tab-active');
                    tabSalesBtn.classList.remove('text-on-surface-variant');
                    tabSupplierBtn.classList.remove('tab-active');
                    tabSupplierBtn.classList.add('text-on-surface-variant');
                }
            };
        }
    });
</script>