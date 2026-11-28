@extends('layouts.app')

@section('title', 'Receivables Ledger | Toko Bangunan 39')

@section('content')
<!-- Wrapper Halaman Internal -->
<div class="flex flex-col gap-4">

    <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="font-headline text-headline-lg text-on-surface">Data Piutang</h1>
            <p class="font-body text-body-sm text-on-surface-variant mt-0.5 text-pretty">Pantau tagihan penjualan, sisa piutang pelanggan, status pembayaran tempo, dan riwayat pelunasan invoice.</p>
        </div>

        <div id="receivables-export-actions-patched" class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('receivables.export_excel', request()->query()) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-primary text-on-primary hover:bg-secondary transition-colors">
                <span class="material-symbols-outlined text-[18px] text-primary-container">table_view</span>
                <span class="font-label text-label-md whitespace-nowrap">Export Excel</span>
            </a>
            <a href="{{ route('receivables.export_pdf', request()->query()) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-surface-container-lowest text-on-surface border border-outline-variant hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined text-[18px] text-secondary">picture_as_pdf</span>
                <span class="font-label text-label-md whitespace-nowrap">Export PDF</span>
            </a>
        </div>
    </section>

    <section aria-label="Ringkasan Piutang" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Total Outstanding</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">Rp {{ number_format($totalOutstanding ?? 0, 0, ',', '.') }}</p>
            </div>
            <p class="font-label text-label-sm text-secondary flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px]">trending_up</span>
                <span>Saldo piutang aktif</span>
            </p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Active Debtors</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">{{ number_format($activeDebtors ?? 0, 0, ',', '.') }}</p>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Pelanggan tempo aktif</p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Overdue (30D+)</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">Rp {{ number_format($overdueTotal ?? 0, 0, ',', '.') }}</p>
            </div>
            <p class="font-label text-label-sm text-error">Butuh tindak lanjut</p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 h-full flex flex-col justify-between gap-2">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Recovery Rate</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">{{ number_format($recoveryRate ?? 0, 1, ',', '.') }}%</p>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Rasio cicilan masuk</p>
        </div>
    </section>

    <section aria-label="Receivables Oversight Ledger" class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">
        <header class="p-4 border-b border-outline-variant bg-surface-container-lowest flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="font-headline text-title-md text-on-surface">Receivables Oversight Ledger</h2>
                @if (($search ?? '') !== '')
                    <p class="mt-0.5 font-body text-body-sm text-on-surface-variant">Hasil pencarian: <strong>{{ $search }}</strong></p>
                @endif
            </div>
            <form method="GET" action="{{ route('receivables.index') }}" class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                <label for="status-filter-piutang" class="sr-only">Filter status piutang</label>
                <select id="status-filter-piutang" name="status" onchange="this.form.submit()"
                    class="h-9 rounded bg-surface-container-lowest border border-outline-variant px-3 font-label text-label-md text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="belum_lunas" {{ ($statusFilter ?? 'belum_lunas') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="lunas" {{ ($statusFilter ?? '') === 'lunas' ? 'selected' : '' }}>Sudah Lunas</option>
                    <option value="semua" {{ ($statusFilter ?? '') === 'semua' ? 'selected' : '' }}>Semua</option>
                </select>
                <div class="relative w-full sm:w-64">
                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                    <label for="piutang-search" class="sr-only">Cari invoice, customer, atau sales</label>
                    <input id="piutang-search" type="search" name="search" value="{{ $search ?? '' }}"
                        placeholder="Cari invoice, customer, sales..." autocomplete="off"
                        class="w-full h-9 rounded bg-surface-container-low border border-outline-variant pl-9 pr-4 py-1.5 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
                <button type="submit" class="inline-flex items-center gap-1 h-9 rounded bg-primary px-3 font-label text-label-md text-on-primary hover:bg-secondary transition-colors">
                    <span class="material-symbols-outlined text-[18px] text-primary-container">search</span>Cari
                </button>
                @if (($search ?? '') !== '' || ($statusFilter ?? 'belum_lunas') !== 'belum_lunas')
                    <a href="{{ route('receivables.index') }}" class="inline-flex items-center gap-1 h-9 rounded border border-outline-variant bg-surface-container-lowest px-3 font-label text-label-md text-on-surface-variant hover:text-on-surface transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>Reset
                    </a>
                @endif
            </form>
        </header>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th scope="col" class="px-1.5 py-3 pl-4 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No. Invoice</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Customer</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Sales</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tgl Order</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Due Date</th>
                        <th scope="col" class="px-1.5 py-3 text-center whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Remaining</th>
                        <th scope="col" class="px-1.5 py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Initial Debt</th>
                        <th scope="col" class="px-1.5 py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Paid</th>
                        <th scope="col" class="px-1.5 py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Balance</th>
                        <th scope="col" class="px-1.5 py-3 pr-4 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse($debts as $item)
                    @php
                    $totalPaid = max(0, (int) $item->total_belanja - (int) $item->sisa_piutang);
                    $today = \Illuminate\Support\Carbon::today();
                    $tglOrderDate = $item->created_at ? \Illuminate\Support\Carbon::parse($item->created_at) : null;
                    $dueDate = $item->jatuh_tempo ? \Illuminate\Support\Carbon::parse($item->jatuh_tempo) : null;
                    $diffDays = $dueDate ? $today->diffInDays($dueDate, false) : null;
                    @endphp
                    <tr class="hover:bg-surface-container-low transition-colors">
                        <td class="px-1.5 py-3 pl-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $item->no_invoice }}</td>
                        <td class="px-1.5 py-3 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $item->nama_pelanggan }}</td>
                        <td class="px-1.5 py-3 whitespace-nowrap font-body text-body-md font-normal text-on-surface-variant">{{ optional($item->sales)->nama_sales ?? '-' }}</td>
                        <td class="px-1.5 py-3 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $tglOrderDate ? $tglOrderDate->translatedFormat('d M Y') : '-' }}</td>
                        <td class="px-1.5 py-3 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $dueDate ? $dueDate->translatedFormat('d M Y') : '-' }}</td>
                        <td class="px-1.5 py-3 text-center whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                            @if (is_null($diffDays))
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-surface-container-high text-on-surface-variant font-label text-label-sm tabular-nums">No Due Date</span>
                            @elseif ($diffDays < 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-error-container text-on-error-container font-label text-label-sm tabular-nums">{{ abs($diffDays) }} Days Overdue</span>
                            @elseif ($diffDays === 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-warning-container text-on-warning-container font-label text-label-sm tabular-nums">Due Today</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-success-container text-on-success-container font-label text-label-sm tabular-nums">{{ $diffDays }} Days Left</span>
                            @endif
                        </td>
                        <td class="px-1.5 py-3 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format((int) $item->total_belanja, 0, ',', '.') }}</td>
                        <td class="px-1.5 py-3 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($totalPaid, 0, ',', '.') }}</td>
                        <td class="px-1.5 py-3 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format((int) $item->sisa_piutang, 0, ',', '.') }}</td>
                        <td class="px-1.5 py-3 pr-4 text-right whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                            <button type="button" class="inline-flex items-center justify-center px-2.5 py-1 rounded bg-primary text-on-primary hover:bg-secondary font-label text-label-sm whitespace-nowrap transition-colors" onclick="openReceivableModal({{ $item->id }})">Kelola</button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant" colspan="10">
                            <div class="flex flex-col items-center gap-1.5 opacity-60">
                                <span class="material-symbols-outlined text-3xl">account_balance_wallet</span>
                                <p>{{ ($search ?? '') !== '' ? 'Data piutang tidak ditemukan untuk pencarian tersebut.' : 'Belum ada nota tempo/piutang yang tercatat.' }}</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($debts->isNotEmpty())
                <tfoot class="border-t border-outline-variant bg-surface-container-low">
                    <tr>
                        <td colspan="6" class="px-1.5 py-3.5 pl-4 font-body text-body-md font-normal text-on-surface">Total (Sesuai Filter)</td>
                        <td class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($totalFilteredInitial, 0, ',', '.') }}</td>
                        <td class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($totalFilteredPaid, 0, ',', '.') }}</td>
                        <td class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($totalFilteredOutstanding, 0, ',', '.') }}</td>
                        <td class="px-1.5 py-3.5 pr-4 font-body text-body-md font-normal text-on-surface"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        @if(method_exists($debts, 'links'))
        <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-lowest flex flex-wrap items-center justify-between gap-4">
            <p class="font-body text-body-sm text-on-surface-variant tabular-nums">Menampilkan {{ $debts->firstItem() ?? 0 }} sampai {{ $debts->lastItem() ?? 0 }} dari {{ $debts->total() }} hasil</p>
            {{ $debts->links() }}
        </footer>
        @endif
    </section>
