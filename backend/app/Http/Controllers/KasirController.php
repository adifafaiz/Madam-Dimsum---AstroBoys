<?php

namespace App\Http\Controllers;

use App\Exceptions\PembatalanDitolakException;
use App\Exceptions\StokTidakCukupException;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StockMovement;
use App\Services\PembatalanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    /**
     * Memastikan hanya user ber-role Kasir yang bisa mengakses modul ini (FR-02)
     */
    private function checkKasirAccess()
    {
        $user = Auth::user();
        if (!$user || strtolower($user->role) !== 'kasir') {
            abort(403);
        }
    }

    /**
     * Frame 1 & 2: Halaman POS Pencatatan Transaksi (FR-12, FR-13, BR-05, BR-07)
     */
    public function transaksi(Request $request)
    {
        $this->checkKasirAccess();

        $query = Product::with('promoBerlaku')->where('is_active', true);

        if ($request->filled('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('kategori') && $request->kategori !== 'Semua') {
            $query->where('kategori', $request->kategori);
        }

        $products = $query->orderBy('nama', 'asc')->get();
        // Harga yang ditampilkan & dipakai keranjang (harga promo bila ada promo berlaku)
        $products->each(fn ($p) => $p->setAttribute('harga_bayar', $p->hargaBerlaku()));
        $categories = ['Semua', 'Dimsum Kukus', 'Dimsum Goreng', 'Bakpao'];

        // Cek jika ada flash data transaksi sukses (Frame 2 Modal)
        $transaksiSukses = session('transaksi_sukses');

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'products' => $products,
                'categories' => $categories,
            ]);
        }

        return view('kasir.transaksi', compact('products', 'categories', 'transaksiSukses'));
    }

    /**
     * Simpan Transaksi Penjualan Kasir (FR-12, FR-13, BR-01, BR-02, BR-05, BR-07)
     */
    public function storeTransaksi(Request $request)
    {
        $this->checkKasirAccess();

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'dibayar' => 'required|numeric|min:0',
        ], [
            'items.required' => 'Keranjang pesanan masih kosong.',
            'items.*.qty.min' => 'Jumlah pesanan minimal 1.',
            'dibayar.required' => 'Jumlah uang diterima wajib diisi.',
        ]);

        // Gabungkan item dengan produk yang sama: stok dicek terhadap TOTAL kuantitas per produk,
        // bukan per baris, supaya produk yang dikirim dua kali tidak lolos cek stok.
        $qtyPerProduk = [];
        foreach ($validated['items'] as $itemData) {
            $id = (int) $itemData['product_id'];
            $qtyPerProduk[$id] = ($qtyPerProduk[$id] ?? 0) + (int) $itemData['qty'];
        }
        ksort($qtyPerProduk); // kunci baris selalu berurutan id agar tidak saling menunggu (deadlock)

        DB::beginTransaction();
        try {
            $totalHarga = 0;
            $orderItemsData = [];

            // 1. Kunci baris produk & validasi ketersediaan stok untuk semua item (BR-01)
            foreach ($qtyPerProduk as $productId => $qty) {
                $product = Product::lockForUpdate()->find($productId);

                if (! $product || ! $product->is_active || $product->stok < $qty) {
                    DB::rollBack();
                    $msg = $product && $product->is_active
                        ? "Stok untuk '{$product->nama}' tidak mencukupi (Tersedia: {$product->stok}, Diminta: {$qty})."
                        : 'Ada produk di keranjang yang sudah tidak dijual.';
                    return $this->gagalTransaksi($request, 'items', $msg);
                }

                // BR-08 + promo: harga dihitung ulang di server, bukan dari browser.
                // harga_satuan = harga yang benar-benar dibayar, harga_asli = harga normal.
                $promo = Promo::berlaku()->where('product_id', $product->id)->latest('id')->first();
                $hargaAsli = (float) $product->harga;
                $hargaBayar = $promo ? $promo->hargaSetelahDiskon($hargaAsli) : $hargaAsli;

                $subtotal = $hargaBayar * $qty;
                $totalHarga += $subtotal;

                $orderItemsData[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'harga_satuan' => $hargaBayar,
                    'harga_asli' => $hargaAsli,
                    'promo_id' => $promo?->id,
                    'subtotal' => $subtotal,
                ];
            }

            // 2. Validasi jumlah pembayaran (FR-13)
            $dibayar = (float) $validated['dibayar'];
            if ($dibayar < $totalHarga) {
                DB::rollBack();
                $kurang = number_format($totalHarga - $dibayar, 0, ',', '.');
                return $this->gagalTransaksi($request, 'dibayar', "Uang yang diterima kurang Rp {$kurang}.");
            }

            $kembalian = $dibayar - $totalHarga;

            // 3. Generate Kode Transaksi Unik (contoh: TRX-0065, TRX-0066, dst)
            $lastOrder = Order::orderBy('id', 'desc')->first();
            $nextNum = $lastOrder ? ($lastOrder->id + 60) : 60;
            $kodeOrder = 'TRX-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

            // Buat record Order baru dengan status 'baru' agar masuk ke antrian dapur (BR-05)
            $order = Order::create([
                'kode' => $kodeOrder,
                'waktu' => Carbon::now(),
                'user_id' => Auth::id(),
                'total' => $totalHarga,
                'dibayar' => $dibayar,
                'kembalian' => $kembalian,
                'status' => 'baru',
            ]);

            // 4. Buat OrderItem & Potong Stok + Catat StockMovement jenis 'terjual' (BR-01, BR-02)
            foreach ($orderItemsData as $oi) {
                $product = $oi['product'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'qty' => $oi['qty'],
                    'harga_satuan' => $oi['harga_satuan'],
                    'harga_asli' => $oi['harga_asli'],
                    'promo_id' => $oi['promo_id'],
                    'subtotal' => $oi['subtotal'],
                ]);

                // Kurangi stok secara atomik: hanya berhasil bila stok masih cukup, sehingga
                // dua transaksi bersamaan tidak bisa membuat stok minus (BR-01).
                $berubah = Product::whereKey($product->id)
                    ->where('stok', '>=', $oi['qty'])
                    ->decrement('stok', $oi['qty']);
                if ($berubah !== 1) {
                    throw new StokTidakCukupException("Stok untuk '{$product->nama}' sudah berubah dan tidak mencukupi. Silakan periksa keranjang lagi.");
                }
                $newStok = (int) Product::whereKey($product->id)->value('stok');

                // Catat ke stock_movements
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'order_id' => $order->id,
                    'tanggal' => Carbon::now(),
                    'jenis' => 'terjual',
                    'qty' => -$oi['qty'], // bernilai negatif karena mengurangi stok
                    'saldo_setelah' => $newStok,
                    'keterangan' => "Penjualan pesanan {$order->kode}",
                ]);
            }

            // Log aktivitas
            ActivityLog::create([
                'user_id' => Auth::id(),
                'aksi' => 'transaksi_penjualan',
                'tabel' => 'orders',
                'data_lama' => null,
                'data_baru' => [
                    'kode' => $order->kode,
                    'total' => $order->total,
                    'dibayar' => $order->dibayar,
                    'kembalian' => $order->kembalian,
                ],
                'waktu' => Carbon::now(),
            ]);

            DB::commit();

            $transaksiSuksesData = [
                'id' => $order->id,
                'kode' => $order->kode,
                'waktu' => $order->waktu->format('d M Y, H:i'),
                'total' => $order->total,
                'dibayar' => $order->dibayar,
                'kembalian' => $order->kembalian,
            ];

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil disimpan!',
                    'data' => $transaksiSuksesData,
                ]);
            }

            return redirect()->route('kasir.transaksi')->with('transaksi_sukses', $transaksiSuksesData);
        } catch (StokTidakCukupException $e) {
            DB::rollBack();
            return $this->gagalTransaksi($request, 'items', $e->getMessage());
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e); // detail error hanya di log server, tidak dikirim ke klien
            return $this->gagalTransaksi($request, 'error', 'Gagal memproses transaksi. Silakan coba lagi.', 500);
        }
    }

    /** Respons gagal simpan transaksi (JSON untuk API, kembali ke form untuk web). */
    private function gagalTransaksi(Request $request, string $field, string $msg, int $status = 422)
    {
        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => $msg, 'data' => null], $status);
        }
        return back()->withInput()->withErrors([$field => $msg]);
    }

    /**
     * Frame 3: Halaman Cek Stok Kasir (FR-10, BR-03)
     */
    public function cekStok(Request $request)
    {
        $this->checkKasirAccess();

        $query = Product::where('is_active', true);

        if ($request->filled('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%');
        }

        $products = $query->orderBy('nama', 'asc')->get();

        if ($request->boolean('hanya_perlu_produksi')) {
            $products = $products->filter(function ($item) {
                return $item->stok < $item->stok_minimum;
            })->values();
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'products' => $products,
            ]);
        }

        return view('kasir.cek-stok', compact('products'));
    }

    /**
     * Frame 4: Riwayat Transaksi Saya (Kasir Ini) (FR-15)
     */
    public function riwayat(Request $request)
    {
        $this->checkKasirAccess();

        // Hanya transaksi kasir yang sedang login
        $query = Order::with(['items.product', 'user', 'pembatal'])
            ->where('user_id', Auth::id())
            ->orderBy('waktu', 'desc');

        if ($request->filled('tanggal')) {
            $query->whereDate('waktu', $request->tanggal);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                  ->orWhereHas('items.product', function ($pq) use ($search) {
                      $pq->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        $orders = $query->get();

        // Detail transaksi yang sedang aktif dipilih di panel kanan
        $selectedKode = $request->get('selected');
        $selectedOrder = $selectedKode ? $orders->firstWhere('kode', $selectedKode) : $orders->first();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'orders' => $orders,
                'selected_order' => $selectedOrder,
            ]);
        }

        return view('kasir.riwayat', compact('orders', 'selectedOrder'));
    }

    /**
     * Feedback UAT #6: Laporan penjualan untuk kasir (read-only).
     * Berisi semua transaksi toko dalam rentang tanggal (default hari ini, maks 31 hari) untuk tutup kas.
     * Tidak memuat data khusus owner (pengelolaan produk, pemasok, pengguna, backup).
     */
    public function laporan(Request $request)
    {
        $this->checkKasirAccess();

        $baca = function (?string $nilai, Carbon $bawaan) {
            try {
                return $nilai ? Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay() : $bawaan;
            } catch (\Throwable $e) {
                return $bawaan;
            }
        };
        $dari = $baca($request->get('dari'), Carbon::today());
        $sampai = $baca($request->get('sampai'), $dari->copy());
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari->diffInDays($sampai) > 30) {
            $sampai = $dari->copy()->addDays(30); // batasi rentang agar laporan tetap cepat
        }
        $mulai = $dari->copy()->startOfDay();
        $selesai = $sampai->copy()->endOfDay();

        $orders = Order::with(['user:id,name', 'items.product:id,nama'])
            ->whereBetween('waktu', [$mulai, $selesai])
            ->orderBy('waktu', 'desc')
            ->get();

        $aktif = $orders->where('status', '!=', 'batal');
        $totalPenjualan = (float) $aktif->sum('total');
        $jumlahTransaksi = $aktif->count();
        $rataRata = $jumlahTransaksi > 0 ? round($totalPenjualan / $jumlahTransaksi) : 0;
        $jumlahBatal = $orders->where('status', 'batal')->count();

        $produkTerjual = $aktif->flatMap->items
            ->groupBy('product_id')
            ->map(fn ($items) => [
                'nama' => $items->first()->product->nama ?? 'Produk',
                'porsi' => (int) $items->sum('qty'),
                'total' => (float) $items->sum('subtotal'),
            ])
            ->sortByDesc('porsi')
            ->values();

        $ringkasan = [
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
            'total_penjualan' => $totalPenjualan,
            'jumlah_transaksi' => $jumlahTransaksi,
            'rata_rata' => $rataRata,
            'jumlah_batal' => $jumlahBatal,
            'produk_terjual' => $produkTerjual,
        ];

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => 'Laporan penjualan kasir.', 'data' => $ringkasan]);
        }

        return view('kasir.laporan', compact('ringkasan', 'orders', 'dari', 'sampai'));
    }

    /**
     * Feedback UAT #5: Kasir membatalkan transaksi MILIKNYA selama status masih 'baru'
     * (belum diproses dapur). Alasan wajib; stok dikembalikan lewat penyesuaian (BR-06).
     */
    public function batalkanTransaksi(Request $request, Order $order)
    {
        $this->checkKasirAccess();

        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'alasan_batal' => 'required|string|max:255',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.max' => 'Alasan pembatalan maksimal 255 karakter.',
        ]);

        try {
            app(PembatalanService::class)->batalkan($order, Auth::user(), trim($validated['alasan_batal']), ['baru']);
        } catch (PembatalanDitolakException $e) {
            return redirect()->route('kasir.riwayat', ['selected' => $order->kode])->withErrors(['alasan_batal' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('kasir.riwayat', ['selected' => $order->kode])
                ->withErrors(['error' => 'Gagal membatalkan pesanan. Silakan coba lagi.']);
        }

        return redirect()->route('kasir.riwayat', ['selected' => $order->kode])
            ->with('success', "Pesanan {$order->kode} dibatalkan dan stok sudah dikembalikan.");
    }

    /**
     * Cetak Struk Penjualan & Cetak Ulang (FR-14, FR-15, BR-08, BR-09)
     */
    public function cetakStruk(Order $order, Request $request)
    {
        $this->checkKasirAccess();

        $order->load(['items.product', 'user']);
        $isCetakUlang = $request->boolean('ulang', false);

        return view('kasir.struk', compact('order', 'isCetakUlang'));
    }
}

