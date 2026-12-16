<?php

namespace App\Support;

/**
 * Menu asli Dimsum Bang Jek: 12 menu, semua Rp14.000.
 * Dipakai oleh seeder (instalasi baru) dan perintah `menu:sesuaikan-asli` (database yang sudah berisi data).
 */
final class MenuAsli
{
    public const HARGA = 14000;

    /** nama menu => kategori, urut seperti di daftar menu toko. */
    public const DAFTAR = [
        'Siomay Ayam' => 'Dimsum Kukus',
        'Siomay Kepiting' => 'Dimsum Kukus',
        'Siomay Udang' => 'Dimsum Kukus',
        'Siomay Seafood' => 'Dimsum Kukus',
        'Hakau' => 'Dimsum Kukus',
        'Siomay Nori' => 'Dimsum Kukus',
        'Hisit' => 'Dimsum Kukus',
        'Lumpia Kulit Tahu Udang' => 'Dimsum Goreng',
        'Lumpia Ayam' => 'Dimsum Goreng',
        'Lumpia Udang' => 'Dimsum Goreng',
        'Kumis Naga' => 'Dimsum Goreng',
        'Ekado' => 'Dimsum Goreng',
    ];

    /** Nama lama di sistem => nama menu asli (selain yang namanya sudah sama persis). */
    public const NAMA_LAMA = [
        'Hakau Udang' => 'Hakau',
    ];

    public const KATEGORI = ['Dimsum Kukus', 'Dimsum Goreng'];
}
