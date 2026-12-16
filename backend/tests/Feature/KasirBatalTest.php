<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feedback UAT #5: kasir membatalkan pesanannya sendiri selama belum diproses dapur,
 * dan status dapur hanya boleh maju (BR-06).
 */
class KasirBatalTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;
    private User $kasirLain;
    private User $dapur;
    private User $owner;
    private Product $siomay;

    protected function setUp(): void
    {
        parent::setUp();

        $buat = fn (string $u, string $role) => User::create([
            'name' => ucfirst($u), 'username' => $u, 'email' => "{$u}@example.test",
            'role' => $role, 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->kasir = $buat('kasirsatu', 'kasir');
        $this->kasirLain = $buat('kasirdua', 'kasir');
        $this->dapur = $buat('dapuruji', 'dapur');
        $this->owner = $buat('owneruji', 'owner');

        $this->siomay = Product::create([
            'nama' => 'Siomay Ayam', 'kategori' => 'Dimsum Kukus', 'satuan' => 'Porsi',
            'harga' => 15000, 'stok' => 10, 'stok_minimum' => 5, 'is_active' => true,
        ]);
    }

    /** Kasir menyimpan transaksi 3 porsi siomay (stok 10 -> 7). */
    private function transaksi(User $kasir): Order
    {
        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'dibayar' => 50000,
            'items' => [['product_id' => $this->siomay->id, 'qty' => 3]],
        ])->assertSessionHas('transaksi_sukses');

        return Order::latest('id')->first();
    }

    public function test_kasir_membatalkan_pesanan_baru_dan_stok_kembali(): void
    {
        $order = $this->transaksi($this->kasir);
        $this->assertSame(7, $this->siomay->fresh()->stok);

        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order->id}/batal", ['alasan_batal' => 'Pelanggan batal beli'])
            ->assertRedirect(route('kasir.riwayat', ['selected' => $order->kode]))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('batal', $order->status);
        $this->assertSame('Pelanggan batal beli', $order->alasan_batal);
        $this->assertSame($this->kasir->id, $order->dibatalkan_oleh);
        $this->assertNotNull($order->dibatalkan_pada);
        $this->assertSame(10, $this->siomay->fresh()->stok);

        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id, 'jenis' => 'penyesuaian', 'qty' => 3, 'saldo_setelah' => 10, 'user_id' => $this->kasir->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'batal_transaksi', 'user_id' => $this->kasir->id]);

        $this->actingAs($this->kasir)->get('/kasir/riwayat?selected=' . $order->kode)
            ->assertOk()->assertSee('Dibatalkan')->assertSee('Pelanggan batal beli');
    }

    public function test_alasan_wajib_diisi(): void
    {
        $order = $this->transaksi($this->kasir);

        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order->id}/batal", ['alasan_batal' => ''])
            ->assertSessionHasErrors('alasan_batal');

        $this->assertSame('baru', $order->fresh()->status);
        $this->assertSame(7, $this->siomay->fresh()->stok);
    }

    public function test_tidak_bisa_batal_setelah_diproses_dapur(): void
    {
        $order = $this->transaksi($this->kasir);
        $this->actingAs($this->dapur)->post("/dapur/antrian/{$order->id}", ['status' => 'diproses']);

        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order->id}/batal", ['alasan_batal' => 'Telat'])
            ->assertSessionHasErrors('alasan_batal');

        $this->assertSame('diproses', $order->fresh()->status);
        $this->assertSame(7, $this->siomay->fresh()->stok);
    }

    public function test_kasir_tidak_bisa_membatalkan_pesanan_kasir_lain(): void
    {
        $order = $this->transaksi($this->kasirLain);

        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order->id}/batal", ['alasan_batal' => 'Iseng'])
            ->assertForbidden();

        $this->assertSame('baru', $order->fresh()->status);
    }

    public function test_tidak_bisa_dibatalkan_dua_kali(): void
    {
        $order = $this->transaksi($this->kasir);
        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order->id}/batal", ['alasan_batal' => 'Salah input']);
        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order->id}/batal", ['alasan_batal' => 'Salah input'])
            ->assertSessionHasErrors('alasan_batal');

        $this->assertSame(10, $this->siomay->fresh()->stok); // tidak dikembalikan dua kali
    }

    public function test_owner_tetap_bisa_membatalkan_dan_tercatat(): void
    {
        $order = $this->transaksi($this->kasir);
        $this->actingAs($this->dapur)->post("/dapur/antrian/{$order->id}", ['status' => 'diproses']);

        $this->actingAs($this->owner)->post("/owner/transaksi/{$order->id}/batal", ['alasan_batal' => 'Komplain pelanggan'])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('batal', $order->status);
        $this->assertSame($this->owner->id, $order->dibatalkan_oleh);
        $this->assertSame(10, $this->siomay->fresh()->stok);
    }

    public function test_dapur_tidak_bisa_mengubah_pesanan_batal_atau_mundur(): void
    {
        $order = $this->transaksi($this->kasir);

        // lompat langkah ditolak
        $this->actingAs($this->dapur)->post("/dapur/antrian/{$order->id}", ['status' => 'siap'])->assertSessionHasErrors('status');
        $this->assertSame('baru', $order->fresh()->status);

        // mundur ditolak
        $this->actingAs($this->dapur)->post("/dapur/antrian/{$order->id}", ['status' => 'diproses']);
        $this->actingAs($this->dapur)->post("/dapur/antrian/{$order->id}", ['status' => 'baru'])->assertSessionHasErrors('status');
        $this->assertSame('diproses', $order->fresh()->status);

        // pesanan batal tidak bisa diproses
        $order2 = $this->transaksi($this->kasir);
        $this->actingAs($this->kasir)->post("/kasir/transaksi/{$order2->id}/batal", ['alasan_batal' => 'Batal']);
        $this->actingAs($this->dapur)->post("/dapur/antrian/{$order2->id}", ['status' => 'diproses'])->assertSessionHasErrors('status');
        $this->assertSame('batal', $order2->fresh()->status);
    }
}
