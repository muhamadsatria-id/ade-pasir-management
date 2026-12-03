@extends('layouts.app')

@section('title', 'Master Supir | Toko Bangunan 39')

@section('content')
{{-- Page Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="font-headline text-headline-lg text-on-surface">Master Supir</h1>
        <p class="font-body text-body-md text-on-surface-variant mt-0.5">Kelola data pengemudi yang tercatat pada log operasional mobil.</p>
    </div>
    <button
        type="button"
        class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors cursor-pointer"
        onclick="openSupirModal()">
        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
        <span>Supir Baru</span>
    </button>
</div>

{{-- Main Container Card --}}
<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">

    {{-- Search & Filter Header --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('supir.index') }}" class="relative w-full sm:w-96 shrink-0">
            <label for="search-supir" class="sr-only">Cari nama atau nomor handphone supir</label>
            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
            <input
                id="search-supir"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama atau nomor handphone..."
                type="search"
                autocomplete="off"
                class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
        </form>

        <p class="shrink-0 px-3 py-1 rounded-md bg-success-container text-on-success-container font-label text-label-md tabular-nums">
            Total supir: {{ $supirs->total() }}
        </p>
    </div>

    {{-- Data Table --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left border-collapse" id="supirTable">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-low">
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                    <th scope="col" class="px-4 py-3 min-w-[160px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama Supir</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nomor Handphone</th>
                    <th scope="col" class="px-4 py-3 min-w-[220px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Alamat</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
                @forelse ($supirs as $key => $supir)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $supirs->firstItem() + $key }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $supir->nama }}</td>
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $supir->nomor_handphone ?: '-' }}</td>
                    <td class="px-4 py-4 font-body text-body-md font-normal text-on-surface-variant" title="{{ $supir->alamat }}">
                        {{ $supir->alamat ?: '-' }}
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1">
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:text-primary hover:border-primary inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Ubah Data"
                                onclick="openEditSupirModal({{ json_encode($supir) }})">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                            </button>
                            <button class="w-8 h-8 rounded-sm border border-outline-variant bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Hapus Supir"
                                onclick="openDeleteConfirmation({{ $supir->id }}, {{ json_encode($supir->nama) }})">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                        Belum ada data supir tercatat. Klik <strong>Supir Baru</strong> untuk menambahkan pengemudi.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Block --}}
    <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $supirs->firstItem() ?? 0 }}–{{ $supirs->lastItem() ?? 0 }} dari {{ $supirs->total() }} supir terdaftar
        </p>
        {{ $supirs->links() }}
    </footer>
</div>
@endsection

