<?php
$STATUS_PESANAN  = ['Diproses', 'Siap Diambil', 'Selesai', 'Dibatalkan'];
$STATUS_AKTIF    = ['Diproses', 'Siap Diambil'];     
$STATUS_BAYAR    = ['Belum Bayar', 'Lunas', 'Refund'];
$METODE_BAYAR    = ['Tunai', 'Transfer Bank', 'E-Wallet', 'QRIS'];
$STATUS_PRODUK   = ['Tersedia', 'Dipesan', 'Habis', 'Kedaluwarsa'];
$KATEGORI        = ['Siap Saji', 'Bahan Mentah'];
$STATUS_VERIF    = ['Pending', 'Verified', 'Rejected'];
$STATUS_KLAIM    = ['Diajukan', 'Disetujui', 'Disalurkan', 'Ditolak'];
$KG_PER_PORSI    = 0.4;
$POIN_REFERRAL   = 10;
$FAKTOR_EMISI    = 2.5;

$MENU = [
    'dashboard' => 'Dashboard',
    'pesanan'   => 'Pesanan',
    'produk'    => 'Produk',
    'mitra'     => 'Mitra',
    'pengguna'  => 'Pengguna',
    'paket'     => 'Mystery Box',
    'klaim'     => 'Klaim Donasi',
    'harga'     => 'Harga & Diskon',
    'laporan'   => 'Laporan',
];
$menu = isset($MENU[$_GET['menu'] ?? '']) ? $_GET['menu'] : 'dashboard';