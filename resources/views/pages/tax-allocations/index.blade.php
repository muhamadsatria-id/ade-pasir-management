@extends('layouts.app')

@section('title', 'Alokasi Pajak')

@push('styles')
<style>
    .tax-dlg[hidden] { display: none !important; }
    .tax-dlg {
        position: fixed;
        inset: 0;
        z-index: 95;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        overflow-y: auto;
        background: rgba(15, 23, 42, 0.42);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    .tax-dlg-panel {
        width: min(100%, 760px);
        margin: auto;
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
        border: 1px solid #e2e6dc;
        border-radius: 0.5rem;
        background: #fff;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.16);
    }
    .tax-dlg-panel-sm { width: min(100%, 560px); }
    .tax-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 0.75rem;
    }
    .tax-form-grid .full { grid-column: 1 / -1; }
    .tax-input, .tax-select, .tax-textarea {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        min-height: 2.75rem;
        padding: 0.625rem 0.75rem;
        border: 1px solid #c4c8c5;
        border-radius: 0.375rem;
        background: #fff;
        color: #1a1c1c;
        font: inherit;
        font-size: 0.875rem;
    }
    .tax-textarea { min-height: 5rem; resize: vertical; }
    .tax-input:focus, .tax-select:focus, .tax-textarea:focus {
        outline: none;
        border-color: #2a6b3f;
        box-shadow: 0 0 0 3px rgba(42, 107, 63, 0.12);
    }
    .tax-label { display:block; margin-bottom:0.35rem; font-size:0.75rem; font-weight:600; color:#444748; }
    .tax-help { margin-top:0.25rem; font-size:0.72rem; color:#5f6368; line-height:1.4; }
    .tax-status {
        display:inline-flex; align-items:center; gap:0.25rem;
        padding:0.2rem 0.55rem; border-radius:999px; font-size:0.7rem; font-weight:700;
        border:0; white-space:nowrap;
    }
    .tax-status.alokasi { background:#f3f4f6; color:#374151; }
    .tax-status.bayar { background:#ecfdf5; color:#166534; }
    .tax-status.lapor { background:#eff6ff; color:#1d4ed8; }
</style>
@endpush

@section('content')
    @php
        $rupiah = static fn ($value): string => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $thresholdLabel = $isPkpRisk ? 'Melewati threshold' : 'Aman di bawah threshold';
        $thresholdClass = $isPkpRisk ? 'text-error' : 'text-success';
        $statusClass = static function (string $status): string {
            return match ($status) {
                'SUDAH_BAYAR' => 'bayar',
                'SUDAH_LAPOR' => 'lapor',
                default => 'alokasi',
            };
        };
        $statusLabel = static function (string $status): string {
            return match ($status) {
                'SUDAH_BAYAR' => 'Sudah Bayar',
                'SUDAH_LAPOR' => 'Sudah Lapor',
                default => 'Alokasi',
            };
        };
    @endphp

    <header class="mb-5 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="min-w-0">
            <p class="font-label text-label-md text-secondary font-medium tracking-widest uppercase mb-1">Armada & Keuangan / Pajak</p>
            <h1 class="zenith-page-title font-headline text-headline-md font-bold">Alokasi Pajak</h1>
            <p class="font-body text-body-sm text-on-surface-variant mt-1">Pencatatan alokasi & pembayaran pajak toko (acuan read-only dari laporan final). Periode {{ $tahun }}.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <form method="GET" action="{{ route('tax-allocations.index') }}" class="flex items-center gap-2">
                <label class="font-label text-label-md text-on-surface-variant" for="tax-year">Tahun</label>
                <input id="tax-year" name="tahun" type="number" min="2020" max="2100" value="{{ $tahun }}" class="tax-input" style="width:120px;min-width:120px;">
                <button type="submit" class="h-10 px-4 bg-secondary-container text-on-secondary-container font-label text-label-md font-semibold rounded-md">Terapkan</button>
            </form>
            <button type="button" id="tax-open-create" class="h-10 px-4 bg-primary text-on-primary font-label text-label-md font-semibold rounded-md flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">add</span>
                Tambah Alokasi
            </button>
        </div>
    </header>

    @if (session('success'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 font-body text-body-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 font-body text-body-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
        <article class="zenith-card p-4 bg-surface-container-lowest rounded-md">
            <p class="font-label text-label-md text-on-surface-variant">Omzet Tahunan (Gabungan)</p>
            <p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface mt-1">{{ $rupiah($omzetTahunan) }}</p>
            <p class="font-body text-body-sm mt-1 {{ $thresholdClass }}">{{ $thresholdLabel }} PKP Rp 4,8 M</p>
            <p class="tax-help">Acuan: <span class="font-mono">gabungan.total_omzet</span> (net sales).</p>
        </article>
        <article class="zenith-card p-4 bg-surface-container-lowest rounded-md">
            <p class="font-label text-label-md text-on-surface-variant">Laba Bersih Final (Cash Flow)</p>
            <p class="font-mono text-headline-md font-semibold tabular-nums mt-1 {{ ($gabungan['laba_bersih_cash_flow_final'] ?? 0) >= 0 ? 'text-success' : 'text-error' }}">{{ $rupiah($gabungan['laba_bersih_cash_flow_final'] ?? 0) }}</p>
            <p class="tax-help">Acuan: <span class="font-mono">gabungan.laba_bersih_cash_flow_final</span> (bukan laba fiskal).</p>
        </article>
        <article class="zenith-card p-4 bg-surface-container-lowest rounded-md">
            <p class="font-label text-label-md text-on-surface-variant">Total Dana Dialokasikan</p>
            <p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface mt-1">{{ $rupiah($totalDialokasikan) }}</p>
            <p class="tax-help">Akumulasi nominal alokasi pajak periode {{ $tahun }}.</p>
        </article>
        <article class="zenith-card p-4 bg-surface-container-lowest rounded-md">
            <p class="font-label text-label-md text-on-surface-variant">Total Sudah Dibayar</p>
            <p class="font-mono text-headline-md font-semibold tabular-nums text-secondary mt-1">{{ $rupiah($totalSudahDibayar) }}</p>
            <p class="tax-help">Belum dibayar: <span class="font-mono tabular-nums">{{ $rupiah($totalBelumDibayar) }}</span>.</p>
        </article>
    </section>

    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 mb-4">
        <article class="zenith-card p-4 bg-surface-container-lowest rounded-md">
            <h2 class="font-headline text-base font-bold text-on-surface mb-3">Acuan Laporan (Read-Only)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="border border-outline-variant rounded-md p-3 bg-surface-container-low">
                    <p class="font-label text-label-md text-on-surface-variant">HPP Terjual (gabungan)</p>
                    <p class="font-mono text-lg font-semibold tabular-nums text-on-surface mt-1">{{ $rupiah($gabungan['total_hpp'] ?? 0) }}</p>
                    <p class="tax-help">Harga pokok penjualan aktual (snapshot harga modal).</p>
                </div>
                <div class="border border-outline-variant rounded-md p-3 bg-surface-container-low">
                    <p class="font-label text-label-md text-on-surface-variant">Restok Barang (pembayaran supplier)</p>
                    <p class="font-mono text-lg font-semibold tabular-nums text-on-surface mt-1">{{ $rupiah(($toko['pengeluaran']['restok_barang_total'] ?? 0)) }}</p>
                    <p class="tax-help">Kas keluar restok (bisa beda timing dengan HPP terjual).</p>
                </div>
                <div class="border border-outline-variant rounded-md p-3 bg-surface-container-low">
                    <p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran (gabungan)</p>
                    <p class="font-mono text-lg font-semibold tabular-nums text-on-surface mt-1">{{ $rupiah($gabungan['total_pengeluaran'] ?? 0) }}</p>
                </div>
                <div class="border border-outline-variant rounded-md p-3 bg-surface-container-low">
                    <p class="font-label text-label-md text-on-surface-variant">Kas Masuk (gabungan)</p>
                    <p class="font-mono text-lg font-semibold tabular-nums text-on-surface mt-1">{{ $rupiah($gabungan['total_kas_masuk'] ?? 0) }}</p>
                </div>
            </div>
            <p class="tax-help mt-3">Catatan: modul ini tidak memisahkan pokok vs bunga hutang (data belum tersedia). Gunakan sebagai acuan estimasi internal, bukan perhitungan pajak fiskal final.</p>
        </article>

        <article class="zenith-card p-4 bg-surface-container-lowest rounded-md">
            <h2 class="font-headline text-base font-bold text-on-surface mb-3">Jadwal & Pengingat Pajak</h2>
            <div class="space-y-2 font-body text-body-sm text-on-surface-variant">
                <div class="flex items-start gap-2"><span class="material-symbols-outlined text-[18px] text-secondary">schedule</span><p><span class="font-semibold text-on-surface">PPh 25</span>: setor tgl <span class="font-mono">15</span> bulan berikutnya.</p></div>
                <div class="flex items-start gap-2"><span class="material-symbols-outlined text-[18px] text-secondary">schedule</span><p><span class="font-semibold text-on-surface">PPh 21 / PPN (SPT Masa)</span>: lapor tgl <span class="font-mono">20</span> bulan berikutnya.</p></div>
                <div class="flex items-start gap-2"><span class="material-symbols-outlined text-[18px] text-secondary">event</span><p><span class="font-semibold text-on-surface">PPh Tahunan</span>: SPT OP <span class="font-mono">31 Mar</span> / Badan <span class="font-mono">30 Apr</span>.</p></div>
                <div class="flex items-start gap-2"><span class="material-symbols-outlined text-[18px] text-secondary">description</span><p><span class="font-semibold text-on-surface">PPh 22 (Instansi/BUMN 1,5%)</span>: simpan Bukti Potong / NTPN.</p></div>
                <div class="flex items-start gap-2"><span class="material-symbols-outlined text-[18px] text-secondary">info</span><p><span class="font-semibold text-on-surface">PPN</span>: relevan jika omzet gabungan melewati <span class="font-mono">Rp 4,8 Miliar/tahun</span> (status PKP).</p></div>
                <div class="flex items-start gap-2"><span class="material-symbols-outlined text-[18px] text-secondary">payments</span><p><span class="font-semibold text-on-surface">Hutang</span>: pisahkan pokok vs bunga saat pencatatan manual (belum dipisahkan otomatis).</p></div>
            </div>
        </article>
    </section>

    <section class="zenith-card p-4 bg-surface-container-lowest rounded-md">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <h2 class="font-headline text-base font-bold text-on-surface">Daftar Alokasi Pajak</h2>
                <p class="font-body text-body-sm text-on-surface-variant">Periode difilter berdasarkan tahun {{ $tahun }}.</p>
            </div>
        </div>

        <div class="zenith-table-shell overflow-x-auto">
            <table class="w-full min-w-[980px] text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Periode</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Jenis Pajak</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant text-right">Dasar Pengenaan</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant text-right">Dialokasikan</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant text-right">Terbayar</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Batas Lapor/Bayar</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Status</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Bukti/No</th>
                        <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($allocations as $allocation)
                        @php
                            $meta = $taxTypes[$allocation->jenis_pajak] ?? ['label' => $allocation->jenis_pajak, 'jadwal' => '-'];
                            $payload = [
                                'id' => $allocation->id,
                                'periode' => $allocation->periode,
                                'jenis_pajak' => $allocation->jenis_pajak,
                                'jenis_label' => $meta['label'],
                                'status' => $allocation->status,
                                'nominal_terbayar' => (float) $allocation->nominal_terbayar,
                                'no_bukti_potong' => $allocation->no_bukti_potong,
                                'catatan' => $allocation->catatan,
                            ];
                        @endphp
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $allocation->periode }}</td>
                            <td class="px-4 py-3">
                                <p class="font-body text-body-md font-normal text-on-surface">{{ $meta['label'] }}</p>
                                <p class="font-body text-body-sm font-normal text-on-surface-variant mt-0.5">{{ $meta['jadwal'] ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($allocation->dasar_pengenaan) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($allocation->nominal_alokasi) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums text-secondary">{{ $rupiah($allocation->nominal_terbayar) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-body text-body-md font-normal text-on-surface-variant">{{ $allocation->batas_lapor_bayar?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="tax-status {{ $statusClass($allocation->status) }}">{{ $statusLabel($allocation->status) }}</span>
                                @if ($allocation->cash_flow_id)
                                    <p class="font-body text-body-sm font-normal text-on-surface-variant mt-1">Tercatat di cash flow #{{ $allocation->cash_flow_id }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-body text-body-md font-normal text-on-surface-variant">{{ $allocation->no_bukti_potong ?: '-' }}</div>
                                @if ($allocation->catatan)
                                    <p class="font-body text-body-sm font-normal text-on-surface-variant mt-1">{{ \Illuminate\Support\Str::limit($allocation->catatan, 60) }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" class="tax-edit-btn h-8 px-2 rounded text-label-md font-semibold text-on-surface-variant hover:bg-surface-container-low hover:text-primary transition-colors"
                                        data-allocation='@json($payload)'>Update</button>
                                    <form method="POST" action="{{ route('tax-allocations.destroy', $allocation->id) }}" onsubmit="return confirm('Hapus alokasi pajak ini? Jika terkait cash flow, entri cash flow juga akan dihapus.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="h-8 px-2 rounded text-label-md font-semibold text-error hover:bg-error-container transition-colors">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-8 text-center text-on-surface-variant">Belum ada alokasi pajak untuk periode {{ $tahun }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal: Tambah Alokasi --}}
    <div id="tax-create-modal" class="tax-dlg" hidden>
        <div class="tax-dlg-panel" role="dialog" aria-modal="true" aria-labelledby="tax-create-title">
            <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-3">
                <div>
                    <h3 id="tax-create-title" class="font-headline text-lg font-bold text-on-surface">Tambah Alokasi Pajak</h3>
                    <p class="font-body text-body-sm text-on-surface-variant">Simpan rencana/alokasi pajak. Opsional catat ke cash flow.</p>
                </div>
                <button type="button" class="tax-close h-9 w-9 border border-outline-variant rounded-md text-on-surface-variant hover:bg-surface-container-low" data-close="tax-create-modal" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
            <form method="POST" action="{{ route('tax-allocations.store') }}" class="p-5 space-y-4">
                @csrf
                <div class="tax-form-grid">
                    <div>
                        <label class="tax-label" for="tax-periode">Periode (YYYY-MM / YYYY)</label>
                        <input id="tax-periode" name="periode" class="tax-input" type="text" placeholder="contoh: {{ $tahun }}-06 atau {{ $tahun }}" value="{{ old('periode', $tahun.'-'.now()->format('m')) }}" required>
                    </div>
                    <div>
                        <label class="tax-label" for="tax-jenis">Jenis Pajak</label>
                        <select id="tax-jenis" name="jenis_pajak" class="tax-select" required>
                            <option value="">Pilih jenis pajak</option>
                            @foreach ($taxTypes as $key => $meta)
                                <option value="{{ $key }}" @selected(old('jenis_pajak') === $key)>{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                        <p class="tax-help" id="tax-jenis-help">Pilih jenis untuk melihat jadwal/tarif.</p>
                    </div>
                    <div>
                        <label class="tax-label" for="tax-dasar">Dasar Pengenaan (Rp)</label>
                        <input id="tax-dasar" name="dasar_pengenaan" class="tax-input" type="number" min="0" step="0.01" value="{{ old('dasar_pengenaan', 0) }}">
                    </div>
                    <div>
                        <label class="tax-label" for="tax-alokasi">Nominal Alokasi (Rp)</label>
                        <input id="tax-alokasi" name="nominal_alokasi" class="tax-input" type="number" min="0" step="0.01" value="{{ old('nominal_alokasi', 0) }}" required>
                    </div>
                    <div>
                        <label class="tax-label" for="tax-terbayar">Nominal Terbayar (Rp)</label>
                        <input id="tax-terbayar" name="nominal_terbayar" class="tax-input" type="number" min="0" step="0.01" value="{{ old('nominal_terbayar', 0) }}">
                    </div>
                    <div>
                        <label class="tax-label" for="tax-batas">Batas Lapor/Bayar</label>
                        <input id="tax-batas" name="batas_lapor_bayar" class="tax-input" type="date" value="{{ old('batas_lapor_bayar') }}">
                    </div>
                    <div>
                        <label class="tax-label" for="tax-status">Status</label>
                        <select id="tax-status" name="status" class="tax-select" required>
                            <option value="ALOKASI" @selected(old('status', 'ALOKASI') === 'ALOKASI')>Alokasi</option>
                            <option value="SUDAH_BAYAR" @selected(old('status') === 'SUDAH_BAYAR')>Sudah Bayar</option>
                            <option value="SUDAH_LAPOR" @selected(old('status') === 'SUDAH_LAPOR')>Sudah Lapor</option>
                        </select>
                    </div>
                    <div>
                        <label class="tax-label" for="tax-bukti">No. Bukti Potong / NTPN</label>
                        <input id="tax-bukti" name="no_bukti_potong" class="tax-input" type="text" maxlength="100" value="{{ old('no_bukti_potong') }}" placeholder="Opsional">
                    </div>
                    <div class="full">
                        <label class="tax-label" for="tax-catatan">Catatan</label>
                        <textarea id="tax-catatan" name="catatan" class="tax-textarea" maxlength="1000" placeholder="Catatan internal (opsional)">{{ old('catatan') }}</textarea>
                    </div>
                </div>

                <label class="flex items-start gap-2 p-3 border border-outline-variant rounded-md bg-surface-container-low">
                    <input type="checkbox" name="catat_ke_cash_flow" value="1" class="mt-1" @checked(old('catat_ke_cash_flow'))>
                    <span>
                        <span class="font-label text-label-md font-semibold text-on-surface block">Catat juga ke Cash Flow</span>
                        <span class="tax-help">Membuat entri `tbl_cash_flow` tipe <span class="font-mono">pajak</span>, kategori <span class="font-mono">NULL</span> (masuk pos <span class="font-mono">biaya_umum_pajak</span> di laporan final, tidak dobel ke biaya operasional toko).</span>
                    </span>
                </label>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" class="tax-close h-10 px-4 border border-outline-variant rounded-md font-label text-label-md font-semibold text-on-surface" data-close="tax-create-modal">Batal</button>
                    <button type="submit" class="h-10 px-4 bg-primary text-on-primary rounded-md font-label text-label-md font-semibold">Simpan Alokasi</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Update Status --}}
    <div id="tax-status-modal" class="tax-dlg" hidden>
        <div class="tax-dlg-panel tax-dlg-panel-sm" role="dialog" aria-modal="true" aria-labelledby="tax-status-title">
            <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-3">
                <div>
                    <h3 id="tax-status-title" class="font-headline text-lg font-bold text-on-surface">Update Status Pajak</h3>
                    <p id="tax-status-subtitle" class="font-body text-body-sm text-on-surface-variant">Perbarui status pembayaran/pelaporan.</p>
                </div>
                <button type="button" class="tax-close h-9 w-9 border border-outline-variant rounded-md text-on-surface-variant hover:bg-surface-container-low" data-close="tax-status-modal" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
            <form id="tax-status-form" method="POST" action="#" class="p-5 space-y-4">
                @csrf
                @method('PATCH')
                <div class="tax-form-grid">
                    <div>
                        <label class="tax-label" for="tax-status-value">Status</label>
                        <select id="tax-status-value" name="status" class="tax-select" required>
                            <option value="ALOKASI">Alokasi</option>
                            <option value="SUDAH_BAYAR">Sudah Bayar</option>
                            <option value="SUDAH_LAPOR">Sudah Lapor</option>
                        </select>
                    </div>
                    <div>
                        <label class="tax-label" for="tax-status-terbayar">Nominal Terbayar (Rp)</label>
                        <input id="tax-status-terbayar" name="nominal_terbayar" class="tax-input" type="number" min="0" step="0.01" value="0">
                    </div>
                    <div class="full">
                        <label class="tax-label" for="tax-status-bukti">No. Bukti Potong / NTPN</label>
                        <input id="tax-status-bukti" name="no_bukti_potong" class="tax-input" type="text" maxlength="100" placeholder="Opsional">
                    </div>
                    <div class="full">
                        <label class="tax-label" for="tax-status-catatan">Catatan</label>
                        <textarea id="tax-status-catatan" name="catatan" class="tax-textarea" maxlength="1000" placeholder="Catatan internal (opsional)"></textarea>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" class="tax-close h-10 px-4 border border-outline-variant rounded-md font-label text-label-md font-semibold text-on-surface" data-close="tax-status-modal">Batal</button>
                    <button type="submit" class="h-10 px-4 bg-primary text-on-primary rounded-md font-label text-label-md font-semibold">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const taxTypes = @json($taxTypes);
        const createModal = document.getElementById('tax-create-modal');
        const statusModal = document.getElementById('tax-status-modal');
        const openCreateBtn = document.getElementById('tax-open-create');
        const jenisSelect = document.getElementById('tax-jenis');
        const jenisHelp = document.getElementById('tax-jenis-help');
        const statusForm = document.getElementById('tax-status-form');
        const statusSubtitle = document.getElementById('tax-status-subtitle');

        function openModal(modal) {
            if (!modal) return;
            modal.hidden = false;
            document.body.classList.add('modal-open');
        }
        function closeModal(modal) {
            if (!modal) return;
            modal.hidden = true;
            if ((createModal && !createModal.hidden) || (statusModal && !statusModal.hidden)) return;
            document.body.classList.remove('modal-open');
        }

        openCreateBtn?.addEventListener('click', () => openModal(createModal));
        document.querySelectorAll('.tax-close').forEach((btn) => {
            btn.addEventListener('click', () => closeModal(document.getElementById(btn.dataset.close)));
        });
        [createModal, statusModal].forEach((modal) => {
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) closeModal(modal);
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeModal(statusModal);
                closeModal(createModal);
            }
        });

        function updateJenisHelp() {
            const meta = taxTypes[jenisSelect?.value];
            if (!jenisHelp) return;
            jenisHelp.textContent = meta ? (meta.jadwal + ' • Tarif/acuan: ' + meta.tarif) : 'Pilih jenis untuk melihat jadwal/tarif.';
        }
        jenisSelect?.addEventListener('change', updateJenisHelp);
        updateJenisHelp();

        document.querySelectorAll('.tax-edit-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const data = JSON.parse(btn.dataset.allocation || '{}');
                statusForm.action = "{{ url('/pajak') }}/" + data.id + "/status";
                statusSubtitle.textContent = (data.jenis_label || 'Pajak') + ' • Periode ' + (data.periode || '-');
                document.getElementById('tax-status-value').value = data.status || 'ALOKASI';
                document.getElementById('tax-status-terbayar').value = data.nominal_terbayar ?? 0;
                document.getElementById('tax-status-bukti').value = data.no_bukti_potong || '';
                document.getElementById('tax-status-catatan').value = data.catatan || '';
                openModal(statusModal);
            });
        });
    })();
</script>
@endpush