</div>
@endsection

@push('modals')
<!-- Modal Utama Detail Piutang -->
<div class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/40 backdrop-blur-sm"
    id="management-modal">
    <div
        class="w-full max-w-4xl bg-surface-container-lowest rounded-lg shadow-2xl overflow-hidden border border-outline-variant flex flex-col max-h-[90vh]">

        <!-- Modal Header -->
        <div
            class="px-4 py-3 border-b border-outline-variant flex justify-between items-center bg-surface-container-low/50">
            <div class="flex items-center gap-3">
                <div class="bg-primary/10 text-primary p-2 rounded-md flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">account_balance_wallet</span>
                </div>
                <div>
                    <h3 class="text-sm font-black text-on-surface">Kelola &amp; Detail Piutang</h3>
                    <p class="text-[11px] text-on-surface-variant font-medium mt-0.5" id="modal-invoice-title">Memuat
                        data nota...</p>
                </div>
            </div>
            <button
                class="w-8 h-8 flex items-center justify-center hover:bg-error/10 hover:text-error transition-colors rounded-full"
                type="button" onclick="closeReceivableModal()">
                <span class="material-symbols-outlined text-md">close</span>
            </button>
        </div>

        <!-- Modal Body Content (Scrollable) -->
        <div class="p-4 overflow-y-auto space-y-md flex-1 bg-surface-container-lowest">
            <!-- Card Balance Real-time -->
            <div class="bg-error/90 text-white p-4 rounded-md shadow-sm flex flex-col sm:flex-row justify-between sm:items-center gap-3 transition-colors duration-200"
                id="modal-balance-card">
                <div>
                    <p class="text-[10px] uppercase font-bold tracking-wider opacity-80 mb-1">Total Sisa Piutang Saat
                        Ini</p>
                    <h2 class="text-2xl font-black font-mono tracking-tight" id="modal-remaining-balance">Rp 0</h2>
                </div>
                <div class="bg-white/10 px-4 py-2 rounded-md border border-white/20 text-left sm:text-right shrink-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider opacity-80">Batas Jatuh Tempo</p>
                    <p class="text-sm font-bold mt-0.5" id="modal-due-date">-</p>
                </div>
            </div>

            <!-- Grid Layout Form & Riwayat -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-md">
                <!-- Sisi Kiri: Riwayat Pembayaran -->
                <div class="space-y-2 flex flex-col">
                    <h4
                        class="text-xs font-bold text-on-surface uppercase tracking-wider flex items-center gap-1.5 shrink-0">
                        <span class="material-symbols-outlined text-primary text-md">history</span>
                        <span>Riwayat Pembayaran Cicilan</span>
                    </h4>
                    <div
                        class="border border-outline-variant/70 rounded-md overflow-hidden bg-surface-container-low/20 flex-1 min-h-[200px]">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead
                                class="bg-surface-container-low border-b border-outline-variant text-on-surface-variant font-bold">
                                <tr>
                                    <th class="px-3 py-2 w-12 text-center font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                                    <th class="px-3 py-2 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tgl Bayar</th>
                                    <th class="px-3 py-2 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nominal</th>
                                    <th class="px-3 py-2 pl-4 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kasir</th>
                                            <th class="px-3 py-2 text-center font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/40" id="payment-history-body">
                                <tr>
                                            <td class="px-3 py-8 text-center opacity-60 font-body text-body-md font-normal text-on-surface-variant" colspan="5">
                                        Pilih nota untuk melihat riwayat.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sisi Kanan: Form Input Pembayaran Baru -->
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-on-surface uppercase tracking-wider flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-primary text-md">add_circle</span>
                        <span>Input Cicilan Baru</span>
                    </h4>
                    <form
                        class="bg-surface-container-low border border-outline-variant p-4 rounded-md space-y-md shadow-sm"
                        id="receivable-payment-form" method="POST" action="{{ route('receivables.store_payment') }}">
                        @csrf
                        <input type="hidden" name="penjualan_id" id="payment-penjualan-id" value="" />
                        <input type="hidden" name="nominal" id="nominal-unformatted-value" value="" />

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider"
                                id="payment-amount-label" for="new-payment-amount">Nominal Uang Masuk</label>
                            <div class="relative">
                                <span
                                    class="absolute left-4 top-1/2 -translate-y-1/2 font-black text-on-surface-variant text-base">Rp</span>
                                <input
                                    class="w-full pl-12 pr-4 py-2.5 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary font-black font-mono text-xl bg-white outline-none transition-all"
                                    id="new-payment-amount" placeholder="0" type="text" inputmode="numeric" autocomplete="off"
                                    required />
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider"
                                for="payment-date">Tanggal Bayar</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-md">calendar_today</span>
                                <input
                                    class="w-full pl-9 pr-4 py-2 bg-white border border-outline-variant rounded text-xs font-medium focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                                    id="payment-date" name="tgl_bayar" type="date" value="{{ now()->toDateString() }}"
                                    required />
                            </div>
                        </div>

                        <button
                            class="w-full bg-primary text-on-primary py-2.5 rounded text-xs font-bold flex items-center justify-center gap-2 transition-all hover:brightness-110 active:scale-[0.98] shadow-md mt-2"
                            type="submit">
                            <span class="material-symbols-outlined text-base">save</span>
                            <span>Simpan Cicilan</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-4 py-3 border-t border-outline-variant bg-surface-container-low/30 flex justify-end shrink-0">
            <button
                class="px-5 py-2 rounded border border-outline-variant text-on-surface-variant hover:bg-surface-container-high text-xs font-bold transition-colors"
                type="button" onclick="closeReceivableModal()">
                Tutup Detail
            </button>
        </div>
    </div>
