    <h1>Paket Mystery Box</h1>
    <?php $f = $edit ?: []; ?>
    <div class="card" id="form">
        <h2><?= $edit ? '✏️ Edit Paket #' . e($edit['id_paket']) : '➕ Tambah Paket' ?></h2>
        <form class="inline" method="POST">
            <input type="hidden" name="aksi" value="simpan_paket"><input type="hidden" name="menu" value="paket">
            <input type="hidden" name="id_paket" value="<?= e(v($f, 'id_paket')) ?>">
            <div style="flex:1"><label>Nama paket *</label><input name="nama_paket" value="<?= e(v($f, 'nama_paket')) ?>" required style="width:100%"></div>
            <div><label>Harga paket (Rp) *</label><input type="number" min="1" step="0.01" name="harga_paket" value="<?= e(v($f, 'harga_paket')) ?>" required></div>
            <div><label>Estimasi jumlah item *</label><input type="number" min="1" name="jumlah_item_estimasi" value="<?= e(v($f, 'jumlah_item_estimasi')) ?>" required></div>
            <button class="btn" type="submit"><?= $edit ? 'Update' : 'Simpan' ?></button>
            <?php if ($edit): ?><a class="btn btn-light" href="?menu=paket">Batal</a><?php endif; ?>
        </form>
    </div>
    <div class="card">
        <h2>🎁 Daftar Paket</h2>
        <table>
            <tr><th>ID</th><th>Nama paket</th><th class="num">Harga</th><th class="num">Estimasi item</th><th class="num">Produk terisi</th><th class="num">Total unit</th><th>Aksi</th></tr>
            <?php foreach ($daftar as $k): ?>
            <tr class="<?= $isi_paket && $isi_paket['id_paket'] == $k['id_paket'] ? 'pilih' : '' ?>">
                <td><?= e($k['id_paket']) ?></td><td><?= e($k['nama_paket']) ?></td><td class="num"><?= rupiah($k['harga_paket']) ?></td>
                <td class="num"><?= e($k['jumlah_item_estimasi']) ?></td><td class="num"><?= e($k['jml_produk']) ?></td><td class="num"><?= e($k['jml_unit']) ?></td>
                <td class="aksi">
                    <a class="btn btn-light btn-sm" href="?menu=paket&isi=<?= e($k['id_paket']) ?>#isi">Isi</a>
                    <a class="btn btn-light btn-sm" href="?menu=paket&edit=<?= e($k['id_paket']) ?>#form">Edit</a>
                    <?= tombol_hapus('hapus_paket', ['id_paket' => $k['id_paket'], 'menu' => 'paket'], 'Hapus paket ' . $k['nama_paket'] . '?') ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="7" class="empty">Belum ada paket.</td></tr><?php endif; ?>
        </table>
    </div>
    <?php if ($isi_paket): ?>
    <div class="card" id="isi">
        <div class="head"><h2>Isi Paket: <?= e($isi_paket['nama_paket']) ?></h2><a class="btn btn-light btn-sm" href="?menu=paket">Tutup</a></div>
        <table>
            <tr><th>Produk</th><th>Mitra</th><th class="num">Harga diskon</th><th>Status</th><th class="num">Jumlah</th><th>Aksi</th></tr>
            <?php foreach ($isi as $i): ?>
            <tr>
                <td><?= e($i['nama_produk']) ?></td><td><?= e($i['nama_toko']) ?></td><td class="num"><?= rupiah($i['harga_diskon']) ?></td>
                <td><?= badge($i['status_produk']) ?></td>
                <td class="num">
                    <form class="inline" method="POST" style="justify-content:flex-end">
                        <input type="hidden" name="aksi" value="simpan_isi_paket"><input type="hidden" name="menu" value="paket">
                        <input type="hidden" name="id_paket" value="<?= e($isi_paket['id_paket']) ?>"><input type="hidden" name="id_produk" value="<?= e($i['id_produk']) ?>">
                        <input type="number" min="1" name="jumlah" value="<?= e($i['jumlah']) ?>" style="min-width:70px;width:70px" required>
                        <button class="btn btn-light btn-sm" type="submit">Ubah</button>
                    </form>
                </td>
                <td class="aksi"><?= tombol_hapus('hapus_isi_paket', ['id_paket' => $isi_paket['id_paket'], 'id_produk' => $i['id_produk'], 'menu' => 'paket'], 'Keluarkan ' . $i['nama_produk'] . ' dari paket?', 'Keluarkan') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$isi): ?><tr><td colspan="6" class="empty">Paket belum berisi produk.</td></tr><?php endif; ?>
        </table>
        <form class="inline" method="POST" style="margin-top:16px">
            <input type="hidden" name="aksi" value="simpan_isi_paket"><input type="hidden" name="menu" value="paket">
            <input type="hidden" name="id_paket" value="<?= e($isi_paket['id_paket']) ?>">
            <input type="hidden" name="kembali" value="index.php?menu=paket&isi=<?= e($isi_paket['id_paket']) ?>#isi">
            <div style="flex:1"><label>Tambah produk ke paket *</label>
                <select name="id_produk" required style="width:100%"><option value="">-- pilih produk --</option><?= opsi($opsi_produk_semua) ?></select></div>
            <div><label>Jumlah *</label><input type="number" min="1" name="jumlah" value="1" required></div>
            <button class="btn" type="submit">Tambah</button>
        </form>
    </div>
    <?php endif; ?>
