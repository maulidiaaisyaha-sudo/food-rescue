    <h1>Klaim Donasi</h1>
    <div class="card">
        <h2>➕ Ajukan Klaim</h2>
        <form class="inline" method="POST">
            <input type="hidden" name="aksi" value="buat_klaim"><input type="hidden" name="menu" value="klaim">
            <div><label>Lembaga sosial *</label>
                <select name="id_pengguna" required><option value="">-- pilih lembaga --</option>
                    <?php foreach ($opsi_lembaga as $l): ?>
                        <option value="<?= e($l['id_pengguna']) ?>"><?= e($l['nama_lengkap']) ?> [<?= e($l['status_verifikasi']) ?>] terpakai hari ini <?= e($kuota_hari_ini[$l['id_pengguna']] ?? 0) ?>/50</option>
                    <?php endforeach; ?>
                </select></div>
            <div style="flex:1"><label>Produk *</label><select name="id_produk" required style="width:100%"><option value="">-- pilih produk --</option><?= opsi($opsi_produk_semua) ?></select></div>
            <div><label>Jumlah porsi (1-50) *</label><input type="number" min="1" max="50" name="jumlah_klaim" value="1" required></div>
            <button class="btn" type="submit">Ajukan</button>
        </form>
    </div>
    <div class="card">
        <h2>🤝 Daftar Klaim <span class="tag">Search: klaim oleh lembaga sosial</span></h2>
        <form class="inline" method="GET" style="margin-bottom:14px">
            <input type="hidden" name="menu" value="klaim">
            <div><label>Lembaga</label><select name="lembaga"><option value="">Semua</option><?= opsi(array_column($opsi_lembaga, 'nama_lengkap', 'id_pengguna'), $G['lembaga'] ?? '') ?></select></div>
            <div><label>Status</label><select name="status"><option value="">Semua</option><?= opsi($STATUS_KLAIM, $G['status'] ?? '') ?></select></div>
            <div><label>Dari tanggal</label><input type="date" name="dari" value="<?= e($G['dari'] ?? '') ?>"></div>
            <div><label>Sampai tanggal</label><input type="date" name="sampai" value="<?= e($G['sampai'] ?? '') ?>"></div>
            <button class="btn" type="submit">Cari</button>
            <a class="btn btn-light" href="?menu=klaim">Reset</a>
        </form>
        <table>
            <tr><th>ID</th><th>Tanggal klaim</th><th>Lembaga</th><th>Verifikasi</th><th>Produk</th><th class="num">Porsi</th><th>Status klaim</th><th>Aksi</th></tr>
            <?php foreach ($daftar as $k): ?>
            <tr>
                <td><?= e($k['id_klaim']) ?></td><td><?= tgl($k['tgl_klaim']) ?></td><td><?= e($k['nama_lengkap']) ?></td><td><?= badge($k['status_verifikasi']) ?></td>
                <td><?= e($k['nama_produk']) ?></td><td class="num"><?= e($k['jumlah_klaim']) ?></td>
                <td>
                    <form class="inline" method="POST">
                        <input type="hidden" name="aksi" value="update_klaim"><input type="hidden" name="menu" value="klaim">
                        <input type="hidden" name="id_klaim" value="<?= e($k['id_klaim']) ?>">
                        <select name="status_klaim" style="min-width:120px"><?= opsi($STATUS_KLAIM, $k['status_klaim']) ?></select>
                        <button class="btn btn-light btn-sm" type="submit">Ubah</button>
                    </form>
                </td>
                <td class="aksi"><?= tombol_hapus('hapus_klaim', ['id_klaim' => $k['id_klaim'], 'menu' => 'klaim'], 'Hapus klaim #' . $k['id_klaim'] . '?') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="8" class="empty">Tidak ada klaim yang cocok.</td></tr><?php endif; ?>
        </table>
    </div>
