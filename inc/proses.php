<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $P      = array_map(fn($x) => is_array($x) ? $x : trim((string) $x), $_POST);
    $P += array_fill_keys(['kontak', 'deskripsi', 'instruksi_pemanasan', 'suhu_penyimpanan_ideal', 'alamat_pengiriman',
        'poin_reward', 'id_referral', 'rating', 'harga_diskon', 'password', 'jam_dimasak', 'batas_jam_konsumsi',
        'tanggal_kadaluarsa', 'berat_gram', 'no_izin', 'kapasitas_penerimaan', 'status_verifikasi', 'status_produk',
        'status_pembayaran', 'id_pengguna', 'id_produk', 'jumlah', 'nama_lengkap', 'email', 'id_mitra', 'nama_produk',
        'harga_asli', 'stok', 'nama_paket', 'harga_paket', 'jumlah_item_estimasi', 'jumlah_klaim', 'harga_baru', 'waktu'], '');
    $id     = (int) ($P['id_pesanan'] ?? 0);
    $no     = (int) ($P['no_item'] ?? 0);
    $balik  = 'index.php?menu=' . ($P['menu'] ?? 'dashboard');
    $errors = [];
    $pesan  = 'Berhasil.';

    switch ($aksi) {
        case 'buat_pesanan':
            wajib($errors, $P['id_pengguna'] !== '', 'Pembeli wajib dipilih.');
            wajib($errors, in_array($P['metode_pembayaran'] ?? '', $METODE_BAYAR, true), 'Metode pembayaran wajib dipilih.');
            $keranjang = []; $paket_dipesan = [];
            foreach ((array) ($P['id_produk'] ?? []) as $i => $pid) {
                $jml = (string) ($P['jumlah'][$i] ?? '');
                if ($pid === '') continue;
                if (!ctype_digit($jml) || (int) $jml < 1) { $errors[] = 'Jumlah setiap produk minimal 1.'; break; }
                if (strpos($pid, 'paket:') === 0) {
                    $kid = (int) substr($pid, 6);
                    $paket_dipesan[$kid] = ($paket_dipesan[$kid] ?? 0) + (int) $jml;
                } else {
                    $keranjang[(int) $pid] = ($keranjang[(int) $pid] ?? 0) + (int) $jml;
                }
            }
            if (!$keranjang && !$paket_dipesan && !$errors) $errors[] = 'Pilih minimal satu produk atau paket.';
            break;
        case 'tambah_item':
            wajib($errors, ($P['id_produk'] ?? '') !== '', 'Produk wajib dipilih.');
        case 'update_item':
            wajib($errors, ctype_digit((string) ($P['jumlah'] ?? '')) && (int) $P['jumlah'] >= 1, 'Jumlah minimal 1.');
            break;
        case 'simpan_mitra':
            foreach (['nama_toko' => 'Nama toko', 'alamat' => 'Alamat', 'kontak' => 'Kontak', 'jam_buka' => 'Jam buka', 'jam_tutup' => 'Jam tutup'] as $k => $l) {
                wajib($errors, ($P[$k] ?? '') !== '', "$l wajib diisi.");
            }
            break;
        case 'simpan_pengguna':
            wajib($errors, $P['nama_lengkap'] !== '', 'Nama wajib diisi.');
            wajib($errors, $P['email'] !== '', 'Email wajib diisi.');
            if (empty($P['id_pengguna'])) {
                wajib($errors, $P['password'] !== '', 'Password wajib diisi untuk pengguna baru.');
                wajib($errors, in_array($P['jenis'] ?? '', ['Pembeli Umum', 'Lembaga Sosial'], true), 'Jenis pengguna wajib dipilih.');
            }
            if (($P['jenis'] ?? '') === 'Lembaga Sosial') {
                wajib($errors, $P['no_izin'] !== '', 'Nomor izin wajib diisi.');
                wajib($errors, ctype_digit($P['kapasitas_penerimaan']) && (int) $P['kapasitas_penerimaan'] > 0, 'Kapasitas penerimaan minimal 1.');
            }
            break;
        case 'simpan_produk':
            wajib($errors, $P['id_mitra'] !== '', 'Mitra wajib dipilih.');
            wajib($errors, $P['nama_produk'] !== '', 'Nama produk wajib diisi.');
            wajib($errors, is_numeric($P['harga_asli']) && $P['harga_asli'] > 0, 'Harga asli harus lebih dari 0.');
            wajib($errors, ctype_digit($P['stok']), 'Stok harus bilangan bulat >= 0.');
            if (empty($P['id_produk'])) wajib($errors, in_array($P['kategori'] ?? '', $KATEGORI, true), 'Kategori wajib dipilih.');
            if (($P['kategori'] ?? '') === 'Siap Saji') {
                wajib($errors, $P['jam_dimasak'] !== '' && $P['batas_jam_konsumsi'] !== '', 'Jam dimasak dan batas konsumsi wajib diisi.');
            } elseif (($P['kategori'] ?? '') === 'Bahan Mentah') {
                wajib($errors, $P['tanggal_kadaluarsa'] !== '', 'Tanggal kedaluwarsa wajib diisi.');
                wajib($errors, ctype_digit($P['berat_gram']) && (int) $P['berat_gram'] > 0, 'Berat (gram) minimal 1.');
            }
            break;
        case 'simpan_paket':
            wajib($errors, $P['nama_paket'] !== '', 'Nama paket wajib diisi.');
            wajib($errors, is_numeric($P['harga_paket']) && $P['harga_paket'] > 0, 'Harga paket harus lebih dari 0.');
            wajib($errors, ctype_digit($P['jumlah_item_estimasi']) && (int) $P['jumlah_item_estimasi'] > 0, 'Estimasi jumlah item minimal 1.');
            break;
        case 'simpan_isi_paket':
            wajib($errors, $P['id_produk'] !== '', 'Produk wajib dipilih.');
            wajib($errors, ctype_digit($P['jumlah']) && (int) $P['jumlah'] > 0, 'Jumlah minimal 1.');
            break;
        case 'buat_klaim':
            wajib($errors, $P['id_pengguna'] !== '', 'Lembaga wajib dipilih.');
            wajib($errors, $P['id_produk'] !== '', 'Produk wajib dipilih.');
            wajib($errors, ctype_digit($P['jumlah_klaim']) && (int) $P['jumlah_klaim'] > 0, 'Jumlah klaim minimal 1.');
            break;
        case 'turunkan_harga':
            wajib($errors, $P['id_produk'] !== '', 'Produk wajib dipilih.');
            wajib($errors, is_numeric($P['harga_baru']) && $P['harga_baru'] > 0, 'Harga baru harus lebih dari 0.');
            break;
    }

    if ($errors) {
        set_flash('gagal', implode(' ', $errors));
        if (isset($P['kembali'])) $balik = $P['kembali'];
        header("Location: $balik");
        exit;
    }

    try {
        q($conn, 'BEGIN');
        switch ($aksi) {
            case 'buat_pesanan':
                $baru = satu($conn, 'INSERT INTO pesanan (id_pengguna, metode_pembayaran, status_pembayaran)
                                     VALUES ($1, $2, $3) RETURNING id_pesanan',
                    [(int) $P['id_pengguna'], $P['metode_pembayaran'], $P['status_pembayaran']]);
                foreach ($keranjang as $pid => $jml) tambah_item($conn, $baru['id_pesanan'], $pid, $jml);
                foreach ($paket_dipesan as $kid => $jml) tambah_paket($conn, $baru['id_pesanan'], $kid, $jml);
                $pesan = 'Pesanan #' . $baru['id_pesanan'] . ' berhasil dibuat: ' . count($keranjang) . ' produk satuan, ' . count($paket_dipesan) . ' paket mystery box.';
                $balik = 'index.php?menu=pesanan&lihat=' . $baru['id_pesanan'] . '#detail';
                break;

            case 'update_pesanan':
                $lama = satu($conn, 'SELECT status_pesanan FROM pesanan WHERE id_pesanan = $1 FOR UPDATE', [$id]);
                if (!$lama) throw new RuntimeException('Pesanan tidak ditemukan.');
                $aktif  = in_array($lama['status_pesanan'], $STATUS_AKTIF, true);
                $status = $aktif ? ($P['status_pesanan'] ?? '') : $lama['status_pesanan'];
                if (!in_array($status, $STATUS_PESANAN, true) || !in_array($P['status_pembayaran'], $STATUS_BAYAR, true)
                    || !in_array($P['metode_pembayaran'], $METODE_BAYAR, true)) throw new RuntimeException('Pilihan tidak valid.');
                if ($aktif && $status === 'Dibatalkan') kembalikan_stok_pesanan($conn, $id);
                q($conn, 'UPDATE pesanan SET status_pesanan = $1, status_pembayaran = $2, metode_pembayaran = $3 WHERE id_pesanan = $4',
                  [$status, $P['status_pembayaran'], $P['metode_pembayaran'], $id]);
                $pesan = "Pesanan #$id berhasil diperbarui.";
                break;

            case 'hapus_pesanan':
                $p = satu($conn, 'SELECT status_pesanan FROM pesanan WHERE id_pesanan = $1 FOR UPDATE', [$id]);
                if (!$p) throw new RuntimeException('Pesanan tidak ditemukan.');
                if (in_array($p['status_pesanan'], $STATUS_AKTIF, true)) kembalikan_stok_pesanan($conn, $id);
                q($conn, 'DELETE FROM pesanan WHERE id_pesanan = $1', [$id]);
                $pesan = "Pesanan #$id beserta seluruh itemnya berhasil dihapus.";
                break;

            case 'tambah_item':
                cek_pesanan_aktif($conn, $id, $STATUS_AKTIF);
                if (strpos($P['id_produk'], 'paket:') === 0) {
                    tambah_paket($conn, $id, (int) substr($P['id_produk'], 6), (int) $P['jumlah']);
                    $pesan = 'Paket mystery box berhasil ditambahkan (isi paket masuk sebagai item).';
                } else {
                    tambah_item($conn, $id, (int) $P['id_produk'], (int) $P['jumlah']);
                    $pesan = 'Item berhasil ditambahkan.';
                }
                $balik = "index.php?menu=pesanan&lihat=$id#detail";
                break;

            case 'update_item':
                cek_pesanan_aktif($conn, $id, $STATUS_AKTIF);
                $it = satu($conn, 'SELECT d.id_produk, d.jumlah_kuantitas, d.harga_satuan_subtotal, pr.stok, pr.status_produk
                                     FROM detail_pesanan d JOIN produk_makanan pr ON pr.id_produk = d.id_produk
                                    WHERE d.id_pesanan = $1 AND d.no_item = $2 FOR UPDATE', [$id, $no]);
                if (!$it) throw new RuntimeException('Item tidak ditemukan.');
                $lama = (int) $it['jumlah_kuantitas'];
                $selisih = (int) $P['jumlah'] - $lama;
                if ($selisih > 0 && $it['status_produk'] === 'Kedaluwarsa') throw new RuntimeException('Produk sudah kedaluwarsa.');
                if ($selisih > (int) $it['stok']) throw new RuntimeException('Stok tidak cukup (sisa ' . $it['stok'] . ').');
                if ($selisih !== 0) ubah_stok($conn, $it['id_produk'], -$selisih);
                $harga_satuan = $it['harga_satuan_subtotal'] / max(1, $lama);
                q($conn, 'UPDATE detail_pesanan SET jumlah_kuantitas = $1, harga_satuan_subtotal = $2 WHERE id_pesanan = $3 AND no_item = $4',
                  [(int) $P['jumlah'], $harga_satuan * (int) $P['jumlah'], $id, $no]);
                hitung_ulang_total($conn, $id);
                $pesan = 'Jumlah item berhasil diperbarui.';
                $balik = "index.php?menu=pesanan&lihat=$id#detail";
                break;

            case 'hapus_item':
                cek_pesanan_aktif($conn, $id, $STATUS_AKTIF);
                $it = satu($conn, 'SELECT id_produk, jumlah_kuantitas FROM detail_pesanan WHERE id_pesanan = $1 AND no_item = $2 FOR UPDATE', [$id, $no]);
                if (!$it) throw new RuntimeException('Item tidak ditemukan.');
                ubah_stok($conn, $it['id_produk'], (int) $it['jumlah_kuantitas']);
                q($conn, 'DELETE FROM detail_pesanan WHERE id_pesanan = $1 AND no_item = $2', [$id, $no]);
                hitung_ulang_total($conn, $id);
                $pesan = 'Item berhasil dihapus dan stok dikembalikan.';
                $balik = "index.php?menu=pesanan&lihat=$id#detail";
                break;

            case 'simpan_mitra':
                $data = [$P['nama_toko'], $P['alamat'], $P['kontak'], $P['jam_buka'], $P['jam_tutup'], n($P['rating']) ?? 0];
                if (empty($P['id_mitra'])) {
                    q($conn, 'INSERT INTO mitra_penjual (nama_toko, alamat, kontak, jam_buka, jam_tutup, rating) VALUES ($1,$2,$3,$4,$5,$6)', $data);
                    $pesan = 'Mitra baru berhasil ditambahkan.';
                } else {
                    $data[] = (int) $P['id_mitra'];
                    q($conn, 'UPDATE mitra_penjual SET nama_toko=$1, alamat=$2, kontak=$3, jam_buka=$4, jam_tutup=$5, rating=$6 WHERE id_mitra=$7', $data);
                    $pesan = 'Data mitra berhasil diperbarui.';
                }
                break;

            case 'hapus_mitra':
                q($conn, 'DELETE FROM mitra_penjual WHERE id_mitra = $1', [(int) $P['id_mitra']]);
                $pesan = 'Mitra berhasil dihapus.';
                break;

            case 'simpan_pengguna':
                $ref = n($P['id_referral']);
                if (empty($P['id_pengguna'])) {
                    $baru = satu($conn, 'INSERT INTO pengguna (id_referral, nama_lengkap, email, password, kontak)
                                         VALUES ($1,$2,$3,$4,$5) RETURNING id_pengguna',
                        [$ref, $P['nama_lengkap'], $P['email'], hash('sha256', $P['password']), n($P['kontak'])]);
                    $uid = $baru['id_pengguna'];
                } else {
                    $uid = (int) $P['id_pengguna'];
                    q($conn, 'UPDATE pengguna SET id_referral=$1, nama_lengkap=$2, email=$3, kontak=$4 WHERE id_pengguna=$5',
                      [$ref, $P['nama_lengkap'], $P['email'], n($P['kontak']), $uid]);
                    if ($P['password'] !== '') {
                        q($conn, 'UPDATE pengguna SET password = $1 WHERE id_pengguna = $2', [hash('sha256', $P['password']), $uid]);
                    }
                }
                if ($P['jenis'] === 'Pembeli Umum') {
                    q($conn, 'INSERT INTO pembeli_umum (id_pengguna, poin_reward, alamat_pengiriman) VALUES ($1,$2,$3)
                              ON CONFLICT (id_pengguna) DO UPDATE SET poin_reward = EXCLUDED.poin_reward, alamat_pengiriman = EXCLUDED.alamat_pengiriman',
                      [$uid, empty($P['id_pengguna']) ? 0 : (int) ($P['poin_reward'] ?: 0), n($P['alamat_pengiriman'])]);
                } elseif ($P['jenis'] === 'Lembaga Sosial') {
                    q($conn, 'INSERT INTO lembaga_sosial (id_pengguna, no_izin, kapasitas_penerimaan, status_verifikasi) VALUES ($1,$2,$3,$4)
                              ON CONFLICT (id_pengguna) DO UPDATE SET no_izin = EXCLUDED.no_izin,
                              kapasitas_penerimaan = EXCLUDED.kapasitas_penerimaan, status_verifikasi = EXCLUDED.status_verifikasi',
                      [$uid, $P['no_izin'], (int) $P['kapasitas_penerimaan'], $P['status_verifikasi'] ?: 'Pending']);
                }
                $pesan = empty($P['id_pengguna']) ? 'Pengguna baru berhasil ditambahkan.' : 'Data pengguna berhasil diperbarui.';
                if (empty($P['id_pengguna']) && $ref !== null) {
                    $r = q($conn, 'UPDATE pembeli_umum SET poin_reward = poin_reward + $1 WHERE id_pengguna = $2', [$POIN_REFERRAL, (int) $ref]);
                    if (pg_affected_rows($r) > 0) {
                        $perujuk = satu($conn, 'SELECT nama_lengkap FROM pengguna WHERE id_pengguna = $1', [(int) $ref]);
                        $pesan .= ' ' . $perujuk['nama_lengkap'] . ' mendapat ' . $POIN_REFERRAL . ' poin reward referral.';
                    }
                }
                if (empty($P['id_pengguna']) && ($P['menu'] ?? '') === 'pesanan') {
                    if ($P['jenis'] === 'Pembeli Umum') {
                        $pesan .= ' ' . $P['nama_lengkap'] . ' sudah terpilih sebagai pembeli di form pesanan.';
                        $balik = 'index.php?menu=pesanan&pembeli=' . $uid;
                    } else {
                        $pesan .= ' Lembaga sosial dapat mengajukan klaim di tab Klaim Donasi.';
                    }
                }
                break;

            case 'verifikasi_lembaga':
                if (!in_array($P['status_verifikasi'], $STATUS_VERIF, true)) throw new RuntimeException('Status verifikasi tidak valid.');
                $r = q($conn, 'UPDATE lembaga_sosial SET status_verifikasi = $1 WHERE id_pengguna = $2',
                       [$P['status_verifikasi'], (int) $P['id_pengguna']]);
                if (pg_affected_rows($r) === 0) throw new RuntimeException('Lembaga sosial tidak ditemukan.');
                $pesan = 'Status verifikasi lembaga diubah menjadi ' . $P['status_verifikasi'] . '.';
                break;

            case 'hapus_pengguna':
                q($conn, 'DELETE FROM pengguna WHERE id_pengguna = $1', [(int) $P['id_pengguna']]);
                $pesan = 'Pengguna berhasil dihapus.';
                break;

            case 'simpan_produk':
                $asli   = (float) $P['harga_asli'];
                $diskon = n($P['harga_diskon']) === null ? $asli : (float) $P['harga_diskon'];
                $stok   = (int) $P['stok'];
                if (empty($P['id_produk'])) {
                    $status = $stok > 0 ? 'Tersedia' : 'Habis';
                    $baru = satu($conn, 'INSERT INTO produk_makanan (id_mitra, nama_produk, harga_asli, harga_diskon, stok, deskripsi, status_produk)
                                         VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING id_produk',
                        [(int) $P['id_mitra'], $P['nama_produk'], $asli, $diskon, $stok, n($P['deskripsi']), $status]);
                    $pid = $baru['id_produk'];
                } else {
                    $pid  = (int) $P['id_produk'];
                    $lama = satu($conn, 'SELECT harga_diskon, harga_asli FROM produk_makanan WHERE id_produk = $1 FOR UPDATE', [$pid]);
                    $status = $P['status_produk'];
                    if ($status === 'Habis' && $stok > 0) $status = 'Tersedia';
                    q($conn, 'UPDATE produk_makanan SET id_mitra=$1, nama_produk=$2, harga_asli=$3, harga_diskon=$4, stok=$5, deskripsi=$6, status_produk=$7
                              WHERE id_produk=$8', [(int) $P['id_mitra'], $P['nama_produk'], $asli, $diskon, $stok, n($P['deskripsi']), $status, $pid]);
                    if ($lama && $diskon < (float) $lama['harga_diskon']) {
                        q($conn, 'INSERT INTO riwayat_harga_temporal (id_produk, waktu_perubahan, harga_sebelumnya, harga_setelahnya, persen_diskon)
                                  VALUES ($1, CURRENT_TIMESTAMP, $2, $3, $4)', [$pid, $lama['harga_diskon'], $diskon, round(100 * (1 - $diskon / $asli), 2)]);
                    }
                }
                if ($P['kategori'] === 'Siap Saji') {
                    q($conn, 'INSERT INTO makanan_siap_saji (id_produk, jam_dimasak, batas_jam_konsumsi, instruksi_pemanasan) VALUES ($1,$2,$3,$4)
                              ON CONFLICT (id_produk) DO UPDATE SET jam_dimasak = EXCLUDED.jam_dimasak,
                              batas_jam_konsumsi = EXCLUDED.batas_jam_konsumsi, instruksi_pemanasan = EXCLUDED.instruksi_pemanasan',
                      [$pid, $P['jam_dimasak'], $P['batas_jam_konsumsi'], n($P['instruksi_pemanasan'])]);
                } else {
                    q($conn, 'INSERT INTO bahan_mentah (id_produk, tanggal_kadaluarsa, berat_gram, suhu_penyimpanan_ideal) VALUES ($1,$2,$3,$4)
                              ON CONFLICT (id_produk) DO UPDATE SET tanggal_kadaluarsa = EXCLUDED.tanggal_kadaluarsa,
                              berat_gram = EXCLUDED.berat_gram, suhu_penyimpanan_ideal = EXCLUDED.suhu_penyimpanan_ideal',
                      [$pid, $P['tanggal_kadaluarsa'], (int) $P['berat_gram'], n($P['suhu_penyimpanan_ideal'])]);
                }
                $pesan = empty($P['id_produk']) ? 'Produk baru berhasil ditambahkan.' : 'Data produk berhasil diperbarui.';
                break;

            case 'hapus_produk':
                q($conn, 'DELETE FROM produk_makanan WHERE id_produk = $1', [(int) $P['id_produk']]);
                $pesan = 'Produk berhasil dihapus.';
                break;

            case 'simpan_paket':
                $data = [$P['nama_paket'], (float) $P['harga_paket'], (int) $P['jumlah_item_estimasi']];
                if (empty($P['id_paket'])) {
                    $baru = satu($conn, 'INSERT INTO paket_mystery_box (nama_paket, harga_paket, jumlah_item_estimasi) VALUES ($1,$2,$3) RETURNING id_paket', $data);
                    $pesan = 'Paket baru berhasil ditambahkan. Silakan isi produknya.';
                    $balik = 'index.php?menu=paket&isi=' . $baru['id_paket'] . '#isi';
                } else {
                    $data[] = (int) $P['id_paket'];
                    q($conn, 'UPDATE paket_mystery_box SET nama_paket=$1, harga_paket=$2, jumlah_item_estimasi=$3 WHERE id_paket=$4', $data);
                    $pesan = 'Data paket berhasil diperbarui.';
                }
                break;

            case 'hapus_paket':
                q($conn, 'DELETE FROM paket_mystery_box WHERE id_paket = $1', [(int) $P['id_paket']]);
                $pesan = 'Paket berhasil dihapus. Produk di dalamnya tetap tersimpan.';
                break;

            case 'simpan_isi_paket':
                q($conn, 'INSERT INTO isi_mystery_box (id_paket, id_produk, jumlah) VALUES ($1,$2,$3)
                          ON CONFLICT (id_paket, id_produk) DO UPDATE SET jumlah = EXCLUDED.jumlah',
                  [(int) $P['id_paket'], (int) $P['id_produk'], (int) $P['jumlah']]);
                $pesan = 'Isi paket berhasil disimpan.';
                $balik = 'index.php?menu=paket&isi=' . (int) $P['id_paket'] . '#isi';
                break;

            case 'hapus_isi_paket':
                q($conn, 'DELETE FROM isi_mystery_box WHERE id_paket = $1 AND id_produk = $2', [(int) $P['id_paket'], (int) $P['id_produk']]);
                $pesan = 'Produk dikeluarkan dari paket.';
                $balik = 'index.php?menu=paket&isi=' . (int) $P['id_paket'] . '#isi';
                break;

            case 'buat_klaim':
                q($conn, 'INSERT INTO klaim_donasi (id_pengguna, id_produk, jumlah_klaim) VALUES ($1,$2,$3)',
                  [(int) $P['id_pengguna'], (int) $P['id_produk'], (int) $P['jumlah_klaim']]);
                $pesan = 'Klaim donasi berhasil diajukan.';
                break;

            case 'update_klaim':
                if (!in_array($P['status_klaim'], $STATUS_KLAIM, true)) throw new RuntimeException('Status klaim tidak valid.');
                $r = q($conn, 'UPDATE klaim_donasi SET status_klaim = $1 WHERE id_klaim = $2', [$P['status_klaim'], (int) $P['id_klaim']]);
                if (pg_affected_rows($r) === 0) throw new RuntimeException('Klaim tidak ditemukan.');
                $pesan = 'Status klaim berhasil diperbarui.';
                break;

            case 'hapus_klaim':
                q($conn, 'DELETE FROM klaim_donasi WHERE id_klaim = $1', [(int) $P['id_klaim']]);
                $pesan = 'Klaim donasi berhasil dihapus.';
                break;

            case 'turunkan_harga':
                $pid = (int) $P['id_produk'];
                $pr  = satu($conn, 'SELECT harga_asli, harga_diskon FROM produk_makanan WHERE id_produk = $1 FOR UPDATE', [$pid]);
                $baru_h = (float) $P['harga_baru'];
                if (!$pr) throw new RuntimeException('Produk tidak ditemukan.');
                if ($baru_h >= (float) $pr['harga_diskon']) throw new RuntimeException('Harga baru harus lebih rendah dari harga sekarang (' . rupiah($pr['harga_diskon']) . '). Harga hanya boleh turun.');
                q($conn, 'UPDATE produk_makanan SET harga_diskon = $1 WHERE id_produk = $2', [$baru_h, $pid]);
                q($conn, 'INSERT INTO riwayat_harga_temporal (id_produk, waktu_perubahan, harga_sebelumnya, harga_setelahnya, persen_diskon)
                          VALUES ($1, CURRENT_TIMESTAMP, $2, $3, $4)', [$pid, $pr['harga_diskon'], $baru_h, round(100 * (1 - $baru_h / $pr['harga_asli']), 2)]);
                $pesan = 'Harga diskon diturunkan dan perubahan tercatat di riwayat.';
                break;

            case 'hapus_riwayat':
                q($conn, 'DELETE FROM riwayat_harga_temporal WHERE id_produk = $1 AND waktu_perubahan = $2', [(int) $P['id_produk'], $P['waktu_perubahan']]);
                $pesan = 'Baris riwayat harga berhasil dihapus.';
                break;

            default:
                throw new RuntimeException('Aksi tidak dikenal.');
        }
        q($conn, 'COMMIT');
        set_flash('sukses', $pesan);
    } catch (RuntimeException $ex) {
        pg_query($conn, 'ROLLBACK');
        set_flash('gagal', 'Ditolak: ' . $ex->getMessage());
        if (isset($P['kembali'])) $balik = $P['kembali'];
        elseif ($id && in_array($aksi, ['tambah_item', 'update_item', 'hapus_item'], true)) $balik = "index.php?menu=pesanan&lihat=$id#detail";
    }
    header("Location: $balik");
    exit;
}
