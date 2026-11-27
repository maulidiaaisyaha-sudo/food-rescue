    <h1>Mitra Penjual</h1>
    <?php $f = $edit ?: []; ?>
    <div class="card" id="form">
        <h2><?= $edit ? '✏️ Edit Mitra #' . e($edit['id_mitra']) : '➕ Tambah Mitra' ?></h2>
        <form class="grid" method="POST">
            <input type="hidden" name="aksi" value="simpan_mitra"><input type="hidden" name="menu" value="mitra">
            <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
            <input type="hidden" name="id_mitra" value="<?= e(v($f, 'id_mitra')) ?>">
            <div><label>Nama toko *</label><input name="nama_toko" value="<?= e(v($f, 'nama_toko')) ?>" required></div>
            <div style="grid-column: span 2"><label>Alamat (termasuk kota) *</label><input name="alamat" value="<?= e(v($f, 'alamat')) ?>" required></div>
            <div><label>Kontak (08xx / +62) *</label><input name="kontak" maxlength="15" value="<?= e(v($f, 'kontak')) ?>" required></div>
            <div><label>Jam buka *</label><input type="time" name="jam_buka" value="<?= e(substr(v($f, 'jam_buka'), 0, 5)) ?>" required></div>
            <div><label>Jam tutup *</label><input type="time" name="jam_tutup" value="<?= e(substr(v($f, 'jam_tutup'), 0, 5)) ?>" required>
                <div class="hint">Harus lebih besar dari jam buka. Acuan harga dinamis.</div></div>
            <div><label>Rating (0-5)</label><input type="number" step="0.1" min="0" max="5" name="rating" value="<?= e(v($f, 'rating', '0.0')) ?>"></div>
            <div class="full">
                <button class="btn" type="submit"><?= $edit ? 'Update Mitra' : 'Simpan Mitra' ?></button>
                <?php if ($edit): ?><a class="btn btn-light" href="?menu=mitra">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>
    <div class="card">
        <h2>🏪 Daftar Mitra <span class="tag">Search: lokasi &amp; jam operasional</span></h2>
        <form class="inline" method="GET" style="margin-bottom:14px">
            <input type="hidden" name="menu" value="mitra">
            <div><label>Lokasi / kota</label><input name="lokasi" value="<?= e($G['lokasi'] ?? '') ?>" placeholder="mis. Bogor"></div>
            <div><label>Buka pada jam</label><input type="time" name="jam" value="<?= e($G['jam'] ?? '') ?>"></div>
            <button class="btn" type="submit">Cari</button>
            <a class="btn btn-light" href="?menu=mitra">Reset</a>
        </form>
        <table>
            <tr><th>ID</th><th>Nama toko</th><th>Alamat</th><th>Kontak</th><th>Jam operasional</th><th class="num">Rating</th><th class="num">Produk</th><th>Aksi</th></tr>
            <?php foreach ($daftar as $m): ?>
            <tr>
                <td><?= e($m['id_mitra']) ?></td><td><?= e($m['nama_toko']) ?></td><td><?= e($m['alamat']) ?></td><td><?= e($m['kontak']) ?></td>
                <td><?= e(substr($m['jam_buka'], 0, 5)) ?> - <?= e(substr($m['jam_tutup'], 0, 5)) ?></td>
                <td class="num">⭐ <?= e($m['rating']) ?></td><td class="num"><?= e($m['jml_produk']) ?></td>
                <td class="aksi">
                    <a class="btn btn-light btn-sm" href="?menu=mitra&edit=<?= e($m['id_mitra']) ?>#form">Edit</a>
                    <?= tombol_hapus('hapus_mitra', ['id_mitra' => $m['id_mitra'], 'menu' => 'mitra'], 'Hapus mitra ' . $m['nama_toko'] . '? Mitra yang masih punya produk tidak dapat dihapus.') ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="8" class="empty">Tidak ada mitra yang cocok.</td></tr><?php endif; ?>
        </table>
    </div>
