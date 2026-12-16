@php
    // Feedback UAT #7: jumlah laporan bahan baru dari dapur, tampil sebagai badge di menu Dashboard.
    $laporanBahanBaru = \App\Models\LaporanBahan::baru()->count();
@endphp
@extends('layouts.panel', [
    'peran' => 'Owner',
    'ikonPeran' => 'store',
    'menu' => [
        ['route' => 'owner.dashboard',         'icon' => 'layout-dashboard', 'label' => 'Dashboard', 'aktif' => ['owner.dashboard'], 'badge' => $laporanBahanBaru, 'badge_label' => 'laporan bahan baru'],
        ['route' => 'owner.produk',            'icon' => 'package',          'label' => 'Produk & Stok', 'aktif' => ['owner.produk*', 'owner.stok-masuk*']],
        ['route' => 'owner.promo',             'icon' => 'badge-percent',    'label' => 'Promo'],
        ['route' => 'owner.pemasok',           'icon' => 'truck',            'label' => 'Pemasok'],
        ['route' => 'owner.laporan',           'icon' => 'chart-column',     'label' => 'Laporan'],
        ['route' => 'owner.riwayat-transaksi', 'icon' => 'receipt-text',     'label' => 'Riwayat Transaksi'],
        ['route' => 'owner.pengguna',          'icon' => 'users',            'label' => 'Pengguna'],
        ['route' => 'owner.pencadangan',       'icon' => 'database-backup',  'label' => 'Pencadangan'],
    ],
])
