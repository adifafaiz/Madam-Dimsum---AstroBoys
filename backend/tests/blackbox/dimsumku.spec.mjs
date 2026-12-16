// Uji black-box DimsumKu: TC-01 s.d. TC-14, data menu asli Dimsum Bang Jek (semua Rp14.000).
// Berjalan di database UJI (lihat siapkan-db.mjs): hasil seeder, atau SALINAN database UAT
// (BLACKBOX_DB_SUMBER). Prasyarat skenario: Hakau 4, Siomay Nori 6, Siomay Ayam >= 2.
// TC berurutan dan saling bergantung. Hasil aktual tiap TC dicatat ke hasil/hasil-aktual.json.
import { test, expect } from '@playwright/test';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { akunUji } from './lingkungan.mjs';

test.describe.configure({ mode: 'serial' });

// Username & password dari environment variable / .env.blackbox (lihat .env.blackbox.example)
const AKUN = akunUji();

// Tanggal menurut zona waktu aplikasi (Asia/Jakarta)
const tanggal = (geserHari = 0) => {
    const d = new Date(Date.now() + geserHari * 86_400_000);
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(d); // YYYY-MM-DD
};
const angka = (teks) => Number(String(teks).replace(/[^\d-]/g, ''));
const rp = (n) => `Rp${Number(n).toLocaleString('id-ID')}`;

/** Screenshot utama: TC-01.png; pelengkap: TC-01-a.png, TC-01-b.png, ... */
async function foto(page, nama) {
    await page.screenshot({ path: `hasil/${nama}.png`, fullPage: true });
}

/** Catat data uji & hasil aktual untuk tabel ringkasan. */
const BERKAS_HASIL = 'hasil/hasil-aktual.json';
function catat(id, dataUji, hasilAktual) {
    const isi = existsSync(BERKAS_HASIL) ? JSON.parse(readFileSync(BERKAS_HASIL, 'utf8')) : {};
    isi[id] = { dataUji, hasilAktual };
    writeFileSync(BERKAS_HASIL, JSON.stringify(isi, null, 2));
}

async function isiFormLogin(page, peran, username, password) {
    await page.context().clearCookies(); // halaman login mengalihkan user yang sudah masuk
    await page.goto('/login');
    await page.locator(`#role-${peran}`).check({ force: true });
    await page.fill('#username', username);
    await page.fill('#password', password);
    await Promise.all([page.waitForLoadState('load'), page.click('#submitBtn')]);
}

// Login dibatasi 5x/menit per username (NFR keamanan), jadi tiap peran login lewat formulir
// sekali saja; selanjutnya cookie sesinya dipakai ulang.
const sesi = {};
async function masuk(page, peran) {
    if (!sesi[peran]) {
        await isiFormLogin(page, peran, AKUN[peran].username, AKUN[peran].password);
        await expect(page).not.toHaveURL(/\/login/);
        sesi[peran] = await page.context().cookies();
        return;
    }
    await page.context().clearCookies();
    await page.context().addCookies(sesi[peran]);
}

/** Stok per nama produk, dibaca dari katalog kasir (data-stok). */
async function stokKasir(page, ...nama) {
    await page.goto('/kasir/transaksi');
    const hasil = {};
    for (const n of nama) {
        hasil[n] = Number(await page.locator(`.product-card[data-nama="${n}"]`).getAttribute('data-stok'));
    }
    return hasil;
}

/** Baris riwayat transaksi owner pada tanggal tertentu: [{kode, status, total}] */
async function riwayatOwner(page, tgl) {
    await page.goto(`/owner/riwayat-transaksi?tanggal=${tgl}`);
    const baris = page.locator('tbody tr[onclick]');
    const hasil = [];
    for (let i = 0; i < await baris.count(); i++) {
        const sel = baris.nth(i).locator('td');
        hasil.push({
            kode: (await sel.nth(0).textContent()).trim(),
            status: (await sel.nth(3).textContent()).trim(),
            total: angka(await sel.nth(4).textContent()),
        });
    }
    return hasil;
}

