{{-- Badge status pesanan (baru, diproses, siap, selesai, batal). Pakai: @include('partials.status-pesanan', ['status' => $order->status]) --}}
@php
    $gayaStatusPesanan = [
        'baru'     => ['Menunggu', 'bg-[#FCE6E3] text-[#B0261D]', 'clock'],
        'diproses' => ['Diproses', 'bg-[#FBEBDC] text-[#A8571A]', 'flame'],
        'siap'     => ['Siap diambil', 'bg-[#E6F3EB] text-[#2E7D4F]', 'bell-ring'],
        'selesai'  => ['Selesai', 'bg-[#F3ECE4] text-brand-ink', 'circle-check'],
        'batal'    => ['Dibatalkan', 'bg-[#2A211C] text-white', 'ban'],
    ];
    [$teksBadge, $kelasBadge, $ikonBadge] = $gayaStatusPesanan[$status] ?? [ucfirst((string) $status), 'bg-[#F3ECE4] text-brand-ink', 'circle'];
@endphp
<span class="inline-flex items-center gap-1 h-6 px-2 rounded-full text-[13px] font-semibold whitespace-nowrap {{ $kelasBadge }} {{ $class ?? '' }}">
    <i data-lucide="{{ $ikonBadge }}" class="!w-3.5 !h-3.5"></i>{{ $teksBadge }}
</span>
