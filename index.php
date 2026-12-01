<?php
error_reporting(E_ALL);
include __DIR__ . '/db.php';
// Detail error hanya ditampilkan di laptop; di Vercel (VERCEL=1) atau APP_ENV=production disembunyikan.
$produksi = getenv('VERCEL') || getenv('APP_ENV') === 'production';
ini_set('display_errors', $produksi ? '0' : '1');

@pg_query($conn, 'CALL sp_nonaktifkan_kedaluwarsa(LOCALTIMESTAMP::timestamp)');
@pg_query($conn, 'CALL sp_harga_dinamis(LOCALTIMESTAMP::timestamp)');

require __DIR__ . '/inc/konfigurasi.php';
require __DIR__ . '/inc/fungsi.php';
require __DIR__ . '/inc/proses.php';
require __DIR__ . '/inc/data.php';

require __DIR__ . '/tampilan/header.php';
require __DIR__ . '/tampilan/' . $menu . '.php';
require __DIR__ . '/tampilan/footer.php';