</div>

<!-- Modal Tingkat Dua: Konfirmasi Eksekusi Pembayaran -->
<div class="fixed inset-0 z-[70] hidden items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
    id="confirm-payment-modal">
    <div
        class="w-full max-w-sm bg-surface-container-lowest rounded-lg border border-outline-variant shadow-2xl p-4 space-y-md text-xs">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-md bg-primary/10 text-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">payments</span>
            </div>
            <div>
                <h3 class="font-bold text-on-surface text-sm leading-tight">Konfirmasi Cicilan</h3>
                <p class="text-on-surface-variant mt-0.5">Validasi uang fisik sebelum ditulis ke ledger.</p>
            </div>
        </div>
        <p class="text-on-surface font-medium leading-relaxed" id="confirm-payment-text">Apakah Anda yakin nominal
            setoran cicilan sudah benar?</p>
        <div class="flex justify-end gap-2 pt-2 border-t border-outline-variant/60">
            <button
                class="px-3 py-1.5 rounded border border-outline-variant font-bold text-on-surface-variant hover:bg-surface-container-low transition-colors"
                type="button" onclick="hidePaymentConfirmModal()">Periksa Lagi</button>
            <button class="px-3 py-1.5 rounded bg-primary text-on-primary font-bold active:scale-95 transition-all"
                type="button" id="execute-payment-submit">Ya, Eksekusi</button>
        </div>
    </div>
    
