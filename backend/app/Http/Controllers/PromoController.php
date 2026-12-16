<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Promo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Feedback UAT #4: Owner mengelola promo per produk.
 * Route dibatasi middleware role:owner.
 */
class PromoController extends Controller
{
    public function index(Request $request)
    {
        $promos = Promo::with('product')
            ->orderByDesc('is_active')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get()
            // Urutan tampilan: Berlaku, Terjadwal, lalu Berakhir & Nonaktif
            ->sortBy(fn ($p) => array_search($p->status_tampil, ['Berlaku', 'Terjadwal', 'Berakhir', 'Nonaktif']))
            ->values();

        $products = Product::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'harga']);

        // Dari tombol "Buat Promo" di Rekomendasi Promo dashboard
        $produkTerpilih = $request->integer('produk') ?: null;

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Daftar promo.', 'data' => $promos]);
        }

        return view('owner.promo', compact('promos', 'products', 'produkTerpilih'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $promo = Promo::create($data + ['user_id' => Auth::id()]);

        $this->catatLog('tambah_promo', null, $promo);

        return redirect()->route('owner.promo')
            ->with('success', "Promo {$promo->label_diskon} untuk {$promo->product->nama} berhasil disimpan.");
    }

    public function update(Request $request, Promo $promo)
    {
        $lama = $promo->replicate();
        $promo->update($this->validasi($request, $promo));

        $this->catatLog('ubah_promo', $lama, $promo);

        return redirect()->route('owner.promo')
            ->with('success', "Promo untuk {$promo->product->nama} berhasil diperbarui.");
    }

    public function toggle(Promo $promo)
    {
        if (! $promo->is_active) {
            $this->pastikanTidakBentrok($promo->product_id, $promo->tanggal_mulai->toDateString(), $promo->tanggal_selesai->toDateString(), $promo->id);
        }

        $lama = $promo->replicate();
        $promo->update(['is_active' => ! $promo->is_active]);

        $this->catatLog($promo->is_active ? 'aktifkan_promo' : 'nonaktifkan_promo', $lama, $promo);

        return redirect()->route('owner.promo')->with('success',
            "Promo untuk {$promo->product->nama} " . ($promo->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    /** Validasi form promo (tambah & edit). */
    private function validasi(Request $request, ?Promo $promo = null): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'tipe' => 'required|in:persen,nominal',
            'nilai' => 'required|numeric|gt:0',
            'tanggal_mulai' => 'required|date_format:Y-m-d',
            'tanggal_selesai' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai',
            'is_active' => 'boolean',
        ], [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk tidak ditemukan.',
            'tipe.required' => 'Tipe diskon wajib dipilih.',
            'tipe.in' => 'Tipe diskon harus persen atau nominal.',
            'nilai.required' => 'Besar diskon wajib diisi.',
            'nilai.numeric' => 'Besar diskon harus berupa angka.',
            'nilai.gt' => 'Besar diskon harus lebih dari 0.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date_format' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date_format' => 'Tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $product = Product::find($data['product_id']);
        $nilai = (float) $data['nilai'];

        if ($data['tipe'] === 'persen' && $nilai >= 100) {
            throw ValidationException::withMessages(['nilai' => 'Diskon persen harus kurang dari 100%.']);
        }
        if ($data['tipe'] === 'nominal' && $nilai >= (float) $product->harga) {
            throw ValidationException::withMessages([
                'nilai' => 'Diskon nominal harus lebih kecil dari harga produk (Rp ' . number_format($product->harga, 0, ',', '.') . ').',
            ]);
        }

        if ($data['is_active']) {
            $this->pastikanTidakBentrok($product->id, $data['tanggal_mulai'], $data['tanggal_selesai'], $promo?->id);
        }

        return $data;
    }

    /** Satu produk hanya boleh punya satu promo aktif pada tanggal yang sama. */
    private function pastikanTidakBentrok(int $productId, string $mulai, string $selesai, ?int $kecualiId): void
    {
        $bentrok = Promo::bentrok($productId, $mulai, $selesai, $kecualiId)->first();
        if ($bentrok) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Produk ini sudah punya promo aktif pada '
                    . $bentrok->tanggal_mulai->locale('id')->translatedFormat('j M Y') . ' s.d. '
                    . $bentrok->tanggal_selesai->locale('id')->translatedFormat('j M Y')
                    . '. Nonaktifkan promo itu atau pilih tanggal lain.',
            ]);
        }
    }

    private function catatLog(string $aksi, ?Promo $lama, Promo $baru): void
    {
        $kolom = ['product_id', 'tipe', 'nilai', 'tanggal_mulai', 'tanggal_selesai', 'is_active'];
        $ambil = fn (Promo $p) => ['id' => $baru->id] + collect($p->only($kolom))
            ->map(fn ($v) => $v instanceof Carbon ? $v->toDateString() : $v)->all();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'promos',
            'data_lama' => $lama ? $ambil($lama) : null,
            'data_baru' => $ambil($baru),
            'waktu' => Carbon::now(),
        ]);
    }
}
