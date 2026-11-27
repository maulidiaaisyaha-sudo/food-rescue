<?php
$host     = 'localhost';
$dbname   = 'food_rescue_platform';
$user     = 'postgres';
$password = 'passwordAnda';

$conn = pg_connect("host=$host dbname=$dbname user=$user password=$password");
if (!$conn) {
    die("Koneksi gagal: " . pg_last_error());
}

pg_query($conn, "SET search_path TO public");
?>
