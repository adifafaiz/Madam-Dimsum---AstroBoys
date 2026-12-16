<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bug stok (black box): produk yang sama dikirim dua kali dalam satu transaksi
 * tidak boleh membuat stok terjual melebihi yang tersedia (BR-01).
 */
class StokTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;
    private Product $hakau;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = User::create([
            'name' => 'Kasir Uji',
            'username' => 'kasiruji',
            'email' => 'kasiruji@example.test',
            'role' => 'kasir',
            'is_active' => true,
            'password' => bcrypt('rahasia-uji-123'),
        ]);

        $this->hakau = Product::create([
            'nama' => 'Hakau',
            'kategori' => 'Dimsum Kukus',
            'satuan' => 'Porsi',
            'harga' => 14000,
            'stok' => 4,
            'stok_minimum' => 10,
            'is_active' => true,
        ]);
    }

    public function test_produk_dobel_melebihi_stok_ditolak_dan_stok_utuh(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 200000,
            'items' => [
                ['product_id' => $this->hakau->id, 'qty' => 3],
                ['product_id' => $this->hakau->id, 'qty' => 3],
            ],
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertSame(4, $this->hakau->fresh()->stok);
        $this->assertSame(0, Order::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_produk_dobel_dalam_batas_stok_dijumlahkan(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir/transaksi', [
            'dibayar' => 100000,
            'items' => [
                ['product_id' => $this->hakau->id, 'qty' => 1],
                ['product_id' => $this->hakau->id, 'qty' => 2],
            ],
        ]);

        $response->assertSessionHas('transaksi_sukses');
        $this->assertSame(1, $this->hakau->fresh()->stok);

        $order = Order::first();
        $this->assertEquals(42000, (float) $order->total); // 3 x Hakau Rp14.000
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $this->hakau->id, 'qty' => 3]);
        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id, 'jenis' => 'terjual', 'qty' => -3, 'saldo_setelah' => 1,
        ]);
    }

    public function test_transaksi_berikutnya_tidak_bisa_membuat_stok_minus(): void
    {
        $payload = ['dibayar' => 100000, 'items' => [['product_id' => $this->hakau->id, 'qty' => 3]]];

        $this->actingAs($this->kasir)->post('/kasir/transaksi', $payload)->assertSessionHas('transaksi_sukses');
        $this->actingAs($this->kasir)->post('/kasir/transaksi', $payload)->assertSessionHasErrors('items');

        $this->assertSame(1, $this->hakau->fresh()->stok);
        $this->assertSame(1, Order::count());
    }

    public function test_api_produk_dobel_melebihi_stok_ditolak_422(): void
    {
        $this->actingAs($this->kasir, 'sanctum')
            ->postJson('/api/kasir/transaksi', [
                'dibayar' => 200000,
                'items' => [
                    ['product_id' => $this->hakau->id, 'qty' => 2],
                    ['product_id' => $this->hakau->id, 'qty' => 3],
                ],
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame(4, $this->hakau->fresh()->stok);
    }
}
