<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Dimsum Bang Jek</title>
    @include('partials.head')
    <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
    <link rel="preload" as="image" href="{{ asset('images/login/hakau.webp') }}" type="image/webp">
    <style>
        /* Palet login: krem, bambu, oranye-merah, cokelat tua. Semua pasangan teks/latar lolos WCAG AA. */
        :root {
            --krem: #F6ECDD; --krem-tua: #EBDCC6; --bambu: #B07A43; --bambu-tua: #8A5A2E;
            --merah: #C8372D; --merah-teks: #B22F26; --coklat: #3A2418; --redup: #6E5A4B;
        }
        body.login { background: var(--krem); color: var(--coklat); overflow-x: hidden; }
        .anton { font-family: 'Anton', 'Impact', 'Arial Narrow', sans-serif; font-weight: 400; letter-spacing: .01em; line-height: .92; text-transform: uppercase; }
        .teks-redup { color: var(--redup); }
        .foto-bulat { border-radius: 9999px; object-fit: cover; aspect-ratio: 1; height: auto; background: var(--krem-tua); box-shadow: 0 0 0 6px var(--krem), 0 0 0 8px var(--bambu); }

        /* ---------- Hero ---------- */
        .hero-judul { font-size: clamp(56px, min(9vw, 16vh), 150px); white-space: nowrap; }
        .hero-foto { width: clamp(96px, min(19vw, 27vh), 280px); }
        .melayang { animation: melayang 7s ease-in-out infinite; }
        @keyframes melayang { 0%,100% { transform: translateY(0) rotate(-4deg); } 50% { transform: translateY(-12px) rotate(4deg); } }
        .uap path { fill: none; stroke: var(--bambu); stroke-width: 3; stroke-linecap: round; opacity: 0; animation: uap 4.5s ease-in-out infinite; }
        .uap path:nth-child(2) { animation-delay: 1.5s; }
        .uap path:nth-child(3) { animation-delay: 3s; }
        @keyframes uap { 0% { opacity: 0; transform: translateY(18px); } 35% { opacity: .55; } 100% { opacity: 0; transform: translateY(-26px); } }
        .petunjuk-panah { animation: turun 1.8s ease-in-out infinite; }
        @keyframes turun { 0%,100% { transform: translateY(0); } 50% { transform: translateY(5px); } }

        /* ---------- Kartu login ---------- */
        .kartu-login { background: #fff; border: 1px solid var(--krem-tua); border-radius: 10px; box-shadow: 0 18px 40px -24px rgba(58,36,24,.45); }
        .role-card {
            display: flex; align-items: center; justify-content: center; gap: .5rem; height: 52px; padding: 0 .5rem;
            background: #fff; border: 2px solid #EADFD3; border-radius: 6px; color: var(--coklat); font-weight: 600;
            transition: border-color .15s, background-color .15s;
        }
        .role-card:hover { border-color: #D9C8B8; }
        .role-card:focus-visible { outline: 3px solid rgba(200,55,45,.3); outline-offset: 2px; }
        .role-card .role-icon { color: var(--redup); }
        .role-card[aria-checked="true"] { border-color: var(--merah); background: #FCF1EF; color: var(--merah-teks); }
        .role-card[aria-checked="true"] .role-icon { color: var(--merah); }
        .kartu-login .field { height: 48px; }

        /* ---------- Section menu ---------- */
        .menu-judul { font-size: clamp(52px, 8.5vw, 132px); }
        .menu-foto img { width: clamp(92px, 11vw, 168px); }
        @media (min-width: 1024px) {
            .menu-panggung { position: relative; height: 720px; }
            .menu-foto { position: absolute; left: var(--x); top: var(--y); }
            .menu-tengah { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
            .menu-tengah > * { pointer-events: auto; }
        }

        /* ---------- Panel angka ---------- */
        .panel { background: var(--bambu-tua); color: var(--krem); border-radius: 10px; }
        .panel-angka { font-size: clamp(140px, 22vw, 320px); color: var(--krem); }
        .bingkai { border: 10px solid var(--krem); border-radius: 6px; }
        @media (min-width: 1024px) {
            .angka--tumpuk .angka-panggung { position: relative; height: min(78vh, 620px); }
            .angka--tumpuk .panel { position: absolute; inset: 0; }
        }

        /* ---------- Anatomi ---------- */
        .sapuan { background: var(--bambu); transform: skewX(-18deg); }
        .sapuan-teks { -webkit-text-stroke: 2px rgba(246,236,221,.35); color: transparent; font-size: clamp(80px, 12vw, 180px); }
        .bintang { animation: putar 40s linear infinite; }
        @keyframes putar { to { transform: rotate(360deg); } }
        @media (min-width: 1024px) {
            .anatomi-panggung { position: relative; height: 620px; }
            .bahan { position: absolute; left: var(--x); top: var(--y); width: 230px; }
            .bahan[data-sisi="kiri"] { text-align: right; }
            .bahan .garis { position: absolute; top: 26px; width: 70px; height: 2px; background: var(--bambu); }
            .bahan[data-sisi="kiri"] .garis { right: -82px; }
            .bahan[data-sisi="kanan"] .garis { left: -82px; }
            .bahan[data-sisi="bawah"] { text-align: center; }
            .bahan[data-sisi="bawah"] .garis { left: 50%; top: -48px; width: 2px; height: 36px; }
        }
        @media (max-width: 1023px) { .bahan .garis { display: none; } }

        html { scroll-behavior: auto; }
        @media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
        @media (prefers-reduced-motion: reduce) {
            .melayang, .uap path, .petunjuk-panah, .bintang { animation: none !important; }
            .uap path { opacity: .4; }
        }
    </style>
</head>
<body class="login antialiased">
@php
    $foto = fn ($nama) => asset('images/login/' . $nama . '.webp');
    // Foto menu di section 2. --x/--y = posisi di sekeliling judul (layar lebar).
    $menuFoto = [
        ['siomay-ayam',             'Siomay Ayam',             '0%',    '2.8%'],
        ['hakau',                   'Hakau',                   '15.8%', '5.6%'],
        ['lumpia-kulit-tahu-udang', 'Lumpia Kulit Tahu Udang', '70.2%', '5.6%'],
        ['siomay-nori',             'Siomay Nori',             '86%',   '2.8%'],
        ['hisit',                   'Hisit',                   '82.7%', '39%'],
        ['ekado',                   'Ekado',                   '76.8%', '69%'],
        ['kumis-naga',              'Kumis Naga',              '9.2%',  '69%'],
        ['lumpia-udang',            'Lumpia Udang',            '3.3%',  '39%'],
    ];
    $semuaMenu = ['Siomay Ayam', 'Siomay Kepiting', 'Siomay Udang', 'Siomay Seafood', 'Hakau', 'Siomay Nori',
                  'Hisit', 'Lumpia Kulit Tahu Udang', 'Lumpia Ayam', 'Lumpia Udang', 'Kumis Naga', 'Ekado'];
    $bahan = [
        ['drumstick', 'Ayam',         'Daging ayam cincang sebagai isian utama.', 'kiri',  '4%',  '10%'],
        ['shrimp',    'Udang',        'Udang segar untuk rasa gurih manis.',      'kanan', '76%', '10%'],
        ['layers',    'Kulit Pangsit','Kulit tipis yang membungkus isian.',       'kiri',  '4%',  '52%'],
        ['carrot',    'Wortel',       'Cacahan wortel untuk warna dan manis.',    'kanan', '76%', '52%'],
        ['leaf',      'Daun Bawang',  'Irisan daun bawang untuk aroma segar.',    'bawah', '40%', '84%'],
    ];
    // Starburst 16 sudut untuk latar siomay.
    $titik = collect(range(0, 31))->map(function ($i) {
        $r = $i % 2 === 0 ? 100 : 80;
        $a = deg2rad($i * 360 / 32 - 90);
        return round(100 + $r * cos($a), 1) . ',' . round(100 + $r * sin($a), 1);
    })->implode(' ');
@endphp

    <!-- ==================== 1. HERO + LOGIN ==================== -->
    <section id="masuk" class="relative min-h-[100svh] flex flex-col px-5 sm:px-8 pt-6 pb-8 lg:pb-6" aria-labelledby="judulHalaman">
        <h1 id="judulHalaman" class="sr-only">Masuk ke Dimsum Bang Jek</h1>

        {{-- Judul besar: DIMSUM — foto — BANG JEK --}}
        <div class="hero-judul-baris grid grid-cols-[1fr_auto] lg:grid-cols-[1fr_auto_1fr] items-center gap-x-4 lg:gap-x-10 max-w-[1320px] w-full mx-auto" aria-hidden="true">
            <p class="anton hero-judul lg:text-right" data-gerak="judul-kiri">Dimsum<span class="lg:hidden"><br>Bang Jek</span></p>
            <div class="relative justify-self-center row-span-1">
                <svg class="uap absolute left-1/2 -translate-x-1/2 -top-[38%] w-[60%] h-[45%] overflow-visible" width="120" height="72" viewBox="0 0 100 60" aria-hidden="true">
                    <path d="M25 58 C15 45 35 35 25 22 C18 13 28 6 24 0"/>
                    <path d="M50 58 C40 44 60 34 50 20 C43 11 53 5 49 -2"/>
                    <path d="M75 58 C65 45 85 35 75 22 C68 13 78 6 74 0"/>
                </svg>
                <img src="{{ $foto('hakau') }}" alt="" width="500" height="500" fetchpriority="high" class="foto-bulat hero-foto melayang">
            </div>
            <p class="anton hero-judul hidden lg:block" data-gerak="judul-kanan">Bang Jek</p>
        </div>

        <div class="flex-1 grid grid-cols-1 lg:grid-cols-[1fr_440px_1fr] gap-6 lg:gap-10 items-end max-w-[1320px] w-full mx-auto mt-5 lg:mt-6">
            <div class="lg:pb-2 order-1">
                <p id="sapaan" class="text-base font-semibold" style="color: var(--merah-teks)">Selamat datang</p>
                <p class="font-display text-xl sm:text-2xl font-semibold mt-0.5">Produksi tertata, stok terjaga.</p>
                <p class="teks-redup mt-1 max-w-[34ch] hidden sm:block">Satu sistem untuk owner, kasir, dan dapur Dimsum Bang Jek.</p>
            </div>

            {{-- Kartu login --}}
            <div class="kartu-login order-2 w-full max-w-[440px] mx-auto p-6 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    @include('partials.logo', ['class' => 'w-11 h-11 p-0.5 border border-brand-border'])
                    <div>
                        <h2 class="font-display text-2xl font-semibold leading-tight">Masuk</h2>
                        <p class="text-[13px] teks-redup">Gunakan akun yang diberikan Owner.</p>
                    </div>
                </div>

                @if(session('success'))
                    <div class="mb-4 px-4 py-3 rounded border border-emerald-200 bg-emerald-50 text-emerald-800 flex items-start gap-2.5">
                        <i data-lucide="circle-check" class="mt-0.5 text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 px-4 py-3 rounded border border-[#EFC5C0] bg-[#FCF1EF] flex items-start gap-2.5" style="color: var(--merah-teks)" role="alert">
                        <i data-lucide="circle-alert" class="mt-0.5"></i>
                        <div class="space-y-0.5">
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST" id="loginForm" class="space-y-4">
                    @csrf

                    {{-- Peran --}}
                    <fieldset>
                        <legend class="text-[15px] font-medium mb-2">Masuk sebagai</legend>
                        <input type="hidden" name="role" id="roleInput" value="{{ old('role', 'dapur') }}">

                        <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Peran">
                            <button type="button" id="role-owner" onclick="selectRole('owner')" role="radio" class="role-card" title="Lihat semua laporan">
                                <i data-lucide="store" class="role-icon"></i><span>Owner</span>
                            </button>
                            <button type="button" id="role-kasir" onclick="selectRole('kasir')" role="radio" class="role-card" title="Catat pesanan &amp; bayar">
                                <i data-lucide="receipt-text" class="role-icon"></i><span>Kasir</span>
                            </button>
                            <button type="button" id="role-dapur" onclick="selectRole('dapur')" role="radio" class="role-card" title="Antrian &amp; produksi">
                                <i data-lucide="chef-hat" class="role-icon"></i><span>Dapur</span>
                            </button>
                        </div>
                    </fieldset>

                    {{-- Username --}}
                    <div>
                        <label for="username" class="block text-[15px] font-medium mb-1.5">Username</label>
                        <div class="relative">
                            <i data-lucide="user-round" class="absolute left-4 top-1/2 -translate-y-1/2 teks-redup pointer-events-none"></i>
                            <input type="text" name="username" id="username" value="{{ old('username') }}" placeholder="Masukkan username" required autocomplete="username" class="field pl-11 pr-4">
                        </div>
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="block text-[15px] font-medium mb-1.5">Password</label>
                        <div class="relative">
                            <i data-lucide="lock-keyhole" class="absolute left-4 top-1/2 -translate-y-1/2 teks-redup pointer-events-none"></i>
                            <input type="password" name="password" id="password" placeholder="Masukkan password" required autocomplete="current-password" class="field pl-11 pr-12">
                            <button type="button" onclick="togglePasswordVisibility()" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center teks-redup hover:text-brand-ink rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-red/30" title="Lihat/Sembunyikan Password" aria-label="Lihat atau sembunyikan password">
                                <span id="eyeIconOpen"><i data-lucide="eye"></i></span>
                                <span id="eyeIconClosed" class="hidden"><i data-lucide="eye-off"></i></span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none text-[15px]">
                            <input type="checkbox" name="remember" id="remember" class="w-[18px] h-[18px] accent-brand-red">
                            Ingat saya
                        </label>
                        <a href="javascript:void(0)" onclick="alert('Silakan hubungi Owner untuk mereset kata sandi Anda.')" class="hover:underline underline-offset-2 text-[15px] font-medium" style="color: var(--merah-teks)">
                            Lupa password?
                        </a>
                    </div>

                    <button type="submit" id="submitBtn" class="w-full h-12 px-4 bg-brand-red hover:bg-brand-redHover disabled:opacity-70 disabled:cursor-wait text-white font-semibold rounded transition-colors text-base flex items-center justify-center gap-2">
                        <span id="submitBtnIcon"><i data-lucide="log-in"></i></span>
                        <span id="submitBtnText">Masuk sebagai Dapur</span>
                    </button>

                    <p class="text-center teks-redup text-[15px]">
                        Belum punya akun? <span class="text-brand-ink font-medium">Hubungi Owner.</span>
                    </p>
                </form>
            </div>

            <a href="#menu" class="order-3 lg:justify-self-end lg:pb-2 inline-flex items-center gap-2 text-[15px] font-medium teks-redup hover:text-brand-ink justify-self-center">
                Gulir untuk lihat menu <i data-lucide="arrow-down" class="petunjuk-panah"></i>
            </a>
        </div>
    </section>

    <!-- ==================== 2. MENU ==================== -->
    <section id="menu" class="relative px-5 sm:px-8 py-20 lg:py-12 overflow-hidden" aria-labelledby="judulMenu">
        <div class="menu-panggung max-w-[1200px] mx-auto">
            <div class="menu-tengah text-center">
                <p class="text-[15px] font-semibold uppercase tracking-[.18em]" style="color: var(--merah-teks)">Dari kukusan Bang Jek</p>
                <h2 id="judulMenu" class="anton menu-judul mt-3" data-gerak="menu-judul">12 Menu<br>Andalan</h2>
                <ul class="mt-6 flex flex-wrap justify-center gap-x-2 gap-y-2 max-w-[620px] mx-auto" data-gerak="menu-daftar">
                    @foreach($semuaMenu as $m)
                        <li class="px-3 py-1 rounded-full border text-[15px] font-medium bg-white/60" style="border-color: var(--bambu)">{{ $m }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-8 mt-12 lg:mt-0 lg:block">
                @foreach($menuFoto as [$file, $nama, $x, $y])
                    <figure class="menu-foto flex flex-col items-center" style="--x: {{ $x }}; --y: {{ $y }}" data-gerak="menu-foto">
                        <img src="{{ $foto($file) }}" alt="{{ $nama }}" width="400" height="400" loading="lazy" decoding="async" class="foto-bulat">
                        <figcaption class="mt-3 text-[14px] font-semibold text-center max-w-[16ch]">{{ $nama }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ==================== 3. PANEL ANGKA ==================== -->
    <section id="angka" class="relative px-5 sm:px-8 py-16 lg:py-20" aria-label="Dimsum Bang Jek dalam angka">
        <div class="angka-panggung max-w-[1200px] mx-auto space-y-6">
            <article class="panel p-6 sm:p-10 grid lg:grid-cols-[1.1fr_1fr] gap-6 lg:gap-10 items-center overflow-hidden" data-gerak="panel">
                <div>
                    <p class="anton panel-angka">12</p>
                    <h3 class="anton text-4xl sm:text-5xl mt-2">Menu andalan</h3>
                    <p class="mt-3 text-lg max-w-[40ch]">Dari siomay sampai ekado, semua dikukus dan digoreng di dapur sendiri setiap hari.</p>
                </div>
                <img src="{{ $foto('siomay-nori') }}" alt="Siomay Nori dalam kukusan bambu" width="447" height="447" loading="lazy" decoding="async" class="bingkai w-full max-w-[440px] justify-self-center aspect-square object-cover rotate-2">
            </article>

            <article class="panel p-6 sm:p-10 grid lg:grid-cols-[1.1fr_1fr] gap-6 lg:gap-10 items-center overflow-hidden" style="background: var(--coklat)" data-gerak="panel">
                <div>
                    <p class="anton panel-angka">3</p>
                    <h3 class="anton text-4xl sm:text-5xl mt-2">Peran, satu sistem</h3>
                    <p class="mt-3 text-lg max-w-[40ch]">Owner, kasir, dan dapur bekerja dari data yang sama: pesanan, produksi, dan stok selalu sinkron.</p>
                </div>
                <ul class="grid gap-3 w-full max-w-[420px] justify-self-center">
                    @foreach([['store', 'Owner', 'Laporan, produk, stok, dan pengguna'], ['receipt-text', 'Kasir', 'Catat pesanan dan pembayaran'], ['chef-hat', 'Dapur', 'Antrian pesanan dan produksi']] as [$ikon, $peran, $ket])
                        <li class="flex items-center gap-4 px-5 py-4 rounded-md" style="background: rgba(246,236,221,.1); border: 1px solid rgba(246,236,221,.25)">
                            <i data-lucide="{{ $ikon }}" class="!w-7 !h-7"></i>
                            <div>
                                <p class="font-display text-xl font-semibold">{{ $peran }}</p>
                                <p class="text-[15px] opacity-90">{{ $ket }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </article>
        </div>
    </section>

    <!-- ==================== 4. ANATOMI SIOMAY ==================== -->
    <section id="anatomi" class="relative py-16 lg:py-20 overflow-hidden" aria-labelledby="judulAnatomi">
        <div class="relative h-[180px] sm:h-[240px] overflow-hidden" aria-hidden="true">
            <div class="sapuan absolute inset-y-0 -left-[10%] w-[120%] flex flex-col justify-center overflow-hidden" data-gerak="sapuan">
                <p class="anton sapuan-teks whitespace-nowrap">Bahan Bahan Bahan Bahan Bahan Bahan</p>
            </div>
        </div>

        <div class="px-5 sm:px-8 max-w-[1200px] mx-auto">
            <h2 id="judulAnatomi" class="anton text-center mt-10" style="font-size: clamp(52px, 8vw, 120px)" data-gerak="anatomi-judul">Anatomi Siomay</h2>
            <p class="text-center teks-redup text-lg mt-3">Lima bahan, satu gigitan.</p>

            <div class="anatomi-panggung mt-10 lg:mt-6">
                <div class="relative mx-auto w-[260px] h-[260px] sm:w-[340px] sm:h-[340px] lg:absolute lg:left-1/2 lg:top-[44%] lg:-translate-x-1/2 lg:-translate-y-1/2">
                    <svg class="bintang absolute inset-0 w-full h-full" viewBox="0 0 200 200" aria-hidden="true">
                        <polygon points="{{ $titik }}" fill="#E2B27B"/>
                    </svg>
                    <img src="{{ $foto('siomay-ayam') }}" alt="Siomay ayam" width="365" height="365" loading="lazy" decoding="async" class="foto-bulat absolute inset-[16%] w-[68%]">
                </div>

                <ul class="grid sm:grid-cols-2 gap-4 mt-10 lg:mt-0 lg:block">
                    @foreach($bahan as [$ikon, $nama, $ket, $sisi, $x, $y])
                        <li class="bahan flex lg:block items-start gap-3" data-sisi="{{ $sisi }}" style="--x: {{ $x }}; --y: {{ $y }}" data-gerak="bahan">
                            <span class="garis" aria-hidden="true"></span>
                            <span class="inline-flex w-12 h-12 shrink-0 items-center justify-center rounded-full text-white" style="background: var(--merah)"><i data-lucide="{{ $ikon }}"></i></span>
                            <div class="lg:mt-2">
                                <p class="anton text-3xl">{{ $nama }}</p>
                                <p class="teks-redup">{{ $ket }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <!-- ==================== 5. PENUTUP ==================== -->
    <section class="px-5 sm:px-8 pt-10 pb-10 text-center" aria-label="Penutup">
        <p class="anton" style="font-size: clamp(44px, 6vw, 88px)">Siap mulai hari ini?</p>
        <a href="#masuk" id="keAtas" class="mt-6 inline-flex items-center gap-2 h-12 px-6 rounded bg-brand-red hover:bg-brand-redHover text-white font-semibold transition-colors">
            <i data-lucide="arrow-up"></i> Kembali ke atas untuk masuk
        </a>
        <footer class="mt-14 pt-5 border-t text-[13px] teks-redup" style="border-color: var(--krem-tua)">
            <p>&copy; 2026 Dimsum Bang Jek &middot; Tim AstroBoys</p>
            <p class="mt-1">Foto: Dimsum Bang Jek</p>
        </footer>
    </section>

    <script>
        const roleTitles = { owner: 'Owner', kasir: 'Kasir', dapur: 'Dapur' };

        function selectRole(role) {
            document.getElementById('roleInput').value = role;
            Object.keys(roleTitles).forEach(r => {
                document.getElementById('role-' + r).setAttribute('aria-checked', r === role ? 'true' : 'false');
            });
            document.getElementById('submitBtnText').textContent = 'Masuk sebagai ' + roleTitles[role];
        }

        function togglePasswordVisibility() {
            const passInput = document.getElementById('password');
            const show = passInput.type === 'password';
            passInput.type = show ? 'text' : 'password';
            document.getElementById('eyeIconOpen').classList.toggle('hidden', show);
            document.getElementById('eyeIconClosed').classList.toggle('hidden', !show);
        }

        // Sapaan sesuai jam di perangkat pengguna.
        function setSapaan() {
            const h = new Date().getHours();
            const waktu = h < 11 ? 'pagi' : h < 15 ? 'siang' : h < 18 ? 'sore' : 'malam';
            document.getElementById('sapaan').textContent = 'Selamat ' + waktu;
        }

        // Status tombol saat dikirim, supaya tidak diklik dua kali.
        document.getElementById('loginForm').addEventListener('submit', () => {
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtnIcon').innerHTML = '<i data-lucide="loader-circle" class="animate-spin"></i>';
            document.getElementById('submitBtnText').textContent = 'Memeriksa…';
            window.renderIcons();
        });

        // Kembali lewat tombol Back: pulihkan tombol.
        window.addEventListener('pageshow', (e) => {
            if (!e.persisted) return;
            document.getElementById('submitBtn').disabled = false;
            document.getElementById('submitBtnIcon').innerHTML = '<i data-lucide="log-in"></i>';
            selectRole(document.getElementById('roleInput').value || 'dapur');
            window.renderIcons();
        });

        // Tombol penutup: gulir ke form lalu fokus ke username (tanpa JS, tautan #masuk tetap bekerja).
        document.getElementById('keAtas').addEventListener('click', (e) => {
            e.preventDefault();
            const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
            document.getElementById('masuk').scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
            setTimeout(() => document.getElementById('username').focus({ preventScroll: true }), reduce ? 0 : 700);
        });

        window.addEventListener('DOMContentLoaded', () => {
            setSapaan();
            selectRole(document.getElementById('roleInput').value || 'dapur');
        });
    </script>

    {{-- Animasi scroll. Semua konten sudah tampil tanpa ini; GSAP hanya menambah gerak bila termuat
         dan pengguna tidak meminta gerak dikurangi. --}}
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js" defer></script>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (!window.gsap || !window.ScrollTrigger) return;
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            gsap.registerPlugin(ScrollTrigger);
            const $ = (s) => gsap.utils.toArray(`[data-gerak="${s}"]`);
            const mm = gsap.matchMedia();

            // Hero: judul masuk dari samping. Kartu login tidak dianimasikan supaya langsung terlihat.
            gsap.from('[data-gerak="judul-kiri"]', { xPercent: -12, opacity: 0, duration: .9, ease: 'power3.out' });
            gsap.from('[data-gerak="judul-kanan"]', { xPercent: 12, opacity: 0, duration: .9, ease: 'power3.out' });

            // Layar lebar: gerak penuh mengikuti scroll.
            mm.add('(min-width: 1024px)', () => {
                // Menu: foto terbang dari luar layar lalu berkumpul di sekeliling judul.
                const tlMenu = gsap.timeline({ scrollTrigger: { trigger: '#menu', start: 'top top', end: '+=900', scrub: .8, pin: true } });
                tlMenu.from($('menu-judul'), { scale: 1.25, duration: .6 }, 0)
                      .from($('menu-daftar'), { y: 40, opacity: 0, duration: .4 }, 0);
                $('menu-foto').forEach((el, i) => {
                    const kiri = parseFloat(el.style.getPropertyValue('--x')) < 50;
                    tlMenu.from(el, {
                        x: (kiri ? -1 : 1) * (window.innerWidth * .55),
                        y: (i % 2 ? 1 : -1) * window.innerHeight * .5,
                        rotation: (kiri ? -1 : 1) * 160, scale: .4, opacity: 0, duration: 1, ease: 'power2.out',
                    }, .1 + i * .08);
                });

                // Panel angka: panel kedua naik menumpuk panel pertama.
                const sec = document.getElementById('angka');
                sec.classList.add('angka--tumpuk');
                const [p1, p2] = $('panel');
                gsap.set(p1, { rotation: -1.5 });
                const tlAngka = gsap.timeline({ scrollTrigger: { trigger: '#angka', start: 'top top', end: '+=700', scrub: .8, pin: true } });
                tlAngka.from(p2, { yPercent: 115, rotation: 7, ease: 'none' })
                       .to(p1, { scale: .92, rotation: -4, opacity: .7, ease: 'none' }, 0)
                       .to(p2, { rotation: 1.5, ease: 'none' });

                // Anatomi: sapuan miring melintas, lalu bahan masuk satu per satu.
                gsap.fromTo($('sapuan'), { xPercent: -100 }, { xPercent: 20, ease: 'none',
                    scrollTrigger: { trigger: '#anatomi', start: 'top bottom', end: 'top 20%', scrub: .6 } });
                const tlBahan = gsap.timeline({ scrollTrigger: { trigger: '.anatomi-panggung', start: 'top 12%', end: '+=900', scrub: .8, pin: true } });
                $('bahan').forEach((el, i) => {
                    const sisi = el.dataset.sisi;
                    tlBahan.from(el, { x: sisi === 'kiri' ? -120 : sisi === 'kanan' ? 120 : 0, y: sisi === 'bawah' ? 80 : 0, opacity: 0, duration: 1 }, i);
                });

                return () => sec.classList.remove('angka--tumpuk');
            });

            // HP / tablet: cukup muncul pelan, tanpa pin.
            mm.add('(max-width: 1023px)', () => {
                [...$('menu-judul'), ...$('menu-daftar'), ...$('menu-foto'), ...$('panel'), ...$('anatomi-judul'), ...$('bahan')].forEach((el) => {
                    gsap.from(el, { y: 36, opacity: 0, duration: .7, ease: 'power2.out',
                        scrollTrigger: { trigger: el, start: 'top 90%', once: true } });
                });
            });
        });
    </script>
</body>
</html>