</div>

<div id="edit-payment-modal" class="edit-payment-modal" aria-hidden="true">
    <div class="edit-payment-backdrop" onclick="closeEditPaymentModal()"></div>
    <div class="edit-payment-panel" role="dialog" aria-modal="true" aria-labelledby="edit-payment-title">
        <div class="edit-payment-header">
            <div>
                <h3 id="edit-payment-title">Edit Pembayaran Cicilan</h3>
                <p>Perbaiki nominal atau tanggal pembayaran.</p>
            </div>
            <button type="button" class="edit-payment-close" onclick="closeEditPaymentModal()" aria-label="Tutup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="edit-payment-form" method="POST">
            @csrf
            @method('PUT')
            <div class="edit-payment-body">
                <div class="edit-payment-field">
                    <label for="edit-payment-date">Tanggal Bayar</label>
                    <input id="edit-payment-date" name="tgl_bayar" type="date" required>
                </div>
                <div class="edit-payment-field">
                    <label for="edit-payment-amount">Nominal Pembayaran</label>
                    <div class="edit-payment-rupiah">
                        <span aria-hidden="true">Rp</span>
                        <input id="edit-payment-amount" type="text" inputmode="numeric" autocomplete="off" placeholder="0" required>
                    </div>
                    <input type="hidden" name="nominal" id="edit-payment-nominal-raw">
                </div>
            </div>
            <div class="edit-payment-actions">
                <button type="button" class="edit-payment-cancel" onclick="closeEditPaymentModal()">
                    Batal
                </button>
                <button type="submit" class="edit-payment-submit">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Pembayaran Cicilan: namespace CSS unik (cicilan-delete-*) -->
