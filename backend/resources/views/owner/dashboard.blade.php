@extends('owner.layout')

@section('title', 'Dashboard Owner')
@section('page_title', 'Dashboard')

@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $adaTerlaris = $produkTerlarisNama && $produkTerlarisNama !== '-' && $produkTerlarisPorsi > 0;
    $pilihanPeriode = ['7hari' => '7 Hari', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'];
    $hariTertinggi = collect($chartDays)->sortByDesc('sales')->first();
@endphp

@push('styles')
<style>
    .ringkasan b { font-weight: 700; color: #2A211C; }
    .ringkasan .sorot { color: #C8372D; }
    .batang { transition: opacity .15s; }
    .kolom-batang:hover .batang, .kolom-batang:focus-visible .batang { opacity: .82; }
    .kolom-batang .tip { opacity: 0; transform: translate(-50%, 4px); transition: opacity .12s, transform .12s; }
    .kolom-batang:hover .tip, .kolom-batang:focus-visible .tip { opacity: 1; transform: translate(-50%, 0); }
</style>
@endpush

@section('content')
<div class="space-y-6">

    <!-- ==================== KALIMAT RINGKASAN ==================== -->
    <section class="pb-6 border-b border-brand-border" aria-label="Ringkasan hari ini">
        <p class="text-[15px] text-brand-secondary flex items-center gap-2">
            <i data-lucide="calendar" class="!w-4 !h-4"></i>
            <span id="tanggalHariIni">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
        </p>
        <h2 class="font-display text-3xl font-semibold mt-2"><span id="sapaanOwner">Halo</span>, {{ Auth::user()->name ?? 'Owner' }}.</h2>
        <p class="ringkasan mt-3 text-xl leading-relaxed text-brand-secondary max-w-5xl">
            Penjualan hari ini <b class="sorot">{{ $rp($penjualanHariIni) }}</b>@if(!is_null($persenVsKemarin ?? null))<span>,
                <span class="inline-flex items-baseline gap-1 {{ $persenVsKemarin >= 0 ? 'text-[#2E7D4F]' : 'text-[#B0261D]' }}"><i data-lucide="{{ $persenVsKemarin >= 0 ? 'trending-up' : 'trending-down' }}" class="!w-5 !h-5 self-center"></i><b class="!text-current">{{ $persenVsKemarin >= 0 ? 'naik' : 'turun' }} {{ number_format(abs($persenVsKemarin), 1, ',', '.') }}%</b></span>
                dari kemarin</span>@endif.
            Bulan ini sudah <b>{{ $rp($pendapatanBulanIni) }}</b> dari <b>{{ number_format($transaksiBulanIni, 0, ',', '.') }} transaksi</b>.
            @if($adaTerlaris)
                <b>{{ $produkTerlarisNama }}</b> paling laku hari ini ({{ $produkTerlarisPorsi }} porsi).
            @endif
            @if($laporanBahan->count())
                Dapur mengirim <a href="#laporan-bahan" class="underline decoration-[#EADFD3] decoration-2 underline-offset-4 hover:decoration-brand-red"><b class="sorot">{{ $laporanBahan->count() }} laporan bahan</b></a> yang belum ditangani.
            @endif
            @if($stokMenipisCount > 0)
                <a href="#restock" class="underline decoration-[#EADFD3] decoration-2 underline-offset-4 hover:decoration-brand-red"><b class="sorot">{{ $stokMenipisCount }} produk</b> stoknya menipis</a> dan perlu di-restock.
            @else
                Semua stok produk masih aman.
            @endif
        </p>
    </section>

    <!-- ==================== LAPORAN BAHAN DARI DAPUR (feedback UAT #7) ==================== -->
    @if($laporanBahan->count())
        @php
            $gayaUrgensi = [
                'tinggi' => ['bg-[#FCE6E3] text-[#B0261D]', 'flame'],
                'sedang' => ['bg-[#FBEBDC] text-[#A8571A]', 'clock'],
                'rendah' => ['bg-[#EEF3EA] text-[#3F6B35]', 'hourglass'],
            ];
        @endphp
        <section id="laporan-bahan" class="kartu scroll-mt-24" aria-labelledby="judulLaporanBahan">
            <div class="px-6 pt-6 pb-4 flex items-center justify-between gap-3">
                <div>
                    <h3 id="judulLaporanBahan" class="kartu-judul">Laporan Bahan dari Dapur</h3>
                    <p class="text-[15px] text-brand-secondary mt-0.5">Bahan baku yang dilaporkan habis atau menipis.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full bg-brand-red text-white text-[13px] font-semibold whitespace-nowrap shrink-0">
                    {{ $laporanBahan->count() }} baru
                </span>
            </div>
            <ul class="border-t border-brand-border divide-y divide-brand-border">
                @foreach($laporanBahan as $lap)
                    @php [$kelasUrgensi, $ikonUrgensi] = $gayaUrgensi[$lap->urgensi] ?? $gayaUrgensi['rendah']; @endphp
                    <li class="px-6 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold text-brand-ink">{{ $lap->nama_bahan }}</p>
                                <span class="inline-flex items-center gap-1 h-6 px-2 rounded-full text-[13px] font-semibold {{ $kelasUrgensi }}">
                                    <i data-lucide="{{ $ikonUrgensi }}" class="!w-3.5 !h-3.5"></i> {{ $lap->label_urgensi }}
                                </span>
                            </div>
                            @if($lap->keterangan)
                                <p class="text-[15px] text-brand-ink mt-1 break-words">{{ $lap->keterangan }}</p>
                            @endif
                            <p class="text-[13px] text-brand-secondary mt-1">
                                {{ $lap->user->name ?? 'Dapur' }} &middot; {{ $lap->created_at->locale('id')->diffForHumans() }}
                            </p>
                        </div>
                        <form action="{{ route('owner.laporan-bahan.selesai', $lap) }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm" data-loading-text="Menyimpan…">
                                <i data-lucide="check" class="!w-4 !h-4"></i> Tandai selesai
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <!-- ==================== GRAFIK & RESTOCK ==================== -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <section class="xl:col-span-2 kartu p-6 [overflow-x:clip]" aria-labelledby="judulGrafik">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h3 id="judulGrafik" class="kartu-judul">{{ $grafik['judul'] }}</h3>
                <form action="{{ route('owner.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2" aria-label="Filter periode penjualan">
                    <div class="flex gap-2" role="group" aria-label="Periode">
                        @foreach($pilihanPeriode as $kode => $teks)
                            <a href="{{ route('owner.dashboard', $kode === '7hari' ? [] : ['periode' => $kode]) }}" aria-current="{{ $grafik['periode'] === $kode ? 'true' : 'false' }}"
                               class="h-10 px-4 rounded-full border text-[15px] font-medium inline-flex items-center transition-colors {{ $grafik['periode'] === $kode ? 'bg-brand-dark border-brand-dark text-white' : 'bg-white border-brand-border text-brand-ink hover:border-[#D9C8B8]' }}">{{ $teks }}</a>
                        @endforeach
                    </div>
                    @if($grafik['periode'] === 'bulanan')
                        <input type="hidden" name="periode" value="bulanan">
                        <select name="tahun" onchange="this.form.submit()" class="field !h-10 !w-auto" aria-label="Tahun">
                            @foreach($grafik['pilihan_tahun'] as $th)
                                <option value="{{ $th }}" @selected($grafik['tahun'] === $th)>{{ $th }}</option>
                            @endforeach
                        </select>
                    @endif
                </form>
            </div>
            <p class="text-[15px] text-brand-secondary mb-6">
                {{ $grafik['label_total'] }} <b class="text-brand-ink font-semibold">{{ $rp($grafik['total']) }}</b>
                &middot; <b class="text-brand-ink font-semibold">{{ number_format($grafik['jumlah_transaksi'], 0, ',', '.') }}</b> transaksi
                &middot; rata-rata <b class="text-brand-ink font-semibold">{{ $rp($grafik['rata_rata']) }}</b>/transaksi
            </p>

            <div class="relative h-60" aria-hidden="true">
                {{-- Garis bantu samar --}}
                <div class="absolute inset-x-0 top-0 border-t border-dashed border-[#F0E7DD]"></div>
                <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-[#F0E7DD]"></div>

                <div class="absolute inset-0 flex items-end {{ count($chartDays) > 7 ? 'gap-1.5 sm:gap-3' : 'gap-3 sm:gap-6' }} border-b border-brand-border">
                    @foreach($chartDays as $day)
                        @php $tertinggi = $day['sales'] > 0 && $hariTertinggi && $day['sales'] == $hariTertinggi['sales']; @endphp
                        <div class="kolom-batang relative flex-1 h-full flex flex-col items-center justify-end" tabindex="0">
                            <span class="tip pointer-events-none absolute left-1/2 z-10 -mt-1 px-2.5 py-1.5 rounded bg-brand-dark text-white text-[13px] whitespace-nowrap"
                                  style="bottom: calc({{ $day['height'] }} + 8px)">
                                {{ $day['label_panjang'] }} &middot; {{ $rp($day['sales']) }}
                            </span>
                            @if($tertinggi)
                                <span class="text-[13px] font-semibold text-brand-ink mb-1.5 whitespace-nowrap">{{ $rp($day['sales']) }}</span>
                            @endif
                            <div class="batang w-full max-w-[44px] rounded-t-[4px] bg-brand-red" style="height: {{ $day['height'] }}"></div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex {{ count($chartDays) > 7 ? 'gap-1.5 sm:gap-3 text-[13px] sm:text-[15px]' : 'gap-3 sm:gap-6 text-[15px]' }} pt-2.5 text-brand-secondary" aria-hidden="true">
                @foreach($chartDays as $day)
                    <span class="flex-1 text-center">{{ $day['day'] }}</span>
                @endforeach
            </div>

            {{-- Versi tabel untuk pembaca layar --}}
            <table class="sr-only">
                <caption>{{ $grafik['judul'] }}</caption>
                <thead><tr><th>Periode</th><th>Penjualan</th></tr></thead>
                <tbody>
                    @foreach($chartDays as $day)
                        <tr><td>{{ $day['label_panjang'] }}</td><td>{{ $rp($day['sales']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section id="restock" class="kartu flex flex-col scroll-mt-24" aria-labelledby="judulRestock">
            <div class="px-6 pt-6 pb-4 flex items-center justify-between gap-3">
                <h3 id="judulRestock" class="kartu-judul">Riwayat Pemesanan</h3>
                @if($produkRestockList->count())
                    <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full bg-[#FCE6E3] text-[#B0261D] text-[13px] font-semibold whitespace-nowrap shrink-0">
                        <i data-lucide="triangle-alert" class="!w-3.5 !h-3.5"></i> Perlu Dipesan
                    </span>
                @endif
            </div>

            <div class="flex-1 px-6">
                @forelse($produkRestockList as $item)
                    <div class="py-3 border-t border-brand-border flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold truncate">{{ $item->nama }}</p>
                            <div class="flex items-center gap-2 mt-1">
                                @include('partials.bar-stok', ['produk' => $item])
                                <span class="text-[13px] text-brand-secondary">sisa {{ $item->stok }}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-[13px] text-brand-secondary">pesan</p>
                            <p class="text-lg font-bold text-brand-red leading-none">{{ 2 * $item->stok_minimum }}</p>
                        </div>
                    </div>
                @empty
                    <div class="kosong border-t border-brand-border">
                        <i data-lucide="circle-check"></i>
                        <p class="kosong-judul">Stok aman semua</p>
                        <p class="kosong-sub">Tidak ada produk di bawah batas minimum saat ini.</p>
                    </div>
                @endforelse
            </div>

            <div class="p-6 pt-4">
                <a href="{{ route('owner.pemasok') }}" class="btn btn-secondary w-full">
                    <i data-lucide="truck" class="!w-4 !h-4"></i> Buka Daftar Pemasok
                </a>
            </div>
        </section>
    </div>

    <!-- ==================== REKOMENDASI PROMO ==================== -->
    <section class="kartu overflow-hidden" aria-labelledby="judulRekomendasi">
        <div class="px-6 py-5 flex flex-wrap items-center justify-between gap-2 border-b border-brand-border">
            <div>
                <h3 id="judulRekomendasi" class="kartu-judul">Rekomendasi Promo</h3>
                <p class="text-[15px] text-brand-secondary">Menu yang kurang laku dalam 30 hari terakhir (di bawah separuh rata-rata penjualan per menu)</p>
            </div>
            <a href="{{ route('owner.promo') }}" class="text-[15px] font-medium text-brand-red hover:underline underline-offset-4 inline-flex items-center gap-1">
                Kelola promo <i data-lucide="arrow-right" class="!w-4 !h-4"></i>
            </a>
        </div>

        @if($rekomendasiPromo->count())
            <ul class="divide-y divide-brand-border">
                @foreach($rekomendasiPromo as $rek)
                    <li class="px-6 py-3.5 flex flex-wrap items-center gap-3">
                        <span class="w-9 h-9 rounded-full bg-brand-redSoft text-brand-red flex items-center justify-center shrink-0">
                            <i data-lucide="trending-down" class="!w-4 !h-4"></i>
                        </span>
                        <div class="flex-1 min-w-[160px]">
                            <p class="font-semibold">{{ $rek['nama'] }}</p>
                            <p class="text-[13px] text-brand-secondary">
                                {{ $rek['porsi'] }} porsi terjual &middot; rata-rata menu {{ number_format($rek['rata_rata'], 1, ',', '.') }} porsi &middot; {{ $rp($rek['harga']) }}
                            </p>
                        </div>
                        <a href="{{ route('owner.promo', ['produk' => $rek['id']]) }}" class="btn btn-secondary btn-sm">
                            <i data-lucide="badge-percent" class="!w-4 !h-4"></i> Buat Promo
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="kosong">
                <i data-lucide="sparkles"></i>
                <p class="kosong-judul">Belum ada rekomendasi</p>
                <p class="kosong-sub">Semua menu terjual cukup baik, sudah punya promo, atau data penjualan 30 hari belum cukup.</p>
            </div>
        @endif
    </section>

    <!-- ==================== TRANSAKSI TERBARU ==================== -->
    <section class="kartu overflow-hidden" aria-labelledby="judulTerbaru">
        <div class="px-6 py-5 flex flex-wrap items-center justify-between gap-2 border-b border-brand-border">
            <h3 id="judulTerbaru" class="kartu-judul">Transaksi Terbaru</h3>
            <a href="{{ route('owner.riwayat-transaksi') }}" class="text-[15px] font-medium text-brand-red hover:underline underline-offset-4 inline-flex items-center gap-1">
                Lihat semua <i data-lucide="arrow-right" class="!w-4 !h-4"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Waktu</th>
                        <th>Kasir</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksiTerbaru as $trx)
                        <tr>
                            <td class="font-semibold">{{ $trx->kode }}</td>
                            <td class="text-brand-secondary">{{ \Carbon\Carbon::parse($trx->waktu)->format('H:i') }}</td>
                            <td>{{ $trx->user->name ?? 'Kasir' }}</td>
                            <td class="text-right font-semibold">{{ $rp($trx->total) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="kosong">
                                    <i data-lucide="receipt-text"></i>
                                    <p class="kosong-judul">Belum ada transaksi hari ini</p>
                                    <p class="kosong-sub">Transaksi dari kasir akan muncul di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
    (function () {
        const h = new Date().getHours();
        const waktu = h < 11 ? 'pagi' : h < 15 ? 'siang' : h < 18 ? 'sore' : 'malam';
        document.getElementById('sapaanOwner').textContent = 'Selamat ' + waktu;
        document.getElementById('tanggalHariIni').textContent =
            new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    })();
</script>
@endpush
