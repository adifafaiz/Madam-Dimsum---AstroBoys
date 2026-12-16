<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

/**
 * NFR: pesan error asli / detail teknis tidak boleh dikirim ke klien; detailnya hanya ke log (report).
 */
class PesanErrorAmanTest extends TestCase
{
    use RefreshDatabase;

    private const RAHASIA = 'SQLSTATE[HY000] detail rahasia server';

    private User $owner;
    private User $dapur;
    private Product $hakau;
    private Supplier $pemasok;

    protected function setUp(): void
    {
        parent::setUp();
        Exceptions::fake();

        $buat = fn (string $u, string $role) => User::create([
            'name' => ucfirst($u), 'username' => $u, 'email' => "{$u}@example.test",
            'role' => $role, 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->owner = $buat('owneruji', 'owner');
        $this->dapur = $buat('dapuruji', 'dapur');
        $this->pemasok = Supplier::create(['nama' => 'Pemasok A']);
        $this->hakau = Product::create([
            'nama' => 'Hakau', 'kategori' => 'Dimsum Kukus', 'satuan' => 'Porsi',
            'harga' => 14000, 'stok' => 4, 'stok_minimum' => 10, 'is_active' => true,
        ]);
    }

    private function gagalkanSaat(string $model, string $event): void
    {
        $model::$event(fn () => throw new RuntimeException(self::RAHASIA));
    }

    private function pastikanAman($response, string $pesanUmum): void
    {
        $response->assertSessionHasErrors(['error' => $pesanUmum]);
        $this->assertStringNotContainsString('rahasia', json_encode(session('errors')->getMessages()));
        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === self::RAHASIA);
    }

    public function test_tambah_produk_gagal_tanpa_detail_error(): void
    {
        $this->gagalkanSaat(Product::class, 'creating');

        $res = $this->actingAs($this->owner)->post('/owner/produk', [
            'nama' => 'Ekado', 'satuan' => 'Porsi', 'harga' => 14000, 'stok' => 0, 'stok_minimum' => 10, 'kategori' => 'Dimsum Goreng',
        ]);

        $this->pastikanAman($res, 'Gagal menyimpan produk. Silakan coba lagi.');
    }

    public function test_tambah_produk_api_gagal_tanpa_detail_error(): void
    {
        $this->gagalkanSaat(Product::class, 'creating');
        Sanctum::actingAs($this->owner, ['owner']);

        $this->postJson('/api/owner/produk', [
            'nama' => 'Ekado', 'satuan' => 'Porsi', 'harga' => 14000, 'stok' => 0, 'stok_minimum' => 10, 'kategori' => 'Dimsum Goreng',
        ])->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Gagal menyimpan produk. Silakan coba lagi.', 'data' => null]);
    }

    public function test_edit_produk_gagal_tanpa_detail_error(): void
    {
        $this->gagalkanSaat(Product::class, 'updating');

        $res = $this->actingAs($this->owner)->post("/owner/produk/{$this->hakau->id}", [
            'nama' => 'Hakau', 'satuan' => 'Porsi', 'harga' => 15000, 'stok' => 4, 'stok_minimum' => 10, 'kategori' => 'Dimsum Kukus',
        ]);

        $this->pastikanAman($res, 'Gagal memperbarui produk. Silakan coba lagi.');
        $this->assertEquals(14000, $this->hakau->fresh()->harga);
    }

    public function test_stok_masuk_gagal_tanpa_detail_error(): void
    {
        $this->gagalkanSaat(StockMovement::class, 'creating');

        $res = $this->actingAs($this->owner)->post('/owner/stok-masuk', [
            'tanggal' => now()->toDateString(), 'supplier_id' => $this->pemasok->id,
            'items' => [['product_id' => $this->hakau->id, 'qty' => 20]],
        ]);

        $this->pastikanAman($res, 'Gagal mencatat stok masuk. Silakan coba lagi.');
        $this->assertSame(4, $this->hakau->fresh()->stok); // rollback
    }

    public function test_produksi_gagal_tanpa_detail_error(): void
    {
        $this->gagalkanSaat(StockMovement::class, 'creating');

        $res = $this->actingAs($this->dapur)->post('/dapur/catat-produksi', [
            'tanggal' => now()->toDateString(), 'sesi' => 'sore',
            'items' => [['product_id' => $this->hakau->id, 'qty' => 20]],
        ]);

        $this->pastikanAman($res, 'Gagal mencatat produksi. Silakan coba lagi.');
        $this->assertSame(4, $this->hakau->fresh()->stok);
    }

    public function test_pulihkan_dengan_error_database_tidak_membocorkan_sql(): void
    {
        Storage::fake('local');
        $backup = app(BackupService::class)->buat('manual');

        // File cadangan valid strukturnya, tapi berisi kolom yang tidak ada -> QueryException (turunan RuntimeException)
        $isi = json_decode(Storage::disk('local')->get($backup->file_path), true);
        $isi['tabel']['products'][0]['kolom_palsu'] = 'x';
        Storage::disk('local')->put($backup->file_path, json_encode($isi));
        $this->hakau->update(['stok' => 9]);

        $this->actingAs($this->owner)->post("/owner/pencadangan/{$backup->id}/pulihkan", ['konfirmasi' => 'PULIHKAN'])
            ->assertRedirect('/owner/pencadangan')
            ->assertSessionHasErrors(['backup' => 'Pemulihan gagal. Data tidak diubah.']);

        $this->assertStringNotContainsString('kolom_palsu', json_encode(session('errors')->getMessages()));
        $this->assertSame(9, $this->hakau->fresh()->stok);
    }

    public function test_file_cadangan_rusak_tetap_menampilkan_pesan_jelas(): void
    {
        Storage::fake('local');
        $backup = app(BackupService::class)->buat('manual');
        Storage::disk('local')->put($backup->file_path, 'bukan json');

        $this->actingAs($this->owner)->post("/owner/pencadangan/{$backup->id}/pulihkan", ['konfirmasi' => 'PULIHKAN'])
            ->assertSessionHasErrors(['backup' => 'File cadangan rusak atau bukan cadangan DimsumKu.']);
    }
}
