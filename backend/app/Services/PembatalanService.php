<?php

namespace App\Services;

use App\Exceptions\PembatalanDitolakException;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pembatalan transaksi (BR-06, feedback UAT #5), dipakai owner dan kasir.
 * Status diubah, stok dikembalikan lewat stock_movements jenis penyesuaian (BR-01, BR-02),
 * dan pembatal + waktu batal dicatat, semuanya dalam SATU transaksi database.
 */
class PembatalanService
{
    /**
     * @param  array<int,string>  $statusBoleh  status asal yang boleh dibatalkan
     *
     * @throws PembatalanDitolakException bila status pesanan sudah berubah (misal sudah diproses dapur)
     */
    public function batalkan(Order $order, User $oleh, string $alasan, array $statusBoleh): Order
    {
        return DB::transaction(function () use ($order, $oleh, $alasan, $statusBoleh) {
            $sekarang = Carbon::now();
            $statusLama = Order::whereKey($order->id)->value('status');

            // Update bersyarat: bila dapur mengubah status di saat yang sama, hanya satu yang menang.
            $berubah = Order::whereKey($order->id)
                ->whereIn('status', $statusBoleh)
                ->update([
                    'status' => 'batal',
                    'alasan_batal' => $alasan,
                    'dibatalkan_oleh' => $oleh->id,
                    'dibatalkan_pada' => $sekarang,
                    'updated_at' => $sekarang,
                ]);

            if ($berubah !== 1) {
                throw new PembatalanDitolakException($statusLama === 'batal'
                    ? 'Transaksi ini sudah dibatalkan sebelumnya.'
                    : 'Pesanan sudah diproses dapur sehingga tidak bisa dibatalkan.');
            }

            $order->refresh()->load('items.product');

            foreach ($order->items as $item) {
                if (! $item->product_id) {
                    continue;
                }
                Product::whereKey($item->product_id)->lockForUpdate()->first();
                Product::whereKey($item->product_id)->increment('stok', $item->qty);
                $saldo = (int) Product::whereKey($item->product_id)->value('stok');

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'user_id' => $oleh->id,
                    'order_id' => $order->id,
                    'tanggal' => $sekarang,
                    'jenis' => 'penyesuaian',
                    'qty' => $item->qty, // positif: stok dikembalikan
                    'saldo_setelah' => $saldo,
                    'keterangan' => "Pengembalian stok dari pembatalan {$order->kode}: {$alasan}",
                ]);
            }

            ActivityLog::create([
                'user_id' => $oleh->id,
                'aksi' => 'batal_transaksi',
                'tabel' => 'orders',
                'data_lama' => ['kode' => $order->kode, 'status' => $statusLama],
                'data_baru' => [
                    'kode' => $order->kode,
                    'status' => 'batal',
                    'alasan' => $alasan,
                    'dibatalkan_oleh' => $oleh->name . ' (' . $oleh->role . ')',
                ],
                'waktu' => $sekarang,
            ]);

            return $order;
        });
    }
}
