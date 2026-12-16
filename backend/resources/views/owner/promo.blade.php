@extends('owner.layout')

@section('title', 'Promo - Menu & Harga - Owner')
@section('page_title', 'Menu & Harga')

@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $gayaStatus = [
        'Berlaku'   => 'bg-[#E6F3EB] text-[#2E7D4F]',
        'Terjadwal' => 'bg-[#FBEBDC] text-[#A8571A]',
        'Berakhir'  => 'bg-[#F3ECE4] text-brand-secondary',
        'Nonaktif'  => 'bg-[#F3ECE4] text-brand-secondary',
    ];
    $tgl = fn ($d) => $d->locale('id')->translatedFormat('j M Y');
    $bukaUlang = $errors->any() && old('_form') === 'promo';
@endphp

@section('content')
@include('owner.partials.tab-menu')
<section class="kartu overflow-hidden" aria-labelledby="judulPromo">
    <div class="px-6 py-5 border-b border-brand-border flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 id="judulPromo" class="kartu-judul">Daftar Promo</h3>
            <p class="text-[15px] text-brand-secondary">Selama promo berlaku, kasir otomatis memakai harga promo.</p>
        </div>
        <button type="button" onclick="bukaFormPromo()" class="btn btn-primary">
            <i data-lucide="plus"></i> Buat Promo
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Diskon</th>
                    <th>Harga</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($promos as $promo)
                    @php $hargaNormal = (float) ($promo->product->harga ?? 0); @endphp
                    <tr>
                        <td class="font-semibold whitespace-nowrap">{{ $promo->product->nama ?? 'Produk' }}</td>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 font-semibold text-brand-red"><i data-lucide="badge-percent" class="!w-4 !h-4"></i>{{ $promo->label_diskon }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="text-[13px] text-brand-secondary line-through">{{ $rp($hargaNormal) }}</span>
                            <span class="font-semibold ml-1">{{ $rp($promo->hargaSetelahDiskon($hargaNormal)) }}</span>
                        </td>
                        <td class="text-brand-secondary whitespace-nowrap">{{ $tgl($promo->tanggal_mulai) }} &ndash; {{ $tgl($promo->tanggal_selesai) }}</td>
                        <td>
                            <span class="inline-flex items-center h-6 px-2 rounded-full text-[13px] font-semibold whitespace-nowrap {{ $gayaStatus[$promo->status_tampil] }}">{{ $promo->status_tampil }}</span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" class="btn btn-ghost btn-sm !px-2.5" title="Edit promo"
                                        onclick="bukaFormPromo(this)"
                                        data-url="{{ route('owner.promo.update', $promo) }}"
                                        data-id="{{ $promo->id }}"
                                        data-product="{{ $promo->product_id }}"
                                        data-tipe="{{ $promo->tipe }}"
                                        data-nilai="{{ (float) $promo->nilai }}"
                                        data-mulai="{{ $promo->tanggal_mulai->toDateString() }}"
                                        data-selesai="{{ $promo->tanggal_selesai->toDateString() }}"
                                        data-aktif="{{ $promo->is_active ? 1 : 0 }}">
                                    <i data-lucide="pencil" class="!w-4 !h-4"></i><span class="sr-only">Edit promo {{ $promo->product->nama ?? '' }}</span>
                                </button>
                                <form action="{{ route('owner.promo.toggle', $promo) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $promo->is_active ? 'btn-ghost !text-brand-red' : 'btn-secondary' }}">
                                        <i data-lucide="{{ $promo->is_active ? 'pause' : 'play' }}" class="!w-4 !h-4"></i>
                                        {{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="kosong">
                                <i data-lucide="badge-percent"></i>
                                <p class="kosong-judul">Belum ada promo</p>
                                <p class="kosong-sub">Buat promo untuk menu yang kurang laku. Lihat rekomendasinya di Dashboard.</p>
                                <button type="button" onclick="bukaFormPromo()" class="btn btn-primary mt-4"><i data-lucide="plus"></i> Buat Promo</button>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<!-- ==================== MODAL FORM PROMO ==================== -->
<div id="modalPromo" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="judulFormPromo">
    <div class="modal-panel max-w-lg">
        <div class="modal-kepala">
            <h3 id="judulFormPromo" class="kartu-judul">Buat Promo</h3>
            <button type="button" onclick="tutupFormPromo()" class="btn btn-ghost btn-sm" aria-label="Tutup"><i data-lucide="x"></i></button>
        </div>

        <form id="formPromo" method="POST" action="{{ $bukaUlang && old('_id') ? route('owner.promo.update', old('_id')) : route('owner.promo.store') }}">
            @csrf
            <input type="hidden" name="_form" value="promo">
            <input type="hidden" name="_id" id="promoId" value="{{ $bukaUlang ? old('_id') : '' }}">
            <div class="modal-isi space-y-4">
                <div>
                    <label for="product_id" class="label">Produk</label>
                    <select name="product_id" id="product_id" required class="field" onchange="hitungPratinjau()">
                        <option value="">Pilih produk…</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" data-harga="{{ (float) $p->harga }}"
                                @selected(($bukaUlang ? old('product_id') : $produkTerpilih) == $p->id)>{{ $p->nama }} ({{ $rp($p->harga) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tipe" class="label">Tipe diskon</label>
                        <select name="tipe" id="tipe" required class="field" onchange="hitungPratinjau()">
                            <option value="persen" @selected(($bukaUlang ? old('tipe') : 'persen') === 'persen')>Persen (%)</option>
                            <option value="nominal" @selected($bukaUlang && old('tipe') === 'nominal')>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label for="nilai" class="label">Besar diskon</label>
                        <input type="number" name="nilai" id="nilai" min="1" step="any" required value="{{ $bukaUlang ? old('nilai') : '' }}" placeholder="misal: 20" class="field" oninput="hitungPratinjau()">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tanggal_mulai" class="label">Tanggal mulai</label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" required value="{{ $bukaUlang ? old('tanggal_mulai') : now()->toDateString() }}" class="field">
                    </div>
                    <div>
                        <label for="tanggal_selesai" class="label">Tanggal selesai</label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" required value="{{ $bukaUlang ? old('tanggal_selesai') : now()->addDays(6)->toDateString() }}" class="field">
                    </div>
                </div>

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" id="is_active" value="1" class="w-5 h-5 accent-[#C8372D]" @checked($bukaUlang ? old('is_active') : true)>
                    <span class="text-[15px] font-medium">Promo aktif</span>
                </label>

                <div id="pratinjau" class="hidden px-4 py-3 rounded bg-brand-lightBg border border-brand-border text-[15px]"></div>
            </div>
            <div class="modal-kaki">
                <button type="button" onclick="tutupFormPromo()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan…"><i data-lucide="check"></i> Simpan Promo</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const urlSimpanPromo = @json(route('owner.promo.store'));
    const rupiah = n => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));

    // Tanpa argumen = promo baru; dengan tombol edit = isi form dari data-* tombol.
    function bukaFormPromo(tombol) {
        const form = document.getElementById('formPromo');
        if (tombol) {
            const d = tombol.dataset;
            form.action = d.url;
            document.getElementById('promoId').value = d.id;
            document.getElementById('product_id').value = d.product;
            document.getElementById('tipe').value = d.tipe;
            document.getElementById('nilai').value = d.nilai;
            document.getElementById('tanggal_mulai').value = d.mulai;
            document.getElementById('tanggal_selesai').value = d.selesai;
            document.getElementById('is_active').checked = d.aktif === '1';
            document.getElementById('judulFormPromo').textContent = 'Edit Promo';
        } else if (document.getElementById('promoId').value) {
            form.reset();
            form.action = urlSimpanPromo;
            document.getElementById('promoId').value = '';
            document.getElementById('judulFormPromo').textContent = 'Buat Promo';
        }
        hitungPratinjau();
        document.getElementById('modalPromo').classList.remove('hidden');
        document.getElementById('product_id').focus();
    }
    function tutupFormPromo() { document.getElementById('modalPromo').classList.add('hidden'); }

    function hitungPratinjau() {
        const opsi = document.getElementById('product_id').selectedOptions[0];
        const harga = opsi ? parseFloat(opsi.dataset.harga) : NaN;
        const nilai = parseFloat(document.getElementById('nilai').value);
        const kotak = document.getElementById('pratinjau');
        if (!harga || !nilai) { kotak.classList.add('hidden'); return; }

        const diskon = document.getElementById('tipe').value === 'persen' ? harga * nilai / 100 : nilai;
        const hasil = Math.round(harga - diskon);
        kotak.classList.remove('hidden');
        kotak.innerHTML = hasil > 0
            ? `Harga di kasir: <s class="text-brand-secondary">${rupiah(harga)}</s> <b class="text-brand-red">${rupiah(hasil)}</b>`
            : `<span class="text-brand-red font-medium">Diskon terlalu besar: harga promo harus lebih dari Rp 0.</span>`;
    }

    document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupFormPromo(); });
    document.getElementById('modalPromo').addEventListener('click', e => { if (e.target.id === 'modalPromo') tutupFormPromo(); });

    @if($bukaUlang)
        document.getElementById('judulFormPromo').textContent = @json(old('_id') ? 'Edit Promo' : 'Buat Promo');
        hitungPratinjau();
        document.getElementById('modalPromo').classList.remove('hidden');
    @elseif($produkTerpilih)
        bukaFormPromo();
    @endif
</script>
@endpush
@endsection
