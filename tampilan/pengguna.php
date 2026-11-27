    <h1>Pengguna</h1>
    <?php if ($edit): ?>
    <div class="card" id="form">
        <h2>✏️ Edit Pengguna #<?= e($edit['id_pengguna']) ?></h2>
        <?php form_pengguna($edit, $opsi_referral, $STATUS_VERIF, 'pengguna', $url_kini); ?>
    </div>
    <?php endif; ?>
    <div class="card">
        <div class="head"><h2>👥 Daftar Pengguna</h2>
            <a class="btn btn-sm" href="?menu=pesanan&buka_pengguna=1#tambah-pengguna">➕ Tambah pengguna (di tab Pesanan)</a></div>
        <form class="inline" method="GET" style="margin-bottom:14px">
            <input type="hidden" name="menu" value="pengguna">
            <div><label>Nama / email</label><input name="cari" value="<?= e($G['cari'] ?? '') ?>"></div>
            <div><label>Jenis</label><select name="jenis"><option value="">Semua</option><?= opsi(['Pembeli Umum', 'Lembaga Sosial'], $G['jenis'] ?? '') ?></select></div>
            <button class="btn" type="submit">Cari</button>
            <a class="btn btn-light" href="?menu=pengguna">Reset</a>
        </form>
        <table>
            <tr><th>ID</th><th>Nama</th><th>Email</th><th>Kontak</th><th>Jenis</th><th>Detail subclass</th><th>Referral</th><th>Terdaftar</th><th>Aksi</th></tr>
            <?php foreach ($daftar as $u): ?>
            <tr>
                <td><?= e($u['id_pengguna']) ?></td><td><?= e($u['nama_lengkap']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['kontak'] ?? '-') ?></td>
                <td><?= e($u['jenis']) ?></td>
                <td class="hint">
                    <?php if ($u['jenis'] === 'Pembeli Umum'): ?>Poin <?= e($u['poin_reward']) ?><?= $u['alamat_pengiriman'] ? ' · ' . e($u['alamat_pengiriman']) : '' ?>
                    <?php elseif ($u['jenis'] === 'Lembaga Sosial'): ?><?= badge($u['status_verifikasi']) ?> Izin <?= e($u['no_izin']) ?> · <?= e($u['kapasitas_penerimaan']) ?> porsi
                    <?php endif; ?>
                </td>
                <td><?= e($u['nama_referral'] ?? '-') ?></td><td><?= tgl($u['tgl_registrasi'], 'd-m-Y') ?></td>
                <td class="aksi">
                    <a class="btn btn-light btn-sm" href="?menu=pengguna&edit=<?= e($u['id_pengguna']) ?>#form">Edit</a>
                    <?php if ($u['jenis'] === 'Lembaga Sosial' && $u['status_verifikasi'] !== 'Verified'): ?>
                        <form method="POST" onsubmit="return confirm('Verifikasi <?= e($u['nama_lengkap']) ?>? Lembaga akan dapat mengajukan klaim donasi.');">
                            <input type="hidden" name="aksi" value="verifikasi_lembaga"><input type="hidden" name="menu" value="pengguna">
                            <input type="hidden" name="id_pengguna" value="<?= e($u['id_pengguna']) ?>"><input type="hidden" name="status_verifikasi" value="Verified">
                            <button class="btn btn-sm" type="submit">✓ Verifikasi</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($u['jenis'] === 'Lembaga Sosial' && $u['status_verifikasi'] === 'Pending'): ?>
                        <form method="POST" onsubmit="return confirm('Tolak verifikasi <?= e($u['nama_lengkap']) ?>?');">
                            <input type="hidden" name="aksi" value="verifikasi_lembaga"><input type="hidden" name="menu" value="pengguna">
                            <input type="hidden" name="id_pengguna" value="<?= e($u['id_pengguna']) ?>"><input type="hidden" name="status_verifikasi" value="Rejected">
                            <button class="btn btn-light btn-sm" type="submit">✕ Tolak</button>
                        </form>
                    <?php endif; ?>
                    <?= tombol_hapus('hapus_pengguna', ['id_pengguna' => $u['id_pengguna'], 'menu' => 'pengguna'], 'Hapus pengguna ' . $u['nama_lengkap'] . '?') ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="9" class="empty">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
        </table>
    </div>