const bersama = {}; // nilai yang dipakai TC berikutnya (kode transaksi, stok, dll.)

test('TC-01 Login akun valid: tiap peran masuk ke halaman awalnya', async ({ page }) => {
    await isiFormLogin(page, 'kasir', AKUN.kasir.username, AKUN.kasir.password);
    await expect(page).toHaveURL(/\/kasir\/transaksi/);
    await foto(page, 'TC-01-a');

    await isiFormLogin(page, 'owner', AKUN.owner.username, AKUN.owner.password);
    await expect(page).toHaveURL(/\/owner\/dashboard/);
    await foto(page, 'TC-01');

    await isiFormLogin(page, 'dapur', AKUN.dapur.username, AKUN.dapur.password);
    await expect(page).toHaveURL(/\/dapur\/antrian/);
    await foto(page, 'TC-01-b');

    catat('TC-01', `owner "${AKUN.owner.username}", kasir "${AKUN.kasir.username}", dapur "${AKUN.dapur.username}" + password benar`,
        'Kasir → Transaksi Baru, Owner → Dasbor, Dapur → Antrian Pesanan');
});

test('TC-02 Password salah: tetap di login dengan pesan umum', async ({ page }) => {
    await isiFormLogin(page, 'owner', AKUN.owner.username, 'salah-sekali');
    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByText('Username atau password salah')).toBeVisible();
    await foto(page, 'TC-02');
    catat('TC-02', `owner "${AKUN.owner.username}", password "salah-sekali"`,
        'Tetap di halaman login, pesan "Username atau password salah."');
});

test('TC-03 Kasir membuka menu Owner: 403', async ({ page }) => {
    await masuk(page, 'kasir');
    const res = await page.goto('/owner/dashboard');
    expect(res.status()).toBe(403);
    await expect(page.getByRole('heading', { name: '403' })).toBeVisible();
    await foto(page, 'TC-03');
    catat('TC-03', `login kasir "${AKUN.kasir.username}", buka /owner/dashboard`, `HTTP ${res.status()} (403 Forbidden)`);
});

test('TC-04 Tambah produk: "Dimsum Uji" tersimpan di Menu & Harga', async ({ page }) => {
    await masuk(page, 'owner');
    await page.getByRole('link', { name: 'Menu & Harga' }).first().click();
    await expect(page).toHaveURL(/\/owner\/produk/);
    await expect(page.getByRole('link', { name: 'Daftar Menu' })).toBeVisible();

    await page.getByRole('button', { name: 'Tambah Produk' }).first().click();
    const modal = page.locator('#modalTambahProduk');
    await modal.locator('#nama').fill('Dimsum Uji');
    await modal.locator('#harga').fill('14000');
    await modal.locator('#stok').fill('48');
    await modal.locator('#stok_minimum').fill('10');
    await modal.locator('#kategori').selectOption('Dimsum Kukus');
    await foto(page, 'TC-04-a');
    await modal.getByRole('button', { name: 'Simpan' }).click();

    await expect(page).toHaveURL(/\/owner\/produk/);
    const baris = page.locator('tr', { hasText: 'Dimsum Uji' });
    await expect(baris).toBeVisible();
    await expect(baris).toContainText('14.000');
    await foto(page, 'TC-04');

    // UAT-06: tercatat stok awal 48
    await baris.getByRole('button', { name: 'Riwayat stok' }).click();
    await expect(page.locator('#riwayatContent')).toContainText('Stok awal');
    await expect(page.locator('#riwayatContent')).toContainText('48');
    await foto(page, 'TC-04-b');
    catat('TC-04', 'Dimsum Uji, Dimsum Kukus, Rp14.000, stok 48, minimum 10',
        '"Dimsum Uji" tersimpan di Menu & Harga (Rp14.000); riwayat stok: Stok awal 48');
});

