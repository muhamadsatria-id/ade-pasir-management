@extends('layouts.app')

@section('title', 'Detail Data Tagihan ' . $tagihan->no_do . ' | Toko Bangunan 39')

@section('content')
<div class="space-y-lg flex-1">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-md border-b border-outline-variant/60 pb-md">
        <div>
            <!-- <div class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
                <a href="{{ route('data-tagihan.index') }}" class="hover:text-primary transition-colors">Data Tagihan Sales</a>
                <span>/</span>
                <span class="text-on-surface font-bold">{{ $tagihan->no_do }}</span>
            </div> -->
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('data-tagihan.index') }}"
                    class="inline-flex items-center gap-2 text-xs font-bold text-on-surface-variant hover:text-primary transition-colors">
                    <span class="material-symbols-outlined text-lg">arrow_back</span>
                    <span>Kembali ke Data Tagihan Sales</span>
                </a>
            </div>

            <h2 class="tb-page-title">Detail Dokumen Tagihan</h2>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('data-tagihan.print', ['id' => $tagihan->id, 'sort' => $sortOrder]) }}" target="_blank" class="flex items-center gap-1.5 border border-outline-variant bg-surface-container-lowest px-4 py-2 rounded text-on-surface-variant hover:bg-surface-container-low text-xs font-bold transition-colors">
                <span class="material-symbols-outlined text-md">print</span>
                <span>Cetak Lembaran Sales</span>
            </a>
            <form method="GET" action="{{ route('data-tagihan.print', $tagihan->id) }}" target="_blank" class="flex items-center gap-1.5">
                <input type="hidden" name="sort" value="{{ $sortOrder }}">
                <select name="toko"
                    class="h-9 rounded border border-outline-variant bg-surface-container-lowest px-3 text-xs font-semibold text-on-surface outline-none focus:border-primary"
                    aria-label="Pilih toko untuk dicetak">
                    <option value="" disabled selected>-- Pilih Toko --</option>
                    @foreach($detailGroups as $namaToko => $details)
                    @php
                    $namaTokoDisplay = $details->first()?->nama_toko ?: $namaToko;
                    @endphp
                    <option value="{{ $namaTokoDisplay }}">{{ $namaTokoDisplay }}</option>
                    @endforeach
                </select>
                <button type="submit"
                    class="flex h-9 items-center gap-1.5 rounded border border-primary/30 bg-primary/5 px-3 text-xs font-bold text-primary hover:bg-primary/10">
                    <span class="material-symbols-outlined text-md">print</span>
                    <span>Cetak Toko</span>
                </button>
            </form>
            @if($tagihan->status === 'DIBAWA')
            <a href="{{ route('data-tagihan.settle', $tagihan->id) }}" class="flex items-center gap-1.5 bg-emerald-600 text-white px-4 py-2 rounded text-xs font-bold hover:bg-emerald-700 shadow-sm transition-all">
                <span class="material-symbols-outlined text-md">payments</span>
                <span>Input Setoran</span>
            </a>
            @endif
        </div>
    </div>

    <!-- Card Summary Header -->
    <div class="bg-surface-container-lowest border border-outline-variant p-md rounded-md shadow-sm">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-md">
            <div>
                <p class="text-on-surface-variant font-bold text-[11px] uppercase tracking-wider">No. DO Tagihan</p>
                <h3 class="text-base font-black text-primary font-mono mt-1">{{ $tagihan->no_do }}</h3>
            </div>
            <div>
                <p class="text-on-surface-variant font-bold text-[11px] uppercase tracking-wider">Tanggal Penagihan</p>
                <h3 class="text-base font-bold text-on-surface mt-1">{{ optional($tagihan->tgl_dt)->translatedFormat('d F Y') }}</h3>
            </div>
            <div>
                <p class="text-on-surface-variant font-bold text-[11px] uppercase tracking-wider">Salesman Bertugas</p>
                <h3 class="text-base font-bold text-on-surface mt-1">{{ $tagihan->salesman_name }}</h3>
            </div>
            <div>
                <p class="text-on-surface-variant font-bold text-[11px] uppercase tracking-wider">Status Dokumen</p>
                <div class="mt-1">
                    @if($tagihan->status === 'SELESAI')
                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">
                        SELESAI DISETORKAN
                    </span>
                    @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">
                        DIBAWA SALES
                    </span>
                    @endif
                </div>
            </div>
        </div>

        @if($tagihan->catatan)
        <div class="mt-md pt-md border-t border-outline-variant/60 text-xs text-on-surface-variant">
            <strong class="text-on-surface">Catatan:</strong> {{ $tagihan->catatan }}
        </div>
        @endif
    </div>

    <!-- Panel Tabel Details -->
    <div class="bg-surface-container-lowest border border-outline-variant rounded-md overflow-hidden shadow-sm">

        <div class="px-4 py-3 border-b border-outline-variant bg-surface-container-low/40 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3">

            <h4 class="text-sm font-black text-on-surface tracking-tight min-w-0 flex-1 leading-snug">
                Daftar Piutang Toko Yang Dibawa
            </h4>

            <select
                onchange="window.location.href='{{ route('data-tagihan.show', $tagihan->id) }}?sort='+this.value"
                class="h-9 w-auto min-w-[125px] shrink-0 rounded border border-slate-200 bg-white px-3 text-body-md font-semibold text-on-surface outline-none focus:border-primary">

                <option value="lama_ke_baru" @selected($sortOrder==='lama_ke_baru' )>
                    Lama → Baru
                </option>

                <option value="baru_ke_lama" @selected($sortOrder==='baru_ke_lama' )>
                    Baru → Lama
                </option>

            </select>

        </div>


        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant text-on-surface-variant font-bold">
                        <th class="px-4 py-3 w-12 text-center font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">No. Invoice</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Tgl Invoice</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Jatuh Tempo</th>
                        <th class="px-4 py-3 font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nama Toko</th>
                        <th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Nominal Tagihan</th>
                        <th class="px-4 py-3 text-right font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Dibayar (Real)</th>
                        <th class="px-4 py-3 text-center font-label text-label-sm font-semibold uppercase tracking-wider text-on-surface-variant">Metode</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-outline-variant/60">
                    @php $detailNumber = 0; @endphp

                    @foreach($detailGroups as $group)
                    @foreach($group as $detail)
                    @php $detailNumber++; @endphp

                    <tr class="hover:bg-surface-container-low/30 transition-colors">
                        <td class="px-4 py-3.5 text-center font-body text-body-md font-normal text-on-surface-variant">
                            {{ $detailNumber }}
                        </td>

                        <td class="px-4 py-3.5 font-mono text-mono-sm font-medium tabular-nums">
                            {{ $detail->no_invoice }}
                        </td>

                        <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface-variant">
                            {{ optional($detail->tgl_inv)->translatedFormat('d M Y') ?? '-' }}
                        </td>

                        <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface-variant">
                            {{ optional($detail->tgl_jatuh_tempo)->translatedFormat('d M Y') ?? '-' }}
                        </td>

                        <td class="px-4 py-3.5 font-body text-body-md font-normal text-on-surface">
                            {{ $detail->nama_toko }}
                        </td>

                        <td class="px-4 py-3.5 text-right font-body text-body-md font-normal text-on-surface">
                            Rp {{ number_format($detail->nominal_tagihan, 0, ',', '.') }}
                        </td>

                        <td class="px-4 py-3.5 text-right {{ $detail->bayar > 0 ? 'text-emerald-600' : 'text-on-surface-variant/50' }} font-body text-body-md font-normal text-on-surface">
                            @if($tagihan->status === 'SELESAI')
                            Rp {{ number_format($detail->bayar, 0, ',', '.') }}
                            @else
                            <span class="text-on-surface-variant/50 font-normal italic">
                                (Diisi saat setoran)
                            </span>
                            @endif
                        </td>

                        <td class="px-4 py-3.5 text-center font-body text-body-md font-normal text-on-surface">
                            @if($detail->metode_bayar)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-bold bg-surface-container-high text-on-surface-variant uppercase tracking-wider">
                                {{ $detail->metode_bayar }}
                            </span>
                            @else
                            -
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    @endforeach
                </tbody>

                <tfoot>
                    <tr class="bg-surface-container-low/60 font-bold border-t border-outline-variant">
                        <td colspan="5" class="px-4 py-3.5 text-right font-body text-body-md font-normal text-on-surface-variant">TOTAL TAGIHAN YANG DI BAWA:</td>
                        <td class="px-4 py-3.5 text-right font-body text-body-md font-normal text-on-surface">
                            Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5 text-right font-body text-body-md font-normal text-on-surface">
                            @if($tagihan->status === 'SELESAI')
                            Rp {{ number_format($tagihan->total_bayar, 0, ',', '.') }}
                            @else
                            -
                            @endif
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection