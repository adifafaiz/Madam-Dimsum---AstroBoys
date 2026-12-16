<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feedback UAT #1 (rekomendasi promo) dan #2 (filter periode) di dashboard owner.
 */
class DashboardFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Uji', 'username' => 'owneruji', 'email' => 'owneruji@example.test',
            'role' => 'owner', 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->kasir = User::create([
            'name' => 'Kasir Uji', 'username' => 'kasiruji', 'email' => 'kasiruji@example.test',
            'role' => 'kasir', 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
    }

    private function produk(string $nama, int $harga = 10000): Product
    {
        $p = Product::create([
            'nama' => $nama, 'kategori' => 'Dimsum Kukus', 'satuan' => 'Porsi',
            'harga' => $harga, 'stok' => 100, 'stok_minimum' => 10, 'is_active' => true,
        ]);
        $p->forceFill(['created_at' => Carbon::now()->subMonths(2)])->save();

        return $p;
    }

    private function jual(Product $p, int $qty, Carbon $waktu, string $status = 'selesai'): Order
    {
        static $n = 0;
        $n++;
        $total = $qty * (float) $p->harga;
        $order = Order::create([
            'kode' => 'TRX-T' . str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'waktu' => $waktu, 'user_id' => $this->kasir->id,
            'total' => $total, 'dibayar' => $total, 'kembalian' => 0, 'status' => $status,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $p->id, 'qty' => $qty,
            'harga_satuan' => $p->harga, 'subtotal' => $total,
        ]);

        return $order;
    }

    public function test_rekomendasi_promo_berisi_menu_kurang_laku(): void
    {
        $laris = $this->produk('Siomay Ayam');
        $sepi = $this->produk('Lumpia Kulit Tahu');
        $kosong = $this->produk('Ceker Ayam');
        $sudahPromo = $this->produk('Pangsit Goreng');

        $this->jual($laris, 40, Carbon::now()->subDays(3));
        $this->jual($sepi, 2, Carbon::now()->subDays(2));
        Promo::create([
            'product_id' => $sudahPromo->id, 'user_id' => $this->owner->id, 'tipe' => 'persen', 'nilai' => 10,
            'tanggal_mulai' => Carbon::today()->toDateString(), 'tanggal_selesai' => Carbon::today()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $data = $this->actingAs($this->owner, 'sanctum')->getJson('/api/owner/dashboard')
            ->assertOk()->json('data.rekomendasi_promo');

        $nama = array_column($data, 'nama');
        $this->assertSame(['Ceker Ayam', 'Lumpia Kulit Tahu'], $nama);
        $this->assertNotContains('Siomay Ayam', $nama);
        $this->assertNotContains('Pangsit Goreng', $nama);

        $this->actingAs($this->owner)->get('/owner/dashboard')
            ->assertOk()->assertSee('Rekomendasi Promo')->assertSee('owner/promo?produk=' . $kosong->id, false);
    }

    public function test_filter_periode_grafik_dashboard(): void
    {
        $p = $this->produk('Siomay Ayam', 10000);
        $tahunIni = Carbon::today()->year;

        $this->jual($p, 1, Carbon::now());                                    // hari ini: 10.000
        $this->jual($p, 2, Carbon::create($tahunIni, 1, 15, 10));              // Januari tahun ini: 20.000 (bisa sama dgn hari ini)
        $this->jual($p, 5, Carbon::create($tahunIni - 1, 6, 1, 10));           // tahun lalu: 50.000
        $this->jual($p, 9, Carbon::now(), 'batal');                            // batal tidak dihitung

        // Default 7 hari: 7 batang
        $g = $this->actingAs($this->owner, 'sanctum')->getJson('/api/owner/dashboard')->json('data.grafik');
        $this->assertSame('7hari', $g['periode']);
        $this->assertCount(7, $g['batang']);

        // Bulanan tahun ini: 12 batang, total = penjualan tahun ini
        $g = $this->actingAs($this->owner, 'sanctum')->getJson('/api/owner/dashboard?periode=bulanan')->json('data.grafik');
        $this->assertCount(12, $g['batang']);
        $this->assertEquals(30000, $g['total']);
        $this->assertSame(2, $g['jumlah_transaksi']);
        $this->assertEquals(20000 + (Carbon::today()->month === 1 ? 10000 : 0), $g['batang'][0]['sales']);

        // Bulanan tahun lalu
        $g = $this->actingAs($this->owner, 'sanctum')->getJson('/api/owner/dashboard?periode=bulanan&tahun=' . ($tahunIni - 1))->json('data.grafik');
        $this->assertEquals(50000, $g['total']);
        $this->assertEquals(50000, $g['batang'][5]['sales']);

        // Tahunan: satu batang per tahun
        $g = $this->actingAs($this->owner, 'sanctum')->getJson('/api/owner/dashboard?periode=tahunan')->json('data.grafik');
        $this->assertSame([(string) ($tahunIni - 1), (string) $tahunIni], array_column($g['batang'], 'day'));
        $this->assertEquals(80000, $g['total']);

        // Halaman web menampilkan judul sesuai filter
        $this->actingAs($this->owner)->get('/owner/dashboard?periode=tahunan')->assertOk()->assertSee('Penjualan per Tahun');
    }
}
