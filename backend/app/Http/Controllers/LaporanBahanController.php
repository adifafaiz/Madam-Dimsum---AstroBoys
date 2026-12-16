<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LaporanBahan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Feedback UAT #7: dapur melapor bahan baku habis/menipis; owner menandai selesai.
 * Akses dibatasi middleware peran di route: dapur untuk index/store, owner untuk selesai.
 */
class LaporanBahanController extends Controller
{
    /** Dapur: form lapor + daftar laporan milik sendiri. */
    public function index(Request $request)
    {
        $laporan = LaporanBahan::with('penangan:id,name')
            ->where('user_id', Auth::id())
            ->orderByRaw("CASE status WHEN 'baru' THEN 0 ELSE 1 END")
            ->latest()
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => 'Daftar laporan bahan Anda.', 'data' => $laporan]);
        }

        return view('dapur.lapor-bahan', compact('laporan'));
    }

    /** Dapur: kirim laporan baru. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'urgensi' => 'required|in:rendah,sedang,tinggi',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'nama_bahan.required' => 'Nama bahan wajib diisi.',
            'nama_bahan.max' => 'Nama bahan maksimal 100 karakter.',
            'urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'urgensi.in' => 'Tingkat urgensi tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        $laporan = LaporanBahan::create([
            'user_id' => Auth::id(),
            'nama_bahan' => $data['nama_bahan'], // sudah di-trim middleware TrimStrings
            'keterangan' => $data['keterangan'] ?? null,
            'urgensi' => $data['urgensi'],
            'status' => 'baru',
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => 'Laporan bahan terkirim ke owner.', 'data' => $laporan], 201);
        }

        return redirect()->route('dapur.lapor-bahan')
            ->with('success', "Laporan \"{$laporan->nama_bahan}\" terkirim ke owner.");
    }

    /** Owner: tandai laporan selesai ditangani. */
    public function selesai(Request $request, LaporanBahan $laporan)
    {
        if ($laporan->status === 'selesai') {
            $pesan = "Laporan \"{$laporan->nama_bahan}\" sudah ditandai selesai sebelumnya.";
        } else {
            DB::transaction(function () use ($laporan) {
                $laporan->update([
                    'status' => 'selesai',
                    'ditangani_oleh' => Auth::id(),
                    'ditangani_pada' => Carbon::now(),
                ]);

                ActivityLog::create([
                    'user_id' => Auth::id(),
                    'aksi' => 'selesaikan_laporan_bahan',
                    'tabel' => 'laporan_bahan',
                    'data_lama' => ['id' => $laporan->id, 'status' => 'baru'],
                    'data_baru' => ['id' => $laporan->id, 'status' => 'selesai', 'nama_bahan' => $laporan->nama_bahan],
                    'waktu' => Carbon::now(),
                ]);
            });
            $pesan = "Laporan \"{$laporan->nama_bahan}\" ditandai selesai.";
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => $pesan, 'data' => $laporan->fresh()]);
        }

        return redirect()->to(route('owner.dashboard') . '#laporan-bahan')->with('success', $pesan);
    }
}
