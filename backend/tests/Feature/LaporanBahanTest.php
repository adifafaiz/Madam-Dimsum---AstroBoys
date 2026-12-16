<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\LaporanBahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feedback UAT #7: dapur melapor bahan baku habis/menipis; owner melihat di dashboard dan menandai selesai.
 */
class LaporanBahanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $kasir;
    private User $dapur;
    private User $dapurLain;

    protected function setUp(): void
    {
        parent::setUp();

        $buat = fn (string $username, string $role) => User::create([
            'name' => ucfirst($username), 'username' => $username, 'email' => "{$username}@example.test",
            'role' => $role, 'is_active' => true, 'password' => bcrypt('rahasia-uji-123'),
        ]);
        $this->owner = $buat('owneruji', 'owner');
        $this->kasir = $buat('kasiruji', 'kasir');
        $this->dapur = $buat('agus', 'dapur');
        $this->dapurLain = $buat('budi', 'dapur');
    }

    private function laporan(User $pelapor, array $ubah = []): LaporanBahan
    {
        return LaporanBahan::create(array_merge([
            'user_id' => $pelapor->id, 'nama_bahan' => 'Tepung terigu', 'urgensi' => 'sedang', 'status' => 'baru',
        ], $ubah));
    }

    public function test_dapur_bisa_mengirim_laporan_bahan(): void
    {
        $this->actingAs($this->dapur)->post('/dapur/lapor-bahan', [
            'nama_bahan' => '  Kulit pangsit  ',
            'urgensi' => 'tinggi',
            'keterangan' => 'Sisa 1 bungkus',
        ])->assertRedirect('/dapur/lapor-bahan')->assertSessionHas('success');

        $this->assertDatabaseHas('laporan_bahan', [
            'user_id' => $this->dapur->id,
            'nama_bahan' => 'Kulit pangsit',
            'urgensi' => 'tinggi',
            'keterangan' => 'Sisa 1 bungkus',
            'status' => 'baru',
            'ditangani_oleh' => null,
        ]);
    }

    public function test_validasi_laporan_bahan(): void
    {
        $this->actingAs($this->dapur)->post('/dapur/lapor-bahan', ['nama_bahan' => '', 'urgensi' => 'darurat'])
            ->assertSessionHasErrors([
                'nama_bahan' => 'Nama bahan wajib diisi.',
                'urgensi' => 'Tingkat urgensi tidak valid.',
            ]);

        $this->actingAs($this->dapur)->post('/dapur/lapor-bahan', [
            'nama_bahan' => str_repeat('a', 101), 'urgensi' => 'rendah', 'keterangan' => str_repeat('b', 501),
        ])->assertSessionHasErrors(['nama_bahan', 'keterangan']);

        $this->assertDatabaseCount('laporan_bahan', 0);
    }

    public function test_hanya_dapur_yang_bisa_mengirim_laporan(): void
    {
        $data = ['nama_bahan' => 'Udang', 'urgensi' => 'tinggi'];
        $this->actingAs($this->kasir)->post('/dapur/lapor-bahan', $data)->assertStatus(403);
        $this->actingAs($this->owner)->post('/dapur/lapor-bahan', $data)->assertStatus(403);
        $this->actingAs($this->kasir)->get('/dapur/lapor-bahan')->assertStatus(403);
        $this->assertDatabaseCount('laporan_bahan', 0);
    }

    public function test_dapur_hanya_melihat_laporan_miliknya(): void
    {
        $this->laporan($this->dapur, ['nama_bahan' => 'Tepung tapioka']);
        $this->laporan($this->dapurLain, ['nama_bahan' => 'Minyak goreng']);

        $this->actingAs($this->dapur)->get('/dapur/lapor-bahan')
            ->assertOk()
            ->assertSee('Tepung tapioka')
            ->assertDontSee('Minyak goreng')
            ->assertSee('Lapor Bahan'); // menu navigasi dapur
    }

    public function test_dashboard_owner_menampilkan_laporan_baru_dan_badge(): void
    {
        $this->laporan($this->dapur, ['nama_bahan' => 'Udang kupas', 'urgensi' => 'rendah']);
        $this->laporan($this->dapur, ['nama_bahan' => 'Kulit lumpia', 'urgensi' => 'tinggi']);
        $this->laporan($this->dapur, ['nama_bahan' => 'Sudah beres', 'status' => 'selesai']);

        $response = $this->actingAs($this->owner)->get('/owner/dashboard')->assertOk();

        // Hanya yang baru, Mendesak di atas
        $this->assertSame(['Kulit lumpia', 'Udang kupas'], $response->viewData('laporanBahan')->pluck('nama_bahan')->all());
        $response->assertSee('Laporan Bahan dari Dapur')
            ->assertDontSee('Sudah beres')
            ->assertSee('aria-label="2 laporan bahan baru"', false);
    }

    public function test_badge_tidak_tampil_jika_tidak_ada_laporan_baru(): void
    {
        $this->actingAs($this->owner)->get('/owner/dashboard')
            ->assertOk()
            ->assertDontSee('laporan bahan baru"', false)
            ->assertDontSee('Laporan Bahan dari Dapur');
    }

    public function test_owner_menandai_laporan_selesai(): void
    {
        $lap = $this->laporan($this->dapur);

        $this->actingAs($this->owner)->post("/owner/laporan-bahan/{$lap->id}/selesai")
            ->assertRedirect(route('owner.dashboard') . '#laporan-bahan');

        $lap->refresh();
        $this->assertSame('selesai', $lap->status);
        $this->assertSame($this->owner->id, $lap->ditangani_oleh);
        $this->assertNotNull($lap->ditangani_pada);
        $this->assertTrue(ActivityLog::where('aksi', 'selesaikan_laporan_bahan')->where('user_id', $this->owner->id)->exists());

        $this->assertCount(0, $this->actingAs($this->owner)->get('/owner/dashboard')->viewData('laporanBahan'));

        // Dapur melihat statusnya selesai
        $this->actingAs($this->dapur)->get('/dapur/lapor-bahan')->assertSee('Selesai')->assertSee('Owneruji');
    }

    public function test_dapur_dan_kasir_tidak_bisa_menandai_selesai(): void
    {
        $lap = $this->laporan($this->dapur);

        $this->actingAs($this->dapur)->post("/owner/laporan-bahan/{$lap->id}/selesai")->assertStatus(403);
        $this->actingAs($this->kasir)->post("/owner/laporan-bahan/{$lap->id}/selesai")->assertStatus(403);
        $this->assertSame('baru', $lap->fresh()->status);
    }

    public function test_api_laporan_bahan(): void
    {
        Sanctum::actingAs($this->dapur, ['dapur']);
        $id = $this->postJson('/api/dapur/lapor-bahan', ['nama_bahan' => 'Wortel', 'urgensi' => 'rendah'])
            ->assertCreated()->assertJsonPath('success', true)->json('data.id');
        $this->postJson("/api/owner/laporan-bahan/{$id}/selesai")->assertStatus(403);

        Sanctum::actingAs($this->owner, ['owner']);
        $this->postJson("/api/owner/laporan-bahan/{$id}/selesai")
            ->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->postJson('/api/dapur/lapor-bahan', ['nama_bahan' => 'X', 'urgensi' => 'rendah'])->assertStatus(403);
    }
}
