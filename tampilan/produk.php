    <h1>Produk Makanan</h1>

    <div class="chips">
        <?php foreach ($rekap_stok as $r): ?>
            <span class="chip"><?= badge($r['status_produk']) ?> <b><?= e($r['jumlah']) ?></b> <span class="hint">produk, stok <?= e($r['stok']) ?></span></span>
        <?php endforeach; ?>
    </div>

    <?php $f = $edit ?: []; $kat = v($f, 'kategori', 'Siap Saji'); ?>
    <div class="card" id="form">
        <h2><?= $edit ? '✏️ Edit Produk #' . e($edit['id_produk']) : '➕ Tambah Produk' ?></h2>
        <form class="grid" method="POST">
            <input type="hidden" name="aksi" value="simpan_produk"><input type="hidden" name="menu" value="produk">
            <input type="hidden" name="kembali" value="<?= e($url_kini) ?>">
            <input type="hidden" name="id_produk" value="<?= e(v($f, 'id_produk')) ?>">
            <div><label>Mitra penjual *</label><select name="id_mitra" required><option value="">-- pilih mitra --</option><?= opsi($opsi_mitra, v($f, 'id_mitra')) ?></select></div>
            <div><label>Nama produk *</label><input name="nama_produk" value="<?= e(v($f, 'nama_produk')) ?>" required></div>
            <div><label>Kategori *</label>
                <select name="kategori" id="kategori" onchange="gantiKategori()" <?= $edit ? 'disabled' : '' ?>><?= opsi($KATEGORI, $kat) ?></select>
                <?php if ($edit): ?><input type="hidden" name="kategori" value="<?= e($kat) ?>"><div class="hint">Kategori (subclass) tidak dapat diubah.</div><?php endif; ?>
            </div>
            <div><label>Harga asli (Rp) *</label><input type="number" step="0.01" min="1" name="harga_asli" value="<?= e(v($f, 'harga_asli')) ?>" required></div>
            <div><label>Harga diskon (Rp)</label><input type="number" step="0.01" min="0" name="harga_diskon" value="<?= e(v($f, 'harga_diskon')) ?>">
                <div class="hint">Kosong = sama dengan harga asli. Diskon maks. 80%.</div></div>
            <div><label>Stok *</label><input type="number" min="0" name="stok" value="<?= e(v($f, 'stok', 0)) ?>" required></div>
            <?php if ($edit): ?>
            <div><label>Status produk</label><select name="status_produk"><?= opsi($STATUS_PRODUK, v($f, 'status_produk')) ?></select></div>
            <?php endif; ?>
            <div class="<?= $edit ? '' : 'full' ?>" style="<?= $edit ? 'grid-column: span 2' : '' ?>"><label>Deskripsi</label><input name="deskripsi" value="<?= e(v($f, 'deskripsi')) ?>"></div>

            <div class="sub-form <?= $kat === 'Siap Saji' ? 'tampil' : '' ?>" id="f-siap">
                <div><label>Jam dimasak *</label><input type="datetime-local" name="jam_dimasak" value="<?= e(v($f, 'jam_dimasak') ? date('Y-m-d\TH:i', strtotime($f['jam_dimasak'])) : '') ?>"></div>
                <div><label>Batas jam konsumsi *</label><input type="datetime-local" name="batas_jam_konsumsi" value="<?= e(v($f, 'batas_jam_konsumsi') ? date('Y-m-d\TH:i', strtotime($f['batas_jam_konsumsi'])) : '') ?>"></div>
                <div><label>Instruksi pemanasan</label><input name="instruksi_pemanasan" value="<?= e(v($f, 'instruksi_pemanasan')) ?>"></div>
            </div>
            <div class="sub-form <?= $kat === 'Bahan Mentah' ? 'tampil' : '' ?>" id="f-mentah">
                <div><label>Tanggal kedaluwarsa *</label><input type="date" name="tanggal_kadaluarsa" value="<?= e(v($f, 'tanggal_kadaluarsa')) ?>"></div>
                <div><label>Berat (gram) *</label><input type="number" min="1" name="berat_gram" value="<?= e(v($f, 'berat_gram')) ?>"></div>
                <div><label>Suhu penyimpanan ideal (°C)</label><input type="number" step="0.1" min="-30" max="30" name="suhu_penyimpanan_ideal" value="<?= e(v($f, 'suhu_penyimpanan_ideal')) ?>"></div>
            </div>
            <div class="full">
                <button class="btn" type="submit"><?= $edit ? 'Update Produk' : 'Simpan Produk' ?></button>
                <?php if ($edit): ?><a class="btn btn-light" href="?menu=produk">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="head">
            <h2>📦 Katalog &amp; Stok Real-time <span class="tag">Search &amp; Track</span></h2>
            <span class="hint">Status Kedaluwarsa diperbarui otomatis setiap halaman dibuka (BR-2).</span>
        </div>
        <form class="inline" method="GET" style="margin-bottom:14px">
            <input type="hidden" name="menu" value="produk">
            <div><label>Nama produk</label><input name="cari" value="<?= e($G['cari'] ?? '') ?>" placeholder="mis. roti"></div>
            <div><label>Kategori</label><select name="kategori"><option value="">Semua</option><?= opsi($KATEGORI, $G['kategori'] ?? '') ?></select></div>
            <div><label>Status</label><select name="status"><option value="">Semua</option><?= opsi($STATUS_PRODUK, $G['status'] ?? '') ?></select></div>
            <div><label>Harga min</label><input type="number" name="harga_min" value="<?= e($G['harga_min'] ?? '') ?>" style="min-width:100px;width:110px"></div>
            <div><label>Harga maks</label><input type="number" name="harga_max" value="<?= e($G['harga_max'] ?? '') ?>" style="min-width:100px;width:110px"></div>
            <div><label>Kedaluwarsa dalam (jam)</label><input type="number" min="1" name="sisa_jam" value="<?= e($G['sisa_jam'] ?? '') ?>" style="min-width:100px;width:120px"></div>
            <div><label style="display:flex;gap:6px;align-items:center;padding-bottom:9px"><input type="checkbox" name="diskon50" value="1" style="width:auto;min-width:0" <?= !empty($G['diskon50']) ? 'checked' : '' ?>> Diskon &gt; 50%</label></div>
            <button class="btn" type="submit">Cari</button>
            <a class="btn btn-light" href="?menu=produk">Reset</a>
        </form>
        <table>
            <tr><th>ID</th><th>Produk</th><th>Mitra</th><th>Kategori</th><th class="num">Harga asli</th><th class="num">Harga diskon</th>
                <th class="num">Diskon</th><th class="num">Stok</th><th>Status</th><th>Batas konsumsi</th><th>Sisa waktu</th><th>Aksi</th></tr>
            <?php foreach ($katalog as $p): ?>
            <tr>
                <td><?= e($p['id_produk']) ?></td><td><?= e($p['nama_produk']) ?></td><td><?= e($p['nama_toko']) ?></td><td><?= e($p['kategori']) ?></td>
                <td class="num"><?= rupiah($p['harga_asli']) ?></td><td class="num"><?= rupiah($p['harga_diskon']) ?></td>
                <td class="num"><?= e($p['persen_diskon']) ?>%</td><td class="num"><b><?= e($p['stok']) ?></b></td>
                <td><?= badge($p['status_produk']) ?></td><td><?= tgl($p['batas_konsumsi']) ?></td>
                <td class="hint"><?= e(sisa_waktu($p['sisa_detik'])) ?></td>
                <td class="aksi">
                    <a class="btn btn-light btn-sm" href="?menu=produk&edit=<?= e($p['id_produk']) ?>#form">Edit</a>
                    <?= tombol_hapus('hapus_produk', ['id_produk' => $p['id_produk'], 'menu' => 'produk'], 'Hapus produk ' . $p['nama_produk'] . '?') ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$katalog): ?><tr><td colspan="12" class="empty">Tidak ada produk yang cocok.</td></tr><?php endif; ?>
        </table>
    </div>
