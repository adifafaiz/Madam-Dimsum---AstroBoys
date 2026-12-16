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
}
