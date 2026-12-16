@extends('dapur.layout')

@section('title', 'Lapor Bahan - Dapur')
@section('page_title', 'Lapor Bahan')

@php
    // Feedback UAT #7: dapur melapor bahan baku habis/menipis ke owner.
    $pilihanUrgensi = [
        'tinggi' => ['Mendesak', 'Bahan sudah habis, produksi terhambat.', 'flame', 'bg-[#FCE6E3] text-[#B0261D]'],
        'sedang' => ['Segera', 'Tinggal sedikit, cukup untuk hari ini.', 'clock', 'bg-[#FBEBDC] text-[#A8571A]'],
        'rendah' => ['Bisa menunggu', 'Masih ada, perlu dipesan minggu ini.', 'hourglass', 'bg-[#EEF3EA] text-[#3F6B35]'],
    ];
    $urgensiLama = old('urgensi', 'sedang');
@endphp

@push('styles')
<style>
    .pilih-urgensi { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border: 2px solid #EADFD3; border-radius: 6px; background: #fff; cursor: pointer; transition: border-color .15s, background-color .15s; }
    .pilih-urgensi:hover { border-color: #D9C8B8; }
    .pilih-urgensi:has(input:checked) { border-color: #C8372D; background: #FCF1EF; }
    .pilih-urgensi:has(input:focus-visible) { outline: 3px solid rgba(200,55,45,.3); outline-offset: 2px; }
    .pilih-urgensi input { margin-top: 3px; accent-color: #C8372D; width: 18px; height: 18px; flex: none; }
</style>
@endpush

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,420px)_1fr] gap-6 items-start">

    <!-- ==================== FORM LAPOR ==================== -->
    <section class="kartu" aria-labelledby="judulFormLapor">
        <div class="px-6 pt-6 pb-4 border-b border-brand-border">
            <h2 id="judulFormLapor" class="kartu-judul">Laporkan Bahan Baku</h2>
            <p class="text-[15px] text-brand-secondary mt-0.5">Owner akan melihat laporan ini di dashboard.</p>
        </div>
        <form action="{{ route('dapur.lapor-bahan.store') }}" method="POST" class="p-6 space-y-5">
            @csrf
            <div>
                <label for="nama_bahan" class="label">Nama bahan</label>
                <input type="text" name="nama_bahan" id="nama_bahan" value="{{ old('nama_bahan') }}" maxlength="100" required
                       placeholder="misal: Kulit pangsit, Udang kupas" class="field">
            </div>

            <fieldset>
                <legend class="label">Tingkat urgensi</legend>
                <div class="space-y-2">
                    @foreach($pilihanUrgensi as $nilai => [$label, $ket, $ikon, $kelas])
                        <label class="pilih-urgensi">
                            <input type="radio" name="urgensi" value="{{ $nilai }}" @checked($urgensiLama === $nilai) required>
                            <span>
                                <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full text-[13px] font-semibold {{ $kelas }}">
                                    <i data-lucide="{{ $ikon }}" class="!w-3.5 !h-3.5"></i> {{ $label }}
                                </span>
                                <span class="block text-[15px] text-brand-secondary mt-1">{{ $ket }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="keterangan" class="label">Keterangan <span class="font-normal text-brand-secondary">(opsional)</span></label>
                <textarea name="keterangan" id="keterangan" maxlength="500" rows="3" class="field"
                          placeholder="misal: Sisa 1 bungkus, perlu 5 kg untuk besok pagi">{{ old('keterangan') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-full" data-loading-text="Mengirim…">
                <i data-lucide="send"></i> Kirim ke Owner
            </button>
        </form>
    </section>

    <!-- ==================== LAPORAN SAYA ==================== -->
    <section class="kartu overflow-hidden" aria-labelledby="judulLaporanSaya">
        <div class="px-6 pt-6 pb-4">
            <h2 id="judulLaporanSaya" class="kartu-judul">Laporan Saya</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Bahan</th>
                        <th>Urgensi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($laporan as $lap)
                        @php [$label, , $ikon, $kelas] = $pilihanUrgensi[$lap->urgensi] ?? $pilihanUrgensi['rendah']; @endphp
                        <tr>
                            <td class="text-brand-secondary whitespace-nowrap">{{ $lap->created_at->format('d M H:i') }}</td>
                            <td>
                                <p class="text-base font-semibold">{{ $lap->nama_bahan }}</p>
                                @if($lap->keterangan)
                                    <p class="text-[15px] text-brand-secondary break-words max-w-[40ch]">{{ $lap->keterangan }}</p>
                                @endif
                            </td>
                            <td>
                                <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full text-[13px] font-semibold whitespace-nowrap {{ $kelas }}">
                                    <i data-lucide="{{ $ikon }}" class="!w-3.5 !h-3.5"></i> {{ $label }}
                                </span>
                            </td>
                            <td>
                                @if($lap->status === 'selesai')
                                    <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full text-[13px] font-semibold bg-[#E7F3EC] text-[#2E7D4F] whitespace-nowrap">
                                        <i data-lucide="circle-check" class="!w-3.5 !h-3.5"></i> Selesai
                                    </span>
                                    <p class="text-[13px] text-brand-secondary mt-1 whitespace-nowrap">
                                        {{ $lap->penangan->name ?? 'Owner' }}{{ $lap->ditangani_pada ? ', ' . $lap->ditangani_pada->format('d M H:i') : '' }}
                                    </p>
                                @else
                                    <span class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full text-[13px] font-semibold bg-[#F3ECE4] text-brand-ink whitespace-nowrap">
                                        <i data-lucide="send" class="!w-3.5 !h-3.5"></i> Terkirim
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="kosong">
                                    <i data-lucide="megaphone"></i>
                                    <p class="kosong-judul">Belum ada laporan</p>
                                    <p class="kosong-sub">Laporan bahan yang Anda kirim akan muncul di sini beserta statusnya.</p>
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
