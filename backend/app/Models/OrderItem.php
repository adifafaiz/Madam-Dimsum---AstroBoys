<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'qty',
        'harga_satuan',
        'harga_asli',
        'promo_id',
        'subtotal',
    ];

    protected $casts = [
        'qty' => 'integer',
        'harga_satuan' => 'decimal:2',
        'harga_asli' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }

    /** Potongan harga per porsi dari promo (0 bila tidak ada promo). */
    public function getHematSatuanAttribute(): float
    {
        return $this->harga_asli !== null ? max(0, (float) $this->harga_asli - (float) $this->harga_satuan) : 0;
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

