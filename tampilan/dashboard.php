    <h1>Dashboard</h1>
    <p class="sub">Ringkasan operasional penyelamatan makanan surplus.</p>
    <div class="stats">
        <div class="card"><div class="label">Total pesanan</div><div class="value"><?= e($ringkas['total']) ?></div></div>
        <div class="card"><div class="label">Pesanan aktif</div><div class="value"><?= e($ringkas['aktif']) ?></div></div>
        <div class="card"><div class="label">Pendapatan lunas</div><div class="value"><?= rupiah($ringkas['lunas']) ?></div></div>
        <div class="card"><div class="label">Produk tersedia</div><div class="value"><?= e($hitung['produk']) ?></div></div>
        <div class="card"><div class="label">Mitra penjual</div><div class="value"><?= e($hitung['mitra']) ?></div></div>
        <div class="card"><div class="label">Porsi donasi tersalurkan</div><div class="value"><?= e($hitung['donasi']) ?></div></div>
    </div>
    <div class="card">
        <h2>Produk tersedia yang paling cepat kedaluwarsa</h2>
        <table>
            <tr><th>Produk</th><th>Mitra</th><th>Kategori</th><th class="num">Harga diskon</th><th class="num">Diskon</th><th class="num">Stok</th><th>Batas konsumsi</th></tr>
            <?php foreach ($hampir as $p): ?>
            <tr><td><?= e($p['nama_produk']) ?></td><td><?= e($p['nama_toko']) ?></td><td><?= e($p['kategori']) ?></td>
                <td class="num"><?= rupiah($p['harga_diskon']) ?></td><td class="num"><?= e($p['persen_diskon']) ?>%</td>
                <td class="num"><?= e($p['stok']) ?></td><td><?= tgl($p['batas_konsumsi']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$hampir): ?><tr><td colspan="7" class="empty">Tidak ada produk tersedia.</td></tr><?php endif; ?>
        </table>
    </div>
