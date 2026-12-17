@extends('layouts.app')

@section('title', 'Master Pelanggan | TB Ade Pasir')

@section('content')
{{-- Page Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="font-headline text-headline-lg text-on-surface">Master Pelanggan</h1>
        <p class="font-body text-body-md text-on-surface-variant mt-0.5">Kelola database toko mitra, pelanggan retail, dan status keagenan sales secara terpusat.</p>
    </div>
    <button
        type="button"
        class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors cursor-pointer"
        onclick="openCustomerModal()">
        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
        <span>Pelanggan Baru</span>
    </button>
</div>

{{-- Main Container Card --}}
<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">

    {{-- Search & Filter Header --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <form
            method="GET"
            action="{{ route('customer.index') }}"
            class="relative w-full sm:w-96 shrink-0"
        >
            <label for="search-pelanggan" class="sr-only">Cari kode, nama pelanggan, atau nomor telepon</label>
            <span
                class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]"
            >
                search
            </span>

            <input
                id="search-pelanggan"
                name="search"
                value="{{ $search }}"
                placeholder="Cari kode, nama pelanggan, atau nomor telepon..."
                type="search"
                autocomplete="off"
                class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
        </form>

        <p class="shrink-0 px-3 py-1 rounded-md bg-success-container text-on-success-container font-label text-label-md tabular-nums">
            Total pelanggan: {{ $customers->total() }}
        </p>
    </div>

    {{-- Data Table --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left border-collapse" id="customerTable">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-low">
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kode</th>
                    <th scope="col" class="px-4 py-3 min-w-[160px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama Pelanggan</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kategori</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">WhatsApp</th>
                    <th scope="col" class="px-4 py-3 min-w-[220px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Alamat Lengkap</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
                @forelse ($customers as $key => $customer)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $customers->firstItem() + $key }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $customer->kode_cuts ?? '-' }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $customer->nama_pelanggan }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                        @if($customer->kategori === 'Toko')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-success-container text-on-success-container"><span class="font-label text-label-sm">Mitra Toko</span></span>
                        @elseif($customer->kategori === 'Sales')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-secondary-container text-on-secondary-container"><span class="font-label text-label-sm">Sales</span></span>
                        @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-surface-container-high text-on-surface-variant"><span class="font-label text-label-sm">Normal</span></span>
                        @endif
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $customer->no_whatsapp }}</td>
                    <td class="px-4 py-4 font-body text-body-md font-normal text-on-surface-variant" title="{{ $customer->alamat_lengkap }}">
                        {{ $customer->alamat_lengkap ?? '-' }}
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                        <div class="flex items-center justify-end gap-1">
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary hover:border-primary inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Ubah Data"
                                onclick="openEditCustomerModal({{ json_encode($customer) }})">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                            </button>
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Hapus Pelanggan"
                                onclick="openDeleteConfirmation({{ $customer->id }}, '{{ $customer->nama_pelanggan }}')">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                        Belum ada data pelanggan tercatat. Klik <strong>Pelanggan Baru</strong> untuk menambahkan mitra.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Block --}}
    <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }} dari {{ $customers->total() }} pelanggan terdaftar
        </p>
        {{ $customers->links() }}
    </footer>
</div>
@endsection

