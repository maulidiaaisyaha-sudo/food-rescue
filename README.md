# Food Rescue Platform

Aplikasi web CRUD untuk basis data _Food Rescue Platform_, yaitu platform penyelamatan makanan surplus yang
menghubungkan mitra penjual, pembeli umum, dan lembaga sosial.

Proyek Basis Data KOM120F, Paralel P6, Kelompok 7, Program Studi Statistika dan Sains Data, IPB University.

- **Backend:** PHP 8 (tanpa framework) dengan ekstensi `pgsql`
- **Database:** PostgreSQL. Lokal memakai versi 18, hosting memakai Supabase (PostgreSQL 17)
- **Hosting:** Vercel (runtime `vercel-php`) + Supabase

## Fitur

| Menu           | Isi                                                                                                                                          |
| -------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard      | Ringkasan pesanan, mitra, pengguna, dan produk; produk tersedia yang paling cepat kedaluwarsa                                                |
| Pesanan        | Membuat pesanan (produk satuan atau paket Mystery Box), mengubah status, dan mengelola item                                                  |
| Produk         | Produk Siap Saji / Bahan Mentah beserta stok dan status                                                                                      |
| Mitra          | Data mitra penjual                                                                                                                           |
| Pengguna       | Pembeli Umum dan Lembaga Sosial, referral, verifikasi lembaga                                                                                |
| Mystery Box    | Paket dan isinya                                                                                                                             |
| Klaim Donasi   | Klaim makanan oleh lembaga sosial                                                                                                            |
| Harga & Diskon | Penurunan harga dan riwayat harga temporal                                                                                                   |
| Laporan        | Volume makanan terselamatkan dan dampak emisi, rekap penjualan mitra, penyaluran donasi, pengguna dengan pesanan terbanyak (kupon apresiasi) |

### Aturan bisnis (Laporan 3, Tabel 2)

| Aturan                                           | Implementasi di database                                              |
| ------------------------------------------------ | --------------------------------------------------------------------- |
| BR-1: Maks. 3 pesanan aktif per pembeli          | Trigger `trg_cek_pesanan_aktif` + partial index `idx_pesanan_aktif`   |
| BR-2: Produk kedaluwarsa nonaktif                | Procedure `sp_nonaktifkan_kedaluwarsa`, trigger `trg_cek_stok_detail` |
| BR-3: Lembaga terverifikasi, maks. 50 porsi/hari | CHECK `jumlah_klaim`, trigger `trg_validasi_klaim`                    |
| BR-4: Transisi status produk                     | Trigger `trg_status_stok`                                             |
| BR-5: Harga turun 20% tiap 2 jam menjelang tutup | Procedure `sp_harga_dinamis` + `riwayat_harga_temporal`               |

Kedua procedure dipanggil setiap kali halaman dibuka (`index.php`).

**Tambahan di luar laporan:** pembeli yang mereferensikan pengguna baru mendapat poin reward
(`$POIN_REFERRAL` di `inc/konfigurasi.php`, default 10).

## Struktur folder

```
├── index.php             Pintu masuk aplikasi (memuat db → konfigurasi → proses → data → tampilan)
├── db.php                Koneksi database; kredensial dibaca dari .env / Environment Variables
├── inc/
│   ├── konfigurasi.php   Konstanta: daftar status, metode bayar, poin referral, menu
│   ├── fungsi.php        Fungsi bantu: query, form, flash message, stok
│   ├── proses.php        Penanganan semua aksi POST (tambah/ubah/hapus)
│   └── data.php          Query untuk menyiapkan data tiap halaman
├── tampilan/             Template HTML per menu (header, footer, dashboard, pesanan, …)
├── assets/               CSS dan JavaScript
├── api/index.php         Pintu masuk khusus Vercel (meneruskan ke index.php)
├── sql/
│   ├── br1_trg_cek_pesanan_aktif.sql   Trigger BR-1
│   ├── ekspor-supabase.sh / .ps1       Ekspor database lokal untuk Supabase
├── vercel.json           Konfigurasi runtime, region (Singapore), dan routing Vercel
├── .env.example          Contoh konfigurasi database
└── .htaccess             Melindungi file .env saat dijalankan di Apache/XAMPP
```

## Menjalankan di komputer sendiri (XAMPP)

1. Siapkan database PostgreSQL `food_rescue_platform` dari skrip SQL kelompok (LINK01–LINK04 di Laporan 3),
   lalu jalankan `sql/br1_trg_cek_pesanan_aktif.sql`.
2. Pastikan ekstensi `pgsql` aktif di `php.ini` XAMPP (`extension=pgsql`).
3. Salin folder proyek ke `C:\xampp\htdocs\food_rescue_crud`.
4. Salin `.env.example` menjadi `.env`, lalu isi `DB_PASSWORD` (dan nilai lain bila berbeda).
5. Buka `http://localhost/food_rescue_crud`.

`.env` tidak ikut ter-upload ke GitHub, sehingga password database tetap aman.

## Deploy (Vercel + Supabase)

1. **Supabase.** Buat project (region Singapore). Isi `.env.supabase` dengan data dari
   **Connect → Direct → Shared/Session pooler** (port 5432), dengan format yang sama seperti `.env.example`.
2. **Ekspor dan impor database:**
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\sql\ekspor-supabase.ps1
   ```
   Perintah ini menghasilkan `sql/supabase_import.sql`. Impor file tersebut lewat Supabase SQL Editor atau `psql`.
   Skrip ini juga menutup akses Data API publik Supabase (role `anon`/`authenticated`).
3. **Vercel.** Import repo ini dan biarkan Framework Preset = _Other_. Isi Environment Variables:

   | Key           | Nilai                                                                    |
   | ------------- | ------------------------------------------------------------------------ |
   | `DB_HOST`     | host Session pooler, misalnya `aws-1-ap-southeast-1.pooler.supabase.com` |
   | `DB_PORT`     | `5432` (bukan 6543)                                                      |
   | `DB_NAME`     | `postgres`                                                               |
   | `DB_USER`     | `postgres.<project-ref>`                                                 |
   | `DB_PASSWORD` | password database Supabase                                               |
   | `DB_SSLMODE`  | `require`                                                                |

   Setiap kali Environment Variables diubah, lakukan **Redeploy**.

Setiap `git push` ke `main` otomatis memperbarui website di Vercel.

### Catatan

- Runtime komunitas `vercel-php` sudah diarsipkan (Oktober 2026). Saat ini masih berfungsi, tetapi tidak lagi
  mendapat pembaruan.
- Pesan sukses/gagal disimpan di cookie (bukan session), karena server Vercel tidak menyimpan session antar-request.
- Zona waktu PHP dan database dikunci ke WIB (`APP_TIMEZONE`, default `Asia/Jakarta`).
