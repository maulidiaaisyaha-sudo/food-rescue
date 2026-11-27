    <h1>Pesanan <span class="tag">Proses bisnis utama</span></h1>

    <div class="chips">
        <?php foreach ($STATUS_PESANAN as $s): ?>
            <a class="chip" style="text-decoration:none;color:inherit" href="?menu=pesanan&status_pesanan=<?= urlencode($s) ?>">
                <?= badge($s) ?> <b><?= e($rekap_status[$s]['jumlah'] ?? 0) ?></b>
                <span class="hint"><?= rupiah($rekap_status[$s]['nilai'] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <details class="card" id="tambah-pengguna" <?= isset($G['buka_pengguna']) ? 'open' : '' ?>>
        <summary><b>👤 Tambah Pengguna Baru</b> <span class="hint">pembeli atau lembaga sosial yang belum terdaftar</span></summary>
        <div style="margin-top:16px"><?php form_pengguna(null, $opsi_referral, $STATUS_VERIF, 'pesanan', 'index.php?menu=pesanan&buka_pengguna=1#tambah-pengguna'); ?></div>
    </details>

    <div class="card">
        <h2>➕ Tambah Pesanan</h2>
        <form class="grid" method="POST">
            <input type="hidden" name="aksi" value="buat_pesanan"><input type="hidden" name="menu" value="pesanan">
            <div>
                <label>Pembeli *</label>
                <select name="id_pengguna" required><option value="">-- pilih pembeli --</option>
                    <?php foreach ($opsi_pembeli as $b): ?><option value="<?= e($b['id_pengguna']) ?>" <?= ($G['pembeli'] ?? '') == $b['id_pengguna'] ? 'selected' : '' ?>><?= e($b['nama_lengkap']) ?> (ID <?= e($b['id_pengguna']) ?>)</option><?php endforeach; ?>
                </select>
                <div class="hint">Maks. 3 pesanan aktif per pembeli (BR-1).</div>
            </div>
            <div><label>Metode pembayaran *</label><select name="metode_pembayaran" required><option value="">-- pilih metode --</option><?= opsi($METODE_BAYAR) ?></select></div>
            <div><label>Status pembayaran</label><select name="status_pembayaran"><?= opsi($STATUS_BAYAR, 'Belum Bayar') ?></select></div>
            <div class="full">
                <label>Produk / paket mystery box yang dipesan *</label>
                <div id="baris-produk">
                    <div class="baris">
                        <select name="id_produk[]" required><option value="">-- pilih produk atau paket mystery box --</option><?= opsi_pesan($produk_siap, $paket_siap) ?></select>
                        <input type="number" name="jumlah[]" min="1" value="1" required>
                        <button type="button" class="btn btn-light btn-sm" onclick="hapusBaris(this)">✕</button>
                    </div>
                </div>
                <button type="button" class="btn btn-light btn-sm" onclick="tambahBaris()">+ Tambah produk lain</button>
                <span class="hint">Pilihan yang sama digabung jumlahnya. Paket mystery box dipecah menjadi item isinya dengan harga total = harga paket.</span>
            </div>
            <div><button class="btn" type="submit">Simpan Pesanan</button></div>
        </form>
    </div>

    <?php if ($edit): $final = !in_array($edit['status_pesanan'], $STATUS_AKTIF, true); ?>
    <div class="card">
        <h2>✏️ Edit Pesanan #<?= e($edit['id_pesanan']) ?> (<?= e($edit['nama_lengkap']) ?>)</h2>
        <form class="inline" method="POST">
            <input type="hidden" name="aksi" value="update_pesanan"><input type="hidden" name="menu" value="pesanan">
            <input type="hidden" name="id_pesanan" value="<?= e($edit['id_pesanan']) ?>">
            <div><label>Status pesanan</label><select name="status_pesanan" <?= $final ? 'disabled' : '' ?>><?= opsi($STATUS_PESANAN, $edit['status_pesanan']) ?></select></div>
            <div><label>Status pembayaran</label><select name="status_pembayaran"><?= opsi($STATUS_BAYAR, $edit['status_pembayaran']) ?></select></div>
            <div><label>Metode pembayaran</label><select name="metode_pembayaran"><?= opsi($METODE_BAYAR, $edit['metode_pembayaran']) ?></select></div>
            <button class="btn" type="submit">Update</button>
            <a class="btn btn-light" href="?menu=pesanan">Batal</a>
        </form>
        <p class="hint"><?= $final ? 'Status sudah final dan tidak dapat diubah.' : 'Memilih Dibatalkan akan mengembalikan stok seluruh item.' ?></p>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>📋 Daftar Pesanan <span class="tag">Search: status pembayaran &amp; tanggal</span></h2>
        <form class="inline" method="GET" style="margin-bottom:14px">
            <input type="hidden" name="menu" value="pesanan">
            <div><label>Status pesanan</label><select name="status_pesanan"><option value="">Semua</option><?= opsi($STATUS_PESANAN, $G['status_pesanan'] ?? '') ?></select></div>
            <div><label>Status pembayaran</label><select name="status_pembayaran"><option value="">Semua</option><?= opsi($STATUS_BAYAR, $G['status_pembayaran'] ?? '') ?></select></div>
            <div><label>Dari tanggal</label><input type="date" name="dari" value="<?= e($G['dari'] ?? '') ?>"></div>
            <div><label>Sampai tanggal</label><input type="date" name="sampai" value="<?= e($G['sampai'] ?? '') ?>"></div>
            <button class="btn" type="submit">Cari</button>
            <a class="btn btn-light" href="?menu=pesanan">Reset</a>
        </form>
        <table>
            <tr><th>ID</th><th>Pembeli</th><th>Tanggal</th><th class="num">Jenis Produk</th><th class="num">Total Porsi</th><th class="num">Total Bayar</th>
                <th>Status</th><th>Pembayaran</th><th>Metode</th><th>Aksi</th></tr>
            <?php foreach ($daftar as $r): ?>
            <tr class="<?= $lihat && $lihat['id_pesanan'] == $r['id_pesanan'] ? 'pilih' : '' ?>">
                <td>#<?= e($r['id_pesanan']) ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= tgl($r['tgl_pesan']) ?></td>
                <td class="num"><?= e($r['jml_item']) ?></td><td class="num"><?= e($r['jml_porsi']) ?></td><td class="num"><?= rupiah($r['total_bayar']) ?></td>
                <td><?= badge($r['status_pesanan']) ?></td><td><?= badge($r['status_pembayaran']) ?></td><td><?= e($r['metode_pembayaran']) ?></td>
                <td class="aksi">
                    <a class="btn btn-light btn-sm" href="?menu=pesanan&lihat=<?= e($r['id_pesanan']) ?>#detail">Detail</a>
                    <a class="btn btn-light btn-sm" href="?menu=pesanan&edit=<?= e($r['id_pesanan']) ?>">Edit</a>
                    <?= tombol_hapus('hapus_pesanan', ['id_pesanan' => $r['id_pesanan'], 'menu' => 'pesanan'], 'Hapus pesanan #' . $r['id_pesanan'] . ' beserta seluruh itemnya?') ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><tr><td colspan="10" class="empty">Tidak ada pesanan yang cocok.</td></tr><?php endif; ?>
        </table>
    </div>

    <?php if ($lihat): ?>
    <div class="card" id="detail">
        <div class="head">
            <h2>🧾 Item Pesanan #<?= e($lihat['id_pesanan']) ?> (<?= e($lihat['nama_lengkap']) ?>) <?= badge($lihat['status_pesanan']) ?></h2>
            <a class="btn btn-light btn-sm" href="?menu=pesanan">Tutup</a>
        </div>
        <table>
            <tr><th>No</th><th>Produk</th><th>Mitra</th><th class="num">Jumlah</th><th class="num">Harga satuan</th><th class="num">Subtotal</th><th>Aksi</th></tr>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['no_item']) ?></td><td><?= e($it['nama_produk']) ?></td><td><?= e($it['nama_toko']) ?></td>
                <td class="num">
                    <?php if ($lihat_aktif && $edit_no == $it['no_item']): ?>
                        <form class="inline" method="POST" style="justify-content:flex-end">
                            <input type="hidden" name="aksi" value="update_item"><input type="hidden" name="id_pesanan" value="<?= e($lihat['id_pesanan']) ?>">
                            <input type="hidden" name="no_item" value="<?= e($it['no_item']) ?>">
                            <input type="number" name="jumlah" min="1" value="<?= e($it['jumlah_kuantitas']) ?>" style="min-width:80px;width:80px" required>
                            <button class="btn btn-sm" type="submit">Simpan</button>
                        </form><span class="hint">sisa stok <?= e($it['stok']) ?></span>
                    <?php else: ?><?= e($it['jumlah_kuantitas']) ?><?php endif; ?>
                </td>
                <td class="num"><?= rupiah($it['harga_satuan_subtotal'] / max(1, $it['jumlah_kuantitas'])) ?></td>
                <td class="num"><?= rupiah($it['harga_satuan_subtotal']) ?></td>
                <td class="aksi">
                    <?php if ($lihat_aktif): ?>
                        <a class="btn btn-light btn-sm" href="?menu=pesanan&lihat=<?= e($lihat['id_pesanan']) ?>&edit_item=<?= e($it['no_item']) ?>#detail">Edit</a>
                        <?= tombol_hapus('hapus_item', ['id_pesanan' => $lihat['id_pesanan'], 'no_item' => $it['no_item']], 'Hapus item ' . $it['nama_produk'] . '?') ?>
                    <?php else: ?><span class="hint">terkunci</span><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$items): ?><tr><td colspan="7" class="empty">Belum ada item.</td></tr><?php endif; ?>
            <tr><th colspan="5" class="num">Total bayar</th><th class="num"><?= rupiah($lihat['total_bayar']) ?></th><th></th></tr>
        </table>
        <?php if ($lihat_aktif): ?>
        <form class="inline" method="POST" style="margin-top:16px">
            <input type="hidden" name="aksi" value="tambah_item"><input type="hidden" name="id_pesanan" value="<?= e($lihat['id_pesanan']) ?>">
            <div style="flex:1"><label>Tambah produk *</label>
                <select name="id_produk" required style="width:100%"><option value="">-- pilih produk atau paket mystery box --</option><?= opsi_pesan($produk_siap, $paket_siap) ?></select></div>
            <div><label>Jumlah *</label><input type="number" name="jumlah" min="1" value="1" required></div>
            <button class="btn" type="submit">Tambah Item</button>
        </form>
        <?php else: ?><p class="hint">Pesanan berstatus <?= e($lihat['status_pesanan']) ?> sehingga item tidak dapat diubah.</p><?php endif; ?>
    </div>
    <?php endif; ?>
