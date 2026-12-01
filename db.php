<?php
// Kredensial database TIDAK ditulis di sini.
// - Lokal (XAMPP): isi file .env di folder proyek (lihat .env.example). File .env tidak di-upload ke GitHub.
// - Vercel: isi Environment Variables di dashboard (Settings > Environment Variables).

$berkas_env = __DIR__ . '/.env';
if (is_readable($berkas_env)) {
    foreach (file($berkas_env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) continue;
        [$kunci, $nilai] = array_map('trim', explode('=', $baris, 2));
        if (strlen($nilai) >= 2 && ($nilai[0] === '"' || $nilai[0] === "'") && substr($nilai, -1) === $nilai[0]) {
            $nilai = substr($nilai, 1, -1);
        }
        if (getenv($kunci) === false) putenv("$kunci=$nilai");
    }
}

function env_db($kunci, $bawaan = null)
{
    $nilai = getenv($kunci);
    return ($nilai === false || $nilai === '') ? $bawaan : $nilai;
}

// Nilai di pg_connect dibungkus kutip tunggal agar password berisi spasi/kutip tetap terbaca benar.
function kutip_pg($nilai) { return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], (string) $nilai) . "'"; }

$konfigurasi_db = [
    'host'     => env_db('DB_HOST', 'localhost'),
    'port'     => env_db('DB_PORT', '5432'),
    'dbname'   => env_db('DB_NAME', 'food_rescue_platform'),
    'user'     => env_db('DB_USER', 'postgres'),
    'password' => env_db('DB_PASSWORD', ''),
    'sslmode'  => env_db('DB_SSLMODE', 'prefer'),   // Supabase/Neon: isi "require"
];
$dsn = implode(' ', array_map(fn($k, $v) => $k . '=' . kutip_pg($v), array_keys($konfigurasi_db), $konfigurasi_db));

$conn = @pg_connect($dsn);
if (!$conn) {
    http_response_code(500);
    die('Koneksi database gagal. Periksa konfigurasi DB_HOST/DB_USER/DB_PASSWORD.');
}

pg_query($conn, "SET search_path TO public");
// Server Vercel & Supabase memakai UTC; samakan ke WIB agar harga dinamis, kedaluwarsa, dan tanggal pesanan tepat.
$zona_waktu = env_db('APP_TIMEZONE', 'Asia/Jakarta');
date_default_timezone_set($zona_waktu);
pg_query_params($conn, 'SELECT set_config($1, $2, false)', ['TimeZone', $zona_waktu]);
