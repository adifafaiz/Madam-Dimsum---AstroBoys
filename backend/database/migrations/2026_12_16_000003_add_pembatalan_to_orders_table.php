<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback UAT #5: catat siapa yang membatalkan transaksi dan kapan (kasir atau owner).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('dibatalkan_oleh')->nullable()->after('alasan_batal')->constrained('users');
            $table->dateTime('dibatalkan_pada')->nullable()->after('dibatalkan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibatalkan_oleh');
            $table->dropColumn('dibatalkan_pada');
        });
    }
};
