<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feedback UAT #4: promo per produk.
 */
class PromoTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $kasir;
    private Product $siomay;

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
        $this->siomay = Product::create([
            'nama' => 'Siomay Ayam', 'kategori' => 'Dimsum Kukus', 'satuan' => 'Porsi',
            'harga' => 15000, 'stok' => 48, 'stok_minimum' => 10, 'is_active' => true,
        ]);
    }

    private function buatPromo(array $ubah = []): Promo
    {
        return Promo::create(array_merge([
            'product_id' => $this->siomay->id,
            'user_id' => $this->owner->id,
            'tipe' => 'persen',
            'nilai' => 20,
            'tanggal_mulai' => Carbon::today()->subDay()->toDateString(),
            'tanggal_selesai' => Carbon::today()->addDays(3)->toDateString(),
            'is_active' => true,
        ], $ubah));
    }

    public function test_owner_bisa_membuat_promo_dan_tercatat_di_log(): void
    {
        $this->actingAs($this->owner)->post('/owner/promo', [
            'product_id' => $this->siomay->id,
            'tipe' => 'nominal',
            'nilai' => 3000,
            'tanggal_mulai' => Carbon::today()->toDateString(),
            'tanggal_selesai' => Carbon::today()->addWeek()->toDateString(),
            'is_active' => '1',
        ])->assertRedirect(route('owner.promo'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', ['product_id' => $this->siomay->id, 'tipe' => 'nominal', 'is_active' => true]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_promo', 'tabel' => 'promos']);
        $this->actingAs($this->owner)->get('/owner/promo')->assertOk()->assertSee('Siomay Ayam')->assertSee('Berlaku');
    }

    public function test_validasi_promo(): void
    {
        $dasar = [
            'product_id' => $this->siomay->id,
            'tanggal_mulai' => Carbon::today()->toDateString(),
            'tanggal_selesai' => Carbon::today()->addDay()->toDateString(),
            'is_active' => '1',
        ];

        // persen >= 100 dan nominal >= harga ditolak
        $this->actingAs($this->owner)->post('/owner/promo', $dasar + ['tipe' => 'persen', 'nilai' => 100])->assertSessionHasErrors('nilai');
        $this->actingAs($this->owner)->post('/owner/promo', $dasar + ['tipe' => 'nominal', 'nilai' => 15000])->assertSessionHasErrors('nilai');

        // tanggal selesai sebelum mulai ditolak
        $this->actingAs($this->owner)->post('/owner/promo', array_merge($dasar, [
            'tipe' => 'persen', 'nilai' => 10, 'tanggal_selesai' => Carbon::yesterday()->toDateString(),
        ]))->assertSessionHasErrors('tanggal_selesai');

        // bentrok dengan promo aktif lain untuk produk yang sama ditolak
        $this->buatPromo();
        $this->actingAs($this->owner)->post('/owner/promo', $dasar + ['tipe' => 'persen', 'nilai' => 10])->assertSessionHasErrors('tanggal_mulai');

        $this->assertSame(1, Promo::count());
    }

    public function test_kasir_tidak_bisa_mengakses_promo(): void
    {
        $this->actingAs($this->kasir)->get('/owner/promo')->assertForbidden();
    }

    public function test_transaksi_memakai_harga_promo_dan_menyimpan_harga_asli(): void
    {
        $promo = $this->buatPromo(); // 20% -> 12.000

        $this->actingAs($this->kasir)->get('/kasir/transaksi')->assertOk()->assertSee('Rp 12.000');

        $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 30000,
            'items' => [['product_id' => $this->siomay->id, 'qty' => 2]],
        ])->assertSessionHas('transaksi_sukses');

        $order = Order::first();
        $this->assertEquals(24000, (float) $order->total);
        $this->assertEquals(6000, (float) $order->kembalian);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'harga_satuan' => 12000,
            'harga_asli' => 15000,
            'promo_id' => $promo->id,
            'subtotal' => 24000,
        ]);

        // Setelah promo dinonaktifkan, transaksi lama tetap dengan harga promo; transaksi baru harga normal
        $this->actingAs($this->owner)->post("/owner/promo/{$promo->id}/toggle")->assertRedirect();
        $this->assertFalse($promo->fresh()->is_active);
        $this->assertEquals(24000, (float) $order->fresh()->total);

        $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 15000,
            'items' => [['product_id' => $this->siomay->id, 'qty' => 1]],
        ])->assertSessionHas('transaksi_sukses');
        $this->assertEquals(15000, (float) Order::latest('id')->first()->total);
    }

    public function test_promo_di_luar_tanggal_atau_nonaktif_tidak_dipakai(): void
    {
        $this->buatPromo(['tanggal_mulai' => Carbon::tomorrow()->toDateString()]);
        $this->buatPromo(['is_active' => false, 'tipe' => 'nominal', 'nilai' => 5000]);

        $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 15000,
            'items' => [['product_id' => $this->siomay->id, 'qty' => 1]],
        ])->assertSessionHas('transaksi_sukses');

        $this->assertDatabaseHas('order_items', ['harga_satuan' => 15000, 'promo_id' => null]);
    }
}
