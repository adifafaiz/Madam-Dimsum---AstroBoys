<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Feedback UAT #7: laporan bahan baku habis/menipis dari dapur ke owner.
 */
class LaporanBahan extends Model
{
    protected $table = 'laporan_bahan';

    /** Urgensi => [label, urutan tampil (kecil = di atas)]. */
    public const URGENSI = [
        'tinggi' => ['Mendesak (sudah habis)', 0],
        'sedang' => ['Segera', 1],
        'rendah' => ['Bisa menunggu', 2],
    ];

    protected $fillable = [
        'user_id',
        'nama_bahan',
        'keterangan',
        'urgensi',
        'status',
        'ditangani_oleh',
        'ditangani_pada',
    ];

    protected $casts = [
        'ditangani_pada' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function penangan()
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function scopeBaru(Builder $query): Builder
    {
        return $query->where('status', 'baru');
    }

    /** Urutan tampil: Mendesak dulu, lalu yang terbaru. */
    public function scopeUrutUrgensi(Builder $query): Builder
    {
        return $query->orderByRaw("CASE urgensi WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function getLabelUrgensiAttribute(): string
    {
        return self::URGENSI[$this->urgensi][0] ?? $this->urgensi;
    }
}
