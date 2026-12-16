<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = [
        'product_id',
        'user_id',
        'tipe',
        'nilai',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Promo aktif yang berlaku pada tanggal tertentu (default hari ini). */
    public function scopeBerlaku(Builder $query, ?Carbon $tanggal = null): Builder
    {
        $tgl = ($tanggal ?? Carbon::today())->toDateString();

        return $query->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', $tgl)
            ->whereDate('tanggal_selesai', '>=', $tgl);
    }

    /** Promo aktif yang rentang tanggalnya bersinggungan dengan [mulai, selesai]. */
    public function scopeBentrok(Builder $query, int $productId, string $mulai, string $selesai, ?int $kecualiId = null): Builder
    {
        return $query->where('product_id', $productId)
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->whereDate('tanggal_selesai', '>=', $mulai)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId));
    }

    /** Harga setelah diskon, dibulatkan ke rupiah penuh dan tidak pernah di bawah 0. */
    public function hargaSetelahDiskon(float $harga): float
    {
        $diskon = $this->tipe === 'persen'
            ? $harga * ((float) $this->nilai) / 100
            : (float) $this->nilai;

        return max(0, round($harga - $diskon));
    }

    /** Label singkat diskon, misal "-20%" atau "-Rp 3.000". */
    public function getLabelDiskonAttribute(): string
    {
        return $this->tipe === 'persen'
            ? '-' . rtrim(rtrim(number_format((float) $this->nilai, 2, ',', '.'), '0'), ',') . '%'
            : '-Rp ' . number_format((float) $this->nilai, 0, ',', '.');
    }

    /** Status tampilan: Berlaku, Terjadwal, Berakhir, atau Nonaktif. */
    public function getStatusTampilAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }
        $hariIni = Carbon::today();
        if ($this->tanggal_mulai->gt($hariIni)) {
            return 'Terjadwal';
        }
        if ($this->tanggal_selesai->lt($hariIni)) {
            return 'Berakhir';
        }
        return 'Berlaku';
    }
}