test('TC-05 Harga tidak valid: kosong dan -5000 ditolak', async ({ page }) => {
    await masuk(page, 'owner');
    await page.goto('/owner/produk');
    const jumlahAwal = await page.locator('tbody tr').count();
    const pesan = [];

    const pesanDiharapkan = { '': 'Harga jual wajib diisi.', '-5000': 'Harga jual tidak boleh kurang dari 0.' };
    for (const [harga, akhiran] of [['', '-a'], ['-5000', '']]) {
        await page.getByRole('button', { name: 'Tambah Produk' }).first().click();
        const modal = page.locator('#modalTambahProduk');
        await modal.locator('#nama').fill(`Harga Salah ${harga || 'kosong'}`);
        await modal.locator('#harga').fill(harga);
        await modal.locator('#kategori').selectOption('Dimsum Kukus');

        // 1) Browser menolak (validasi form)
        expect(await modal.locator('#harga').evaluate((el) => el.validity.valid)).toBe(false);
        // 2) Server juga menolak bila validasi browser dilewati
        await modal.locator('form').evaluate((f) => { f.noValidate = true; });
        await modal.getByRole('button', { name: 'Simpan' }).click();
        const alert = page.locator('[role="alert"]');
        await expect(alert).toContainText(pesanDiharapkan[harga]);
        pesan.push(`"${(await alert.innerText()).trim().split('\n')[0]}"`);
        await foto(page, `TC-05${akhiran}`);
    }
    await page.goto('/owner/produk');
    await expect(page.locator('tbody tr')).toHaveCount(jumlahAwal);
    catat('TC-05', 'Harga kosong; harga -5000',
        `Keduanya ditolak (browser & server): ${pesan.join(', ')}; jumlah produk tidak bertambah`);
});

test('TC-06 Catat transaksi: Siomay Ayam x2, Hakau x1, Siomay Nori x3, bayar 100.000', async ({ page }) => {
    await masuk(page, 'kasir');
    bersama.stokSebelum = await stokKasir(page, 'Siomay Ayam', 'Hakau', 'Siomay Nori');

    const pesanan = [['Siomay Ayam', 2], ['Hakau', 1], ['Siomay Nori', 3]];
    for (const [nama, qty] of pesanan) {
        for (let i = 0; i < qty; i++) await page.locator(`.product-card[data-nama="${nama}"]`).click();
    }
    await page.fill('#dibayarInput', '100000');
    await expect(page.locator('#totalDisplay')).toHaveText('Rp 84.000');
    await expect(page.locator('#kembalianDisplay')).toHaveText('Rp 16.000');
    await foto(page, 'TC-06-a');

    await page.click('#btnSimpanTransaksi');
    const modal = page.locator('#modalSukses');
    await expect(modal).toContainText('Transaksi Berhasil');
    await expect(modal).toContainText('Rp 84.000');
    await expect(modal).toContainText('Rp 16.000');
    bersama.kode = (await modal.locator('h3 + p').textContent()).match(/TRX-\d+/)[0];
    await foto(page, 'TC-06');
    catat('TC-06', 'Siomay Ayam ×2, Hakau ×1, Siomay Nori ×3 (@Rp14.000), uang diterima Rp100.000',
        `Total Rp84.000, kembalian Rp16.000, tersimpan sebagai ${bersama.kode}`);
});

test('TC-07 Stok berkurang: Siomay Ayam -2, Hakau 4->3, Siomay Nori 6->3', async ({ page }) => {
    const s0 = bersama.stokSebelum;
    expect(s0.Hakau, 'prasyarat: stok Hakau 4').toBe(4);
    expect(s0['Siomay Nori'], 'prasyarat: stok Siomay Nori 6').toBe(6);
    await masuk(page, 'kasir');
    const s1 = await stokKasir(page, 'Siomay Ayam', 'Hakau', 'Siomay Nori');
    expect(s1).toEqual({ 'Siomay Ayam': s0['Siomay Ayam'] - 2, Hakau: 3, 'Siomay Nori': 3 });
    bersama.stokSesudah = s1;
    await foto(page, 'TC-07');
    catat('TC-07', `Stok sebelum: Siomay Ayam ${s0['Siomay Ayam']}, Hakau ${s0.Hakau}, Siomay Nori ${s0['Siomay Nori']}`,
        `Siomay Ayam ${s0['Siomay Ayam']}→${s1['Siomay Ayam']}, Hakau ${s0.Hakau}→${s1.Hakau}, Siomay Nori ${s0['Siomay Nori']}→${s1['Siomay Nori']}`);
});