@push('modals')
{{-- Modal Form Master Pelanggan (Tambah & Edit) --}}
<div class="fixed inset-0 z-50 backdrop-blur-sm bg-black/40 items-center justify-center hidden" id="customer-modal">
    <div class="bg-surface-container-lowest w-full max-w-2xl h-auto rounded-lg overflow-hidden border border-outline-variant flex flex-col shadow-2xl transition-all duration-300">

        {{-- Modal Header --}}
        <div class="px-5 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-sm bg-primary-container text-on-primary-container inline-flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[18px]" id="modal-icon">person_add</span>
                </span>
                <h3 class="font-headline text-headline-md text-on-surface" id="modal-title">Input Pelanggan Baru</h3>
            </div>
            <button
                class="w-9 h-9 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-error inline-flex items-center justify-center transition-colors cursor-pointer"
                type="button" onclick="closeCustomerModal()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        {{-- Form Handling --}}
        <form id="customerForm" method="POST" action="{{ route('customer.store') }}" class="p-5 space-y-4 bg-surface-container-lowest">
            @csrf
            <div id="method-append"></div>

            <div class="grid grid-cols-1 gap-4">
                {{-- Kategori Pelanggan --}}
                <div class="space-y-1">
                    <label class="block font-label text-label-md text-on-surface-variant">Kategori Pelanggan</label>
                    <div class="flex gap-1 rounded bg-surface-container-low p-1" id="kategori-toggle">
                        <input type="hidden" name="kategori" id="kategori_input" value="Normal">

                        <!-- <button
                            type="button"
                            data-category="Normal"
                            class="kategori-button flex-1 rounded bg-primary py-2 font-label text-label-lg text-on-primary transition-all cursor-pointer"
                            onclick="switchKategori('Normal')"
                            aria-pressed="true"
                        >
                            NORMAL
                        </button> -->

                        <button
                            type="button"
                            data-category="Toko"
                            class="kategori-button flex-1 rounded bg-transparent py-2 font-label text-label-lg text-on-surface-variant transition-all hover:bg-surface-container-highest cursor-pointer"
                            onclick="switchKategori('Toko')"
                            aria-pressed="false"
                        >
                            TOKO
                        </button>
                    </div>
                </div>

                {{-- Kode Pelanggan: dibuat otomatis oleh sistem --}}
                <input type="hidden" id="kode_cuts_display" name="kode_cuts" value="{{ $nextKodeCuts }}">
            </div>

            {{-- Nama Pelanggan --}}
            <div class="space-y-1">
                <label class="block font-label text-label-md text-on-surface-variant">Nama Lengkap / Toko</label>
                <input
                    class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                    name="nama_pelanggan" id="nama_pelanggan" placeholder="Masukkan nama pelanggan atau toko..."
                    type="text" required />
            </div>

            {{-- No WhatsApp --}}
            <div class="space-y-1">
                <label class="block font-label text-label-md text-on-surface-variant">Nomor WhatsApp</label>
                <input
                    class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                    name="no_whatsapp" id="no_whatsapp" placeholder="Contoh: 081234567xxx" type="text" required />
            </div>

            {{-- Alamat --}}
            <div class="space-y-1">
                <label class="block font-label text-label-md text-on-surface-variant">Alamat Lengkap</label>
                <textarea
                    class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary h-20 resize-none"
                    name="alamat_lengkap" id="alamat_lengkap"
                    placeholder="Alamat jalan, nomor rumah, kecamatan, kota..."></textarea>
            </div>

            {{-- Action Buttons --}}
            <div class="border-t border-outline-variant pt-4 flex items-center justify-end gap-2">
                <button type="button"
                    class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high transition-colors cursor-pointer"
                    onclick="closeCustomerModal()">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 bg-primary text-on-primary rounded font-label text-label-md inline-flex items-center gap-2 hover:bg-secondary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] text-primary-container">save</span>
                    <span id="btn-submit-text">Simpan Data</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Data --}}
<div class="fixed inset-0 z-[70] hidden items-center justify-center p-4 backdrop-blur-sm bg-black/40" id="confirmDeleteModal">
    <div class="w-full max-w-md rounded-lg bg-surface-container-lowest border border-outline-variant shadow-2xl p-5">
        <div class="flex items-center gap-2 text-error mb-3">
            <span class="material-symbols-outlined text-[24px]">warning</span>
            <h3 class="font-headline text-headline-md text-on-surface">Hapus Data Pelanggan</h3>
        </div>
        <p class="font-body text-body-sm text-on-surface-variant mb-4" id="deleteSummaryText">Apakah Anda yakin ingin menghapus pelanggan ini?</p>

        <form id="deleteForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="flex justify-end gap-2">
                <button type="button" class="px-4 py-2 rounded border border-outline-variant font-label text-label-md text-on-surface-variant hover:bg-surface-container-high cursor-pointer"
                    onclick="hideDeleteModal()">Batal</button>
                <button type="submit"
                    class="px-4 py-2 rounded bg-error text-on-error font-label text-label-md hover:brightness-110 transition-all cursor-pointer">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
