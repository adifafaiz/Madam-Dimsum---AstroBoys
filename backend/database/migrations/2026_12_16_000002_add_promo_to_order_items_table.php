<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback UAT #4: order_items.harga_satuan tetap berisi harga yang benar-benar dibayar.
 * harga_asli = harga normal produk saat transaksi, promo_id = promo yang dipakai (bila ada),
 * supaya laporan tetap akurat walaupun promo sudah berakhir atau diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('harga_asli', 12, 2)->nullable()->after('harga_satuan');
            $table->foreignId('promo_id')->nullable()->after('harga_asli')->constrained('promos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_id');
            $table->dropColumn('harga_asli');
        });
    }
};
