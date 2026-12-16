// Uji black-box DimsumKu: TC-01 s.d. TC-14, data menu asli Dimsum Bang Jek (semua Rp14.000).
// Berjalan di database UJI hasil seeder (lihat siapkan-db.mjs). Stok awal seeder:
// Siomay Ayam 48, Hakau 4, Siomay Nori 6. TC berurutan dan saling bergantung.
import { test, expect } from '@playwright/test';

test.describe.configure({ mode: 'serial' });

const PASSWORD = 'password123';
const AKUN = { owner: 'owner', kasir: 'rina', dapur: 'agus' };

// Tanggal menurut zona waktu aplikasi (Asia/Jakarta)
const tanggal = (geserHari = 0) => {
    const d = new Date(Date.now() + geserHari * 86_400_000);
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(d); // YYYY-MM-DD
};
const angka = (teks) => Number(String(teks).replace(/[^\d-]/g, ''));

async function foto(page, nama) {
    await page.screenshot({ path: `hasil/screenshot/${nama}.png`, fullPage: true });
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
        await isiFormLogin(page, peran, AKUN[peran], PASSWORD);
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

const bersama = {}; // nilai yang dipakai TC berikutnya (kode transaksi, dll.)

test('TC-01 Login akun valid: tiap peran masuk ke halaman awalnya', async ({ page }) => {
    await isiFormLogin(page, 'kasir', AKUN.kasir, PASSWORD);
    await expect(page).toHaveURL(/\/kasir\/transaksi/);
    await foto(page, 'TC-01a-kasir-transaksi-baru');

    await isiFormLogin(page, 'owner', AKUN.owner, PASSWORD);
    await expect(page).toHaveURL(/\/owner\/dashboard/);
    await foto(page, 'TC-01b-owner-dasbor');

    await isiFormLogin(page, 'dapur', AKUN.dapur, PASSWORD);
    await expect(page).toHaveURL(/\/dapur\/antrian/);
    await foto(page, 'TC-01c-dapur-antrian');
});

test('TC-02 Password salah: tetap di login dengan pesan umum', async ({ page }) => {
    await isiFormLogin(page, 'owner', AKUN.owner, 'salah-sekali');
    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByText('Username atau password salah')).toBeVisible();
    await foto(page, 'TC-02-password-salah');
});

test('TC-03 Kasir membuka menu Owner: 403', async ({ page }) => {
    await masuk(page, 'kasir');
    const res = await page.goto('/owner/dashboard');
    expect(res.status()).toBe(403);
    await expect(page.getByRole('heading', { name: '403' })).toBeVisible();
    await foto(page, 'TC-03-kasir-akses-owner-403');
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
    await foto(page, 'TC-04a-form-tambah-produk');
    await modal.getByRole('button', { name: 'Simpan' }).click();

    await expect(page).toHaveURL(/\/owner\/produk/);
    const baris = page.locator('tr', { hasText: 'Dimsum Uji' });
    await expect(baris).toBeVisible();
    await expect(baris).toContainText('14.000');
    await foto(page, 'TC-04b-dimsum-uji-di-menu-harga');

    // UAT-06: tercatat stok awal 48
    await baris.getByRole('button', { name: 'Riwayat stok' }).click();
    await expect(page.locator('#riwayatContent')).toContainText('Stok awal');
    await expect(page.locator('#riwayatContent')).toContainText('48');
    await foto(page, 'TC-04c-riwayat-stok-awal');
});

test('TC-05 Harga tidak valid: kosong dan -5000 ditolak', async ({ page }) => {
    await masuk(page, 'owner');
    await page.goto('/owner/produk');
    const jumlahAwal = await page.locator('tbody tr').count();

    for (const harga of ['', '-5000']) {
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
        await expect(page.locator('[role="alert"]')).toContainText(/Harga/i);
        await foto(page, `TC-05-harga-${harga ? 'negatif' : 'kosong'}-ditolak`);
    }
    await page.goto('/owner/produk');
    await expect(page.locator('tbody tr')).toHaveCount(jumlahAwal);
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
    await foto(page, 'TC-06a-keranjang');

    await page.click('#btnSimpanTransaksi');
    const modal = page.locator('#modalSukses');
    await expect(modal).toContainText('Transaksi Berhasil');
    await expect(modal).toContainText('Rp 84.000');
    await expect(modal).toContainText('Rp 16.000');
    bersama.kode = (await modal.locator('h3 + p').textContent()).match(/TRX-\d+/)[0];
    await foto(page, 'TC-06b-transaksi-berhasil');
    console.log(`TC-06 kode transaksi: ${bersama.kode}`);
});

