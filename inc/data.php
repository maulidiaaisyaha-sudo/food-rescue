<?php
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$G = array_map(fn($x) => is_array($x) ? $x : trim((string) $x), $_GET);
$url_kini = 'index.php?' . http_build_query($_GET);
$sekarang = date('Y-m-d\TH:i');

$opsi_mitra   = array_column(semua($conn, 'SELECT id_mitra, nama_toko FROM mitra_penjual ORDER BY nama_toko'), 'nama_toko', 'id_mitra');
$opsi_pembeli = semua($conn, 'SELECT u.id_pengguna, u.nama_lengkap FROM pembeli_umum b JOIN pengguna u ON u.id_pengguna = b.id_pengguna ORDER BY u.nama_lengkap');
$produk_siap  = semua($conn, "SELECT p.id_produk, p.nama_produk, p.harga_diskon, p.stok, m.nama_toko
                                FROM produk_makanan p JOIN mitra_penjual m ON m.id_mitra = p.id_mitra
                               WHERE p.status_produk = 'Tersedia' AND p.stok > 0 ORDER BY m.nama_toko, p.nama_produk");
$paket_siap = semua($conn, "SELECT k.id_paket, k.nama_paket, k.harga_paket, COUNT(*) AS jml_produk,
        MIN(CASE WHEN p.status_produk = 'Tersedia' THEN p.stok / i.jumlah ELSE 0 END) AS tersedia
      FROM paket_mystery_box k JOIN isi_mystery_box i ON i.id_paket = k.id_paket JOIN produk_makanan p ON p.id_produk = i.id_produk
     GROUP BY k.id_paket, k.nama_paket, k.harga_paket
    HAVING MIN(CASE WHEN p.status_produk = 'Tersedia' THEN p.stok / i.jumlah ELSE 0 END) > 0 ORDER BY k.nama_paket");
$opsi_referral = array_column(semua($conn, 'SELECT id_pengguna, nama_lengkap FROM pengguna ORDER BY nama_lengkap'), 'nama_lengkap', 'id_pengguna');
$opsi_produk_semua = array_column(semua($conn, "SELECT p.id_produk, p.nama_produk || ' (' || m.nama_toko || ')' AS label
                                FROM produk_makanan p JOIN mitra_penjual m ON m.id_mitra = p.id_mitra ORDER BY p.nama_produk"), 'label', 'id_produk');

switch ($menu) {
    case 'dashboard':
        $ringkas = satu($conn, "SELECT COUNT(*) AS total,
                COUNT(*) FILTER (WHERE status_pesanan IN ('Diproses','Siap Diambil')) AS aktif,
                COALESCE(SUM(total_bayar) FILTER (WHERE status_pembayaran = 'Lunas'), 0) AS lunas
            FROM pesanan");
        $hitung = satu($conn, "SELECT
                (SELECT COUNT(*) FROM mitra_penjual) AS mitra,
                (SELECT COUNT(*) FROM pengguna) AS pengguna,
                (SELECT COUNT(*) FROM produk_makanan WHERE status_produk = 'Tersedia' AND stok > 0) AS produk,
                (SELECT COALESCE(SUM(jumlah_klaim),0) FROM klaim_donasi WHERE status_klaim = 'Disalurkan') AS donasi");
        $hampir = semua($conn, "SELECT * FROM v_katalog_produk WHERE status_produk = 'Tersedia' ORDER BY batas_konsumsi LIMIT 5");
        break;

    case 'pesanan':
        $rekap_status = semua($conn, 'SELECT status_pesanan, COUNT(*) AS jumlah, SUM(total_bayar) AS nilai FROM pesanan GROUP BY status_pesanan');
        $rekap_status = array_column($rekap_status, null, 'status_pesanan');
        $where = []; $params = [];
        if (in_array($G['status_pesanan'] ?? '', $STATUS_PESANAN, true)) { $params[] = $G['status_pesanan']; $where[] = 'p.status_pesanan = $' . count($params); }
        if (in_array($G['status_pembayaran'] ?? '', $STATUS_BAYAR, true)) { $params[] = $G['status_pembayaran']; $where[] = 'p.status_pembayaran = $' . count($params); }
        if (!empty($G['dari']))   { $params[] = $G['dari'];   $where[] = 'p.tgl_pesan::date >= $' . count($params); }
        if (!empty($G['sampai'])) { $params[] = $G['sampai']; $where[] = 'p.tgl_pesan::date <= $' . count($params); }
        $daftar = semua($conn, 'SELECT p.*, u.nama_lengkap,
                (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS jml_item,
                (SELECT COALESCE(SUM(d.jumlah_kuantitas),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS jml_porsi
             FROM pesanan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.tgl_pesan DESC, p.id_pesanan DESC', $params);
        $edit  = isset($G['edit']) ? satu($conn, 'SELECT p.*, u.nama_lengkap FROM pesanan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna WHERE p.id_pesanan = $1', [(int) $G['edit']]) : null;
        $lihat = isset($G['lihat']) ? satu($conn, 'SELECT p.*, u.nama_lengkap FROM pesanan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna WHERE p.id_pesanan = $1', [(int) $G['lihat']]) : null;
        $items = $lihat ? semua($conn, 'SELECT d.*, pr.nama_produk, pr.stok, m.nama_toko FROM detail_pesanan d
                    JOIN produk_makanan pr ON pr.id_produk = d.id_produk JOIN mitra_penjual m ON m.id_mitra = pr.id_mitra
                   WHERE d.id_pesanan = $1 ORDER BY d.no_item', [$lihat['id_pesanan']]) : [];
        $lihat_aktif = $lihat && in_array($lihat['status_pesanan'], $STATUS_AKTIF, true);
        $edit_no = (int) ($G['edit_item'] ?? 0);
        break;

    case 'produk':
        $where = []; $params = [];
        if (!empty($G['cari']))   { $params[] = '%' . $G['cari'] . '%'; $where[] = 'nama_produk ILIKE $' . count($params); }
        if (in_array($G['kategori'] ?? '', $KATEGORI, true)) { $params[] = $G['kategori']; $where[] = 'kategori = $' . count($params); }
        if (in_array($G['status'] ?? '', $STATUS_PRODUK, true)) { $params[] = $G['status']; $where[] = 'status_produk = $' . count($params); }
        if (is_numeric($G['harga_min'] ?? '')) { $params[] = $G['harga_min']; $where[] = 'harga_diskon >= $' . count($params); }
        if (is_numeric($G['harga_max'] ?? '')) { $params[] = $G['harga_max']; $where[] = 'harga_diskon <= $' . count($params); }
        if (is_numeric($G['sisa_jam'] ?? '')) {
            $params[] = (float) $G['sisa_jam'];
            $where[] = 'batas_konsumsi BETWEEN LOCALTIMESTAMP AND LOCALTIMESTAMP + make_interval(hours => $' . count($params) . '::int)';
        }
        if (!empty($G['diskon50'])) $where[] = 'persen_diskon > 50';
        $katalog = semua($conn, 'SELECT *, EXTRACT(EPOCH FROM batas_konsumsi - LOCALTIMESTAMP) AS sisa_detik FROM v_katalog_produk'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY status_produk, batas_konsumsi', $params);
        $edit = isset($G['edit']) ? satu($conn, "SELECT p.*, s.jam_dimasak, s.batas_jam_konsumsi, s.instruksi_pemanasan,
                b.tanggal_kadaluarsa, b.berat_gram, b.suhu_penyimpanan_ideal,
                CASE WHEN s.id_produk IS NOT NULL THEN 'Siap Saji' ELSE 'Bahan Mentah' END AS kategori
              FROM produk_makanan p LEFT JOIN makanan_siap_saji s ON s.id_produk = p.id_produk
              LEFT JOIN bahan_mentah b ON b.id_produk = p.id_produk WHERE p.id_produk = $1", [(int) $G['edit']]) : null;
        $rekap_stok = semua($conn, 'SELECT status_produk, COUNT(*) AS jumlah, SUM(stok) AS stok FROM produk_makanan GROUP BY status_produk ORDER BY 1');
        break;

    case 'mitra':
        $where = []; $params = [];
        if (!empty($G['lokasi'])) { $params[] = '%' . $G['lokasi'] . '%'; $where[] = '(alamat ILIKE $' . count($params) . ' OR nama_toko ILIKE $' . count($params) . ')'; }
        if (!empty($G['jam']))    { $params[] = $G['jam']; $where[] = '$' . count($params) . '::time BETWEEN jam_buka AND jam_tutup'; }
        $daftar = semua($conn, 'SELECT m.*, (SELECT COUNT(*) FROM produk_makanan p WHERE p.id_mitra = m.id_mitra) AS jml_produk
                                  FROM mitra_penjual m' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY rating DESC, nama_toko', $params);
        $edit = isset($G['edit']) ? satu($conn, 'SELECT * FROM mitra_penjual WHERE id_mitra = $1', [(int) $G['edit']]) : null;
        break;

    case 'pengguna':
        $where = []; $params = [];
        if (!empty($G['cari'])) { $params[] = '%' . $G['cari'] . '%'; $where[] = '(u.nama_lengkap ILIKE $1 OR u.email ILIKE $1)'; }
        if (($G['jenis'] ?? '') === 'Pembeli Umum')   $where[] = 'b.id_pengguna IS NOT NULL';
        if (($G['jenis'] ?? '') === 'Lembaga Sosial') $where[] = 'l.id_pengguna IS NOT NULL';
        $daftar = semua($conn, "SELECT u.*, r.nama_lengkap AS nama_referral, b.poin_reward, b.alamat_pengiriman,
                l.no_izin, l.kapasitas_penerimaan, l.status_verifikasi,
                CASE WHEN b.id_pengguna IS NOT NULL THEN 'Pembeli Umum' WHEN l.id_pengguna IS NOT NULL THEN 'Lembaga Sosial' ELSE '-' END AS jenis
              FROM pengguna u LEFT JOIN pengguna r ON r.id_pengguna = u.id_referral
              LEFT JOIN pembeli_umum b ON b.id_pengguna = u.id_pengguna
              LEFT JOIN lembaga_sosial l ON l.id_pengguna = u.id_pengguna"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.id_pengguna', $params);
        $edit = null;
        if (isset($G['edit'])) foreach ($daftar as $d) if ($d['id_pengguna'] == $G['edit']) $edit = $d;
        if (isset($G['edit']) && !$edit) {
            $semua = semua($conn, "SELECT u.*, b.poin_reward, b.alamat_pengiriman, l.no_izin, l.kapasitas_penerimaan, l.status_verifikasi,
                CASE WHEN b.id_pengguna IS NOT NULL THEN 'Pembeli Umum' WHEN l.id_pengguna IS NOT NULL THEN 'Lembaga Sosial' ELSE '-' END AS jenis
              FROM pengguna u LEFT JOIN pembeli_umum b ON b.id_pengguna = u.id_pengguna LEFT JOIN lembaga_sosial l ON l.id_pengguna = u.id_pengguna
              WHERE u.id_pengguna = $1", [(int) $G['edit']]);
            $edit = $semua[0] ?? null;
        }
        break;

    case 'paket':
        $daftar = semua($conn, 'SELECT k.*, (SELECT COUNT(*) FROM isi_mystery_box i WHERE i.id_paket = k.id_paket) AS jml_produk,
                                       (SELECT COALESCE(SUM(i.jumlah),0) FROM isi_mystery_box i WHERE i.id_paket = k.id_paket) AS jml_unit
                                  FROM paket_mystery_box k ORDER BY k.id_paket');
        $edit = isset($G['edit']) ? satu($conn, 'SELECT * FROM paket_mystery_box WHERE id_paket = $1', [(int) $G['edit']]) : null;
        $isi_paket = isset($G['isi']) ? satu($conn, 'SELECT * FROM paket_mystery_box WHERE id_paket = $1', [(int) $G['isi']]) : null;
        $isi = $isi_paket ? semua($conn, 'SELECT i.*, p.nama_produk, p.harga_diskon, p.status_produk, m.nama_toko FROM isi_mystery_box i
                    JOIN produk_makanan p ON p.id_produk = i.id_produk JOIN mitra_penjual m ON m.id_mitra = p.id_mitra
                   WHERE i.id_paket = $1 ORDER BY p.nama_produk', [$isi_paket['id_paket']]) : [];
        break;

    case 'klaim':
        $where = []; $params = [];
        if (!empty($G['lembaga']))  { $params[] = (int) $G['lembaga']; $where[] = 'k.id_pengguna = $' . count($params); }
        if (in_array($G['status'] ?? '', $STATUS_KLAIM, true)) { $params[] = $G['status']; $where[] = 'k.status_klaim = $' . count($params); }
        if (!empty($G['dari']))     { $params[] = $G['dari'];   $where[] = 'k.tgl_klaim::date >= $' . count($params); }
        if (!empty($G['sampai']))   { $params[] = $G['sampai']; $where[] = 'k.tgl_klaim::date <= $' . count($params); }
        $daftar = semua($conn, 'SELECT k.*, u.nama_lengkap, l.status_verifikasi, p.nama_produk FROM klaim_donasi k
                JOIN lembaga_sosial l ON l.id_pengguna = k.id_pengguna JOIN pengguna u ON u.id_pengguna = k.id_pengguna
                JOIN produk_makanan p ON p.id_produk = k.id_produk'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY k.tgl_klaim DESC', $params);
        $opsi_lembaga = semua($conn, 'SELECT u.id_pengguna, u.nama_lengkap, l.status_verifikasi FROM lembaga_sosial l
                JOIN pengguna u ON u.id_pengguna = l.id_pengguna ORDER BY u.nama_lengkap');
        $kuota_hari_ini = array_column(semua($conn, "SELECT id_pengguna, SUM(jumlah_klaim) AS total FROM klaim_donasi
                WHERE tgl_klaim::date = CURRENT_DATE AND status_klaim <> 'Ditolak' GROUP BY id_pengguna"), 'total', 'id_pengguna');
        break;

    case 'harga':
        $where = []; $params = [];
        if (!empty($G['produk'])) { $params[] = (int) $G['produk']; $where[] = 'r.id_produk = $1'; }
        $riwayat = semua($conn, 'SELECT r.*, p.nama_produk, p.harga_asli, m.nama_toko FROM riwayat_harga_temporal r
                JOIN produk_makanan p ON p.id_produk = r.id_produk JOIN mitra_penjual m ON m.id_mitra = p.id_mitra'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.waktu_perubahan DESC, p.nama_produk', $params);
        $diskon_aktif = semua($conn, "SELECT * FROM v_katalog_produk WHERE status_produk = 'Tersedia' ORDER BY persen_diskon DESC, nama_produk");
        break;

    case 'laporan':
        $sumber = "WITH sumber AS (
                SELECT 'Penjualan' AS jalur, d.id_produk, d.jumlah_kuantitas AS qty
                  FROM detail_pesanan d JOIN pesanan p ON p.id_pesanan = d.id_pesanan WHERE p.status_pesanan = 'Selesai'
                UNION ALL
                SELECT 'Donasi', k.id_produk, k.jumlah_klaim FROM klaim_donasi k WHERE k.status_klaim = 'Disalurkan'
            ), volume AS (
                SELECT s.jalur,
                       SUM(CASE WHEN ss.id_produk IS NOT NULL THEN s.qty ELSE 0 END) AS porsi_siap_saji,
                       SUM(CASE WHEN bm.id_produk IS NOT NULL THEN s.qty * bm.berat_gram / 1000.0 ELSE 0 END) AS kg_bahan_mentah
                  FROM sumber s LEFT JOIN makanan_siap_saji ss ON ss.id_produk = s.id_produk
                  LEFT JOIN bahan_mentah bm ON bm.id_produk = s.id_produk
                 GROUP BY ROLLUP (s.jalur))";
        $volume = semua($conn, $sumber . " SELECT COALESCE(jalur, 'TOTAL') AS jalur, porsi_siap_saji, ROUND(kg_bahan_mentah, 2) AS kg_bahan_mentah,
                ROUND(porsi_siap_saji * $1::numeric + kg_bahan_mentah, 2) AS kg_total,
                ROUND((porsi_siap_saji * $1::numeric + kg_bahan_mentah) * $2::numeric, 2) AS emisi_kg_co2e
              FROM volume ORDER BY volume.jalur IS NULL, volume.jalur", [$KG_PER_PORSI, $FAKTOR_EMISI]);

        $bulan = $G['bulan'] ?? date('Y-m');
        $penjualan = semua($conn, "SELECT m.nama_toko, to_char(p.tgl_pesan, 'YYYY-MM') AS bulan, p.tgl_pesan::date AS tanggal,
                COUNT(DISTINCT p.id_pesanan) AS jml_pesanan, SUM(d.jumlah_kuantitas) AS porsi, SUM(d.harga_satuan_subtotal) AS pendapatan,
                GROUPING(p.tgl_pesan::date) AS subtotal
              FROM pesanan p JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
              JOIN produk_makanan pr ON pr.id_produk = d.id_produk JOIN mitra_penjual m ON m.id_mitra = pr.id_mitra
             WHERE p.status_pembayaran = 'Lunas' AND ($1 = '' OR to_char(p.tgl_pesan, 'YYYY-MM') = $1)
             GROUP BY GROUPING SETS ((m.nama_toko, to_char(p.tgl_pesan, 'YYYY-MM'), p.tgl_pesan::date), (m.nama_toko, to_char(p.tgl_pesan, 'YYYY-MM')))
             ORDER BY m.nama_toko, bulan, subtotal, tanggal", [$bulan]);

        $donasi = semua($conn, "SELECT u.nama_lengkap, l.status_verifikasi, l.kapasitas_penerimaan, COUNT(k.id_klaim) AS jml_klaim,
                COALESCE(SUM(k.jumlah_klaim) FILTER (WHERE k.status_klaim = 'Disalurkan'), 0) AS disalurkan,
                COALESCE(SUM(k.jumlah_klaim) FILTER (WHERE k.status_klaim IN ('Diajukan','Disetujui')), 0) AS dalam_proses,
                COALESCE(SUM(k.jumlah_klaim) FILTER (WHERE k.status_klaim = 'Ditolak'), 0) AS ditolak
              FROM lembaga_sosial l JOIN pengguna u ON u.id_pengguna = l.id_pengguna
              LEFT JOIN klaim_donasi k ON k.id_pengguna = l.id_pengguna
             GROUP BY u.nama_lengkap, l.status_verifikasi, l.kapasitas_penerimaan ORDER BY disalurkan DESC, u.nama_lengkap");

        $top_n = max(1, min(50, (int) ($G['top'] ?? 3)));
        $top = semua($conn, "SELECT u.id_pengguna, u.nama_lengkap, r.nama_lengkap AS direferensikan_oleh,
                COUNT(p.id_pesanan) AS jml_pesanan, SUM(p.total_bayar) AS total_belanja
              FROM pesanan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna LEFT JOIN pengguna r ON r.id_pengguna = u.id_referral
             WHERE p.status_pesanan <> 'Dibatalkan'
             GROUP BY u.id_pengguna, u.nama_lengkap, r.nama_lengkap
             ORDER BY jml_pesanan DESC, total_belanja DESC LIMIT $1", [$top_n]);
        break;
}
