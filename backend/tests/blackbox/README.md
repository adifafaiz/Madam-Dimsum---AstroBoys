# Uji black-box DimsumKu (Playwright)

TC-01 s.d. TC-14 dijalankan lewat browser (Google Chrome terpasang) dengan data menu asli
Dimsum Bang Jek (semua Rp14.000).

## Kredensial akun uji

Repo ini publik, jadi username/password akun uji **tidak** disimpan di repo. Isi salah satu:

- file `.env.blackbox` di folder ini (di-.gitignore): salin `.env.blackbox.example` lalu isi `BB_PASS`, atau
- environment variable `BB_USER_OWNER`, `BB_USER_KASIR`, `BB_USER_DAPUR`, `BB_PASS`
  (atau per peran `BB_PASS_OWNER`, `BB_PASS_KASIR`, `BB_PASS_DAPUR`). Environment variable menang atas file.

Tanpa kredensial, skrip berhenti dengan pesan kolom mana yang belum diisi.

## Menjalankan

```powershell
cd backend\tests\blackbox
npm install          # sekali saja
npm test             # jalankan TC-01..TC-14
npm run laporan      # buka laporan HTML
```

## Evidence final pada salinan database UAT

```powershell
node jalankan-salinan-uat.mjs
```

Menyalin `database/database.sqlite` (dibuka read-only) ke `hasil/db-uji.sqlite`, menjalankan TC-01..TC-14 di
server port 8130 yang memakai salinan itu, lalu menghapus salinan dan memastikan server berhenti. Sidik jari
database asli (jumlah & total transaksi, item, stok, pergerakan stok, sha256) dibandingkan sebelum dan sesudah.
Hasil: `hasil/TC-01.png` … `hasil/TC-14.png` (pelengkap `TC-xx-a.png`, `-b.png`) dan tabel `hasil/ringkasan-tc.md`.
Prasyarat data: Hakau 4, Siomay Nori 6, Siomay Ayam ≥ 2.

## Catatan

- **Database UAT tidak pernah ditulis.** Setiap kali dijalankan dibuat database uji baru
  `hasil/db-uji.sqlite` (`migrate --seed`), dan server uji (port 8130) memakai database itu.
  Stok awal seeder: Siomay Ayam 48, Hakau 4, Siomay Nori 6.
- Hanya file cadangan yang muncul selama uji (TC-13/TC-14) yang dihapus dari `storage/app/private/backups`; cadangan yang sudah ada tidak disentuh.
- Tangkapan layar ada di `hasil/` (folder di-gitignore).
- Login dibatasi 5x/menit per username, jadi tiap peran login lewat formulir sekali lalu sesinya dipakai ulang.

| TC | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-01 | Login akun valid | Kasir → Transaksi Baru, Owner → Dasbor, Dapur → Antrian Pesanan |
| TC-02 | Password salah | Tetap di login, "Username atau password salah" |
| TC-03 | Kasir buka menu Owner | 403 |
| TC-04 | Tambah produk | "Dimsum Uji" tersimpan di Menu & Harga, riwayat "Stok awal" 48 |
| TC-05 | Harga tidak valid | Harga kosong & −5000 ditolak (browser dan server) |
| TC-06 | Catat transaksi | Siomay Ayam ×2, Hakau ×1, Siomay Nori ×3 → total Rp84.000, kembalian Rp16.000 |
| TC-07 | Stok berkurang | Siomay Ayam 48→46, Hakau 4→3, Siomay Nori 6→3 |
| TC-08 | Jumlah tidak wajar | Melebihi stok diperingatkan; 0, −1, 999 ditolak |
| TC-09 | Tambah stok | Hakau +20 (3→23), Siomay Nori +24 (3→27), tercatat "Stok masuk" |
| TC-10 | Cari riwayat | Hari ini 8 transaksi, kemarin 6; detail item, dibayar, kembalian |
| TC-11 | Laporan penjualan | Total harian = jumlah riwayat hari ini; bulanan ≥ harian; kelipatan Rp14.000 |
| TC-12 | Status pesanan | Dapur: baru → diproses → siap → selesai; status tampil di kasir & owner |
| TC-13 | Backup | Cadangan manual dibuat, ukuran tampil (KB) |
| TC-14 | Restore | Produk yang dinonaktifkan setelah backup aktif kembali setelah dipulihkan |