<div id="delete-payment-modal" class="cicilan-delete-modal" aria-hidden="true">
    <div class="cicilan-delete-backdrop" onclick="closeDeletePaymentModal()"></div>
    <div class="cicilan-delete-panel" role="alertdialog" aria-modal="true"
        aria-labelledby="cicilan-delete-title" aria-describedby="delete-payment-text">
        <div class="cicilan-delete-head">
            <div class="cicilan-delete-icon">
                <span class="material-symbols-outlined" aria-hidden="true">delete</span>
            </div>
            <div>
                <h3 id="cicilan-delete-title" class="cicilan-delete-title">Hapus Pembayaran Cicilan</h3>
                <p class="cicilan-delete-subtitle">Perbaikan input yang salah akan menghapus setoran ini.</p>
            </div>
        </div>
        <p class="cicilan-delete-message" id="delete-payment-text">Cicilan akan dihapus dan sisa piutang dihitung ulang.</p>
        <form id="delete-payment-form" method="POST">
            @csrf
            @method('DELETE')
            <div class="cicilan-delete-actions">
                <button type="button" class="cicilan-delete-cancel" onclick="closeDeletePaymentModal()">Batal</button>
                <button type="submit" class="cicilan-delete-confirm">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
@endpush

    @push('scripts')
    <script>
    let activeReceivableData = null;
    const managementModal = document.getElementById('management-modal');
    const paymentForm = document.getElementById('receivable-payment-form');
    const confirmPaymentModal = document.getElementById('confirm-payment-modal');
    const executePaymentSubmit = document.getElementById('execute-payment-submit');
    const newPaymentInput = document.getElementById('new-payment-amount');
    const unformattedInput = document.getElementById('nominal-unformatted-value');
    const editPaymentAmount = document.getElementById('edit-payment-amount');
    const editPaymentRaw = document.getElementById('edit-payment-nominal-raw');

    // Format Input Nominal Rupiah Otomatis saat diketik (20.000 / 3.000)
    function formatThousands(val) {
        const clean = val.replace(/[^0-9]/g, '');
        if (!clean) return '';
        return parseInt(clean, 10).toLocaleString('id-ID');
    }

    if (editPaymentAmount) {
        editPaymentAmount.addEventListener('input', function () {
            const cleanVal = this.value.replace(/[^0-9]/g, '');
            this.value = formatThousands(cleanVal);
            if (editPaymentRaw) editPaymentRaw.value = cleanVal;
        });
    }

    const editPaymentForm = document.getElementById('edit-payment-form');
    if (editPaymentForm) {
        editPaymentForm.addEventListener('submit', function () {
            const cleanVal = editPaymentAmount ? editPaymentAmount.value.replace(/[^0-9]/g, '') : '';
            if (editPaymentRaw) editPaymentRaw.value = cleanVal;
        });
    }

    if (newPaymentInput) {
        newPaymentInput.addEventListener('input', function() {
            const cleanVal = this.value.replace(/[^0-9]/g, '');
            this.value = formatThousands(cleanVal);
            if (unformattedInput) {
                unformattedInput.value = cleanVal;
            }
        });
    }

    function rupiah(value) {
        const numericValue = Number(value || 0);
        return 'Rp ' + numericValue.toLocaleString('id-ID');
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function openReceivableModal(id) {
        managementModal.classList.remove('hidden');
        managementModal.classList.add('flex');
        document.getElementById('modal-invoice-title').textContent = 'Memuat data nota...';
        document.getElementById('modal-remaining-balance').textContent = 'Rp 0';
        document.getElementById('modal-due-date').textContent = '-';
        document.getElementById('payment-history-body').innerHTML =
            '<tr><td class="px-3 py-8 text-center opacity-60 font-body text-body-md font-normal text-on-surface-variant" colspan="5">Memuat riwayat pembayaran...</td></tr>';
        document.getElementById('payment-penjualan-id').value = id;
        document.getElementById('new-payment-amount').value = '';
        if (unformattedInput) unformattedInput.value = '';

        fetch('/receivables/' + id, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Gagal mengambil detail piutang.');
                }
                return response.json();
            })
            .then(data => {
                activeReceivableData = data;
                document.getElementById('modal-invoice-title').textContent = data.no_invoice + ' - ' + data
                    .nama_pelanggan;
                document.getElementById('modal-remaining-balance').textContent = data.sisa_piutang_label;
                document.getElementById('modal-due-date').textContent = data.jatuh_tempo_label || '-';
                document.getElementById('payment-penjualan-id').value = data.id;

                const balanceCard = document.getElementById('modal-balance-card');
                balanceCard.classList.remove('bg-error/90', 'bg-emerald-600');
                balanceCard.classList.add(Number(data.sisa_piutang) <= 0 ? 'bg-emerald-600' : 'bg-error/90');

                const body = document.getElementById('payment-history-body');
                if (!data.payments || data.payments.length === 0) {
                    body.innerHTML =
                        '<tr><td class="px-3 py-8 text-center opacity-60 font-body text-body-md font-normal text-on-surface-variant" colspan="5">Belum ada cicilan masuk.</td></tr>';
                    return;
                }

                body.innerHTML = data.payments.map((payment, index) => `
                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                        <td class="px-3 py-2 w-12 text-center font-body text-body-md font-normal text-on-surface-variant">${index + 1}</td>
                        <td class="px-3 py-2 font-body text-body-md font-normal text-on-surface">${escapeHtml(payment.tgl_bayar_label)}</td>
                        <td class="px-3 py-2 text-right font-body text-body-md font-normal text-on-surface">${escapeHtml(payment.nominal_label)}</td>
                        <td class="px-3 py-2 pl-4 font-body text-body-md font-normal text-on-surface-variant">${escapeHtml(payment.penerima_kasir)}</td>
                        <td class="px-3 py-2 text-center font-body text-body-md font-normal text-on-surface">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-sm text-on-surface-variant hover:bg-primary/10 hover:text-primary"
                                    title="Edit pembayaran"
                                    data-payment-id="${payment.id}"
                                    data-payment-date="${escapeHtml(payment.tgl_bayar)}"
                                    data-payment-nominal="${Number(payment.nominal)}"
                                    onclick="editReceivablePayment(this)">
                                    <span class="material-symbols-outlined text-base">edit</span>
                                </button>
                                <button type="button"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-sm text-on-surface-variant hover:bg-error/10 hover:text-error"
                                    title="Hapus pembayaran"
                                    data-payment-id="${payment.id}"
                                    data-payment-label="${escapeHtml(payment.tgl_bayar_label + ' · ' + payment.nominal_label)}"
                                    onclick="openDeletePaymentModal(this)">
                                    <span class="material-symbols-outlined text-base">delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            })
            .catch(error => {
                document.getElementById('payment-history-body').innerHTML =
                    '<tr><td class="px-3 py-8 text-center font-body text-body-md font-normal text-on-surface" colspan="5">' + escapeHtml(error
                        .message) + '</td></tr>';
            });
    }

    function editReceivablePayment(button) {
        const modal = document.getElementById('edit-payment-modal');
        const form = document.getElementById('edit-payment-form');

        form.action = '/receivables/payments/' + button.dataset.paymentId;
        document.getElementById('edit-payment-date').value = button.dataset.paymentDate || '';

        const rawNominal = String(Number(button.dataset.paymentNominal || 0));
        if (editPaymentAmount) editPaymentAmount.value = formatThousands(rawNominal);
        if (editPaymentRaw) editPaymentRaw.value = rawNominal;

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('tb-modal-lock');
        document.getElementById('edit-payment-amount').focus();
    }

    function closeEditPaymentModal() {
        const modal = document.getElementById('edit-payment-modal');
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('tb-modal-lock');
    }

    function openDeletePaymentModal(button) {
        const modal = document.getElementById('delete-payment-modal');
        const form = document.getElementById('delete-payment-form');

        form.action = '/receivables/payments/' + button.dataset.paymentId;
        document.getElementById('delete-payment-text').textContent =
            'Hapus cicilan ' + button.dataset.paymentLabel + '? Sisa piutang akan dihitung ulang.';

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('tb-modal-lock');
    }

    function closeDeletePaymentModal() {
        const modal = document.getElementById('delete-payment-modal');
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('tb-modal-lock');
    }

    function closeReceivableModal() {
        managementModal.classList.add('hidden');
        managementModal.classList.remove('flex');
    }

    function showPaymentConfirmModal(message) {
        document.getElementById('confirm-payment-text').textContent = message;
        confirmPaymentModal.classList.remove('hidden');
        confirmPaymentModal.classList.add('flex');
    }

    function hidePaymentConfirmModal() {
        confirmPaymentModal.classList.add('hidden');
        confirmPaymentModal.classList.remove('flex');
    }

    paymentForm.addEventListener('submit', function(event) {
        event.preventDefault();
        
        const rawValue = newPaymentInput ? newPaymentInput.value.replace(/[^0-9]/g, '') : '';
        if (unformattedInput) unformattedInput.value = rawValue;
        
        const amount = Number(rawValue || 0);
        const remaining = Number(activeReceivableData ? activeReceivableData.sisa_piutang : 0);

        if (!activeReceivableData) {
            alert('Data nota belum selesai dimuat.');
            return;
        }

        if (amount <= 0) {
            alert('Silakan masukkan nominal pembayaran yang valid.');
            return;
        }

        if (amount > remaining) {
            alert('Nominal pembayaran melebihi sisa piutang.');
            return;
        }

        showPaymentConfirmModal('Apakah Anda yakin nominal setoran cicilan sebesar ' + rupiah(amount) +
            ' sudah dihitung benar secara fisik di laci kassa?');
    });

    executePaymentSubmit.addEventListener('click', function() {
        hidePaymentConfirmModal();
        paymentForm.submit();
    });
    </script>
    @endpush