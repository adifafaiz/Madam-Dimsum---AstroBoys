<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Support\MenuAsli;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Produk sesuai menu asli Dimsum Bang Jek: perintah `menu:sesuaikan-asli`, seeder, dan skenario UAT dengan menu baru.
 */
class MenuAsliTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->owner = User::create([
            'name' => 'Owner Uji', 'username' => 'owneruji', 'email' => 'owneruji@example.test',
            'role' => 'owner', 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->kasir = User::create([
            'name' => 'Kasir Uji', 'username' => 'kasiruji', 'email' => 'kasiruji@example.test',
            'role' => 'kasir', 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
    }

    private function produk(string $nama, float $harga, int $stok = 10, string $kategori = 'Dimsum Kukus', bool $aktif = true): Product
    {
        return Product::create([
            'nama' => $nama, 'kategori' => $kategori, 'satuan' => 'Porsi', 'harga' => $harga,
            'stok' => $stok, 'stok_minimum' => 10, 'is_active' => $aktif,
        ]);
    }

    /** Data lama seperti di database UAT: 7 produk + 1 transaksi dengan harga lama. */
    private function dataLama(): array
    {
        $p = [
            'siomay' => $this->produk('Siomay Ayam', 15000, 48),
            'hakau' => $this->produk('Hakau Udang', 18000, 8),
            'lumpia' => $this->produk('Lumpia Udang', 16000, 5, 'Dimsum Goreng'),
            'bakpao' => $this->produk('Bakpao Coklat', 12000, 25, 'Bakpao'),
            'pangsit' => $this->produk('Pangsit Goreng', 14000, 23, 'Dimsum Goreng'),
            'mozza' => $this->produk('Dimsum Mozza', 20000, 32),
            'mentai' => $this->produk('Dimsum Mentai', 22000, 5),
        ];

        $order = Order::create([
            'kode' => 'TRX-0060', 'waktu' => now()->subDay(), 'user_id' => $this->kasir->id,
            'total' => 84000, 'dibayar' => 100000, 'kembalian' => 16000, 'status' => 'selesai',
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p['hakau']->id, 'qty' => 3, 'harga_satuan' => 18000, 'subtotal' => 54000]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p['siomay']->id, 'qty' => 2, 'harga_satuan' => 15000, 'subtotal' => 30000]);

        return $p;
    }

    public function test_simulasi_tidak_mengubah_apa_pun(): void
    {
        $p = $this->dataLama();

        $this->artisan('menu:sesuaikan-asli')
            ->expectsOutputToContain('Simulasi: 16 perubahan')
            ->assertSuccessful();

        $this->assertSame('Hakau Udang', $p['hakau']->fresh()->nama);
        $this->assertEquals(18000, $p['hakau']->fresh()->harga);
        $this->assertSame(7, Product::count());
        $this->assertSame(7, Product::where('is_active', true)->count());
        $this->assertSame(0, Backup::count());
    }

    public function test_jalankan_menyesuaikan_produk_tanpa_mengubah_transaksi_lama(): void
    {
        $p = $this->dataLama();

        $this->artisan('menu:sesuaikan-asli --jalankan')
            ->expectsOutputToContain('Selesai: 16 perubahan diterapkan.')
            ->assertSuccessful();

        // (1) Ganti nama & harga yang cocok; stok tidak disentuh
        $hakau = $p['hakau']->fresh();
        $this->assertSame('Hakau', $hakau->nama);
        $this->assertEquals(14000, $hakau->harga);
        $this->assertSame(8, $hakau->stok);
        $this->assertEquals(14000, $p['siomay']->fresh()->harga);
        $this->assertEquals(14000, $p['lumpia']->fresh()->harga);

        // (2) Menu asli yang belum ada ditambah dengan stok 0 + stok_awal 0
        $aktif = Product::where('is_active', true)->orderBy('nama')->get();
        $this->assertEqualsCanonicalizing(array_keys(MenuAsli::DAFTAR), $aktif->pluck('nama')->all());
        $this->assertTrue($aktif->every(fn ($x) => (float) $x->harga === 14000.0));
        $nori = Product::where('nama', 'Siomay Nori')->sole();
        $this->assertSame(0, $nori->stok);
        $this->assertSame('Dimsum Kukus', $nori->kategori);
        $this->assertSame('Dimsum Goreng', Product::where('nama', 'Ekado')->sole()->kategori);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $nori->id, 'jenis' => 'stok_awal', 'qty' => 0, 'saldo_setelah' => 0]);
        $this->assertSame(9, StockMovement::where('jenis', 'stok_awal')->count());

        // (3) Produk di luar menu dinonaktifkan, tidak dihapus
        foreach (['bakpao', 'pangsit', 'mozza', 'mentai'] as $k) {
            $this->assertFalse($p[$k]->fresh()->is_active);
        }
        $this->assertSame(16, Product::count());

        // Transaksi lama utuh: total, harga_satuan & subtotal tetap
        $order = Order::where('kode', 'TRX-0060')->sole();
        $this->assertEquals(84000, $order->total);
        $this->assertEquals(16000, $order->kembalian);
        $this->assertDatabaseHas('order_items', ['product_id' => $hakau->id, 'harga_satuan' => 18000, 'subtotal' => 54000]);
        $this->assertDatabaseHas('order_items', ['product_id' => $p['siomay']->id, 'harga_satuan' => 15000, 'subtotal' => 30000]);

        // BR-11 & cadangan pengaman sebelum mengubah data
        $this->assertSame(3, ActivityLog::where('aksi', 'edit_produk')->count());
        $this->assertSame(9, ActivityLog::where('aksi', 'tambah_produk')->count());
        $this->assertSame(4, ActivityLog::where('aksi', 'hapus_produk')->count());
        $this->assertSame('berhasil', Backup::sole()->status);
    }

    public function test_aman_dijalankan_ulang(): void
    {
        $this->dataLama();
        $this->artisan('menu:sesuaikan-asli --jalankan')->assertSuccessful();
        $log = ActivityLog::count();

        $this->artisan('menu:sesuaikan-asli --jalankan')
            ->expectsOutputToContain('Produk sudah sesuai menu asli')
            ->assertSuccessful();

        $this->assertSame($log, ActivityLog::count());
        $this->assertSame(16, Product::count());
        $this->assertSame(1, Backup::count());
    }

    public function test_promo_yang_tidak_lagi_berlaku_dinonaktifkan(): void
    {
        $p = $this->dataLama();
        $promo = fn (Product $produk, string $tipe, int $nilai) => Promo::create([
            'product_id' => $produk->id, 'user_id' => $this->owner->id, 'tipe' => $tipe, 'nilai' => $nilai,
            'tanggal_mulai' => Carbon::today()->toDateString(), 'tanggal_selesai' => Carbon::today()->addWeek()->toDateString(),
            'is_active' => true,
        ]);
        $promoBakpao = $promo($p['bakpao'], 'persen', 10);    // produknya dinonaktifkan
        $promoHakau = $promo($p['hakau'], 'nominal', 15000);  // >= harga baru 14.000
        $promoSiomay = $promo($p['siomay'], 'persen', 20);    // tetap masuk akal

        $this->artisan('menu:sesuaikan-asli --jalankan')->assertSuccessful();

        $this->assertFalse($promoBakpao->fresh()->is_active);
        $this->assertFalse($promoHakau->fresh()->is_active);
        $this->assertTrue($promoSiomay->fresh()->is_active);
    }

    public function test_nama_persis_diutamakan_dan_produk_nonaktif_diaktifkan_kembali(): void
    {
        $lama = $this->produk('Hakau Udang', 18000, 3);
        $persis = $this->produk('Hakau', 15000, 7, 'Dimsum Kukus', false);

        $this->artisan('menu:sesuaikan-asli --jalankan')->assertSuccessful();

        $this->assertTrue($persis->fresh()->is_active);
        $this->assertEquals(14000, $persis->fresh()->harga);
        $this->assertFalse($lama->fresh()->is_active);
        $this->assertSame('Hakau Udang', $lama->fresh()->nama);
        $this->assertSame(1, Product::where('nama', 'Hakau')->count());
    }

    public function test_gagal_aman_tanpa_owner_aktif(): void
    {
        $p = $this->dataLama();
        $this->owner->update(['is_active' => false]);

        $this->artisan('menu:sesuaikan-asli --jalankan')->assertFailed();

        $this->assertSame('Hakau Udang', $p['hakau']->fresh()->nama);
        $this->assertSame(7, Product::count());
    }

    public function test_seeder_memakai_menu_asli(): void
    {
        $this->seed();

        $aktif = Product::where('is_active', true)->get();
        $this->assertEqualsCanonicalizing(array_keys(MenuAsli::DAFTAR), $aktif->pluck('nama')->all());
        $this->assertTrue($aktif->every(fn ($x) => (float) $x->harga === 14000.0));
        $this->assertSame(4, Product::where('nama', 'Hakau')->value('stok'));        // UAT-02, UAT-05
        $this->assertSame(6, Product::where('nama', 'Siomay Nori')->value('stok'));  // UAT-07
        $this->assertSame(0, Product::where('nama', 'Siomay Seafood')->value('stok')); // Habis

        $this->artisan('menu:sesuaikan-asli')->expectsOutputToContain('Produk sudah sesuai menu asli')->assertSuccessful();
    }

    /** UAT-01 dengan menu asli: Siomay Ayam x2, Hakau x1, Siomay Nori x3, bayar 100.000. */
    public function test_uat01_transaksi_menu_asli(): void
    {
        $siomay = $this->produk('Siomay Ayam', 14000, 48);
        $hakau = $this->produk('Hakau', 14000, 4);
        $nori = $this->produk('Siomay Nori', 14000, 6);

        $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 100000,
            'items' => [
                ['product_id' => $siomay->id, 'qty' => 2],
                ['product_id' => $hakau->id, 'qty' => 1],
                ['product_id' => $nori->id, 'qty' => 3],
            ],
        ])->assertSessionHas('transaksi_sukses');

        $order = Order::sole();
        $this->assertEquals(84000, $order->total);
        $this->assertEquals(16000, $order->kembalian);
        $this->assertSame('baru', $order->status);
        $this->assertSame([46, 3, 3], [$siomay->fresh()->stok, $hakau->fresh()->stok, $nori->fresh()->stok]);
        $this->assertSame(3, OrderItem::where('harga_satuan', 14000)->count()); // BR-08
    }

    /** UAT-02 dengan menu asli: Hakau 5 saat stok 4 ditolak. */
    public function test_uat02_hakau_melebihi_stok_ditolak(): void
    {
        $hakau = $this->produk('Hakau', 14000, 4);

        $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 100000, 'items' => [['product_id' => $hakau->id, 'qty' => 5]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(4, $hakau->fresh()->stok);
        $this->assertSame(0, Order::count());
    }

    /** UAT-07 dengan menu asli: stok masuk Pemasok A, Siomay Nori +24 -> 6 jadi 30. */
    public function test_uat07_stok_masuk_siomay_nori(): void
    {
        $pemasokA = Supplier::create(['nama' => 'Pemasok A', 'kontak' => '0812-3456-7890']);
        $nori = $this->produk('Siomay Nori', 14000, 6);

        $this->actingAs($this->owner)->post('/owner/stok-masuk', [
            'tanggal' => now()->toDateString(), 'supplier_id' => $pemasokA->id,
            'items' => [['product_id' => $nori->id, 'qty' => 24]],
        ])->assertRedirect('/owner/pemasok');

        $this->assertSame(30, $nori->fresh()->stok);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $nori->id, 'jenis' => 'masuk', 'qty' => 24, 'saldo_setelah' => 30, 'supplier_id' => $pemasokA->id,
        ]);
    }
}
