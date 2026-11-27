<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include __DIR__ . '/db.php';

@pg_query($conn, 'CALL sp_nonaktifkan_kedaluwarsa(LOCALTIMESTAMP::timestamp)');
@pg_query($conn, 'CALL sp_harga_dinamis(LOCALTIMESTAMP::timestamp)');

require __DIR__ . '/inc/konfigurasi.php';
require __DIR__ . '/inc/fungsi.php';
require __DIR__ . '/inc/proses.php';
require __DIR__ . '/inc/data.php';

require __DIR__ . '/tampilan/header.php';
require __DIR__ . '/tampilan/' . $menu . '.php';
require __DIR__ . '/tampilan/footer.php';