test('TC-08 Jumlah tidak wajar: melebihi stok diperingatkan; 0, -1, 999 ditolak', async ({ page }) => {
    await masuk(page, 'kasir');
    const stokHakau = (await stokKasir(page, 'Hakau')).Hakau;

    // Klik melebihi stok memunculkan peringatan
    let peringatan = '';
    page.once('dialog', async (d) => { peringatan = d.message(); await d.accept(); });
    for (let i = 0; i <= stokHakau; i++) await page.locator('.product-card[data-nama="Hakau"]').click();
    expect(peringatan).toContain(`hanya tersisa ${stokHakau}`);
    await foto(page, 'TC-08');

    // Jumlah 0, -1, 999 dikirim langsung (melewati tombol +/-) -> server menolak, stok tidak berubah
    const pesan = [];
    for (const [qty, akhiran] of [['0', 'a'], ['-1', 'b'], ['999', 'c']]) {
        await page.goto('/kasir/transaksi');
        await page.locator('.product-card[data-nama="Hakau"]').click();
        await page.fill('#dibayarInput', '100000000');
        await page.locator('input[name="items[0][qty]"]').evaluate((el, v) => { el.value = v; }, qty);
        await page.locator('#transaksiForm').evaluate((f) => f.submit());
        await page.waitForLoadState('load');
        await expect(page.locator('#modalSukses')).toHaveCount(0);
        const alert = page.locator('[role="alert"]').first();
        await expect(alert).toBeVisible();
        pesan.push(`${qty}: "${(await alert.innerText()).trim().split('\n')[0]}"`);
        await foto(page, `TC-08-${akhiran}`);
    }
    expect((await stokKasir(page, 'Hakau')).Hakau).toBe(stokHakau);
    catat('TC-08', `Hakau (stok ${stokHakau}) diklik ${stokHakau + 1}×; jumlah 0, -1, 999`,
        `Peringatan "${peringatan}"; ditolak — ${pesan.join('; ')}; stok Hakau tetap ${stokHakau}`);
});

test('TC-09 Tambah stok: Hakau +20, Siomay Nori +24 tercatat "Stok masuk"', async ({ page }) => {
    const s0 = bersama.stokSesudah;
    await masuk(page, 'owner');
    await page.goto('/owner/pemasok');
    await page.getByRole('link', { name: 'Catat Stok Masuk' }).first().click();
    await expect(page).toHaveURL(/\/owner\/stok-masuk/);

    const baris = page.locator('#itemsContainer .item-row');
    await expect(baris.nth(0).locator('select option:checked')).toHaveText(new RegExp(`Hakau \\(stok: ${s0.Hakau}\\)`));
    await expect(baris.nth(0).locator('input[type=number]')).toHaveValue('20');
    await expect(baris.nth(1).locator('select option:checked')).toHaveText(new RegExp(`Siomay Nori \\(stok: ${s0['Siomay Nori']}\\)`));
    await expect(baris.nth(1).locator('input[type=number]')).toHaveValue('24');
    await page.locator('#supplier_id').selectOption({ index: 1 });
    const pemasok = (await page.locator('#supplier_id option:checked').textContent()).trim();
    await foto(page, 'TC-09-a');

    await page.getByRole('button', { name: /Simpan/ }).click();
    await expect(page).toHaveURL(/\/owner\/pemasok/);
    await foto(page, 'TC-09-b');

    await masuk(page, 'kasir');
    const s1 = await stokKasir(page, 'Hakau', 'Siomay Nori');
    expect(s1).toEqual({ Hakau: s0.Hakau + 20, 'Siomay Nori': s0['Siomay Nori'] + 24 });

    await masuk(page, 'owner');
    await page.goto('/owner/produk');
    await page.locator('tr', { hasText: 'Hakau' }).getByRole('button', { name: 'Riwayat stok' }).click();
    await expect(page.locator('#riwayatContent')).toContainText('Stok masuk');
    await expect(page.locator('#riwayatContent')).toContainText('20');
    await foto(page, 'TC-09');
    catat('TC-09', `${pemasok}: Hakau +20, Siomay Nori +24`,
        `Hakau ${s0.Hakau}→${s1.Hakau}, Siomay Nori ${s0['Siomay Nori']}→${s1['Siomay Nori']}; riwayat stok tercatat "Stok masuk"`);
});

