<?php
// Pintu masuk untuk Vercel (runtime vercel-php). Semua request non-aset diarahkan ke sini oleh vercel.json,
// lalu diteruskan ke index.php utama sehingga aplikasi tetap sama dengan versi XAMPP.
chdir(dirname(__DIR__));
require dirname(__DIR__) . '/index.php';