// Penyatuan seluruh konfigurasi & state management tanpa redundansi script
const defaultNextKode = @json($nextKodeCuts);
const customerStoreUrl = @json(route('customer.store'));
const customerBaseUrl = @json(url('/customer'));

function normalizeKategori(value) {
    const category = String(value || '').trim().toLowerCase();
    if (category === 'toko') return 'Toko';
    if (category === 'sales') return 'Sales';
    return 'Normal';
}

window.switchKategori = function (category) {
    const normalized = normalizeKategori(category);
    const input = document.getElementById('kategori_input');
    const buttons = document.querySelectorAll('#kategori-toggle .kategori-button');

    if (input) {
        input.value = normalized;
    }

    buttons.forEach(function (button) {
        const isActive = normalizeKategori(button.dataset.category) === normalized;

        button.classList.remove(
            'bg-primary', 'text-on-primary', 'bg-transparent',
            'text-on-surface-variant', 'hover:bg-surface-container-highest', 'shadow-sm'
        );

        if (isActive) {
            button.classList.add('bg-primary', 'text-on-primary', 'shadow-sm');
        } else {
            button.classList.add('bg-transparent', 'text-on-surface-variant', 'hover:bg-surface-container-highest');
        }
        button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });
};

function showCustomerModal() {
    const modal = document.getElementById('customer-modal');
    if (!modal) return;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

window.openCustomerModal = function () {
    const form = document.getElementById('customerForm');
    if (!form) return;

    document.getElementById('modal-title').textContent = 'Input Pelanggan Baru';
    document.getElementById('modal-icon').textContent = 'person_add';
    document.getElementById('btn-submit-text').textContent = 'Simpan Data';

    form.action = customerStoreUrl;
    form.reset();

    document.getElementById('method-append').innerHTML = '';
    document.getElementById('kode_cuts_display').value = defaultNextKode;

    window.switchKategori('Normal');
    showCustomerModal();

    setTimeout(function () {
        document.getElementById('nama_pelanggan')?.focus();
    }, 50);
};

window.openEditCustomerModal = function (customer) {
    const form = document.getElementById('customerForm');
    if (!form || !customer) return;

    document.getElementById('modal-title').textContent = 'Ubah Data Pelanggan';
    document.getElementById('modal-icon').textContent = 'edit_note';
    document.getElementById('btn-submit-text').textContent = 'Perbarui Data';

    form.action = `${customerBaseUrl}/${customer.id}`;
    document.getElementById('method-append').innerHTML = '<input type="hidden" name="_method" value="PUT">';

    document.getElementById('kode_cuts_display').value = customer.kode_cuts || '';
    document.getElementById('nama_pelanggan').value = customer.nama_pelanggan || '';
    document.getElementById('no_whatsapp').value = customer.no_whatsapp || '';
    document.getElementById('alamat_lengkap').value = customer.alamat_lengkap || '';

    window.switchKategori(customer.kategori);
    showCustomerModal();
};

window.closeCustomerModal = function () {
    const modal = document.getElementById('customer-modal');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
};

window.openDeleteConfirmation = function (id, name) {
    const modal = document.getElementById('confirmDeleteModal');
    const summary = document.getElementById('deleteSummaryText');
    const form = document.getElementById('deleteForm');

    if (!modal || !summary || !form) return;

    summary.textContent = `Apakah Anda yakin ingin menghapus ${name}? Tindakan ini akan menghapus data secara permanen.`;
    form.action = `${customerBaseUrl}/${id}`;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
};

window.hideDeleteModal = function () {
    const modal = document.getElementById('confirmDeleteModal');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
};

document.addEventListener('DOMContentLoaded', function () {
    window.switchKategori(document.getElementById('kategori_input')?.value || 'Normal');
});

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;

    const deleteModal = document.getElementById('confirmDeleteModal');
    if (deleteModal && !deleteModal.classList.contains('hidden')) {
        window.hideDeleteModal();
        return;
    }

    const customerModal = document.getElementById('customer-modal');
    if (customerModal && !customerModal.classList.contains('hidden')) {
        window.closeCustomerModal();
    }
});
</script>
@endpush