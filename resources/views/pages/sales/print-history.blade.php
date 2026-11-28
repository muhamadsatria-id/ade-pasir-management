@extends('layouts.app')

@section('title', 'History Print | Toko Bangunan 39')

@section('content')
<div class="space-y-lg flex-1">
    <div class="flex flex-col gap-md border-b border-outline-variant/60 pb-md sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="tb-page-title">History Print</h2>
            <p class="tb-page-subtitle mt-1">Riwayat seluruh dokumen transaksi yang pernah dicetak.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('sales.print_history') }}"
        class="flex flex-col gap-sm rounded-md border border-outline-variant bg-surface-container-lowest p-md lg:flex-row lg:items-end">
        <div class="flex-1">
            <label class="mb-1 block text-[11px] font-bold uppercase text-on-surface-variant">Cari</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Invoice, toko, dokumen, atau pengguna..."
                class="h-10 w-full rounded border border-outline-variant bg-white px-3 text-sm outline-none focus:border-primary">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-bold uppercase text-on-surface-variant">Dari</label>
            <input type="date" name="date_from" value="{{ $dateFrom }}"
                class="h-10 rounded border border-outline-variant bg-white px-3 text-sm outline-none focus:border-primary">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-bold uppercase text-on-surface-variant">Sampai</label>
            <input type="date" name="date_to" value="{{ $dateTo }}"
                class="h-10 rounded border border-outline-variant bg-white px-3 text-sm outline-none focus:border-primary">
        </div>
        <button type="submit"
            class="h-10 rounded bg-primary px-5 text-xs font-bold text-on-primary hover:brightness-110">
            Terapkan
        </button>
    </form>

    <div class="overflow-hidden rounded-md border border-outline-variant bg-surface-container-lowest shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low text-on-surface-variant">
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Waktu Cetak</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No. Invoice</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama Toko</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Jenis Dokumen</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Printer</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Dicetak Oleh</th>
                        <th class="px-4 py-3 text-center font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60">
                    @forelse($printHistory as $history)
                        <tr class="hover:bg-surface-container-low/40">
                            <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface-variant">
                                {{ \Illuminate\Support\Carbon::parse($history->created_at)->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-mono-sm font-medium tabular-nums">
                                @if($history->penjualan_id)
                                    <a href="{{ route('sales.show', $history->penjualan_id) }}" class="hover:underline">
                                        {{ $history->no_invoice }}
                                    </a>
                                @else
                                    {{ $history->no_invoice }}
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface">{{ $history->nama_pelanggan ?: '-' }}</td>
                            <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface">{{ $history->jenis_dokumen }}</td>
                            <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface-variant">{{ $history->printer_name ?: '-' }}</td>
                            <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface">{{ $history->printed_by ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-center font-body text-body-md font-normal text-on-surface">
                                <span class="rounded-md bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-800">
                                    {{ $history->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center font-body text-body-md font-normal text-on-surface-variant">
                                Belum ada riwayat cetak pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-outline-variant px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <p class="font-body text-body-sm text-on-surface-variant tabular-nums">Menampilkan {{ $printHistory->firstItem() ?? 0 }}–{{ $printHistory->lastItem() ?? 0 }} dari {{ $printHistory->total() }} riwayat cetak</p>
            @if($printHistory->hasPages())
                {{ $printHistory->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
