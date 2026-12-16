// Evidence final TC-01..TC-14 pada SALINAN database UAT, tanpa menulis ke database aslinya.
// Pemakaian (dari backend/tests/blackbox):  node jalankan-salinan-uat.mjs
//   1. sidik jari database asli (read-only)
//   2. Playwright: server port 8130 memakai hasil/db-uji.sqlite = salinan database asli
//   3. hapus salinan, pastikan server berhenti
//   4. sidik jari lagi, harus identik; tulis hasil/ringkasan-tc.md
import { spawnSync, execFileSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { BACKEND, DB_UJI, BASE_URL, akunUji } from './lingkungan.mjs';

akunUji(); // berhenti lebih awal bila kredensial uji belum diisi

const DB_ASLI = process.env.BLACKBOX_DB_SUMBER || join(BACKEND, 'database/database.sqlite');
const HASIL = new URL('./hasil/', import.meta.url);
const sidikJari = () => JSON.parse(execFileSync('php', ['sidik-jari.php', DB_ASLI], { encoding: 'utf8' }));

// Bersihkan evidence lama (hanya isi folder hasil/)
if (existsSync(HASIL)) {
    for (const f of readdirSync(HASIL)) {
        if (/^TC-\d{2}.*\.png$/.test(f) || ['hasil-aktual.json', 'hasil.json', 'ringkasan-tc.md'].includes(f)) {
            rmSync(new URL(f, HASIL));
        }
    }
}

const sebelum = sidikJari();
writeFileSync(new URL('sidik-jari-sebelum.json', HASIL), JSON.stringify(sebelum, null, 2));
console.log('Sidik jari database asli (sebelum):', sebelum);

const run = spawnSync('npx playwright test', {
    stdio: 'inherit',
    shell: true,
    env: {
        ...process.env,
        BLACKBOX_DB_SUMBER: DB_ASLI,
    },
});

// Hapus salinan database (coba ulang sebentar jika masih dipegang proses server yang sedang berhenti)
for (let i = 0; i < 20 && existsSync(DB_UJI); i++) {
    try { rmSync(DB_UJI); } catch { await new Promise((r) => setTimeout(r, 500)); }
}
let serverMati = false;
try { await fetch(`${BASE_URL}/login`, { signal: AbortSignal.timeout(3000) }); } catch { serverMati = true; }

const sesudah = sidikJari();
writeFileSync(new URL('sidik-jari-sesudah.json', HASIL), JSON.stringify(sesudah, null, 2));
// Bandingkan isi data; hash/waktu file dilaporkan terpisah (bisa berubah hanya karena sesi login di server lain)
const beda = Object.keys(sebelum).filter((k) => !['sha256', 'diubah'].includes(k))
    .filter((k) => JSON.stringify(sebelum[k]) !== JSON.stringify(sesudah[k]));

// Tabel ringkasan
const SKENARIO = {
    'TC-01': 'Login akun valid', 'TC-02': 'Password salah', 'TC-03': 'Kasir buka menu Owner',
    'TC-04': 'Tambah produk', 'TC-05': 'Harga tidak valid', 'TC-06': 'Catat transaksi',
    'TC-07': 'Stok berkurang', 'TC-08': 'Jumlah tidak wajar', 'TC-09': 'Tambah stok',
    'TC-10': 'Cari riwayat', 'TC-11': 'Laporan penjualan', 'TC-12': 'Status pesanan',
    'TC-13': 'Backup', 'TC-14': 'Restore',
};
const aktual = existsSync(new URL('hasil-aktual.json', HASIL))
    ? JSON.parse(readFileSync(new URL('hasil-aktual.json', HASIL), 'utf8')) : {};
const status = {};
const laporanJson = new URL('hasil.json', HASIL);
if (existsSync(laporanJson)) {
    const kumpulkan = (suite) => {
        for (const spec of suite.specs || []) {
            const id = spec.title.slice(0, 5);
            const st = spec.tests[0]?.results.at(-1)?.status ?? 'skipped';
            status[id] = { passed: 'Lulus', failed: 'Gagal', timedOut: 'Gagal', skipped: 'Tidak dijalankan' }[st] || st;
        }
        (suite.suites || []).forEach(kumpulkan);
    };
    JSON.parse(readFileSync(laporanJson, 'utf8')).suites.forEach(kumpulkan);
}
const sel = (t) => String(t ?? '-').replace(/\|/g, '\\|');
const baris = Object.entries(SKENARIO).map(([id, sk]) =>
    `| ${id} | ${sk} | ${sel(aktual[id]?.dataUji)} | ${sel(aktual[id]?.hasilAktual)} | ${status[id] || 'Tidak dijalankan'} |`);
const md = [
    `# Hasil uji black-box DimsumKu`,
    ``,
    `Dijalankan ${new Date().toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' })} WIB pada salinan database UAT ` +
    `(${sebelum.orders} transaksi, kode terakhir ${sebelum.kode_terakhir}). Screenshot: TC-01.png … TC-14.png.`,
    ``,
    `| ID | Skenario | Data uji | Hasil aktual | Status |`,
    `|---|---|---|---|---|`,
    ...baris,
    ``,
    `Database asli tidak berubah: ${beda.length === 0 ? 'YA' : 'TIDAK — berbeda di ' + beda.join(', ')} ` +
    `(transaksi ${sebelum.orders} → ${sesudah.orders}, total ${sebelum.total} → ${sesudah.total}, sha256 sama: ` +
    `${sebelum.sha256 === sesudah.sha256 ? 'ya' : 'tidak'}).`,
].join('\n');
writeFileSync(new URL('ringkasan-tc.md', HASIL), md + '\n');

console.log('\n' + md);
console.log(`\nSalinan database dihapus: ${existsSync(DB_UJI) ? 'TIDAK' : 'ya'}; server port berhenti: ${serverMati ? 'ya' : 'TIDAK'}`);
process.exit(run.status === 0 && beda.length === 0 && serverMati && !existsSync(DB_UJI) ? 0 : 1);
