<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Promo;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feedback UAT #3: menu "Produk & Stok" disembunyikan dari owner. Produk & harga pindah ke "Menu & Harga"
 * (tab Daftar Menu + Promo), stok masuk pindah ke halaman Pemasok. Fungsi owner tidak ada yang hilang.
 */
class OwnerMenuHargaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $dapur;
    private Product $hakau;
    private Supplier $pemasok;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Uji', 'username' => 'owneruji', 'email' => 'owneruji@example.test',
            'role' => 'owner', 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->dapur = User::create([
            'name' => 'Dapur Uji', 'username' => 'dapuruji', 'email' => 'dapuruji@example.test',
            'role' => 'dapur', 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->pemasok = Supplier::create(['nama' => 'Pemasok A', 'kontak' => '0812-0000-0000']);
        $this->hakau = Product::create([
            'nama' => 'Hakau', 'kategori' => 'Dimsum Kukus', 'satuan' => 'Porsi',
            'harga' => 14000, 'stok' => 4, 'stok_minimum' => 10, 'is_active' => true,
        ]);
    }

    private function dataEdit(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Hakau', 'satuan' => 'Porsi', 'harga' => 14000, 'stok' => 4,
            'stok_minimum' => 10, 'kategori' => 'Dimsum Kukus',
        ], $ubah);
    }

    public function test_navigasi_owner_tanpa_produk_dan_stok(): void
    {
        $html = $this->actingAs($this->owner)->get('/owner/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('Produk &amp; Stok', $html);
        $this->assertStringContainsString('Menu &amp; Harga', $html);
        $this->assertStringContainsString(route('owner.produk'), $html);
        $this->assertStringContainsString(route('owner.pemasok'), $html);
        // Promo kini tab di Menu & Harga, bukan item navigasi tersendiri
        $this->assertSame(0, substr_count($html, '<span>Promo</span>'));
    }

    public function test_tab_daftar_menu_dan_promo(): void
    {
        foreach (['/owner/produk', '/owner/promo'] as $url) {
            $this->actingAs($this->owner)->get($url)->assertOk()
                ->assertSee('Daftar Menu')
                ->assertSee(route('owner.promo'), false)
                ->assertSee('Menu &amp; Harga', false);
        }
    }

    public function test_daftar_menu_fokus_harga_dan_menampilkan_promo(): void
    {
        Promo::create([
            'product_id' => $this->hakau->id, 'user_id' => $this->owner->id, 'tipe' => 'nominal', 'nilai' => 2000,
            'tanggal_mulai' => Carbon::today()->toDateString(), 'tanggal_selesai' => Carbon::today()->addDay()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($this->owner)->get('/owner/produk')->assertOk()
            ->assertSee('Rp 14.000')
            ->assertSee('Rp 12.000')
            ->assertSee('Promo -Rp 2.000')
            ->assertDontSee('Stok vs minimum')
            ->assertDontSee('Catat Stok Masuk')
            ->assertSee('Riwayat stok');
    }

    public function test_stok_masuk_dapat_diakses_dari_halaman_pemasok(): void
    {
        $this->actingAs($this->owner)->get('/owner/pemasok')->assertOk()
            ->assertSee('Catat Stok Masuk')
            ->assertSee(route('owner.stok-masuk'), false);

        $this->actingAs($this->owner)->get('/owner/stok-masuk')->assertOk()
            ->assertSee('aria-label="Kembali ke Pemasok"', false);
    }

    public function test_owner_bisa_mengatur_pemasok_produk_lewat_edit(): void
    {
        $this->actingAs($this->owner)
            ->post("/owner/produk/{$this->hakau->id}", $this->dataEdit(['supplier_id' => $this->pemasok->id]))
            ->assertRedirect('/owner/produk');

        $this->assertSame($this->pemasok->id, $this->hakau->fresh()->supplier_id);
        $this->actingAs($this->owner)->get('/owner/produk')->assertSee('Pemasok A');
    }

    public function test_koreksi_stok_wajib_keterangan(): void
    {
        $this->actingAs($this->owner)
            ->post("/owner/produk/{$this->hakau->id}", $this->dataEdit(['stok' => 9]))
            ->assertSessionHasErrors(['alasan_koreksi' => 'Keterangan koreksi wajib diisi jika stok diubah.']);
        $this->assertSame(4, $this->hakau->fresh()->stok);
        $this->assertSame(0, StockMovement::count());

        // Ubah harga saja tanpa mengubah stok: keterangan tidak wajib
        $this->actingAs($this->owner)
            ->post("/owner/produk/{$this->hakau->id}", $this->dataEdit(['harga' => 15000]))
            ->assertSessionHasNoErrors();
        $this->assertEquals(15000, $this->hakau->fresh()->harga);

        $this->actingAs($this->owner)
            ->post("/owner/produk/{$this->hakau->id}", $this->dataEdit(['stok' => 9, 'alasan_koreksi' => 'Hitung ulang stok fisik']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->hakau->id, 'jenis' => 'penyesuaian', 'qty' => 5, 'saldo_setelah' => 9,
        ]);
    }

    public function test_fitur_stok_dapur_tetap_jalan(): void
    {
        $this->actingAs($this->dapur)->get('/dapur/stok')->assertOk()->assertSee('Hakau');
        $this->actingAs($this->dapur)->get('/owner/produk')->assertStatus(403);
    }
}
