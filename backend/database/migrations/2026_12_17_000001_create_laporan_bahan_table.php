<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback UAT #7: dapur melapor bahan baku habis/menipis ke owner.
 * Bahan baku (tepung, udang, kulit pangsit, ...) bukan produk jual, jadi nama bahan diketik bebas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users'); // pelapor (dapur)
            $table->string('nama_bahan', 100);
            $table->text('keterangan')->nullable();
            $table->enum('urgensi', ['rendah', 'sedang', 'tinggi']);
            $table->enum('status', ['baru', 'selesai'])->default('baru');
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users'); // owner yang menandai selesai
            $table->timestamp('ditangani_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_bahan');
    }
};
