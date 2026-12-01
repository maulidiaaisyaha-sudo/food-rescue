<?php
function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }
function angka($n, $d = 0) { return number_format((float) $n, $d, ',', '.'); }
function tgl($s, $f = 'd-m-Y H:i') { return $s ? date($f, strtotime($s)) : '-'; }
function v($arr, $k, $def = '') { return $arr[$k] ?? $def; }

// Pesan sukses/gagal disimpan di cookie (bukan $_SESSION) karena di Vercel tiap request
// bisa dilayani server berbeda sehingga file session tidak terbawa.
function set_flash($jenis, $pesan)
{
    $isi = json_encode([$jenis === 'sukses' ? 'sukses' : 'gagal', mb_substr((string) $pesan, 0, 1500)]);
    setcookie('flash', $isi, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax',
                              'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
}
function ambil_flash()
{
    if (!isset($_COOKIE['flash'])) return null;
    setcookie('flash', '', ['expires' => 1, 'path' => '/']);
    $f = json_decode((string) $_COOKIE['flash'], true);
    if (!is_array($f) || count($f) !== 2 || !in_array($f[0], ['sukses', 'gagal'], true) || !is_string($f[1])) return null;
    return $f;
}

function q($conn, $sql, $params = [])
{
    $r = @pg_query_params($conn, $sql, $params);
    if ($r === false) {
        $baris = trim(preg_replace('/^ERROR:\s*/', '', (string) strtok(pg_last_error($conn), "\n")));
        if (preg_match('/violates check constraint "([^"]+)"/', $baris, $m)) {
            $baris = "Nilai tidak memenuhi aturan CHECK ({$m[1]}).";
        } elseif (preg_match('/violates foreign key constraint "([^"]+)" on table "([^"]+)"/', $baris, $m)) {
            $baris = "Data masih dipakai di tabel {$m[2]} sehingga tidak dapat dihapus/diubah (FK {$m[1]}).";
        } elseif (preg_match('/violates foreign key constraint "([^"]+)"/', $baris, $m)) {
            $baris = "Data rujukan tidak valid (FK {$m[1]}).";
        } elseif (preg_match('/duplicate key value violates unique constraint "([^"]+)"/', $baris, $m)) {
            $baris = "Nilai sudah dipakai data lain (UNIQUE {$m[1]}).";
        }
        throw new RuntimeException($baris);
    }
    return $r;
}
function semua($conn, $sql, $p = []) { return pg_fetch_all(q($conn, $sql, $p)) ?: []; }
function satu($conn, $sql, $p = [])  { return pg_fetch_assoc(q($conn, $sql, $p)) ?: null; }

function n($s) { $s = trim((string) $s); return $s === '' ? null : $s; }

function opsi($daftar, $terpilih = null)
{
    $html = '';
    $assoc = array_keys($daftar) !== range(0, count($daftar) - 1);
    foreach ($daftar as $k => $label) {
        $val = $assoc ? $k : $label;
        $html .= '<option value="' . e($val) . '"' . ((string) $val === (string) $terpilih ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}
function badge($s) { return '<span class="badge b-' . e(strtolower(str_replace(' ', '-', (string) $s))) . '">' . e($s) . '</span>'; }

function tombol_hapus($aksi, $hidden, $pesan, $label = 'Hapus')
{
    $h = '<form method="POST" onsubmit="return confirm(\'' . e($pesan) . '\');">'
       . '<input type="hidden" name="aksi" value="' . e($aksi) . '">';
    foreach ($hidden as $k => $val) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($val) . '">';
    return $h . '<button class="btn btn-danger btn-sm" type="submit">' . e($label) . '</button></form>';
}

function wajib(&$errors, $cond, $pesan) { if (!$cond) $errors[] = $pesan; }

function form_pengguna($edit, $opsi_referral, $STATUS_VERIF, $menu_asal, $kembali)
{
    $f = $edit ?: [];
    $jenis_asli = v($f, 'jenis', 'Pembeli Umum');
    $jenis = $jenis_asli === '-' ? 'Pembeli Umum' : $jenis_asli;
    ?>
                <form class="grid" method="POST">
            <input type="hidden" name="aksi" value="simpan_pengguna"><input type="hidden" name="menu" value="<?= e($menu_asal) ?>">
            <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
            <input type="hidden" name="id_pengguna" value="<?= e(v($f, 'id_pengguna')) ?>">
            <div><label>Jenis pengguna *</label>
                <select name="jenis" id="jenis" onchange="gantiJenis()" <?= $edit ? 'disabled' : '' ?>><?= opsi(['Pembeli Umum', 'Lembaga Sosial'], $jenis) ?></select>
                <?php if ($edit): ?><input type="hidden" name="jenis" value="<?= e($jenis_asli) ?>"><?php endif; ?>
            </div>
            <div><label>Nama lengkap / nama lembaga *</label><input name="nama_lengkap" value="<?= e(v($f, 'nama_lengkap')) ?>" required></div>
            <div><label>Email *</label><input type="email" name="email" value="<?= e(v($f, 'email')) ?>" required></div>
            <div><label>Password <?= $edit ? '' : '*' ?></label><input type="password" name="password" <?= $edit ? '' : 'required' ?>>
                <div class="hint"><?= $edit ? 'Kosongkan bila tidak diganti. ' : '' ?>Disimpan sebagai hash SHA-256.</div></div>
            <div><label>Kontak</label><input name="kontak" maxlength="15" value="<?= e(v($f, 'kontak')) ?>"></div>
            <div><label>Direferensikan oleh</label><select name="id_referral"><option value="">-- tidak ada --</option>
                <?= opsi(array_diff_key($opsi_referral, [v($f, 'id_pengguna') => 1]), v($f, 'id_referral')) ?></select>
                <?php if (!$edit): ?><div class="hint">Pembeli yang mereferensikan mendapat <?= e($GLOBALS['POIN_REFERRAL']) ?> poin reward.</div><?php endif; ?></div>

            <div class="sub-form <?= $jenis === 'Pembeli Umum' ? 'tampil' : '' ?>" id="f-pembeli">
                <?php if ($edit): ?>
                <div><label>Poin reward</label><input type="number" min="0" name="poin_reward" value="<?= e(v($f, 'poin_reward', 0)) ?>"></div>
                <?php endif; ?>
                <div style="grid-column: span <?= $edit ? 2 : 3 ?>"><label>Alamat pengiriman</label><input name="alamat_pengiriman" value="<?= e(v($f, 'alamat_pengiriman')) ?>"></div>
            </div>
            <div class="sub-form <?= $jenis === 'Lembaga Sosial' ? 'tampil' : '' ?>" id="f-lembaga">
                <div><label>Nomor izin *</label><input name="no_izin" value="<?= e(v($f, 'no_izin')) ?>"></div>
                <div><label>Kapasitas penerimaan (porsi) *</label><input type="number" min="1" name="kapasitas_penerimaan" value="<?= e(v($f, 'kapasitas_penerimaan')) ?>"></div>
                <div><label>Status verifikasi</label><select name="status_verifikasi"><?= opsi($STATUS_VERIF, v($f, 'status_verifikasi', 'Pending')) ?></select></div>
            </div>
            <div class="full">
                <button class="btn" type="submit"><?= $edit ? 'Update Pengguna' : 'Simpan Pengguna' ?></button>
                <?php if ($edit): ?><a class="btn btn-light" href="?menu=pengguna">Batal</a><?php endif; ?>
            </div>
        </form>
    <?php
}

function sisa_waktu($detik)
{
    if ($detik === null) return '-';
    $detik = (int) $detik;
    if ($detik <= 0) return 'Sudah lewat';
    $hari = intdiv($detik, 86400); $jam = intdiv($detik % 86400, 3600); $menit = intdiv($detik % 3600, 60);
    return $hari > 0 ? "$hari hari $jam jam" : ($jam > 0 ? "$jam jam $menit menit" : "$menit menit");
}

function hitung_ulang_total($conn, $id)
{
    q($conn, 'UPDATE pesanan SET total_bayar = (SELECT COALESCE(SUM(harga_satuan_subtotal),0)
              FROM detail_pesanan WHERE id_pesanan = $1) WHERE id_pesanan = $1', [$id]);
}

function tambah_item($conn, $id, $id_produk, $jumlah)
{
    $p = satu($conn, 'SELECT harga_diskon FROM produk_makanan WHERE id_produk = $1', [$id_produk]);
    if (!$p) throw new RuntimeException('Produk tidak ditemukan.');
    q($conn, 'INSERT INTO detail_pesanan (id_pesanan, no_item, id_produk, jumlah_kuantitas, harga_satuan_subtotal)
              VALUES ($1, (SELECT COALESCE(MAX(no_item),0)+1 FROM detail_pesanan WHERE id_pesanan = $1), $2, $3, $4)',
      [$id, $id_produk, $jumlah, $p['harga_diskon'] * $jumlah]);
    hitung_ulang_total($conn, $id);
}

function tambah_paket($conn, $id, $id_paket, $q)
{
    $k = satu($conn, 'SELECT nama_paket, harga_paket FROM paket_mystery_box WHERE id_paket = $1', [$id_paket]);
    if (!$k) throw new RuntimeException('Paket tidak ditemukan.');
    $isi = semua($conn, 'SELECT i.id_produk, i.jumlah, p.harga_diskon FROM isi_mystery_box i
                           JOIN produk_makanan p ON p.id_produk = i.id_produk WHERE i.id_paket = $1 ORDER BY i.id_produk', [$id_paket]);
    if (!$isi) throw new RuntimeException('Paket ' . $k['nama_paket'] . ' belum berisi produk.');
    $total = round($k['harga_paket'] * $q, 2);
    $bobot = array_sum(array_map(fn($i) => $i['harga_diskon'] * $i['jumlah'], $isi));
    $sisa  = $total;
    foreach ($isi as $n => $i) {
        $sub = ($n === count($isi) - 1) ? $sisa : round($total * $i['harga_diskon'] * $i['jumlah'] / $bobot, 2);
        $sisa -= $sub;
        q($conn, 'INSERT INTO detail_pesanan (id_pesanan, no_item, id_produk, jumlah_kuantitas, harga_satuan_subtotal)
                  VALUES ($1, (SELECT COALESCE(MAX(no_item),0)+1 FROM detail_pesanan WHERE id_pesanan = $1), $2, $3, $4)',
          [$id, $i['id_produk'], $i['jumlah'] * $q, $sub]);
    }
    hitung_ulang_total($conn, $id);
}

function opsi_pesan($produk, $paket)
{
    $h = '<optgroup label="Produk satuan">';
    foreach ($produk as $p) $h .= '<option value="' . e($p['id_produk']) . '">' . e(label_produk($p)) . '</option>';
    $h .= '</optgroup>';
    if ($paket) {
        $h .= '<optgroup label="Paket Mystery Box">';
        foreach ($paket as $k) {
            $h .= '<option value="paket:' . e($k['id_paket']) . '">🎁 ' . e($k['nama_paket']) . ' | ' . rupiah($k['harga_paket'])
                . ' | ' . e($k['jml_produk']) . ' produk | tersedia ' . e($k['tersedia']) . ' paket</option>';
        }
        $h .= '</optgroup>';
    }
    return $h;
}
function label_produk($p) { return $p['nama_produk'] . ' | ' . $p['nama_toko'] . ' | ' . rupiah($p['harga_diskon']) . ' | stok ' . $p['stok']; }

function ubah_stok($conn, $id_produk, $selisih)
{
    q($conn, "UPDATE produk_makanan SET stok = stok + $1,
                     status_produk = CASE WHEN status_produk = 'Habis' AND stok + $1 > 0 THEN 'Tersedia' ELSE status_produk END
               WHERE id_produk = $2", [$selisih, $id_produk]);
}

function kembalikan_stok_pesanan($conn, $id)
{
    foreach (semua($conn, 'SELECT id_produk, jumlah_kuantitas FROM detail_pesanan WHERE id_pesanan = $1', [$id]) as $it) {
        ubah_stok($conn, $it['id_produk'], (int) $it['jumlah_kuantitas']);
    }
}

function cek_pesanan_aktif($conn, $id, $STATUS_AKTIF)
{
    $p = satu($conn, 'SELECT status_pesanan FROM pesanan WHERE id_pesanan = $1 FOR UPDATE', [$id]);
    if (!$p) throw new RuntimeException('Pesanan tidak ditemukan.');
    if (!in_array($p['status_pesanan'], $STATUS_AKTIF, true)) {
        throw new RuntimeException('Pesanan berstatus ' . $p['status_pesanan'] . ' sehingga tidak dapat diubah.');
    }
}
