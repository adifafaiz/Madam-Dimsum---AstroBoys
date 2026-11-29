{{-- Logo Dimsum Bang Jek. Pakai public/images/logo.png bila ada; selain itu logo sementara berupa
     kotak merah berinisial "BJ". Ukuran mengikuti $class; teks di dalam SVG ikut membesar/mengecil. --}}
@php $kelasLogo = $class ?? 'w-10 h-10'; @endphp
@if (file_exists(public_path('images/logo.png')))
    <img src="{{ asset('images/logo.png') }}" alt="Dimsum Bang Jek" class="{{ $kelasLogo }} object-contain bg-white rounded">
@else
    <div role="img" aria-label="Dimsum Bang Jek" class="{{ $kelasLogo }} shrink-0"
         style="background:#C8372D; border-radius:6px; overflow:hidden;">
        <svg viewBox="0 0 40 40" width="100%" height="100%" style="display:block;" aria-hidden="true">
            <text x="20" y="21" text-anchor="middle" dominant-baseline="middle" fill="#FFFFFF"
                  font-family="Fredoka, Inter, sans-serif" font-weight="600" font-size="19">BJ</text>
        </svg>
    </div>
@endif
