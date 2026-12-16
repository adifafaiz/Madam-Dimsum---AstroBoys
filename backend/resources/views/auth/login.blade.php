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
        /* Palet login: krem, bambu, oranye-merah, cokelat tua. Semua pasangan teks/latar lolos WCAG AA.
           Tata letak ditulis dengan CSS biasa (bukan kelas Tailwind) supaya halaman tetap rapi
           meski skrip CDN gagal dimuat. Semua animasi murni CSS: tanpa JS, form tetap tampil. */
        :root {
            --krem: #F6ECDD; --krem-tua: #EBDCC6; --bambu: #B07A43; --bambu-tua: #8A5A2E;
            --merah: #C8372D; --merah-teks: #B22F26; --coklat: #3A2418; --redup: #6E5A4B;
        }
        body.login { margin: 0; background: var(--krem); color: var(--coklat); overflow-x: hidden; }
        .anton { font-family: 'Anton', 'Impact', 'Arial Narrow', sans-serif; font-weight: 400; letter-spacing: .01em; line-height: .92; text-transform: uppercase; }
        .teks-redup { color: var(--redup); }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        .foto-bulat { display: block; width: 100%; height: auto; border-radius: 9999px; object-fit: cover; aspect-ratio: 1; background: var(--krem-tua); }

        /* ---------- Kerangka satu layar ---------- */
        .layar {
            position: relative; min-height: 100vh; min-height: 100svh; box-sizing: border-box;
            display: grid; grid-template-rows: 1fr auto; padding: 16px 20px 10px; overflow-x: clip;
        }
        .isi {
            position: relative; z-index: 1; width: 100%; max-width: 1320px; margin: 0 auto;
            display: grid; grid-template-columns: 1fr; align-content: center; gap: 14px;
        }
        .footer-mini { position: relative; z-index: 1; text-align: center; font-size: 13px; line-height: 18px; padding-top: 10px; }

        /* ---------- Judul + orbit ---------- */
        .judul-blok { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .sapaan { margin: 0; font-size: 15px; font-weight: 600; color: var(--merah-teks); }
        .judul { margin: 2px 0 0; font-size: clamp(44px, 13vw, 72px); }
        .judul span { display: block; white-space: nowrap; }
        .judul-blok > .masuk-judul { min-width: 0; }
        .tagline { display: none; }

        /* Panggung orbit: foto utama di tengah, foto kecil berputar di cincin. */
        .orbit { --p: clamp(124px, 36vw, 170px); position: relative; flex: none; width: var(--p); height: var(--p); }
        .orbit-cincin { position: absolute; inset: 0; }
        .orbit-cincin::before { content: ""; position: absolute; inset: 8%; border-radius: 50%; border: 2px dashed rgba(176,122,67,.45); }
        .orbit-item {
            position: absolute; left: 50%; top: 50%; width: calc(var(--p) * .22); height: calc(var(--p) * .22);
            margin: calc(var(--p) * -.11);
            transform: rotate(var(--a)) translateX(calc(var(--p) * .42)) rotate(calc(-1 * var(--a)));
        }
        .orbit-item img { box-shadow: 0 0 0 3px var(--krem), 0 0 0 4px var(--bambu); }
        .orbit-item:nth-child(even) { display: none; } /* HP: cukup 3 foto */
        .orbit-tengah { position: absolute; left: 50%; top: 50%; width: calc(var(--p) * .5); transform: translate(-50%, -50%); }
        .orbit-tengah .foto-bulat { box-shadow: 0 0 0 5px var(--krem), 0 0 0 7px var(--bambu); }
        .uap { position: absolute; left: 50%; bottom: 88%; width: 60%; height: 45%; transform: translateX(-50%); overflow: visible; }
        .uap path { fill: none; stroke: var(--bambu); stroke-width: 3; stroke-linecap: round; opacity: .4; }

        /* Foto latar berlapis: hanya layar lebar. */
        .dekor { display: none; }

        /* ---------- Kartu login ---------- */
        .kartu-login {
            position: relative; z-index: 2; box-sizing: border-box; width: 100%; max-width: 440px; margin: 0 auto; padding: 18px 18px 16px;
            background: #fff; border: 1px solid var(--krem-tua); border-radius: 10px; box-shadow: 0 18px 40px -24px rgba(58,36,24,.45);
        }
        .kartu-kepala { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
        .kartu-kepala > :first-child { width: 44px; height: 44px; flex: none; box-sizing: border-box; }
        .kartu-kepala h2 { margin: 0; font-size: 24px; line-height: 1.2; font-weight: 600; }
        .kartu-kepala p { margin: 0; font-size: 13px; }
        .form-login { display: grid; gap: 12px; }
        .form-login fieldset { border: 0; margin: 0; padding: 0; min-width: 0; }
        .form-login legend, .form-login .label-isian { display: block; padding: 0; font-size: 15px; font-weight: 500; margin-bottom: 6px; }
        .peran-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .role-card {
            position: relative; display: flex; align-items: center; justify-content: center; gap: .5rem; height: 48px; padding: 0 .5rem;
            background: #fff; border: 2px solid #EADFD3; border-radius: 6px; color: var(--coklat); font-weight: 600; cursor: pointer;
            transition: border-color .15s, background-color .15s;
        }
        .role-card input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
        .role-card:hover { border-color: #D9C8B8; }
        .role-card:has(input:focus-visible) { outline: 3px solid rgba(200,55,45,.3); outline-offset: 2px; }
        .role-card .role-icon { color: var(--redup); }
        .role-card:has(input:checked) { border-color: var(--merah); background: #FCF1EF; color: var(--merah-teks); }
        .role-card:has(input:checked) .role-icon { color: var(--merah); }
        .isian { position: relative; }
        .isian > .ikon-kiri { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--redup); pointer-events: none; display: flex; }
        .isian .field { box-sizing: border-box; padding-left: 44px; }
        .baris-ingat { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 15px; }
        .tautan-merah { color: var(--merah-teks); font-weight: 500; }
        .tombol-masuk {
            width: 100%; height: 48px; display: flex; align-items: center; justify-content: center; gap: 8px; border: 0; border-radius: 6px;
            background: var(--merah); color: #fff; font: inherit; font-weight: 600; cursor: pointer; transition: background-color .15s;
        }
        .tombol-masuk:hover { background: #B22F26; }
        .tombol-masuk:disabled { opacity: .7; cursor: wait; }
        .tombol-masuk:focus-visible { outline: 3px solid rgba(200,55,45,.35); outline-offset: 2px; }
        .catatan-akun { margin: 0; text-align: center; font-size: 14px; }
        .pesan { display: flex; gap: 10px; align-items: flex-start; padding: 10px 14px; margin-bottom: 12px; border-radius: 6px; font-size: 15px; }
        .pesan p { margin: 0; }
        .pesan--gagal { border: 1px solid #EFC5C0; background: #FCF1EF; color: var(--merah-teks); }
        .pesan--sukses { border: 1px solid #A7F3D0; background: #ECFDF5; color: #065F46; }

        /* ---------- Layar lebar: judul + orbit di kiri, kartu di kanan ---------- */
        @media (min-width: 1024px) {
            .layar { padding: 24px 40px 12px; }
            .isi { grid-template-columns: minmax(0, 1fr) 440px; gap: 48px; align-items: center; }
            .judul-blok { justify-content: flex-start; gap: clamp(24px, 4vw, 64px); }
            .judul { font-size: clamp(64px, min(7.6vw, 15vh), 150px); }
            .sapaan { font-size: 16px; }
            .tagline { display: block; margin: 14px 0 0; max-width: 32ch; font-size: 18px; line-height: 1.45; }
            .tagline strong { display: block; font-family: 'Fredoka', 'Inter', sans-serif; font-size: 22px; font-weight: 600; color: var(--coklat); }
            .orbit { --p: clamp(200px, min(22vw, 40vh), 360px); }
            .orbit-item:nth-child(even) { display: block; }
            .orbit-item img { box-shadow: 0 0 0 4px var(--krem), 0 0 0 6px var(--bambu); }
            .orbit-tengah .foto-bulat { box-shadow: 0 0 0 6px var(--krem), 0 0 0 8px var(--bambu); }
            .kartu-login { padding: 24px 26px 20px; }
            .kartu-kepala { margin-bottom: 18px; }
            .form-login { gap: 14px; }
            .role-card { height: 52px; }

            .dekor { display: block; position: absolute; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
            .apung { position: absolute; width: var(--w); left: var(--x); top: var(--y); opacity: var(--o); filter: blur(var(--b)); }
        }

        @media (min-width: 1024px) and (max-width: 1279px) {
            .judul-blok { flex-direction: column-reverse; align-items: flex-start; gap: 20px; }
            .apung:nth-child(4) { display: none; } /* terlalu dekat kartu di lebar ini */
        }

        /* ---------- Gerak (hanya jika pengguna tidak meminta gerak dikurangi) ---------- */
        @media (prefers-reduced-motion: no-preference) {
            .orbit-cincin { animation: putar 60s linear infinite; }
            .orbit-cincin .orbit-item img { animation: putar 60s linear infinite reverse; }
            .orbit-tengah .foto-bulat { animation: melayang 7s ease-in-out infinite; }
            .uap path { opacity: 0; animation: uap 4.5s ease-in-out infinite; }
            .uap path:nth-child(2) { animation-delay: 1.5s; }
            .uap path:nth-child(3) { animation-delay: 3s; }
            .apung { animation: apung var(--d) ease-in-out infinite alternate; }

            /* Masuk sekali saat dibuka, total < 1 detik. Kartu tidak pernah disembunyikan lama. */
            .masuk-judul { animation: masuk-kiri .8s cubic-bezier(.2,.7,.2,1) both; }
            .masuk-orbit { animation: masuk-skala .8s .1s cubic-bezier(.2,.7,.2,1) both; }
            .masuk-kartu { animation: masuk-naik .6s .2s cubic-bezier(.2,.7,.2,1) both; }
            @media (max-width: 1023px) {
                .masuk-judul, .masuk-orbit { animation-duration: .5s; animation-delay: 0s; }
                .masuk-kartu { animation-duration: .4s; animation-delay: .1s; }
            }
        }
        @keyframes putar { to { transform: rotate(360deg); } }
        @keyframes melayang { 0%,100% { transform: translateY(0) rotate(-4deg); } 50% { transform: translateY(-10px) rotate(4deg); } }
        @keyframes uap { 0% { opacity: 0; transform: translateY(18px); } 35% { opacity: .55; } 100% { opacity: 0; transform: translateY(-26px); } }
        @keyframes apung { from { transform: translate(0, 0) rotate(-6deg); } to { transform: translate(var(--dx), var(--dy)) rotate(8deg); } }
        @keyframes masuk-kiri { from { opacity: 0; transform: translateX(-40px); } }
        @keyframes masuk-skala { from { opacity: 0; transform: scale(.85) rotate(-20deg); } }
        @keyframes masuk-naik { from { opacity: 0; transform: translateY(24px); } }
    </style>
    {{-- Tanpa JS tombol lihat password tidak berguna: sembunyikan. --}}
    <noscript><style>.tombol-mata { display: none !important; }</style></noscript>
</head>
<body class="login antialiased">
@php
    $foto = fn ($nama) => asset('images/login/' . $nama . '.webp');
    // Urutan sudut: foto ganjil (0°, 120°, 240°) tetap tampil di HP, foto genap hanya di layar lebar.
    $orbitFoto = [
        ['siomay-ayam', 0], ['siomay-nori', 60], ['hisit', 120],
        ['lumpia-kulit-tahu-udang', 180], ['ekado', 240], ['kumis-naga', 300],
    ];
    // Foto latar: [file, lebar, x, y, opacity, blur, durasi, geser-x, geser-y]. Makin jauh = makin kecil, pudar, buram, lambat.
    $latarFoto = [
        ['lumpia-udang', '150px', '-4%', '84%', .55, '0px', '9s', '18px', '-22px'],
        ['siomay-ayam',  '84px',  '30%', '80%', .35, '2px', '13s', '-14px', '-16px'],
        ['kumis-naga',   '64px',  '3%',  '6%',  .3,  '3px', '15s', '16px', '20px'],
        ['ekado',        '96px',  '52%', '3%',  .4,  '1px', '11s', '-20px', '14px'],
    ];
    $peranLama = old('role', 'dapur');
    $daftarPeran = [
        'owner' => ['store', 'Owner', 'Lihat semua laporan'],
        'kasir' => ['receipt-text', 'Kasir', 'Catat pesanan & bayar'],
        'dapur' => ['chef-hat', 'Dapur', 'Antrian & produksi'],
    ];
@endphp

<main class="layar">
    <div class="dekor" aria-hidden="true">
        @foreach($latarFoto as [$file, $w, $x, $y, $o, $b, $d, $dx, $dy])
            <img src="{{ $foto($file) }}" alt="" width="200" height="200" decoding="async" class="foto-bulat apung"
                 style="--w: {{ $w }}; --x: {{ $x }}; --y: {{ $y }}; --o: {{ $o }}; --b: {{ $b }}; --d: {{ $d }}; --dx: {{ $dx }}; --dy: {{ $dy }}">
        @endforeach
    </div>

    <div class="isi">
        <h1 class="sr-only">Masuk ke Dimsum Bang Jek</h1>

        {{-- Judul besar + panggung orbit --}}
        <div class="judul-blok">
            <div class="masuk-judul">
                <p id="sapaan" class="sapaan">Selamat datang</p>
                <p class="anton judul" aria-hidden="true"><span>Dimsum</span><span>Bang Jek</span></p>
                <p class="tagline teks-redup"><strong>Produksi tertata, stok terjaga.</strong>Satu sistem untuk owner, kasir, dan dapur Dimsum Bang Jek.</p>
            </div>

            <div class="orbit masuk-orbit" aria-hidden="true">
                <div class="orbit-cincin">
                    @foreach($orbitFoto as [$file, $sudut])
                        <div class="orbit-item" style="--a: {{ $sudut }}deg">
                            <img src="{{ $foto($file) }}" alt="" width="120" height="120" decoding="async" class="foto-bulat">
                        </div>
                    @endforeach
                </div>
                <div class="orbit-tengah">
                    <svg class="uap" width="120" height="72" viewBox="0 0 100 60" aria-hidden="true">
                        <path d="M25 58 C15 45 35 35 25 22 C18 13 28 6 24 0"/>
                        <path d="M50 58 C40 44 60 34 50 20 C43 11 53 5 49 -2"/>
                        <path d="M75 58 C65 45 85 35 75 22 C68 13 78 6 74 0"/>
                    </svg>
                    <img src="{{ $foto('hakau') }}" alt="" width="500" height="500" fetchpriority="high" class="foto-bulat">
                </div>
            </div>
        </div>

        {{-- Kartu login --}}
        <section class="kartu-login masuk-kartu" aria-labelledby="judulMasuk">
            <div class="kartu-kepala">
                @include('partials.logo', ['class' => 'w-11 h-11 p-0.5 border border-brand-border'])
                <div>
                    <h2 id="judulMasuk" class="font-display">Masuk</h2>
                    <p class="teks-redup">Gunakan akun yang diberikan Owner.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="pesan pesan--sukses" role="status">
                    <i data-lucide="circle-check"></i>
                    <p>{{ session('success') }}</p>
                </div>
            @endif

            @if($errors->any())
                <div class="pesan pesan--gagal" role="alert">
                    <i data-lucide="circle-alert"></i>
                    <div>
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" id="loginForm" class="form-login">
                @csrf

                {{-- Peran: radio asli, jadi tetap bisa dipilih tanpa JS --}}
                <fieldset>
                    <legend>Masuk sebagai</legend>
                    <div class="peran-grid">
                        @foreach($daftarPeran as $nilai => [$ikon, $label, $petunjuk])
                            <label class="role-card" title="{{ $petunjuk }}">
                                <input type="radio" name="role" value="{{ $nilai }}" id="role-{{ $nilai }}" @checked($peranLama === $nilai)>
                                <i data-lucide="{{ $ikon }}" class="role-icon"></i><span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <label for="username" class="label-isian">Username</label>
                    <div class="isian">
                        <span class="ikon-kiri"><i data-lucide="user-round"></i></span>
                        <input type="text" name="username" id="username" value="{{ old('username') }}" placeholder="Masukkan username" required autocomplete="username" class="field">
                    </div>
                </div>

                <div>
                    <label for="password" class="label-isian">Password</label>
                    <div class="isian">
                        <span class="ikon-kiri"><i data-lucide="lock-keyhole"></i></span>
                        <input type="password" name="password" id="password" placeholder="Masukkan password" required autocomplete="current-password" class="field pr-12">
                        <button type="button" onclick="togglePasswordVisibility()" class="tombol-mata absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center teks-redup hover:text-brand-ink rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-red/30" title="Lihat/Sembunyikan Password" aria-label="Lihat atau sembunyikan password">
                            <span id="eyeIconOpen"><i data-lucide="eye"></i></span>
                            <span id="eyeIconClosed" class="hidden"><i data-lucide="eye-off"></i></span>
                        </button>
                    </div>
                </div>

                <div class="baris-ingat">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="remember" id="remember" class="w-[18px] h-[18px] accent-brand-red">
                        Ingat saya
                    </label>
                    <a href="javascript:void(0)" onclick="alert('Silakan hubungi Owner untuk mereset kata sandi Anda.')" class="tautan-merah hover:underline underline-offset-2">Lupa password?</a>
                </div>

                <button type="submit" id="submitBtn" class="tombol-masuk">
                    <span id="submitBtnIcon"><i data-lucide="log-in"></i></span>
                    <span id="submitBtnText">Masuk sebagai {{ $daftarPeran[$peranLama][1] ?? 'Dapur' }}</span>
                </button>

                <p class="catatan-akun teks-redup">Belum punya akun? <span class="text-brand-ink font-medium">Hubungi Owner.</span></p>
            </form>
        </section>
    </div>

    <footer class="footer-mini teks-redup">&copy; 2026 Dimsum Bang Jek &middot; Tim AstroBoys &middot; Foto: ilustrasi</footer>
</main>

<script>
    const roleTitles = { owner: 'Owner', kasir: 'Kasir', dapur: 'Dapur' };
    const peranTerpilih = () => (document.querySelector('input[name="role"]:checked') || {}).value || 'dapur';
    const setTeksTombol = () => { document.getElementById('submitBtnText').textContent = 'Masuk sebagai ' + roleTitles[peranTerpilih()]; };

    document.querySelectorAll('input[name="role"]').forEach((r) => r.addEventListener('change', setTeksTombol));

    function togglePasswordVisibility() {
        const passInput = document.getElementById('password');
        const show = passInput.type === 'password';
        passInput.type = show ? 'text' : 'password';
        document.getElementById('eyeIconOpen').classList.toggle('hidden', show);
        document.getElementById('eyeIconClosed').classList.toggle('hidden', !show);
    }

    // Sapaan sesuai jam di perangkat pengguna.
    (function () {
        const h = new Date().getHours();
        const waktu = h < 11 ? 'pagi' : h < 15 ? 'siang' : h < 18 ? 'sore' : 'malam';
        document.getElementById('sapaan').textContent = 'Selamat ' + waktu;
    })();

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
        setTeksTombol();
        window.renderIcons();
    });

    setTeksTombol();
</script>
</body>
</html>
