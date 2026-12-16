<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\BackupService;
use App\Support\MenuAsli;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menyesuaikan produk di database yang SUDAH berisi data dengan menu asli Dimsum Bang Jek.
 *
 *  1. Produk yang cocok dengan menu asli: nama, kategori, harga (Rp14.000) disesuaikan, diaktifkan.
 *  2. Menu asli yang belum ada: ditambah dengan stok awal 0 (tercatat stok_awal qty 0).
 *  3. Produk lain yang masih aktif: DINONAKTIFKAN, tidak dihapus.
 *
 * Tidak menyentuh stok, transaksi, maupun order_items: harga di transaksi lama tetap
 * (harga_satuan & subtotal tersimpan per item). Sebagai pengaman, jumlah & total transaksi
 * dihitung sebelum dan sesudah; bila berbeda, semua perubahan dibatalkan.
 *
 * Tanpa --jalankan hanya menampilkan rencana (simulasi). Aman dijalankan berulang.
 */
class SesuaikanMenuAsli extends Command
{
    protected $signature = 'menu:sesuaikan-asli
                            {--jalankan : Terapkan perubahan. Tanpa opsi ini hanya simulasi.}';

    protected $description = 'Sesuaikan produk dengan menu asli Dimsum Bang Jek (12 menu, Rp14.000) tanpa menghapus data';

    public function handle(BackupService $backup): int
    {
        $rencana = $this->susunRencana();

        $this->table(['Sebelum', 'Sesudah', 'Aksi'], array_map(fn ($r) => [$r['sebelum'], $r['sesudah'], $r['aksi']], $rencana['produk']));
        foreach ($rencana['promo'] as $p) {
            $this->line("  Promo #{$p['promo']->id} ({$p['promo']->product->nama}, {$p['promo']->label_diskon}) akan dinonaktifkan: {$p['alasan']}");
        }

        $jumlahUbah = collect($rencana['produk'])->where('aksi', '!=', 'Tetap')->count() + count($rencana['promo']);
        if ($jumlahUbah === 0) {
            $this->info('Produk sudah sesuai menu asli. Tidak ada yang diubah.');
            return self::SUCCESS;
        }

        if (! $this->option('jalankan')) {
            $this->warn("Simulasi: {$jumlahUbah} perubahan di atas BELUM diterapkan.");
            $this->line('Backup database dulu, lalu jalankan: php artisan menu:sesuaikan-asli --jalankan');
            return self::SUCCESS;
        }

        $owner = User::where('role', 'owner')->where('is_active', true)->orderBy('id')->first();
        if (! $owner) {
            $this->error('Tidak ada akun owner aktif untuk dicatat di activity log. Dibatalkan.');
            return self::FAILURE;
        }

        // Cadangan otomatis (bisa dipulihkan dari menu Pencadangan) sebelum mengubah data.
        $cadangan = $backup->buat('manual');
        if ($cadangan->status !== 'berhasil') {
            $this->error('Gagal membuat cadangan, tidak ada yang diubah.');
            return self::FAILURE;
        }
        $this->line("Cadangan dibuat: {$cadangan->file_path}");

        try {
            DB::transaction(function () use ($rencana, $owner) {
                $sebelum = $this->ringkasanTransaksi();
                $this->terapkan($rencana, $owner);
                $sesudah = $this->ringkasanTransaksi();

                if ($sebelum !== $sesudah) {
                    throw new RuntimeException('Data transaksi berubah (' . json_encode($sebelum) . ' -> ' . json_encode($sesudah) . ').');
                }
            });
        } catch (\Throwable $e) {
            report($e);
            $this->error('Dibatalkan, tidak ada yang diubah: ' . $e->getMessage());
            return self::FAILURE;
        }

        $ringkas = $this->ringkasanTransaksi();
        $this->info("Selesai: {$jumlahUbah} perubahan diterapkan.");
        $this->line("Transaksi tetap: {$ringkas['jumlah_order']} transaksi, total Rp " . number_format($ringkas['total_order'], 0, ',', '.') . '.');

        return self::SUCCESS;
    }

