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
    if ($nilai === false) return $bawaan;
    $nilai = trim($nilai);   // buang spasi/enter yang ikut ter-copy saat mengisi Environment Variables
    if (strlen($nilai) >= 2 && ($nilai[0] === '"' || $nilai[0] === "'") && substr($nilai, -1) === $nilai[0]) {
        $nilai = substr($nilai, 1, -1);
    }
    return $nilai === '' ? $bawaan : $nilai;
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
// Library PostgreSQL bawaan runtime Vercel kadang gagal mencari alamat host (DNS) walau PHP bisa.
// Karena itu PHP mencarikan IP-nya dan memberikannya lewat hostaddr; nama host tetap dipakai untuk SSL.
$host_db = $konfigurasi_db['host'];
$ip_db = null;
if (!filter_var($host_db, FILTER_VALIDATE_IP) && $host_db !== 'localhost') {
    $hasil_dns = gethostbyname($host_db);
    if ($hasil_dns !== $host_db) $ip_db = $hasil_dns;
}
if ($ip_db !== null) $konfigurasi_db['hostaddr'] = $ip_db;
$dsn = implode(' ', array_map(fn($k, $v) => $k . '=' . kutip_pg($v), array_keys($konfigurasi_db), $konfigurasi_db));

// Di hosting, variabel yang belum diisi langsung disebutkan namanya (tanpa nilai).
$di_hosting = getenv('VERCEL') || getenv('APP_ENV') === 'production';
$belum_diisi = array_filter(['DB_HOST', 'DB_USER', 'DB_PASSWORD'], fn($k) => env_db($k) === null);
if ($di_hosting && $belum_diisi) {
    http_response_code(500);
    die('Koneksi database gagal: Environment Variable belum diisi: ' . implode(', ', $belum_diisi)
        . '. Isi di Vercel (Settings > Environment Variables), lalu Redeploy.');
}

$conn = @pg_connect($dsn);
if (!$conn) {
    $galat = (string) (error_get_last()['message'] ?? 'tidak diketahui');
    error_log('pg_connect gagal: ' . $galat);   // detail lengkap: Vercel > Logs
    // Ringkasan aman untuk ditampilkan (tidak memuat password).
    $sebab = [
        'password authentication failed' => 'password atau user salah (cek DB_PASSWORD dan DB_USER)',
        'Tenant or user not found'       => 'DB_USER salah (harus berbentuk postgres.xxxx untuk pooler Supabase)',
        'tenant'                         => 'DB_USER salah (harus berbentuk postgres.xxxx untuk pooler Supabase)',
        'could not translate host name'  => 'DB_HOST salah atau tidak ditemukan',
        'does not exist'                 => 'DB_NAME salah (untuk Supabase isi: postgres)',
        'timeout expired'                => 'server database tidak merespons (cek DB_HOST/DB_PORT, atau project Supabase di-pause)',
        'Connection refused'             => 'port ditolak (cek DB_PORT)',
        'SSL'                            => 'masalah SSL (cek DB_SSLMODE)',
        'sslmode'                        => 'masalah SSL (cek DB_SSLMODE)',
    ];
    $ringkas = 'lihat detail di Logs';
    foreach ($sebab as $pola => $arti) if (stripos($galat, $pola) !== false) { $ringkas = $arti; break; }
    // Host bukan rahasia: tampilkan nilai yang terbaca agar salah ketik mudah terlihat.
    $ringkas .= '. DB_HOST terbaca: "' . htmlspecialchars($host_db) . '"'
              . ($ip_db ? " (IP $ip_db)" : ' (alamat tidak ditemukan oleh PHP)');
    http_response_code(500);
    die('Koneksi database gagal: ' . $ringkas . '.' . ($di_hosting ? '' : ' Detail: ' . htmlspecialchars($galat)));
}

pg_query($conn, "SET search_path TO public");
// Server Vercel & Supabase memakai UTC; samakan ke WIB agar harga dinamis, kedaluwarsa, dan tanggal pesanan tepat.
$zona_waktu = env_db('APP_TIMEZONE', 'Asia/Jakarta');
date_default_timezone_set($zona_waktu);
pg_query_params($conn, 'SELECT set_config($1, $2, false)', ['TimeZone', $zona_waktu]);