test('TC-07 Stok berkurang: Siomay Ayam 48->46, Hakau 4->3, Siomay Nori 6->3', async ({ page }) => {
    expect(bersama.stokSebelum).toEqual({ 'Siomay Ayam': 48, Hakau: 4, 'Siomay Nori': 6 });
    await masuk(page, 'kasir');
    const sesudah = await stokKasir(page, 'Siomay Ayam', 'Hakau', 'Siomay Nori');
    expect(sesudah).toEqual({ 'Siomay Ayam': 46, Hakau: 3, 'Siomay Nori': 3 });
    await foto(page, 'TC-07-stok-setelah-transaksi');
});

test('TC-08 Jumlah tidak wajar: melebihi stok diperingatkan; 0, -1, 999 ditolak', async ({ page }) => {
    await masuk(page, 'kasir');
    await page.goto('/kasir/transaksi');

    // Hakau tinggal 3: klik ke-4 memunculkan peringatan
    let peringatan = '';
    page.once('dialog', async (d) => { peringatan = d.message(); await d.accept(); });
    for (let i = 0; i < 4; i++) await page.locator('.product-card[data-nama="Hakau"]').click();
    expect(peringatan).toContain('hanya tersisa 3');
    await foto(page, 'TC-08a-melebihi-stok');

    // Jumlah 0, -1, 999 dikirim langsung (melewati tombol +/-) -> server menolak, stok tidak berubah
    for (const qty of ['0', '-1', '999']) {
        await page.goto('/kasir/transaksi');
        await page.locator('.product-card[data-nama="Hakau"]').click();
        await page.fill('#dibayarInput', '100000000');
        await page.locator('input[name="items[0][qty]"]').evaluate((el, v) => { el.value = v; }, qty);
        await page.locator('#transaksiForm').evaluate((f) => f.submit());
        await page.waitForLoadState('load');
        await expect(page.locator('#modalSukses')).toHaveCount(0);
        await expect(page.locator('[role="alert"]').first()).toBeVisible();
        await foto(page, `TC-08b-qty-${qty}-ditolak`);
    }
    expect((await stokKasir(page, 'Hakau')).Hakau).toBe(3);
});

test('TC-09 Tambah stok: Hakau +20, Siomay Nori +24 tercatat "Stok masuk"', async ({ page }) => {
    await masuk(page, 'owner');
    await page.goto('/owner/pemasok');
    await page.getByRole('link', { name: 'Catat Stok Masuk' }).first().click();
    await expect(page).toHaveURL(/\/owner\/stok-masuk/);

    const baris = page.locator('#itemsContainer .item-row');
    await expect(baris.nth(0).locator('select option:checked')).toHaveText(/Hakau \(stok: 3\)/);
    await expect(baris.nth(0).locator('input[type=number]')).toHaveValue('20');
    await expect(baris.nth(1).locator('select option:checked')).toHaveText(/Siomay Nori \(stok: 3\)/);
    await expect(baris.nth(1).locator('input[type=number]')).toHaveValue('24');
    await page.locator('#supplier_id').selectOption({ index: 1 });
    await foto(page, 'TC-09a-form-stok-masuk');

    await page.getByRole('button', { name: /Simpan/ }).click();
    await expect(page).toHaveURL(/\/owner\/pemasok/);
    await foto(page, 'TC-09b-tersimpan');

    await masuk(page, 'kasir');
    expect(await stokKasir(page, 'Hakau', 'Siomay Nori')).toEqual({ Hakau: 23, 'Siomay Nori': 27 });

    await masuk(page, 'owner');
    await page.goto('/owner/produk');
    await page.locator('tr', { hasText: 'Hakau' }).getByRole('button', { name: 'Riwayat stok' }).click();
    await expect(page.locator('#riwayatContent')).toContainText('Stok masuk');
    await expect(page.locator('#riwayatContent')).toContainText('20');
    await foto(page, 'TC-09c-riwayat-hakau-stok-masuk');
});

test('TC-10 Cari riwayat: filter hari ini 8 transaksi, kemarin 6', async ({ page }) => {
    await masuk(page, 'owner');
    const baris = page.locator('tbody tr[onclick]');

    await page.goto(`/owner/riwayat-transaksi?tanggal=${tanggal(0)}`);
    await expect(baris).toHaveCount(8);
    await expect(page.locator('tbody')).toContainText(bersama.kode);
    await foto(page, 'TC-10a-riwayat-hari-ini');

    // UAT-08: detail transaksi menampilkan item, dibayar, kembalian
    await baris.filter({ hasText: bersama.kode }).click();
    await expect(page.getByText('Siomay Nori').last()).toBeVisible();
    await expect(page.locator('main')).toContainText('Rp 100.000');
    await expect(page.locator('main')).toContainText('Rp 16.000');
    await foto(page, 'TC-10b-detail-transaksi');

    await page.goto(`/owner/riwayat-transaksi?tanggal=${tanggal(-1)}`);
    await expect(baris).toHaveCount(6);
    await foto(page, 'TC-10c-riwayat-kemarin');
});

