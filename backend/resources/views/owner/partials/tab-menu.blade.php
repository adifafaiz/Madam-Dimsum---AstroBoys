{{-- Feedback UAT #3: halaman "Menu & Harga" = tab Daftar Menu (owner.produk) + tab Promo (owner.promo). --}}
@php
    $tabMenu = [
        ['owner.produk', 'utensils', 'Daftar Menu'],
        ['owner.promo', 'badge-percent', 'Promo'],
    ];
@endphp
<nav class="flex gap-1 border-b border-brand-border mb-5" aria-label="Menu & Harga">
    @foreach($tabMenu as [$rute, $ikon, $label])
        @php $aktifTab = request()->routeIs($rute); @endphp
        <a href="{{ route($rute) }}" @if($aktifTab) aria-current="page" @endif
           class="inline-flex items-center gap-2 h-11 px-4 -mb-px border-b-[3px] text-[15px] font-semibold transition-colors {{ $aktifTab ? 'border-brand-red text-brand-red' : 'border-transparent text-brand-secondary hover:text-brand-ink' }}">
            <i data-lucide="{{ $ikon }}" class="!w-4 !h-4"></i> {{ $label }}
        </a>
    @endforeach
</nav>
