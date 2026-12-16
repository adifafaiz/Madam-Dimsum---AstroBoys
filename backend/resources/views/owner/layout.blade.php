@php
    // Feedback UAT #7: jumlah laporan bahan baru dari dapur, tampil sebagai badge di menu Dashboard.
    $laporanBahanBaru = \App\Models\LaporanBahan::baru()->count();
@endphp
@extends('layouts.panel', [
    'peran' => 'Owner',
    'ikonPeran' => 'store',
    'menu' => [
        ['route' => 'owner.dashboard',         'icon' => 'layout-dashboard', 'label' => 'Dashboard', 'aktif' => ['owner.dashboard'], 'badge' => $laporanBahanBaru, 'badge_label' => 'laporan bahan baru'],
        // Feedback UAT #3: "Produk & Stok" disembunyikan; produk & harga pindah ke "Menu & Harga" (tab Daftar Menu + Promo),
        // stok masuk dari pemasok pindah ke halaman Pemasok. Stok harian diurus dapur.
        ['route' => 'owner.produk',            'icon' => 'utensils',         'label' => 'Menu & Harga', 'aktif' => ['owner.produk*', 'owner.promo*']],
        ['route' => 'owner.pemasok',           'icon' => 'truck',            'label' => 'Pemasok', 'aktif' => ['owner.pemasok*', 'owner.stok-masuk*']],
        ['route' => 'owner.laporan',           'icon' => 'chart-column',     'label' => 'Laporan'],
        ['route' => 'owner.riwayat-transaksi', 'icon' => 'receipt-text',     'label' => 'Riwayat Transaksi'],
        ['route' => 'owner.pengguna',          'icon' => 'users',            'label' => 'Pengguna'],
        ['route' => 'owner.pencadangan',       'icon' => 'database-backup',  'label' => 'Pencadangan'],
    ],
])