test('TC-10 Cari riwayat: filter per tanggal hari ini dan kemarin', async ({ page }) => {
    await masuk(page, 'owner');
    const hariIni = await riwayatOwner(page, tanggal(0));
    expect(hariIni.map((r) => r.kode)).toContain(bersama.kode);
    // setiap baris hasil filter memang bertanggal hari ini
    const tglTampil = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short' })
        .format(new Date());
    for (const waktu of await page.locator('tbody tr[onclick] td:nth-child(2)').allTextContents()) {
        expect(waktu.trim().startsWith(tglTampil)).toBe(true);
    }
    await foto(page, 'TC-10-a');

    // UAT-08: detail transaksi menampilkan item, dibayar, kembalian
    await page.locator('tbody tr[onclick]', { hasText: bersama.kode }).click();
    await expect(page.getByText('Siomay Nori').last()).toBeVisible();
    await expect(page.locator('main')).toContainText('Rp 100.000');
    await expect(page.locator('main')).toContainText('Rp 16.000');
    await foto(page, 'TC-10');

    const kemarin = await riwayatOwner(page, tanggal(-1));
    await foto(page, 'TC-10-b');
    catat('TC-10', `Filter tanggal ${tanggal(0)} (hari ini) dan ${tanggal(-1)} (kemarin)`,
        `Hari ini ${hariIni.length} transaksi (termasuk ${bersama.kode}), kemarin ${kemarin.length}; ` +
        `detail ${bersama.kode} menampilkan item, dibayar Rp100.000, kembalian Rp16.000`);
});

test('TC-11 Laporan penjualan: harian dan bulanan sesuai riwayat transaksi', async ({ page }) => {
    await masuk(page, 'owner');

    // Pembanding: transaksi hari ini yang tidak batal di halaman riwayat
    const aktif = (await riwayatOwner(page, tanggal(0))).filter((r) => r.status !== 'Dibatalkan');
    const totalRiwayat = aktif.reduce((jml, r) => jml + r.total, 0);
    const ringkasan = page.locator('section[aria-label="Ringkasan periode"]');

    await page.goto(`/owner/laporan?periode=Harian&tanggal=${tanggal(0)}`);
    const harian = angka(await ringkasan.locator('p.font-display').nth(0).textContent());
    const trxHarian = angka(await ringkasan.locator('p.font-display').nth(1).textContent());
    await foto(page, 'TC-11');

    await page.goto(`/owner/laporan?periode=Bulanan&tanggal=${tanggal(0)}`);
    const bulanan = angka(await ringkasan.locator('p.font-display').nth(0).textContent());
    const trxBulanan = angka(await ringkasan.locator('p.font-display').nth(1).textContent());
    await foto(page, 'TC-11-a');

    expect(harian).toBe(totalRiwayat);
    expect(trxHarian).toBe(aktif.length);
    expect(harian).toBeGreaterThanOrEqual(84000);
    expect(bulanan).toBeGreaterThanOrEqual(harian);
    catat('TC-11', `Periode Harian (${tanggal(0)}) dan Bulanan`,
        `Harian ${rp(harian)} (${trxHarian} transaksi, sama dengan riwayat), bulanan ${rp(bulanan)} (${trxBulanan} transaksi)`);
});