    /** Hitung semua perubahan dari kondisi database saat ini, tanpa mengubah apa pun. */
    private function susunRencana(): array
    {
        $semua = Product::orderBy('id')->get();
        $terpakai = [];
        $rencana = [];
        $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');

        foreach (MenuAsli::DAFTAR as $nama => $kategori) {
            $namaLama = array_keys(MenuAsli::NAMA_LAMA, $nama, true);
            $cocok = fn (Product $p) => ! in_array($p->id, $terpakai, true);

            // Utamakan nama persis (aktif dulu), lalu nama lama.
            $produk = $semua->filter($cocok)
                ->filter(fn ($p) => mb_strtolower(trim($p->nama)) === mb_strtolower($nama))
                ->sortByDesc('is_active')->first()
                ?? $semua->filter($cocok)
                    ->filter(fn ($p) => in_array(mb_strtolower(trim($p->nama)), array_map('mb_strtolower', $namaLama), true))
                    ->sortByDesc('is_active')->first();

            if (! $produk) {
                $rencana[] = ['aksi' => 'Tambah', 'produk' => null, 'nama' => $nama, 'kategori' => $kategori,
                    'sebelum' => '-', 'sesudah' => "{$nama} {$rp(MenuAsli::HARGA)} (stok 0)"];
                continue;
            }

            $terpakai[] = $produk->id;
            $perlu = $produk->nama !== $nama || $produk->kategori !== $kategori
                || (float) $produk->harga !== (float) MenuAsli::HARGA || ! $produk->is_active;

            $rencana[] = [
                'aksi' => $perlu ? 'Ubah' : 'Tetap',
                'produk' => $produk, 'nama' => $nama, 'kategori' => $kategori,
                'sebelum' => "{$produk->nama} {$rp($produk->harga)}" . ($produk->is_active ? '' : ' (nonaktif)'),
                'sesudah' => "{$nama} {$rp(MenuAsli::HARGA)}",
            ];
        }

        foreach ($semua as $produk) {
            if (in_array($produk->id, $terpakai, true) || ! $produk->is_active) {
                continue;
            }
            $rencana[] = ['aksi' => 'Nonaktifkan', 'produk' => $produk, 'nama' => $produk->nama, 'kategori' => $produk->kategori,
                'sebelum' => "{$produk->nama} {$rp($produk->harga)}", 'sesudah' => '(nonaktif, data tetap)'];
        }

        // Promo aktif yang tidak lagi masuk akal: produknya dinonaktifkan, atau diskon nominal >= harga baru.
        $dinonaktifkan = collect($rencana)->where('aksi', 'Nonaktifkan')->pluck('produk.id')->all();
        $promo = [];
        foreach (Promo::with('product')->where('is_active', true)->orderBy('id')->get() as $p) {
            if (in_array($p->product_id, $dinonaktifkan, true)) {
                $promo[] = ['promo' => $p, 'alasan' => 'produknya dinonaktifkan'];
            } elseif (in_array($p->product_id, $terpakai, true) && $p->tipe === 'nominal' && (float) $p->nilai >= MenuAsli::HARGA) {
                $promo[] = ['promo' => $p, 'alasan' => 'diskon nominal tidak lebih kecil dari harga baru'];
            }
        }

        return ['produk' => $rencana, 'promo' => $promo];
    }

    private function terapkan(array $rencana, User $owner): void
    {
        $sekarang = Carbon::now();
        $log = fn (string $aksi, ?array $lama, array $baru) => ActivityLog::create([
            'user_id' => $owner->id, 'aksi' => $aksi, 'tabel' => 'products',
            'data_lama' => $lama, 'data_baru' => $baru + ['sumber' => 'menu:sesuaikan-asli'], 'waktu' => $sekarang,
        ]);
        $kolom = ['id', 'nama', 'kategori', 'harga', 'is_active'];

        foreach ($rencana['produk'] as $r) {
            if ($r['aksi'] === 'Ubah') {
                $produk = $r['produk'];
                $lama = $produk->only($kolom);
                $produk->update(['nama' => $r['nama'], 'kategori' => $r['kategori'], 'harga' => MenuAsli::HARGA, 'is_active' => true]);
                $log('edit_produk', $lama, $produk->only($kolom));
            } elseif ($r['aksi'] === 'Nonaktifkan') {
                $produk = $r['produk'];
                $produk->update(['is_active' => false]);
                $log('hapus_produk', ['id' => $produk->id, 'nama' => $produk->nama, 'is_active' => true],
                    ['id' => $produk->id, 'nama' => $produk->nama, 'is_active' => false]);
            } elseif ($r['aksi'] === 'Tambah') {
                $produk = Product::create([
                    'nama' => $r['nama'], 'kategori' => $r['kategori'], 'satuan' => 'Porsi', 'harga' => MenuAsli::HARGA,
                    'stok' => 0, 'stok_minimum' => 10, 'supplier_id' => null, 'is_active' => true,
                ]);
                // BR-01/BR-02: setiap produk baru punya baris stok_awal, walau 0.
                StockMovement::create([
                    'product_id' => $produk->id, 'user_id' => $owner->id, 'tanggal' => $sekarang,
                    'jenis' => 'stok_awal', 'qty' => 0, 'saldo_setelah' => 0,
                    'keterangan' => 'Stok awal menu asli (belum ada stok)',
                ]);
                $log('tambah_produk', null, $produk->only($kolom) + ['stok' => 0]);
            }
        }

        foreach ($rencana['promo'] as ['promo' => $promo, 'alasan' => $alasan]) {
            $promo->update(['is_active' => false]);
            ActivityLog::create([
                'user_id' => $owner->id, 'aksi' => 'nonaktifkan_promo', 'tabel' => 'promos',
                'data_lama' => ['id' => $promo->id, 'is_active' => true],
                'data_baru' => ['id' => $promo->id, 'is_active' => false, 'alasan' => $alasan, 'sumber' => 'menu:sesuaikan-asli'],
                'waktu' => $sekarang,
            ]);
        }
    }

    /** Sidik transaksi untuk memastikan tidak ada yang ikut berubah. */
    private function ringkasanTransaksi(): array
    {
        return [
            'jumlah_order' => DB::table('orders')->count(),
            'total_order' => (string) round((float) DB::table('orders')->sum('total'), 2),
            'dibayar_order' => (string) round((float) DB::table('orders')->sum('dibayar'), 2),
            'jumlah_item' => DB::table('order_items')->count(),
            'subtotal_item' => (string) round((float) DB::table('order_items')->sum('subtotal'), 2),
            'harga_satuan_item' => (string) round((float) DB::table('order_items')->sum('harga_satuan'), 2),
        ];
    }
}