@push('modals')
<style id="supir-isolated-dialog-css">
    .supir-dlg-overlay {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 9990;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background-color: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(3px);
        opacity: 0;
        pointer-events: none;
    }

    .supir-dlg-overlay.is-active {
        display: flex !important;
        opacity: 1 !important;
        pointer-events: auto !important;
    }

    .supir-dlg-box {
        width: 100%;
        max-width: 480px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        background-color: var(--color-surface-container-lowest, #ffffff);
        color: var(--color-on-surface, #0f172a);
        border: 1px solid var(--color-outline-variant, #cbd5e1);
        border-radius: 14px;
        box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }

    .supir-dlg-box.is-sm {
        max-width: 400px;
    }

    .supir-dlg-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid var(--color-outline-variant, #e2e8f0);
        flex-shrink: 0;
    }

    .supir-dlg-head > div {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .supir-dlg-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.4;
    }

    .supir-dlg-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border: none;
        border-radius: 8px;
        background: transparent;
        cursor: pointer;
        color: inherit;
    }

    .supir-dlg-form {
        display: flex;
        flex-direction: column;
        min-height: 0;
        margin: 0;
    }

    .supir-dlg-body {
        padding: 20px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .supir-dlg-body > p {
        margin: 0;
    }

    .supir-dlg-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .supir-dlg-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
        margin: 0;
    }

    .supir-dlg-input,
    .supir-dlg-textarea {
        display: block;
        width: 100%;
        box-sizing: border-box;
        padding: 9px 12px;
        font-size: 14px;
        line-height: 1.4;
        color: var(--color-on-surface, #0f172a);
        background-color: var(--color-surface-container-lowest, #ffffff);
        border: 1px solid var(--color-outline-variant, #cbd5e1);
        border-radius: 9px;
        outline: none;
    }

    .supir-dlg-input {
        height: 40px;
    }

    .supir-dlg-textarea {
        min-height: 84px;
        resize: vertical;
    }

    .supir-dlg-input:focus,
    .supir-dlg-textarea:focus {
        border-color: var(--color-primary, #1d4ed8);
        box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14);
    }

    .supir-dlg-foot {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 20px;
        border-top: 1px solid var(--color-outline-variant, #e2e8f0);
        background-color: var(--color-surface-container-low, #f8fafc);
        flex-shrink: 0;
    }

    .supir-dlg-btn-cancel,
    .supir-dlg-btn-submit,
    .supir-dlg-btn-danger {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 16px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 8px;
        cursor: pointer;
    }

    .supir-dlg-btn-cancel {
        border: 1px solid var(--color-outline-variant, #cbd5e1);
        background-color: transparent;
    }

    .supir-dlg-btn-submit,
    .supir-dlg-btn-danger {
        padding: 0 18px;
        border: none;
    }

    .supir-dlg-btn-submit {
        background-color: var(--color-primary, #1d4ed8);
        color: var(--color-on-primary, #ffffff);
    }

    .supir-dlg-btn-danger {
        background-color: var(--color-error, #dc2626);
        color: #ffffff;
    }

    .supir-dlg-btn-cancel:disabled,
    .supir-dlg-btn-submit:disabled,
    .supir-dlg-btn-danger:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
</style>
{{-- Modal Form Master Supir (Tambah & Edit) --}}
<div id="supir-dialog-form" class="supir-dlg-overlay">
    <div class="supir-dlg-box" role="dialog" aria-modal="true" aria-labelledby="supir-dialog-title">
        <div class="supir-dlg-head">
            <div>
                <span class="material-symbols-outlined" id="supir-dialog-icon">person_add</span>
                <h3 class="supir-dlg-title" id="supir-dialog-title">Input Supir Baru</h3>
            </div>
            <button class="supir-dlg-close" type="button" onclick="closeSupirModal()" aria-label="Tutup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="supirForm" method="POST" action="{{ route('supir.store') }}" class="supir-dlg-form">
            @csrf
            <div id="method-append"></div>

            <div class="supir-dlg-body">
                <div class="supir-dlg-field">
                    <label class="supir-dlg-label" for="supir-nama">Nama Supir</label>
                    <input class="supir-dlg-input" name="nama" id="supir-nama" placeholder="Masukkan nama supir..." type="text" maxlength="150" required />
                </div>

                <div class="supir-dlg-field">
                    <label class="supir-dlg-label" for="supir-handphone">Nomor Handphone</label>
                    <input class="supir-dlg-input" name="nomor_handphone" id="supir-handphone" placeholder="Contoh: 081234567890" type="text" maxlength="25" />
                </div>

                <div class="supir-dlg-field">
                    <label class="supir-dlg-label" for="supir-alamat">Alamat</label>
                    <textarea class="supir-dlg-textarea" name="alamat" id="supir-alamat" placeholder="Alamat jalan, nomor rumah, kecamatan, kota..."></textarea>
                </div>
            </div>

            <div class="supir-dlg-foot">
                <button type="button" class="supir-dlg-btn-cancel" onclick="closeSupirModal()">Batal</button>
                <button type="submit" class="supir-dlg-btn-submit">
                    <span id="supir-submit-label">Simpan Data</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Data --}}
<div id="supir-dialog-hapus" class="supir-dlg-overlay">
    <div class="supir-dlg-box is-sm" role="dialog" aria-modal="true" aria-labelledby="supir-delete-title">
        <div class="supir-dlg-head">
            <h3 class="supir-dlg-title" id="supir-delete-title">Hapus Data Supir</h3>
            <button class="supir-dlg-close" type="button" onclick="hideDeleteModal()" aria-label="Tutup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="deleteForm" method="POST" action="" class="supir-dlg-form">
            @csrf
            @method('DELETE')
            <div class="supir-dlg-body">
                <p id="deleteSummaryText">Apakah Anda yakin ingin menghapus supir ini?</p>
            </div>
            <div class="supir-dlg-foot">
                <button type="button" class="supir-dlg-btn-cancel" onclick="hideDeleteModal()">Batal</button>
                <button type="submit" class="supir-dlg-btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const supirStoreUrl = @json(route('supir.store'));
const supirBaseUrl = @json(url('/supir'));

window.closeSupirModal = function () {
    document.getElementById('supir-dialog-form')?.classList.remove('is-active');
    document.body.style.overflow = '';
};

window.hideDeleteModal = function () {
    document.getElementById('supir-dialog-hapus')?.classList.remove('is-active');
    document.body.style.overflow = '';
};

function hideAllModals() {
    window.closeSupirModal();
    window.hideDeleteModal();
}

function openSupirFormModal() {
    hideAllModals();
    document.getElementById('supir-dialog-form')?.classList.add('is-active');
    document.body.style.overflow = 'hidden';
}

window.openSupirModal = function () {
    const form = document.getElementById('supirForm');
    form.action = supirStoreUrl;
    form.reset();
    document.getElementById('method-append').innerHTML = '';
    document.getElementById('supir-dialog-title').textContent = 'Input Supir Baru';
    document.getElementById('supir-dialog-icon').textContent = 'person_add';
    document.getElementById('supir-submit-label').textContent = 'Simpan Data';
    openSupirFormModal();
    setTimeout(function () { document.getElementById('supir-nama')?.focus(); }, 50);
};

window.openEditSupirModal = function (supir) {
    const form = document.getElementById('supirForm');
    if (!form || !supir) return;

    form.action = `${supirBaseUrl}/${supir.id}`;
    document.getElementById('method-append').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('supir-dialog-title').textContent = 'Ubah Data Supir';
    document.getElementById('supir-dialog-icon').textContent = 'edit_note';
    document.getElementById('supir-submit-label').textContent = 'Perbarui Data';
    document.getElementById('supir-nama').value = supir.nama || '';
    document.getElementById('supir-handphone').value = supir.nomor_handphone || '';
    document.getElementById('supir-alamat').value = supir.alamat || '';
    openSupirFormModal();
};

window.openDeleteConfirmation = function (id, name) {
    hideAllModals();
    const summary = document.getElementById('deleteSummaryText');
    const form = document.getElementById('deleteForm');

    summary.textContent = `Apakah Anda yakin ingin menghapus supir ${name}? Supir yang masih dipakai operasional tidak dapat dihapus.`;
    form.action = `${supirBaseUrl}/${id}`;
    document.getElementById('supir-dialog-hapus')?.classList.add('is-active');
    document.body.style.overflow = 'hidden';
};

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') hideAllModals();
});

['supir-dialog-form', 'supir-dialog-hapus'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('click', function (event) {
        if (event.target === this) hideAllModals();
    });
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