test('TC-12 Status pesanan: dapur mengubah status, tampil di kasir dan owner', async ({ page }) => {
    await masuk(page, 'dapur');
    const tiket = () => page.locator('article.tiket', { hasText: bersama.kode });
    const urutan = [['Mulai masak', 'Diproses', 'a'], ['Tandai siap', 'Siap diambil', 'b'], ['Sudah diambil', 'Selesai', '']];

    for (const [tombol, status, akhiran] of urutan) {
        await page.goto('/dapur/antrian');
        await tiket().getByRole('button', { name: tombol }).click();
        await page.waitForLoadState('load');
        if (akhiran) await foto(page, `TC-12-${akhiran}`);

        await masuk(page, 'kasir');
        await page.goto(`/kasir/riwayat?selected=${bersama.kode}`);
        await expect(page.locator('tr', { hasText: bersama.kode })).toContainText(status);

        await masuk(page, 'owner');
        await page.goto(`/owner/riwayat-transaksi?tanggal=${tanggal(0)}&selected=${bersama.kode}`);
        await expect(page.locator('tr', { hasText: bersama.kode })).toContainText(status);
        if (!akhiran) await foto(page, 'TC-12');

        await masuk(page, 'dapur');
    }
    await page.goto('/dapur/antrian');
    await expect(tiket()).toHaveCount(0); // pesanan selesai keluar dari antrian
    catat('TC-12', `${bersama.kode}: baru → diproses → siap → selesai (akun dapur "${AKUN.dapur.username}")`,
        'Setiap perubahan status langsung tampil di riwayat kasir dan owner; pesanan selesai keluar dari antrian');
});

test('TC-13 Backup: berkas cadangan dibuat dan ukurannya tampil', async ({ page }) => {
    await masuk(page, 'owner');
    await page.goto('/owner/pencadangan');
    await page.getByRole('button', { name: 'Cadangkan Sekarang' }).click();
    await page.waitForLoadState('load');

    const barisPertama = page.locator('tbody tr').first();
    await expect(barisPertama).toContainText(/manual/i);
    const ukuran = (await barisPertama.locator('td').nth(1).textContent()).trim();
    expect(ukuran).toMatch(/\d+ (KB|MB)/);
    await foto(page, 'TC-13');
    catat('TC-13', 'Klik "Cadangkan Sekarang"', `Cadangan manual berhasil dibuat, ukuran ${ukuran}`);
});

test('TC-14 Restore: produk yang dinonaktifkan aktif kembali setelah dipulihkan', async ({ page }) => {
    await masuk(page, 'owner');

    // Nonaktifkan "Dimsum Uji" setelah cadangan TC-13 dibuat
    await page.goto('/owner/produk');
    page.once('dialog', (d) => d.accept());
    await page.locator('tr', { hasText: 'Dimsum Uji' }).getByRole('button', { name: /Hapus/ }).click();
    await page.waitForLoadState('load');
    await expect(page.locator('tr', { hasText: 'Dimsum Uji' })).toHaveCount(0);
    await foto(page, 'TC-14-a');

    // Pulihkan cadangan TC-13 (baris teratas)
    await page.goto('/owner/pencadangan');
    await page.locator('tbody tr').first().getByRole('button', { name: 'Pulihkan' }).click();
    await page.fill('#konfirmasi', 'PULIHKAN');
    await foto(page, 'TC-14-b');
    await page.click('#tombolPulihkan');
    await page.waitForLoadState('load');
    await expect(page.locator('[role="alert"]')).toHaveCount(0);

    await page.goto('/owner/produk');
    await expect(page.locator('tr', { hasText: 'Dimsum Uji' })).toBeVisible();
    await foto(page, 'TC-14');
    catat('TC-14', 'Nonaktifkan "Dimsum Uji" setelah backup TC-13, lalu pulihkan backup itu',
        '"Dimsum Uji" aktif kembali di Menu & Harga setelah dipulihkan');
});
