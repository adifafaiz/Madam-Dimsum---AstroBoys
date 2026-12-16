@extends('kasir.layout')

@section('title', 'Laporan Penjualan - Kasir')
@section('page_title', 'Laporan Penjualan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $satuHari = $ringkasan['dari'] === $ringkasan['sampai'];
@endphp
<div class="space-y-6">

    <!-- ==================== FILTER PERIODE ==================== -->
    <form action="{{ route('kasir.laporan') }}" method="GET" class="flex flex-col sm:flex-row sm:items-end gap-3">
        <div class="sm:w-56">
            <label for="dari" class="block text-[13px] font-semibold uppercase tracking-wide text-brand-secondary mb-1">Dari</label>
            <input type="date" id="dari" name="dari" value="{{ $ringkasan['dari'] }}" max="{{ now()->toDateString() }}"
                class="w-full h-12 px-3 bg-white border border-brand-border rounded text-base text-brand-ink focus:outline-none focus:border-brand-red focus:ring-2 focus:ring-brand-red/15">
        </div>
        <div class="sm:w-56">
            <label for="sampai" class="block text-[13px] font-semibold uppercase tracking-wide text-brand-secondary mb-1">Sampai</label>
            <input type="date" id="sampai" name="sampai" value="{{ $ringkasan['sampai'] }}" max="{{ now()->toDateString() }}"
                class="w-full h-12 px-3 bg-white border border-brand-border rounded text-base text-brand-ink focus:outline-none focus:border-brand-red focus:ring-2 focus:ring-brand-red/15">
        </div>
        <button type="submit" class="h-12 px-5 rounded bg-brand-dark hover:bg-black text-white text-base font-semibold flex items-center justify-center gap-2 transition-colors">
            <i data-lucide="filter" class="!w-4 !h-4"></i> Tampilkan
        </button>
        <a href="{{ route('kasir.laporan') }}" class="h-12 px-5 rounded border border-brand-border bg-white hover:bg-brand-lightBg text-base font-semibold flex items-center justify-center gap-2 transition-colors">
            Hari ini
        </a>
        <p class="sm:ml-auto text-[13px] text-brand-secondary sm:self-center">Rentang maksimal 31 hari.</p>
    </form>

    <p class="text-brand-secondary">
        Periode:
        <b class="text-brand-ink">{{ $dari->translatedFormat('d M Y') }}@unless($satuHari) &ndash; {{ $sampai->translatedFormat('d M Y') }}@endunless</b>
        &middot; semua transaksi toko (transaksi batal tidak dihitung).
    </p>

    <!-- ==================== RINGKASAN ==================== -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['ikon' => 'wallet',         'label' => 'Total Penjualan',  'nilai' => $rp($ringkasan['total_penjualan'])],
            ['ikon' => 'receipt-text',   'label' => 'Jumlah Transaksi', 'nilai' => $ringkasan['jumlah_transaksi']],
            ['ikon' => 'calculator',     'label' => 'Rata-rata / Transaksi', 'nilai' => $rp($ringkasan['rata_rata'])],
            ['ikon' => 'ban',            'label' => 'Transaksi Batal',  'nilai' => $ringkasan['jumlah_batal']],
        ] as $k)
            <div class="bg-white rounded border border-brand-border p-5">
                <div class="flex items-center gap-2 text-brand-secondary text-[13px] uppercase tracking-wide font-semibold">
                    <i data-lucide="{{ $k['ikon'] }}" class="!w-4 !h-4"></i> {{ $k['label'] }}
                </div>
                <p class="font-display text-2xl font-semibold mt-2 text-brand-ink">{{ $k['nilai'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-[420px_minmax(0,1fr)] gap-6 items-start">

        <!-- ==================== PRODUK TERJUAL ==================== -->
        <section class="bg-white rounded border border-brand-border overflow-hidden" aria-label="Produk terjual">
            <h2 class="px-5 py-4 font-semibold text-lg border-b border-brand-border">Produk Terjual</h2>
            <table class="w-full text-left text-[15px]">
                <thead class="bg-brand-lightBg text-[13px] uppercase tracking-wide text-brand-secondary border-b border-brand-border">
                    <tr>
                        <th class="py-3 px-5 font-semibold">Produk</th>
                        <th class="py-3 px-5 font-semibold text-right">Porsi</th>
                        <th class="py-3 px-5 font-semibold text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border">
                    @forelse($ringkasan['produk_terjual'] as $p)
                        <tr>
                            <td class="py-3 px-5 text-brand-ink">{{ $p['nama'] }}</td>
                            <td class="py-3 px-5 text-right">{{ $p['porsi'] }}</td>
                            <td class="py-3 px-5 text-right font-semibold">{{ $rp($p['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-10 text-center text-brand-secondary">Belum ada produk terjual.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <!-- ==================== DAFTAR TRANSAKSI ==================== -->
        <section class="bg-white rounded border border-brand-border overflow-hidden min-w-0" aria-label="Daftar transaksi">
            <h2 class="px-5 py-4 font-semibold text-lg border-b border-brand-border">Daftar Transaksi</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[15px]">
                    <thead class="bg-brand-lightBg text-[13px] uppercase tracking-wide text-brand-secondary border-b border-brand-border">
                        <tr>
                            <th class="py-3 px-5 font-semibold">No. Transaksi</th>
                            <th class="py-3 px-5 font-semibold">Waktu</th>
                            <th class="py-3 px-5 font-semibold">Kasir</th>
                            <th class="py-3 px-5 font-semibold">Item</th>
                            <th class="py-3 px-5 font-semibold">Status</th>
                            <th class="py-3 px-5 font-semibold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        @forelse($orders as $o)
                            <tr class="{{ $o->status === 'batal' ? 'text-brand-secondary' : '' }}">
                                <td class="py-3.5 px-5 font-semibold text-brand-ink">{{ $o->kode }}</td>
                                <td class="py-3.5 px-5 text-brand-secondary">{{ $o->waktu ? $o->waktu->format($satuHari ? 'H:i' : 'd M, H:i') : '-' }}</td>
                                <td class="py-3.5 px-5 text-brand-secondary">{{ $o->user->name ?? '-' }}</td>
                                <td class="py-3.5 px-5 text-brand-secondary">{{ $o->items->sum('qty') }} porsi</td>
                                <td class="py-3.5 px-5">@include('partials.status-pesanan', ['status' => $o->status])</td>
                                <td class="py-3.5 px-5 font-semibold text-right {{ $o->status === 'batal' ? 'line-through' : 'text-brand-ink' }}">{{ $rp($o->total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-14">
                                    <div class="flex flex-col items-center text-center px-6">
                                        <i data-lucide="receipt-text" class="!w-10 !h-10 text-[#C9BBAE]"></i>
                                        <p class="mt-3 text-lg font-semibold">Belum ada transaksi</p>
                                        <p class="text-brand-secondary">Tidak ada transaksi pada periode ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
