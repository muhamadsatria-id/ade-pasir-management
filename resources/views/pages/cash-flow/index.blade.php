@extends('layouts.app')

@section('title', 'Cash Flow & Arus Kas Manajemen | TB Ade Pasir')

@section('content')
@php
    $rupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $bulanOptions = collect(range(0, 11))
        ->map(fn ($offset) => now()->startOfMonth()->subMonths($offset)->format('Y-m'))
        ->push($bulan)
        ->filter(fn ($value) => $value !== 'all' && preg_match('/^\d{4}-\d{2}$/', (string) $value))
        ->unique()
        ->sortDesc()
        ->values();

    $categoryLabels = [
        App\Models\CashFlow::TYPE_TOKO => 'Toko',
        App\Models\CashFlow::TYPE_MOBIL => 'Mobil',
        App\Models\CashFlow::TYPE_PAJAK => 'Pajak',
        App\Models\CashFlow::TYPE_BIAYA => 'Biaya Lainnya',
    ];

    $categoryClasses = [
        App\Models\CashFlow::TYPE_TOKO => 'bg-primary-container text-on-primary-container',
        App\Models\CashFlow::TYPE_MOBIL => 'bg-secondary-container text-on-secondary-container',
        App\Models\CashFlow::TYPE_PAJAK => 'bg-warning-container text-on-warning-container',
        App\Models\CashFlow::TYPE_BIAYA => 'bg-surface-container-high text-on-surface-variant',
    ];

    $summaryCards = [
        ['label' => 'Kas Masuk POS', 'value' => $rupiah($posKasMasuk), 'note' => 'Cicilan '.$rupiah($posCicilan).' · Penjualan tunai '.$rupiah($posPenjualan), 'class' => 'text-on-surface'],
        ['label' => 'Bayar Supplier POS', 'value' => $rupiah($posBayarSupplier), 'note' => 'Pembayaran pembelian pada periode ini', 'class' => 'text-on-surface'],
        ['label' => 'Total Pengeluaran Internal', 'value' => $rupiah($totalKeluarInternal), 'note' => 'Toko, mobil, pajak, dan biaya lainnya', 'class' => 'text-on-surface'],
        ['label' => 'Saldo Kas Bersih Periode', 'value' => $rupiah(abs($saldoBersihPeriode)), 'note' => $saldoBersihPeriode >= 0 ? 'Surplus periode ini' : 'Defisit periode ini', 'class' => $saldoBersihPeriode >= 0 ? 'text-success' : 'text-error'],
    ];

    $detailCards = [
        ['label' => 'Operasional Toko', 'value' => $rupiah($totalToko)],
        ['label' => 'Operasional Mobil', 'value' => $rupiah($totalMobil)],
        ['label' => 'Pajak', 'value' => $rupiah($totalPajak)],
        ['label' => 'Biaya Lainnya', 'value' => $rupiah($totalBiayaLainnya)],
    ];
@endphp

{{-- Page Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="font-headline text-headline-lg text-on-surface">Cash Flow & Arus Kas Manajemen</h1>
        <p class="font-body text-body-md text-on-surface-variant mt-0.5">Arus kas toko dan operasional mobil tergabung dengan kas masuk serta pembayaran supplier dari transaksi POS.</p>
    </div>
    <button
        type="button"
        class="inline-flex items-center gap-2 px-4 py-2 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-secondary transition-colors cursor-pointer"
        onclick="openCashModal()">
        <span class="material-symbols-outlined text-[18px] text-primary-container">add</span>
        <span>Catat Pengeluaran Kas</span>
    </button>
</div>

{{-- Ringkasan Arus Kas Terpadu --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach ($summaryCards as $card)
    <article class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 flex flex-col gap-1">
        <p class="font-label text-label-md text-on-surface-variant">{{ $card['label'] }}</p>
        <p class="font-mono text-headline-lg font-semibold tabular-nums {{ $card['class'] }}">{{ $card['value'] }}</p>
        <p class="font-body text-body-sm text-on-surface-variant">{{ $card['note'] }}</p>
    </article>
    @endforeach
</div>

{{-- Rincian Pengeluaran Internal --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach ($detailCards as $card)
    <article class="bg-surface-container-lowest border border-outline-variant rounded-md p-4 flex flex-col gap-1">
        <p class="font-label text-label-md text-on-surface-variant">{{ $card['label'] }}</p>
        <p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $card['value'] }}</p>
    </article>
    @endforeach
</div>

{{-- Laporan Cash Flow 3 Level --}}
@php
    $tokoCf = $tokoCashFlow ?? [];
    $mobilCf = $mobilCashFlow ?? [];
    $finalCf = $finalCashFlow ?? [];
    $tokoPengeluaran = $tokoCf['pengeluaran'] ?? [];
    $mobilPengeluaran = $mobilCf['pengeluaran'] ?? [];
    $mobilOperasional = $mobilPengeluaran['operasional_mobil'] ?? [];
    $mobilMaintenance = $mobilPengeluaran['maintenance_mobil'] ?? [];
    $finalGabungan = $finalCf['gabungan'] ?? [];
    $biayaUmumPajak = $finalCf['biaya_umum_pajak'] ?? ['total' => 0, 'items' => []];
@endphp
<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden" id="cashflow-levels">
    <div class="px-4 py-3 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-headline text-headline-md text-on-surface">Laporan Cash Flow 3 Level</h2>
            <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Ringkasan Toko, Mobil, dan Final Gabungan berdasarkan periode filter aktif.</p>
        </div>
        <div class="inline-flex p-1 bg-surface-container-high rounded gap-1">
            <button type="button" class="cf-level-tab px-3 py-1.5 rounded font-label text-label-md bg-primary text-on-primary" data-cf-tab="toko" onclick="switchCashFlowTab('toko')">Toko</button>
            <button type="button" class="cf-level-tab px-3 py-1.5 rounded font-label text-label-md text-on-surface-variant hover:bg-surface-container-highest" data-cf-tab="mobil" onclick="switchCashFlowTab('mobil')">Mobil</button>
            <button type="button" class="cf-level-tab px-3 py-1.5 rounded font-label text-label-md text-on-surface-variant hover:bg-surface-container-highest" data-cf-tab="final" onclick="switchCashFlowTab('final')">Final Gabungan</button>
        </div>
    </div>

    <div class="p-4 space-y-4" data-cf-panel="toko">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Kas Masuk Toko</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($tokoCf['kas_masuk'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Tunai {{ $rupiah($tokoCf['kas_masuk_tunai'] ?? 0) }} · Cicilan {{ $rupiah($tokoCf['kas_masuk_cicilan'] ?? 0) }}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Kotor Penjualan</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($tokoCf['laba_kotor_penjualan'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Net sales {{ $rupiah($tokoCf['net_sales'] ?? 0) }} · HPP {{ $rupiah($tokoCf['total_hpp'] ?? 0) }}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran Toko</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($tokoCf['total_pengeluaran_toko'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Tanpa operasional/maintenance mobil</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Bersih Cash Flow</p><p class="font-mono text-headline-md font-semibold tabular-nums {{ ($tokoCf['laba_bersih_cash_flow'] ?? 0) >= 0 ? 'text-success' : 'text-error' }}">{{ $rupiah($tokoCf['laba_bersih_cash_flow'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Kas masuk - pengeluaran toko</p></article>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="border border-outline-variant rounded-md overflow-hidden">
                <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Rincian Pengeluaran Toko</h3></div>
                <div class="divide-y divide-outline-variant">
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm text-on-surface">Restok barang (pembayaran supplier)</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($tokoPengeluaran['restok_barang_pembayaran_supplier'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm text-on-surface">Restok barang (manual cash flow)</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($tokoPengeluaran['restok_barang_manual_cashflow'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm text-on-surface">Salary karyawan</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($tokoPengeluaran['salary_karyawan'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm text-on-surface">Hutang</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($tokoPengeluaran['hutang'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm text-on-surface">Operasional toko</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($tokoPengeluaran['operasional_toko'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm text-on-surface">Biaya lainnya</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($tokoPengeluaran['biaya_lainnya'] ?? 0) }}</span></div>
                </div>
            </div>
            <div class="border border-outline-variant rounded-md overflow-hidden">
                <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Detail Operasional Toko</h3></div>
                <div class="max-h-[260px] overflow-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-surface-container-low"><tr class="border-b border-outline-variant"><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</th><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Sub Kategori</th><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Keterangan</th><th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nominal</th></tr></thead>
                        <tbody class="divide-y divide-outline-variant">
                            @forelse (($tokoPengeluaran['operasional_toko_items'] ?? []) as $item)
                            <tr><td class="px-4 py-3 font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ \Carbon\Carbon::parse($item['tanggal'])->format('d/m/Y') }}</td><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">{{ $item['sub_kategori'] ?: '-' }}</td><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface-variant">{{ $item['keterangan'] ?: '-' }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($item['nominal']) }}</td></tr>
                            @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center font-body text-body-md font-normal text-on-surface-variant">Belum ada item operasional toko.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="p-4 space-y-4 hidden" data-cf-panel="mobil">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Kas Masuk Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($mobilCf['kas_masuk'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Tunai {{ $rupiah($mobilCf['kas_masuk_tunai'] ?? 0) }} · Cicilan {{ $rupiah($mobilCf['kas_masuk_cicilan'] ?? 0) }}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Kotor Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($mobilCf['laba_kotor_mobil'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Net {{ $rupiah($mobilCf['net_sales'] ?? 0) }} · HPP {{ $rupiah($mobilCf['total_hpp'] ?? 0) }} · Ongkos {{ $rupiah($mobilCf['total_ongkos_mobil'] ?? 0) }}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($mobilCf['total_pengeluaran_mobil'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Operasional + maintenance</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Profit / Laba Bersih Mobil</p><p class="font-mono text-headline-md font-semibold tabular-nums {{ ($mobilCf['laba_bersih_cash_flow'] ?? 0) >= 0 ? 'text-success' : 'text-error' }}">{{ $rupiah($mobilCf['laba_bersih_cash_flow'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Profit mobil: {{ $rupiah($mobilCf['profit_mobil'] ?? 0) }}</p></article>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="border border-outline-variant rounded-md overflow-hidden">
                <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Rincian Operasional Armada</h3></div>
                <div class="divide-y divide-outline-variant">
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Uang solar</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($mobilOperasional['total_uang_solar'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Uang jalan</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($mobilOperasional['total_uang_jalan'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">Biaya tambahan</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($mobilOperasional['total_biaya_tambahan'] ?? 0) }}</span></div>
                    <div class="px-4 py-3 flex justify-between gap-4 font-label"><span>Total operasional</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($mobilOperasional['total'] ?? 0) }}</span></div>
                </div>
            </div>
            <div class="border border-outline-variant rounded-md overflow-hidden">
                <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Rekap Maintenance Mobil</h3></div>
                <div class="divide-y divide-outline-variant">
                    @foreach (['Ban','Oli','Cairan Rem','Cairan Coolant','Lainnya'] as $jenis)
                    <div class="px-4 py-3 flex justify-between gap-4"><span class="font-body text-body-sm">{{ $jenis }}</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah(($mobilMaintenance['by_jenis'][$jenis] ?? 0)) }}</span></div>
                    @endforeach
                    <div class="px-4 py-3 flex justify-between gap-4 font-label"><span>Total maintenance</span><span class="font-mono text-mono-sm tabular-nums">{{ $rupiah($mobilMaintenance['total'] ?? 0) }}</span></div>
                </div>
            </div>
        </div>
        <div class="border border-outline-variant rounded-md overflow-hidden">
            <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Detail Maintenance Mobil</h3></div>
            <div class="max-h-[260px] overflow-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 bg-surface-container-low"><tr class="border-b border-outline-variant"><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</th><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Jenis</th><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Armada</th><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Keterangan</th><th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nominal</th></tr></thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse (($mobilMaintenance['items'] ?? []) as $item)
                        <tr><td class="px-4 py-3 font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ \Carbon\Carbon::parse($item['tanggal'])->format('d/m/Y') }}</td><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">{{ $item['jenis_maintenance'] ?? '-' }}</td><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">{{ $item['nopol'] ?? '-' }}</td><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface-variant">{{ $item['keterangan'] ?: '-' }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($item['nominal'] ?? 0) }}</td></tr>
                        @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center font-body text-body-md font-normal text-on-surface-variant">Belum ada data maintenance mobil.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="p-4 space-y-4 hidden" data-cf-panel="final">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Kas Masuk</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_kas_masuk'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Toko {{ $rupiah($tokoCf['kas_masuk'] ?? 0) }} · Mobil {{ $rupiah($mobilCf['kas_masuk'] ?? 0) }}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Total Pengeluaran</p><p class="font-mono text-headline-md font-semibold tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_pengeluaran'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Toko {{ $rupiah($tokoCf['total_pengeluaran_toko'] ?? 0) }} · Mobil {{ $rupiah($mobilCf['total_pengeluaran_mobil'] ?? 0) }} · Umum/Pajak {{ $rupiah($biayaUmumPajak['total'] ?? 0) }}</p></article>
            <article class="bg-surface-container-low border border-outline-variant rounded-md p-4"><p class="font-label text-label-md text-on-surface-variant">Laba Bersih Cash Flow Final</p><p class="font-mono text-headline-md font-semibold tabular-nums {{ ($finalGabungan['laba_bersih_cash_flow_final'] ?? 0) >= 0 ? 'text-success' : 'text-error' }}">{{ $rupiah($finalGabungan['laba_bersih_cash_flow_final'] ?? 0) }}</p><p class="font-body text-body-sm text-on-surface-variant">Toko + Mobil (setelah biaya umum/pajak)</p></article>
        </div>
        <div class="border border-outline-variant rounded-md overflow-hidden">
            <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant"><h3 class="font-label text-label-lg text-on-surface">Perbandingan Toko vs Mobil vs Gabungan</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead><tr class="border-b border-outline-variant bg-surface-container-low"><th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Metrik</th><th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Toko</th><th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Mobil</th><th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Gabungan</th></tr></thead>
                    <tbody class="divide-y divide-outline-variant">
                        <tr><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">Omzet / Net Sales</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($tokoCf['net_sales'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($mobilCf['net_sales'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_omzet'] ?? 0) }}</td></tr>
                        <tr><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">Total HPP</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($tokoCf['total_hpp'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($mobilCf['total_hpp'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_hpp'] ?? 0) }}</td></tr>
                        <tr><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">Laba Kotor</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($tokoCf['laba_kotor_penjualan'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($mobilCf['laba_kotor_mobil'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_laba_kotor'] ?? 0) }}</td></tr>
                        <tr><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">Kas Masuk</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($tokoCf['kas_masuk'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($mobilCf['kas_masuk'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_kas_masuk'] ?? 0) }}</td></tr>
                        <tr><td class="px-4 py-3 font-body text-body-md font-normal text-on-surface">Pengeluaran</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($tokoCf['total_pengeluaran_toko'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($mobilCf['total_pengeluaran_mobil'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($finalGabungan['total_pengeluaran'] ?? 0) }}</td></tr>
                        <tr><td class="px-4 py-3 font-body text-body-md font-semibold text-on-surface">Laba Bersih Cash Flow</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($tokoCf['laba_bersih_cash_flow'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($mobilCf['laba_bersih_cash_flow'] ?? 0) }}</td><td class="px-4 py-3 text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($finalGabungan['laba_bersih_cash_flow_final'] ?? 0) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Main Container Card --}}
<div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden flex flex-col">

    {{-- Search & Filter Header --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('cash-flow.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <div class="relative w-full sm:w-72 shrink-0">
                <label for="search-cash" class="sr-only">Cari keterangan atau sumber arus kas</label>
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                <input
                    id="search-cash"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari keterangan atau sumber..."
                    type="search"
                    autocomplete="off"
                    class="block h-9 w-full rounded bg-surface-container-lowest border border-outline-variant pl-9 pr-3 font-body text-body-sm text-on-surface placeholder:text-on-surface-variant outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                >
            </div>
            <div class="shrink-0">
                <label for="tipe-cash" class="sr-only">Kategori</label>
                <select id="tipe-cash" name="tipe" class="block h-9 rounded bg-surface-container-lowest border border-outline-variant px-3 font-body text-body-sm text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="">Semua Kategori</option>
                    <option value="{{ App\Models\CashFlow::TYPE_TOKO }}" {{ $tipe === App\Models\CashFlow::TYPE_TOKO ? 'selected' : '' }}>Toko</option>
                    <option value="{{ App\Models\CashFlow::TYPE_MOBIL }}" {{ $tipe === App\Models\CashFlow::TYPE_MOBIL ? 'selected' : '' }}>Mobil</option>
                    <option value="{{ App\Models\CashFlow::TYPE_PAJAK }}" {{ $tipe === App\Models\CashFlow::TYPE_PAJAK ? 'selected' : '' }}>Pajak</option>
                    <option value="{{ App\Models\CashFlow::TYPE_BIAYA }}" {{ $tipe === App\Models\CashFlow::TYPE_BIAYA ? 'selected' : '' }}>Biaya Lainnya</option>
                </select>
            </div>
            <div class="shrink-0">
                <label for="bulan-cash" class="sr-only">Bulan</label>
                <select id="bulan-cash" name="bulan" class="block h-9 rounded bg-surface-container-lowest border border-outline-variant px-3 font-mono text-mono-sm tabular-nums text-on-surface outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="all" {{ $bulan === 'all' ? 'selected' : '' }}>Semua bulan</option>
                    @foreach ($bulanOptions as $option)
                    <option value="{{ $option }}" {{ $bulan === $option ? 'selected' : '' }}>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="h-9 px-4 rounded border border-outline-variant bg-surface-container-lowest text-on-surface-variant font-label text-label-md hover:bg-surface-container-high transition-colors cursor-pointer">Terapkan</button>
        </form>

        <p class="text-body-sm text-on-surface-variant ml-auto shrink-0 text-right">
            Total mutasi: <span class="font-mono text-on-surface">{{ $cashFlows->total() }}</span>
        </p>
    </div>

    {{-- Data Table --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full text-left border-collapse" id="cashFlowTable">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-low">
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Kategori</th>
                    <th scope="col" class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Sumber</th>
                    <th scope="col" class="px-4 py-3 min-w-[260px] font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Keterangan</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nominal</th>
                    <th scope="col" class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
                @forelse ($cashFlows as $cashFlow)
                @php
                    $detail = is_array($cashFlow->detail) ? $cashFlow->detail : [];
                    $isAuto = ! empty($detail['kode_trip']);
                @endphp
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-4 py-4 whitespace-nowrap font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $cashFlow->tanggal?->format('d/m/Y') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md font-label text-label-sm {{ $categoryClasses[$cashFlow->tipe] ?? 'bg-surface-container-high text-on-surface-variant' }}">
                            {{ $categoryLabels[$cashFlow->tipe] ?? $cashFlow->tipe }}
                        </span>
                    </td>
                    <td class="px-4 py-4 font-body text-body-md font-normal text-on-surface">{{ $cashFlow->sumber ?: '-' }}</td>
                    <td class="px-4 py-4">
                        <p class="font-body text-body-md font-normal text-on-surface">{{ $cashFlow->keterangan ?: '-' }}</p>
                        @if ($isAuto)
                        <p class="font-mono text-mono-sm font-medium text-on-surface-variant tabular-nums">
                            {{ $detail['nopol'] ?? '-' }} · {{ $detail['supir'] ?? '-' }} · {{ $detail['tujuan'] ?? '-' }}
                        </p>
                        <p class="font-mono text-mono-sm font-medium text-on-surface-variant tabular-nums">
                            Solar {{ $rupiah($detail['uang_solar'] ?? 0) }} · Jalan {{ $rupiah($detail['uang_jalan'] ?? 0) }} · Tambahan {{ $rupiah($detail['biaya_tambahan'] ?? 0) }}
                        </p>
                        @endif
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-right font-mono text-mono-sm font-medium tabular-nums text-on-surface">{{ $rupiah($cashFlow->nominal) }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-right">
                        <div class="flex items-center justify-end gap-2">
                            @if ($isAuto)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-surface-container-high text-on-surface-variant font-label text-label-sm">Auto dari Trip</span>
                            <button class="w-8 h-8 rounded-sm bg-surface-container-lowest text-on-surface-variant opacity-40 cursor-not-allowed inline-flex items-center justify-center" type="button" disabled title="Hapus melalui menu Operasional Mobil">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                            @else
                            <button class="w-8 h-8 rounded-sm bg-surface-container-lowest text-error hover:bg-error-container inline-flex items-center justify-center transition-colors cursor-pointer" type="button" title="Hapus Mutasi"
                                onclick="openCashDeleteConfirmation({{ $cashFlow->id }})">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center font-body text-body-md font-normal text-on-surface-variant">
                        Belum ada mutasi arus kas internal pada periode ini. Klik <strong>Catat Pengeluaran Kas</strong> untuk menambah mutasi manual.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Block --}}
    <footer class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
        <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $cashFlows->firstItem() ?? 0 }}–{{ $cashFlows->lastItem() ?? 0 }} dari {{ $cashFlows->total() }} mutasi
        </p>
        {{ $cashFlows->links() }}
    </footer>
</div>
@endsection

@push('modals')
<style id="cashflow-isolated-dialog-css">
    .cf-dlg-overlay {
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

    .cf-dlg-overlay.is-active {
        display: flex !important;
        opacity: 1 !important;
        pointer-events: auto !important;
    }

    .cf-dlg-box {
        width: 100%;
        max-width: 540px;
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

    .cf-dlg-box.is-sm {
        max-width: 400px;
    }

    .cf-dlg-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid var(--color-outline-variant, #e2e8f0);
        flex-shrink: 0;
    }

    .cf-dlg-head > div {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .cf-dlg-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.4;
    }

    .cf-dlg-close {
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

    .cf-dlg-form {
        display: flex;
        flex-direction: column;
        min-height: 0;
        margin: 0;
    }

    .cf-dlg-body {
        padding: 20px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .cf-dlg-body > p {
        margin: 0;
    }

    .cf-dlg-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .cf-dlg-span-2 {
        grid-column: span 2;
    }

    .cf-dlg-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    .cf-dlg-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
        margin: 0;
    }

    .cf-dlg-input,
    .cf-dlg-textarea {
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

    .cf-dlg-input {
        height: 40px;
    }

    .cf-dlg-textarea {
        min-height: 84px;
        resize: vertical;
    }

    .cf-dlg-input:focus,
    .cf-dlg-textarea:focus {
        border-color: var(--color-primary, #1d4ed8);
        box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14);
    }

    .cf-dlg-foot {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 20px;
        border-top: 1px solid var(--color-outline-variant, #e2e8f0);
        background-color: var(--color-surface-container-low, #f8fafc);
        flex-shrink: 0;
    }

    .cf-dlg-btn-cancel,
    .cf-dlg-btn-submit,
    .cf-dlg-btn-danger {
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

    .cf-dlg-btn-cancel {
        border: 1px solid var(--color-outline-variant, #cbd5e1);
        background-color: transparent;
    }

    .cf-dlg-btn-submit,
    .cf-dlg-btn-danger {
        padding: 0 18px;
        border: none;
    }

    .cf-dlg-btn-submit {
        background-color: var(--color-primary, #1d4ed8);
        color: var(--color-on-primary, #ffffff);
    }

    .cf-dlg-btn-danger {
        background-color: var(--color-error, #dc2626);
        color: #ffffff;
    }

    .cf-dlg-btn-cancel:disabled,
    .cf-dlg-btn-submit:disabled,
    .cf-dlg-btn-danger:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    @media (max-width: 540px) {
        .cf-dlg-grid-2 {
            grid-template-columns: 1fr;
        }

        .cf-dlg-span-2 {
            grid-column: auto;
        }
    }
</style>
{{-- Modal Catat Pengeluaran Kas Manual --}}
<div id="cf-dialog-form" class="cf-dlg-overlay">
    <div class="cf-dlg-box" role="dialog" aria-modal="true" aria-labelledby="cf-dialog-title">
        <div class="cf-dlg-head">
            <div>
                <span class="material-symbols-outlined">payments</span>
                <h3 class="cf-dlg-title" id="cf-dialog-title">Catat Pengeluaran Kas</h3>
            </div>
            <button class="cf-dlg-close" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="cashForm" method="POST" action="{{ route('cash-flow.store') }}" class="cf-dlg-form">
            @csrf

            <div class="cf-dlg-body">
                <div class="cf-dlg-grid-2">
                    <div class="cf-dlg-field">
                        <label class="cf-dlg-label" for="cash-tanggal">Tanggal</label>
                        <input name="tanggal" id="cash-tanggal" type="date" value="{{ now()->toDateString() }}" required class="cf-dlg-input" />
                    </div>
                    <div class="cf-dlg-field">
                        <label class="cf-dlg-label" for="cash-tipe">Tipe Arus Kas</label>
                        <select name="tipe" id="cash-tipe" required class="cf-dlg-input">
                            <option value="">Pilih tipe</option>
                            <option value="{{ App\Models\CashFlow::TYPE_TOKO }}">Toko</option>
                            <option value="{{ App\Models\CashFlow::TYPE_MOBIL }}">Mobil</option>
                            <option value="{{ App\Models\CashFlow::TYPE_PAJAK }}">Pajak</option>
                            <option value="{{ App\Models\CashFlow::TYPE_BIAYA }}">Biaya Lainnya</option>
                        </select>
                    </div>
                    <div class="cf-dlg-field">
                        <label class="cf-dlg-label" for="cash-kategori">Kategori</label>
                        <select name="kategori" id="cash-kategori" class="cf-dlg-input">
                            <option value="">Pilih kategori (opsional)</option>
                            <option value="{{ App\Models\CashFlow::CATEGORY_RESTOK_BARANG }}">Restok Barang</option>
                            <option value="{{ App\Models\CashFlow::CATEGORY_SALARY_KARYAWAN }}">Salary Karyawan</option>
                            <option value="{{ App\Models\CashFlow::CATEGORY_OPERASIONAL_TOKO }}">Operasional Toko</option>
                            <option value="{{ App\Models\CashFlow::CATEGORY_HUTANG }}">Hutang</option>
                            <option value="{{ App\Models\CashFlow::CATEGORY_LAINNYA }}">Lainnya</option>
                        </select>
                    </div>
                    <div class="cf-dlg-field">
                        <label class="cf-dlg-label" for="cash-sub-kategori">Sub Kategori</label>
                        <input name="sub_kategori" id="cash-sub-kategori" type="text" maxlength="100" placeholder="Contoh: Listrik, ATK, Konsumsi" class="cf-dlg-input" />
                    </div>
                    <div class="cf-dlg-field">
                        <label class="cf-dlg-label" for="cash-sumber">Sumber</label>
                        <input name="sumber" id="cash-sumber" type="text" maxlength="200" placeholder="Opsional" class="cf-dlg-input" />
                    </div>
                    <div class="cf-dlg-field">
                        <label class="cf-dlg-label" for="cash-nominal">Nominal</label>
                        <input name="nominal" id="cash-nominal" type="text" inputmode="numeric" placeholder="0" value="0" required class="cf-dlg-input js-rupiah-input" />
                    </div>
                    <div class="cf-dlg-field cf-dlg-span-2">
                        <label class="cf-dlg-label" for="cash-keterangan">Keterangan</label>
                        <textarea name="keterangan" id="cash-keterangan" rows="2" maxlength="500" placeholder="Opsional" class="cf-dlg-textarea"></textarea>
                    </div>
                </div>
            </div>

            <div class="cf-dlg-foot">
                <button type="button" class="cf-dlg-btn-cancel" onclick="hideAllModals()">Batal</button>
                <button type="submit" class="cf-dlg-btn-submit">
                    <span class="material-symbols-outlined">save</span>
                    <span>Simpan Mutasi</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Mutasi --}}
<div id="cf-dialog-hapus" class="cf-dlg-overlay">
    <div class="cf-dlg-box is-sm" role="dialog" aria-modal="true" aria-labelledby="cf-delete-title">
        <div class="cf-dlg-head">
            <h3 class="cf-dlg-title" id="cf-delete-title">Hapus Mutasi Kas</h3>
            <button class="cf-dlg-close" type="button" onclick="hideAllModals()" aria-label="Tutup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="cashDeleteForm" method="POST" action="" class="cf-dlg-form">
            @csrf
            @method('DELETE')
            <div class="cf-dlg-body">
                <p id="cashDeleteSummary">Mutasi dari operasional mobil tidak dapat dihapus langsung dari menu ini.</p>
            </div>
            <div class="cf-dlg-foot">
                <button type="button" class="cf-dlg-btn-cancel" onclick="hideAllModals()">Batal</button>
                <button type="submit" class="cf-dlg-btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const cashBaseUrl = @json(url('/cash-flow'));

function switchCashFlowTab(tab) {
    const tabs = ['toko', 'mobil', 'final'];
    const active = tabs.includes(tab) ? tab : 'toko';
    document.querySelectorAll('[data-cf-panel]').forEach((panel) => {
        panel.classList.toggle('hidden', panel.dataset.cfPanel !== active);
    });
    document.querySelectorAll('[data-cf-tab]').forEach((btn) => {
        const isActive = btn.dataset.cfTab === active;
        btn.classList.toggle('bg-primary', isActive);
        btn.classList.toggle('text-on-primary', isActive);
        btn.classList.toggle('text-on-surface-variant', !isActive);
        btn.classList.toggle('hover:bg-surface-container-highest', !isActive);
    });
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

function hideAllModals() {
    ['cf-dialog-form', 'cf-dialog-hapus'].forEach(function (id) {
        document.getElementById(id)?.classList.remove('is-active');
    });
    document.body.style.overflow = '';
}

function showModal(id) {
    hideAllModals();
    const dialog = document.getElementById(id);
    if (!dialog) return;
    dialog.classList.add('is-active');
    document.body.style.overflow = 'hidden';
}

window.openCashModal = function () {
    const form = document.getElementById('cashForm');
    form.reset();
    document.getElementById('cash-tanggal').value = '{{ now()->toDateString() }}';
    document.getElementById('cash-nominal').value = formatRupiahInput('0');
    showModal('cf-dialog-form');
    setTimeout(function () { document.getElementById('cash-tipe')?.focus(); }, 50);
};

window.openCashDeleteConfirmation = function (id) {
    document.getElementById('cashDeleteForm').action = `${cashBaseUrl}/${id}`;
    document.getElementById('cashDeleteSummary').textContent = `Hapus mutasi kas #${id}? Tindakan ini tidak dapat dibatalkan.`;
    showModal('cf-dialog-hapus');
};

['cf-dialog-form', 'cf-dialog-hapus'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('click', function (event) {
        if (event.target === this) hideAllModals();
    });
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