test('TC-11 Laporan penjualan: harian dan bulanan sesuai riwayat transaksi', async ({ page }) => {
    await masuk(page, 'owner');

    // Pembanding: jumlah kolom Total semua transaksi hari ini di riwayat (tidak ada yang batal)
    await page.goto(`/owner/riwayat-transaksi?tanggal=${tanggal(0)}`);
    const totalRiwayat = (await page.locator('tbody tr[onclick] td:nth-child(5)').allTextContents())
        .reduce((jml, t) => jml + angka(t), 0);
    const ringkasan = page.locator('section[aria-label="Ringkasan periode"]');

    await page.goto(`/owner/laporan?periode=Harian&tanggal=${tanggal(0)}`);
    const harian = angka(await ringkasan.locator('p.font-display').nth(0).textContent());
    await expect(ringkasan.locator('p.font-display').nth(1)).toHaveText('8');
    await foto(page, 'TC-11a-laporan-harian');

    await page.goto(`/owner/laporan?periode=Bulanan&tanggal=${tanggal(0)}`);
    const bulanan = angka(await ringkasan.locator('p.font-display').nth(0).textContent());
    await foto(page, 'TC-11b-laporan-bulanan');

    expect(harian).toBe(totalRiwayat);
    expect(harian % 14000).toBe(0); // semua menu Rp14.000
    expect(bulanan).toBeGreaterThanOrEqual(harian);
    console.log(`TC-11 harian Rp${harian.toLocaleString('id-ID')}, bulanan Rp${bulanan.toLocaleString('id-ID')}`);
});

test('TC-12 Status pesanan: dapur mengubah status, tampil di kasir dan owner', async ({ page }) => {
    await masuk(page, 'dapur');
    const tiket = () => page.locator('article.tiket', { hasText: bersama.kode });

    for (const [tombol, status] of [['Mulai masak', 'Diproses'], ['Tandai siap', 'Siap'], ['Sudah diambil', 'Selesai']]) {
        await page.goto('/dapur/antrian');
        await tiket().getByRole('button', { name: tombol }).click();
        await page.waitForLoadState('load');
        await foto(page, `TC-12-dapur-${status.toLowerCase()}`);

        await masuk(page, 'kasir');
        await page.goto(`/kasir/riwayat?selected=${bersama.kode}`);
        await expect(page.locator('tr', { hasText: bersama.kode })).toContainText(status);

        await masuk(page, 'owner');
        await page.goto(`/owner/riwayat-transaksi?tanggal=${tanggal(0)}`);
        await expect(page.locator('tr', { hasText: bersama.kode })).toContainText(status);

        await masuk(page, 'dapur');
    }
    await page.goto('/dapur/antrian');
    await expect(tiket()).toHaveCount(0); // pesanan selesai keluar dari antrian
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
    bersama.ukuranCadangan = ukuran;
    console.log(`TC-13 ukuran cadangan: ${ukuran}`);
    await foto(page, 'TC-13-cadangan-dibuat');
});

test('TC-14 Restore: produk yang dinonaktifkan aktif kembali setelah dipulihkan', async ({ page }) => {
    await masuk(page, 'owner');

    // Nonaktifkan "Dimsum Uji" setelah cadangan TC-13 dibuat
    await page.goto('/owner/produk');
    page.once('dialog', (d) => d.accept());
    await page.locator('tr', { hasText: 'Dimsum Uji' }).getByRole('button', { name: /Hapus/ }).click();
    await page.waitForLoadState('load');
    await expect(page.locator('tr', { hasText: 'Dimsum Uji' })).toHaveCount(0);
    await foto(page, 'TC-14a-dimsum-uji-nonaktif');

    // Pulihkan cadangan TC-13 (baris teratas)
    await page.goto('/owner/pencadangan');
    await page.locator('tbody tr').first().getByRole('button', { name: 'Pulihkan' }).click();
    await page.fill('#konfirmasi', 'PULIHKAN');
    await foto(page, 'TC-14b-konfirmasi-pulihkan');
    await page.click('#tombolPulihkan');
    await page.waitForLoadState('load');
    await expect(page.locator('[role="alert"]')).toHaveCount(0);

    await page.goto('/owner/produk');
    await expect(page.locator('tr', { hasText: 'Dimsum Uji' })).toBeVisible();
    await foto(page, 'TC-14c-dimsum-uji-aktif-kembali');
});
