@extends('layouts.app')

@section('title', 'Laporan Profitabilitas & Margin | TB Ade Pasir')

@section('content')
@php
    $activeQuery = request()->query();
    $selectedKategori = request('kategori_pelanggan', $kategoriPelanggan ?? 'all');
    $selectedMetode = request('metode_bayar', $metodeBayar ?? 'all');
    $selectedChannel = strtoupper((string) request('channel', $channel ?? 'ALL'));
    $sumOmset = 0;
    $sumModal = 0;
    $sumLaba = 0;
@endphp

<div class="flex flex-col gap-md w-full max-w-[1440px] mx-auto flex-1">
    <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline-lg text-on-surface">Laporan Profitabilitas &amp; Margin</h1>
            <p class="font-body text-body-sm text-on-surface-variant mt-0.5 text-pretty">Analisis historis read-only dari penjualan, modal, laba kotor, dan margin.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('reports.export_excel', $activeQuery) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded bg-primary text-on-primary hover:bg-secondary transition-colors">
                <span class="material-symbols-outlined text-[18px] text-primary-container" aria-hidden="true">table_view</span>
                <span class="font-label text-label-md whitespace-nowrap">Ekspor Excel</span>
            </a>
        </div>
    </section>

    @if (! ($databaseReady ?? true))
        <div class="bg-error-container border border-error/25 text-on-error-container rounded-md px-4 py-2.5 flex items-start gap-2 font-body text-body-sm">
            <span class="material-symbols-outlined text-lg mt-0.5">warning</span>
            <div>
                <p class="font-label text-label-md">Tabel transaksi belum lengkap.</p>
                <p class="font-body text-body-sm opacity-90 mt-0.5">Pastikan modul penjualan, detail penjualan, dan master barang sudah dimigrasikan dengan benar.</p>
            </div>
        </div>
    @endif

    <section aria-label="Filter Laporan Keuangan" class="bg-surface-container-lowest border border-outline-variant rounded-md p-md">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-md items-end">
            <div class="flex flex-col gap-1.5 min-w-0">
                <label for="start_date" class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Tanggal Mulai</label>
                <input id="start_date" name="start_date" value="{{ request('start_date', $startDate ?? $defaultStartDate) }}" type="date"
                    class="w-full h-10 rounded bg-surface-container-low border border-outline-variant px-3 font-body text-body-sm text-on-surface tabular-nums focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
            </div>
            <div class="flex flex-col gap-1.5 min-w-0">
                <label for="end_date" class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Tanggal Selesai</label>
                <input id="end_date" name="end_date" value="{{ request('end_date', $endDate ?? $defaultEndDate) }}" type="date"
                    class="w-full h-10 rounded bg-surface-container-low border border-outline-variant px-3 font-body text-body-sm text-on-surface tabular-nums focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
            </div>
            <div class="flex flex-col gap-1.5 min-w-0">
                <label for="kategori_pelanggan" class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Kategori Pelanggan</label>
                <select id="kategori_pelanggan" name="kategori_pelanggan"
                    class="w-full h-10 rounded bg-surface-container-low border border-outline-variant pl-3 pr-8 font-body text-body-sm text-on-surface focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="all" @selected($selectedKategori === 'all')>Semua Kategori</option>
                    <option value="user" @selected(strtolower($selectedKategori) === 'user')>User</option>
                    <option value="toko" @selected(strtolower($selectedKategori) === 'toko')>Toko</option>
                    <option value="sales" @selected(strtolower($selectedKategori) === 'sales')>Sales</option>
                </select>
            </div>
            <div class="flex flex-col gap-1.5 min-w-0">
                <label for="metode_bayar" class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Metode Bayar</label>
                <select id="metode_bayar" name="metode_bayar"
                    class="w-full h-10 rounded bg-surface-container-low border border-outline-variant pl-3 pr-8 font-body text-body-sm text-on-surface focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="all" @selected($selectedMetode === 'all')>Semua Metode</option>
                    <option value="cash" @selected(strtolower($selectedMetode) === 'cash')>Cash</option>
                    <option value="tempo" @selected(strtolower($selectedMetode) === 'tempo')>Tempo</option>
                </select>
            </div>
            <div class="flex flex-col gap-1.5 min-w-0">
                <label for="channel" class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Kanal Penjualan</label>
                <select id="channel" name="channel"
                    class="w-full h-10 rounded bg-surface-container-low border border-outline-variant pl-3 pr-8 font-body text-body-sm text-on-surface focus:bg-surface-container-lowest focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="ALL" @selected($selectedChannel === 'ALL')>Semua Kanal</option>
                    <option value="TOKO" @selected($selectedChannel === 'TOKO')>Toko</option>
                    <option value="MOBIL" @selected($selectedChannel === 'MOBIL')>Mobil</option>
                </select>
            </div>
            <button type="submit" class="w-full h-10 inline-flex items-center justify-center gap-1.5 rounded bg-primary px-4 text-on-primary hover:bg-secondary transition-colors">
                <span class="material-symbols-outlined text-[18px] text-primary-container" aria-hidden="true">filter_alt</span>
                <span class="font-label text-label-md">Terapkan</span>
            </button>
        </form>
    </section>

    <section aria-label="Ringkasan Profitabilitas" class="grid grid-cols-1 md:grid-cols-3 gap-md items-stretch">
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-md h-full flex items-center justify-between gap-4">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Total Omset</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">Rp {{ number_format((float) ($totalOmset ?? 0), 0, ',', '.') }}</p>
            </div>
            <span class="w-10 h-10 rounded bg-success-container text-on-success-container inline-flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">payments</span>
            </span>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-md h-full flex items-center justify-between gap-4">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Total Laba Kotor</p>
                <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">Rp {{ number_format((float) ($totalLabaKotor ?? 0), 0, ',', '.') }}</p>
            </div>
            <span class="w-10 h-10 rounded bg-success-container text-on-success-container inline-flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
            </span>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-md h-full flex items-center justify-between gap-4">
            <div>
                <p class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Average Margin %</p>
                <p class="font-headline text-headline-lg text-secondary tabular-nums mt-1">{{ number_format((float) ($averageMarginPercent ?? 0), 2, ',', '.') }}%</p>
            </div>
            <span class="w-10 h-10 rounded bg-secondary-container text-secondary inline-flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">percent</span>
            </span>
        </div>
    </section>

    <!-- <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
        <div class="bg-surface-container-lowest border border-outline-variant p-sm rounded-md shadow-sm flex items-center gap-3">
            <div class="w-8 h-8 bg-emerald-50 text-emerald-700 rounded-sm flex items-center justify-center shrink-0 border border-emerald-100">
                <span class="material-symbols-outlined text-md">check_circle</span>
            </div>
            <div>
                <p class="text-on-surface-variant font-bold text-[10px] uppercase tracking-wider">Total Lunas (CASH)</p>
                <h4 class="text-md font-bold text-emerald-700">Rp {{ number_format((float) ($totalLunas ?? 0), 0, ',', '.') }}</h4>
            </div>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant p-sm rounded-md shadow-sm flex items-center gap-3">
            <div class="w-8 h-8 bg-amber-50 text-amber-700 rounded-sm flex items-center justify-center shrink-0 border border-amber-100">
                <span class="material-symbols-outlined text-md">pending_actions</span>
            </div>
            <div>
                <p class="text-on-surface-variant font-bold text-[10px] uppercase tracking-wider">Total Hutang (TEMPO)</p>
                <h4 class="text-md font-bold text-amber-700">Rp {{ number_format((float) ($totalHutang ?? 0), 0, ',', '.') }}</h4>
            </div>
        </div>
    </div> -->

    <section aria-label="Laporan Keuangan 3 Level" class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden">
        <div class="px-4 py-3 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-headline text-title-md text-on-surface">Laporan Keuangan 3 Level</h2>
                <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Ringkasan Toko, Mobil, dan Final Gabungan sesuai rentang tanggal aktif.</p>
            </div>
            <div class="inline-flex p-1 bg-surface-container-high rounded gap-1">
                <button type="button" class="fin-tab px-3 py-1.5 rounded font-label text-label-md bg-primary text-on-primary" data-fin-tab="toko" onclick="switchFinTab('toko')">Toko</button>
                <button type="button" class="fin-tab px-3 py-1.5 rounded font-label text-label-md text-on-surface-variant" data-fin-tab="mobil" onclick="switchFinTab('mobil')">Mobil</button>
                <button type="button" class="fin-tab px-3 py-1.5 rounded font-label text-label-md text-on-surface-variant" data-fin-tab="final" onclick="switchFinTab('final')">Final Gabungan</button>
            </div>
        </div>
        <div id="fin-report-loading" class="px-4 py-8 text-center font-body text-body-sm text-on-surface-variant">Memuat ringkasan laporan...</div>
        <div id="fin-report-error" class="hidden px-4 py-6 text-center font-body text-body-sm text-error">Gagal memuat ringkasan laporan.</div>
        <div id="fin-panel-toko" class="hidden p-4 space-y-4"></div>
        <div id="fin-panel-mobil" class="hidden p-4 space-y-4"></div>
        <div id="fin-panel-final" class="hidden p-4 space-y-4"></div>
    </section>

    <section aria-label="Detail Profitabilitas Nota" class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">
        <header class="p-md border-b border-outline-variant bg-surface-container-low/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-md">
            <div>
                <h2 class="font-headline text-title-md text-on-surface">Detail Profitabilitas Nota</h2>
                <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Semua angka diambil dari histori transaksi secara otomatis (Audit-Mode).</p>
            </div>
            <span id="row-count-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-secondary-container text-secondary self-start sm:self-auto">
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">receipt_long</span>
                <span class="font-label text-label-sm tabular-nums">{{ $transactions->count() }} Nota</span>
            </span>
        </header>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse" id="reportTable">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th scope="col" class="px-1.5 py-3 text-center whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No. Invoice</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Pelanggan</th>
                        <th scope="col" class="px-1.5 py-3 text-center whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Segmen</th>
                        <th scope="col" class="px-1.5 py-3 whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Sales</th>
                        <th scope="col" class="px-1.5 py-3 text-center whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Metode &amp; Status</th>
                        <th scope="col" class="px-1.5 py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Total Penjualan</th>
                        <th scope="col" class="px-1.5 py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Total Modal Jual</th>
                        <th scope="col" class="px-1.5 py-3 text-right whitespace-nowrap font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Laba Keuntungan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant" id="finance-table-body">
                    @forelse($transactions as $key => $item)
                        @php
                            $rowOmset = (float) ($item->total_penjualan ?? 0);
                            $rowModal = (float) ($item->total_modal ?? 0);
                            $rowLaba = (float) ($item->laba_kotor ?? 0);
                            $rowMargin = $rowOmset > 0 ? ($rowLaba / $rowOmset) * 100 : 0;
                            $sumOmset += $rowOmset;
                            $sumModal += $rowModal;
                            $sumLaba += $rowLaba;
                        @endphp
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="px-1.5 py-3.5 text-center whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-1.5 py-3.5 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ $item->no_invoice }}</td>
                            <td class="px-1.5 py-3.5 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">{{ \Carbon\Carbon::parse($item->tgl_transaksi)->format('d M Y H:i') }}</td>
                            <td class="px-1.5 py-3.5 whitespace-nowrap font-body text-body-md font-normal text-on-surface">{{ $item->nama_pelanggan }}</td>
                            <td class="px-1.5 py-3.5 text-center whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-secondary-container text-secondary">
                                    <span class="font-label text-label-sm uppercase tracking-wider">{{ $item->tipe_pelanggan }}</span>
                                </span>
                            </td>
                            <td class="px-1.5 py-3.5 whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                @if(!empty($item->sales_id) || ($item->nama_sales ?? '-') !== '-')
                                    <span class="font-label text-label-md text-secondary">#{{ $item->sales_id ?? '-' }}</span>
                                    <span class="block font-body text-body-sm text-on-surface-variant">{{ $item->nama_sales ?? '-' }}</span>
                                @else
                                    <span class="font-body text-body-sm text-on-surface-variant">-</span>
                                @endif
                            </td>
                            <td class="px-1.5 py-3.5 text-center whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md {{ $item->metode_bayar === 'CASH' ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' }}">
                                    <span class="font-label text-label-sm uppercase tracking-wider">{{ $item->metode_bayar }}</span>
                                </span>

                                @if($item->metode_bayar === 'CASH' || (int)($item->sisa_piutang ?? 0) === 0)
                                    <span class="block font-label text-label-sm text-success mt-1 uppercase tracking-wider">Lunas</span>
                                @else
                                    <span class="block font-label text-label-sm text-error mt-1 uppercase tracking-wider">Utang</span>
                                    <span class="block font-mono text-mono-sm text-on-surface-variant mt-0.5">Bal: Rp {{ number_format((float)$item->sisa_piutang, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($rowOmset, 0, ',', '.') }}</td>
                            <td class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($rowModal, 0, ',', '.') }}</td>
                            <td class="px-1.5 py-3.5 text-right whitespace-nowrap font-body text-body-md font-normal text-on-surface">
                                <span class="font-headline text-label-lg {{ $rowLaba >= 0 ? 'text-secondary' : 'text-error' }}">Rp {{ number_format($rowLaba, 0, ',', '.') }}</span>
                                <span class="block font-body text-body-sm text-on-surface-variant font-mono mt-0.5">{{ number_format($rowMargin, 2, ',', '.') }}% Margin</span>
                            </td>
                        </tr>
                    @empty
                        <tr id="finance-empty-row">
                            <td colspan="10" class="px-md py-12 text-center font-body text-body-md font-normal text-on-surface">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span class="material-symbols-outlined text-4xl text-on-surface-variant">analytics</span>
                                    <p class="font-body text-body-sm text-on-surface-variant">Tidak ada data transaksi yang sesuai dengan filter laporan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t border-outline-variant bg-surface-container-low">
                        <td colspan="7" class="pl-md pr-1.5 py-3.5 font-body text-body-md font-normal text-on-surface">Total Halaman Ini</td>
                        <td id="total-sales-cell" class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($sumOmset, 0, ',', '.') }}</td>
                        <td id="total-cost-cell" class="px-1.5 py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($sumModal, 0, ',', '.') }}</td>
                        <td id="total-profit-cell" class="pl-1.5 pr-md py-3.5 text-right whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums">Rp {{ number_format($sumLaba, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    let activeReceivableData = null;
    const managementModal = document.getElementById('management-modal');
    const paymentForm = document.getElementById('receivable-payment-form');
    const confirmPaymentModal = document.getElementById('confirm-payment-modal');
    const executePaymentSubmit = document.getElementById('execute-payment-submit');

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
        if (!managementModal) return;
        managementModal.classList.remove('hidden');
        managementModal.classList.add('flex');
        document.getElementById('modal-invoice-title').textContent = 'Memuat data nota...';
        document.getElementById('modal-remaining-balance').textContent = 'Rp 0';
        document.getElementById('modal-due-date').textContent = '-';
        document.getElementById('payment-history-body').innerHTML = '<tr><td class="px-3 py-8 text-center opacity-60 font-body text-body-md font-normal text-on-surface-variant" colspan="4">Memuat riwayat pembayaran...</td></tr>';
        document.getElementById('payment-penjualan-id').value = id;
        document.getElementById('new-payment-amount').value = '';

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
                document.getElementById('modal-invoice-title').textContent = data.no_invoice + ' - ' + data.nama_pelanggan;
                document.getElementById('modal-remaining-balance').textContent = data.sisa_piutang_label;
                document.getElementById('modal-due-date').textContent = data.jatuh_tempo_label || '-';
                document.getElementById('payment-penjualan-id').value = data.id;
                
                const balanceCard = document.getElementById('modal-balance-card');
                if (balanceCard) {
                    balanceCard.classList.remove('bg-error/90', 'bg-emerald-600');
                    balanceCard.classList.add(Number(data.sisa_piutang) <= 0 ? 'bg-emerald-600' : 'bg-error/90');
                }

                const body = document.getElementById('payment-history-body');
                if (!data.payments || data.payments.length === 0) {
                    body.innerHTML = '<tr><td class="px-3 py-8 text-center opacity-60 font-body text-body-md font-normal text-on-surface-variant" colspan="4">Belum ada cicilan masuk.</td></tr>';
                    return;
                }

                body.innerHTML = data.payments.map((payment, index) => `
                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                        <td class="px-3 py-2 w-12 text-center font-body text-body-md font-normal text-on-surface-variant">${index + 1}</td>
                        <td class="px-3 py-2 font-body text-body-md font-normal text-on-surface">${escapeHtml(payment.tgl_bayar_label)}</td>
                        <td class="px-3 py-2 text-right font-body text-body-md font-normal text-on-surface">${escapeHtml(payment.nominal_label)}</td>
                        <td class="px-3 py-2 pl-4 font-body text-body-md font-normal text-on-surface-variant">${escapeHtml(payment.penerima_kasir)}</td>
                    </tr>
                `).join('');
            })
            .catch(error => {
                document.getElementById('payment-history-body').innerHTML = '<tr><td class="px-3 py-8 text-center font-body text-body-md font-normal text-on-surface" colspan="4">' + escapeHtml(error.message) + '</td></tr>';
            });
    }

    function closeReceivableModal() {
        if (!managementModal) return;
        managementModal.classList.add('hidden');
        managementModal.classList.remove('flex');
    }

    function showPaymentConfirmModal(message) {
        if (!confirmPaymentModal) return;
        document.getElementById('confirm-payment-text').textContent = message;
        confirmPaymentModal.classList.remove('hidden');
        confirmPaymentModal.classList.add('flex');
    }

    function hidePaymentConfirmModal() {
        if (!confirmPaymentModal) return;
        confirmPaymentModal.classList.add('hidden');
        confirmPaymentModal.classList.remove('flex');
    }

    if (paymentForm) {
        paymentForm.addEventListener('submit', function(event) {
            event.preventDefault();
            const amount = Number(document.getElementById('new-payment-amount').value || 0);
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

            showPaymentConfirmModal('Apakah Anda yakin nominal setoran cicilan sebesar ' + rupiah(amount) + ' sudah dihitung benar secara fisik di laci kassa?');
        });
    }

    if (executePaymentSubmit) {
        executePaymentSubmit.addEventListener('click', function() {
            hidePaymentConfirmModal();
            paymentForm.submit();
        });
    }

    const finStart = @json($startDate ?? $defaultStartDate);
    const finEnd = @json($endDate ?? $defaultEndDate);
    const finUrl = @json(route('reports.financial-summary'));

    function rupiah(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    function switchFinTab(tab) {
        ['toko', 'mobil', 'final'].forEach((name) => {
            const panel = document.getElementById('fin-panel-' + name);
            const btn = document.querySelector('[data-fin-tab="' + name + '"]');
            if (panel) panel.classList.toggle('hidden', name !== tab);
            if (btn) {
                btn.classList.toggle('bg-primary', name === tab);
                btn.classList.toggle('text-on-primary', name === tab);
                btn.classList.toggle('text-on-surface-variant', name !== tab);
            }
        });
    }

    function renderToko(data) {
        const p = data.pengeluaran || {};
        const items = (p.operasional_toko_items || []).map((i) => `
            <tr><td class="px-3 py-2 font-mono text-mono-sm tabular-nums">${(i.tanggal || '').toString().slice(0,10)}</td><td class="px-3 py-2 font-body text-body-sm">${i.sub_kategori || '-'}</td><td class="px-3 py-2 font-body text-body-sm">${i.keterangan || '-'}</td><td class="px-3 py-2 text-right font-mono text-mono-sm tabular-nums">${rupiah(i.nominal)}</td></tr>
        `).join('') || '<tr><td colspan="4" class="px-3 py-6 text-center font-body text-body-sm text-on-surface-variant">Belum ada item operasional toko.</td></tr>';
        return `
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Kas Masuk</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.kas_masuk)}</p><p class="font-body text-body-sm text-on-surface-variant">Tunai ${rupiah(data.kas_masuk_tunai)} · Cicilan ${rupiah(data.kas_masuk_cicilan)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Kotor Penjualan</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.laba_kotor_penjualan)}</p><p class="font-body text-body-sm text-on-surface-variant">Net ${rupiah(data.net_sales)} · HPP ${rupiah(data.total_hpp)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.total_pengeluaran_toko)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Bersih Cash Flow</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.laba_bersih_cash_flow)}</p></article>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="border border-outline-variant rounded-md overflow-hidden"><div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Rincian Pengeluaran Toko</h3></div><div class="divide-y divide-outline-variant">
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Restok barang (pembayaran supplier)</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(p.restok_barang_pembayaran_supplier)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Restok barang (manual)</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(p.restok_barang_manual_cashflow)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Salary karyawan</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(p.salary_karyawan)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Hutang</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(p.hutang)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Operasional toko</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(p.operasional_toko)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Biaya lainnya</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(p.biaya_lainnya)}</span></div>
            </div></div>
            <div class="border border-outline-variant rounded-md overflow-hidden"><div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Detail Operasional Toko</h3></div><div class="max-h-[260px] overflow-auto"><table class="w-full text-left border-collapse"><thead class="sticky top-0 bg-surface-container-low"><tr class="border-b border-outline-variant"><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Tanggal</th><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Sub Kategori</th><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Keterangan</th><th class="px-3 py-2 text-right font-label text-label-sm text-on-surface-variant">Nominal</th></tr></thead><tbody class="divide-y divide-outline-variant">${items}</tbody></table></div></div>
        </div>`;
    }

    function renderMobil(data) {
        const p = data.pengeluaran || {};
        const op = p.operasional_mobil || {};
        const mt = p.maintenance_mobil || {};
        const byJenis = mt.by_jenis || {};
        const mItems = (mt.items || []).map((i) => `
            <tr><td class="px-3 py-2 font-mono text-mono-sm tabular-nums">${(i.tanggal || '').toString().slice(0,10)}</td><td class="px-3 py-2 font-body text-body-sm">${i.jenis_maintenance || '-'}</td><td class="px-3 py-2 font-body text-body-sm">${i.nopol || '-'}</td><td class="px-3 py-2 font-body text-body-sm">${i.keterangan || '-'}</td><td class="px-3 py-2 text-right font-mono text-mono-sm tabular-nums">${rupiah(i.nominal)}</td></tr>
        `).join('') || '<tr><td colspan="5" class="px-3 py-6 text-center font-body text-body-sm text-on-surface-variant">Belum ada data maintenance mobil.</td></tr>';
        return `
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Kas Masuk</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.kas_masuk)}</p><p class="font-body text-body-sm text-on-surface-variant">Tunai ${rupiah(data.kas_masuk_tunai)} · Cicilan ${rupiah(data.kas_masuk_cicilan)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Kotor Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.laba_kotor_mobil)}</p><p class="font-body text-body-sm text-on-surface-variant">Net ${rupiah(data.net_sales)} · HPP ${rupiah(data.total_hpp)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.total_pengeluaran_mobil)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Bersih / Profit Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(data.laba_bersih_cash_flow)}</p><p class="font-body text-body-sm text-on-surface-variant">Profit mobil: ${rupiah(data.profit_mobil)}</p></article>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="border border-outline-variant rounded-md overflow-hidden"><div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Rincian Operasional Armada</h3></div><div class="divide-y divide-outline-variant">
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Uang solar</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(op.total_uang_solar)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Uang jalan</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(op.total_uang_jalan)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Biaya tambahan</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(op.total_biaya_tambahan)}</span></div>
                <div class="px-4 py-3 flex justify-between gap-4 font-label"><span>Total operasional</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(op.total)}</span></div>
            </div></div>
            <div class="border border-outline-variant rounded-md overflow-hidden"><div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Rekap Maintenance Mobil</h3></div><div class="divide-y divide-outline-variant">
                ${['Ban','Oli','Cairan Rem','Cairan Coolant','Lainnya'].map((k) => `<div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">${k}</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(byJenis[k] || 0)}</span></div>`).join('')}
                <div class="px-4 py-3 flex justify-between gap-4 font-label"><span>Total maintenance</span><span class="font-mono text-mono-sm tabular-nums">${rupiah(mt.total)}</span></div>
            </div></div>
        </div>
        <div class="border border-outline-variant rounded-md overflow-hidden"><div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Detail Maintenance Mobil</h3></div><div class="max-h-[260px] overflow-auto"><table class="w-full text-left border-collapse"><thead class="sticky top-0 bg-surface-container-low"><tr class="border-b border-outline-variant"><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Tanggal</th><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Jenis</th><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Armada</th><th class="px-3 py-2 font-label text-label-sm text-on-surface-variant">Keterangan</th><th class="px-3 py-2 text-right font-label text-label-sm text-on-surface-variant">Nominal</th></tr></thead><tbody class="divide-y divide-outline-variant">${mItems}</tbody></table></div></div>`;
    }

    function renderFinal(data) {
        const g = data.gabungan || {};
        const toko = data.toko || {};
        const mobil = data.mobil || {};
        const umum = data.biaya_umum_pajak || {};
        return `
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Kas Masuk</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(g.total_kas_masuk)}</p><p class="font-body text-body-sm text-on-surface-variant">Toko ${rupiah(toko.kas_masuk)} · Mobil ${rupiah(mobil.kas_masuk)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(g.total_pengeluaran)}</p><p class="font-body text-body-sm text-on-surface-variant">Umum/Pajak ${rupiah(umum.total)}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Bersih Cash Flow Final</p><p class="font-mono text-headline-md font-semibold tabular-nums">${rupiah(g.laba_bersih_cash_flow_final)}</p></article>
        </div>
        <div class="border border-outline-variant rounded-md overflow-hidden"><div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Perbandingan Toko vs Mobil vs Gabungan</h3></div><div class="overflow-x-auto"><table class="w-full text-left border-collapse"><thead><tr class="border-b border-outline-variant bg-surface-container-low"><th class="px-4 py-3 font-label text-label-sm text-on-surface-variant">Metrik</th><th class="px-4 py-3 text-right font-label text-label-sm text-on-surface-variant">Toko</th><th class="px-4 py-3 text-right font-label text-label-sm text-on-surface-variant">Mobil</th><th class="px-4 py-3 text-right font-label text-label-sm text-on-surface-variant">Gabungan</th></tr></thead><tbody class="divide-y divide-outline-variant">
            <tr><td class="px-4 py-3 font-body text-body-sm">Omzet / Net Sales</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(toko.net_sales)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(mobil.net_sales)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(g.total_omzet)}</td></tr>
            <tr><td class="px-4 py-3 font-body text-body-sm">Total HPP</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(toko.total_hpp)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(mobil.total_hpp)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(g.total_hpp)}</td></tr>
            <tr><td class="px-4 py-3 font-body text-body-sm">Laba Kotor</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(toko.laba_kotor_penjualan)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(mobil.laba_kotor_mobil)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(g.total_laba_kotor)}</td></tr>
            <tr><td class="px-4 py-3 font-body text-body-sm">Kas Masuk</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(toko.kas_masuk)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(mobil.kas_masuk)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(g.total_kas_masuk)}</td></tr>
            <tr><td class="px-4 py-3 font-body text-body-sm">Pengeluaran</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(toko.total_pengeluaran_toko)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(mobil.total_pengeluaran_mobil)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums">${rupiah(g.total_pengeluaran)}</td></tr>
            <tr><td class="px-4 py-3 font-body text-body-sm font-semibold">Laba Bersih Cash Flow</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums font-semibold">${rupiah(toko.laba_bersih_cash_flow)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums font-semibold">${rupiah(mobil.laba_bersih_cash_flow)}</td><td class="px-4 py-3 text-right font-mono text-mono-sm tabular-nums font-semibold">${rupiah(g.laba_bersih_cash_flow_final)}</td></tr>
        </tbody></table></div></div>`;
    }

    async function loadFinancialSummary() {
        const loading = document.getElementById('fin-report-loading');
        const error = document.getElementById('fin-report-error');
        try {
            const url = new URL(finUrl, window.location.origin);
            url.searchParams.set('start_date', finStart);
            url.searchParams.set('end_date', finEnd);
            url.searchParams.set('level', 'all');
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!json.success) throw new Error('failed');
            const data = json.data || {};
            document.getElementById('fin-panel-toko').innerHTML = renderToko(data.toko || {});
            document.getElementById('fin-panel-mobil').innerHTML = renderMobil(data.mobil || {});
            document.getElementById('fin-panel-final').innerHTML = renderFinal(data.final || {});
            if (loading) loading.classList.add('hidden');
            if (error) error.classList.add('hidden');
            switchFinTab('toko');
        } catch (e) {
            if (loading) loading.classList.add('hidden');
            if (error) error.classList.remove('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', loadFinancialSummary);
</script>
@endpush