    <h1>Harga, Diskon, dan Riwayat Harga Temporal</h1>
    <div class="dua">
        <div class="card">
            <h2>⚙️ Harga dinamis otomatis (BR-5)</h2>
            <p>Prosedur harga dinamis dijalankan <b>otomatis</b> setiap halaman dibuka, memakai waktu saat ini.</p>
            <p class="hint">Dalam 8 jam terakhir sebelum jam tutup mitra, harga turun 20% per blok 2 jam (6-8 jam: 20%, 4-6 jam: 40%, 2-4 jam: 60%, &lt; 2 jam: 80%). Harga tidak pernah naik, dan setiap penurunan tercatat di riwayat di bawah.</p>
        </div>
        <div class="card">
            <h2>✂️ Diskon manual</h2>
            <form class="inline" method="POST">
                <input type="hidden" name="aksi" value="turunkan_harga"><input type="hidden" name="menu" value="harga">
                <div style="flex:1"><label>Produk *</label><select name="id_produk" required style="width:100%"><option value="">-- pilih produk --</option>
                    <?php foreach ($diskon_aktif as $p): ?><option value="<?= e($p['id_produk']) ?>"><?= e($p['nama_produk']) ?> | asli <?= rupiah($p['harga_asli']) ?> | kini <?= rupiah($p['harga_diskon']) ?></option><?php endforeach; ?>
                </select></div>
                <div><label>Harga baru (Rp) *</label><input type="number" min="1" step="0.01" name="harga_baru" required style="min-width:120px;width:130px"></div>
                <button class="btn" type="submit">Turunkan</button>
            </form>
        </div>
    </div>
    <div class="card">
        <h2>🏷️ Diskon aktif saat ini</h2>
        <table>
            <tr><th>Produk</th><th>Mitra</th><th>Kategori</th><th class="num">Harga asli</th><th class="num">Harga diskon</th><th class="num">Diskon</th><th class="num">Stok</th></tr>
            <?php foreach ($diskon_aktif as $p): ?>
            <tr><td><?= e($p['nama_produk']) ?></td><td><?= e($p['nama_toko']) ?></td><td><?= e($p['kategori']) ?></td>
                <td class="num"><?= rupiah($p['harga_asli']) ?></td><td class="num"><?= rupiah($p['harga_diskon']) ?></td>
                <td class="num"><b><?= e($p['persen_diskon']) ?>%</b></td><td class="num"><?= e($p['stok']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$diskon_aktif): ?><tr><td colspan="7" class="empty">Tidak ada produk tersedia.</td></tr><?php endif; ?>
        </table>
    </div>
    <div class="card">
        <h2>📉 Riwayat Harga Temporal <span class="tag">Track: perubahan harga</span></h2>
        <form class="inline" method="GET" style="margin-bottom:14px">
            <input type="hidden" name="menu" value="harga">
            <div><label>Produk</label><select name="produk"><option value="">Semua</option><?= opsi($opsi_produk_semua, $G['produk'] ?? '') ?></select></div>
            <button class="btn" type="submit">Lacak</button>
            <a class="btn btn-light" href="?menu=harga">Reset</a>
        </form>
        <table>
            <tr><th>Waktu perubahan</th><th>Produk</th><th>Mitra</th><th class="num">Harga asli</th><th class="num">Sebelumnya</th><th class="num">Setelahnya</th><th class="num">Diskon dari harga asli</th><th>Aksi</th></tr>
            <?php foreach ($riwayat as $r): ?>
            <tr>
                <td><?= tgl($r['waktu_perubahan'], 'd-m-Y H:i:s') ?></td><td><?= e($r['nama_produk']) ?></td><td><?= e($r['nama_toko']) ?></td>
                <td class="num"><?= rupiah($r['harga_asli']) ?></td><td class="num"><?= rupiah($r['harga_sebelumnya']) ?></td>
                <td class="num"><?= rupiah($r['harga_setelahnya']) ?></td><td class="num"><?= e(angka($r['persen_diskon'], 0)) ?>%</td>
                <td class="aksi"><?= tombol_hapus('hapus_riwayat', ['id_produk' => $r['id_produk'], 'waktu_perubahan' => $r['waktu_perubahan'], 'menu' => 'harga'], 'Hapus baris riwayat ini?') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$riwayat): ?><tr><td colspan="8" class="empty">Belum ada riwayat perubahan harga.</td></tr><?php endif; ?>
        </table>
    </div>
