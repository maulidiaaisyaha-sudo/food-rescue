    <h1>Laporan</h1>

    <div class="card">
        <h2>♻️ Volume makanan diselamatkan &amp; dampak lingkungan</h2>
        <table>
            <tr><th>Jalur</th><th class="num">Porsi siap saji</th><th class="num">Bahan mentah (kg)</th><th class="num">Total setara (kg)</th><th class="num">Emisi dihindari (kg CO2e)</th></tr>
            <?php foreach ($volume as $r): ?>
            <tr class="<?= $r['jalur'] === 'TOTAL' ? 'subtotal' : '' ?>">
                <td><?= e($r['jalur']) ?></td><td class="num"><?= angka($r['porsi_siap_saji']) ?></td><td class="num"><?= angka($r['kg_bahan_mentah'], 2) ?></td>
                <td class="num"><?= angka($r['kg_total'], 2) ?></td><td class="num"><?= angka($r['emisi_kg_co2e'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$volume): ?><tr><td colspan="5" class="empty">Belum ada pesanan selesai atau donasi tersalurkan.</td></tr><?php endif; ?>
        </table>
        <p class="hint">Asumsi mengikuti Q11 Fase 3: 1 porsi siap saji = <?= e($KG_PER_PORSI) ?> kg; faktor emisi <?= e($FAKTOR_EMISI) ?> kg CO2e per kg makanan.</p>
    </div>

    <div class="card">
        <div class="head">
            <h2>💰 Rekap penjualan harian &amp; bulanan per mitra</h2>
            <form class="inline" method="GET">
                <input type="hidden" name="menu" value="laporan">
                <div><label>Bulan</label><input type="month" name="bulan" value="<?= e($bulan) ?>"></div>
                <button class="btn" type="submit">Tampilkan</button>
                <a class="btn btn-light" href="?menu=laporan&bulan=">Semua bulan</a>
            </form>
        </div>
        <table>
            <tr><th>Mitra</th><th>Bulan</th><th>Tanggal</th><th class="num">Pesanan</th><th class="num">Porsi</th><th class="num">Pendapatan</th></tr>
            <?php foreach ($penjualan as $r): ?>
            <tr class="<?= $r['subtotal'] ? 'subtotal' : '' ?>">
                <td><?= e($r['nama_toko']) ?></td><td><?= e($r['bulan']) ?></td><td><?= $r['subtotal'] ? 'TOTAL BULAN' : tgl($r['tanggal'], 'd-m-Y') ?></td>
                <td class="num"><?= e($r['jml_pesanan']) ?></td><td class="num"><?= e($r['porsi']) ?></td><td class="num"><?= rupiah($r['pendapatan']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$penjualan): ?><tr><td colspan="6" class="empty">Tidak ada penjualan lunas pada periode ini.</td></tr><?php endif; ?>
        </table>
        <p class="hint">Menghitung pesanan berstatus pembayaran Lunas.</p>
    </div>

    <div class="card">
        <h2>🤝 Penyaluran donasi ke lembaga sosial</h2>
        <table>
            <tr><th>Lembaga</th><th>Verifikasi</th><th class="num">Kapasitas</th><th class="num">Jumlah klaim</th><th class="num">Porsi disalurkan</th><th class="num">Porsi dalam proses</th><th class="num">Porsi ditolak</th></tr>
            <?php foreach ($donasi as $r): ?>
            <tr><td><?= e($r['nama_lengkap']) ?></td><td><?= badge($r['status_verifikasi']) ?></td><td class="num"><?= e($r['kapasitas_penerimaan']) ?></td>
                <td class="num"><?= e($r['jml_klaim']) ?></td><td class="num"><b><?= e($r['disalurkan']) ?></b></td><td class="num"><?= e($r['dalam_proses']) ?></td><td class="num"><?= e($r['ditolak']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$donasi): ?><tr><td colspan="7" class="empty">Belum ada lembaga sosial.</td></tr><?php endif; ?>
        </table>
    </div>

    <div class="card">
        <div class="head">
            <h2>🏆 Pengguna dengan pesanan terbanyak (kupon apresiasi)</h2>
            <form class="inline" method="GET">
                <input type="hidden" name="menu" value="laporan"><input type="hidden" name="bulan" value="<?= e($bulan) ?>">
                <div><label>Tampilkan top</label><input type="number" min="1" max="50" name="top" value="<?= e($top_n) ?>" style="min-width:80px;width:80px"></div>
                <button class="btn" type="submit">Tampilkan</button>
            </form>
        </div>
        <table>
            <tr><th>Peringkat</th><th>Pengguna</th><th>Direferensikan oleh</th><th class="num">Jumlah pesanan</th><th class="num">Total belanja</th></tr>
            <?php foreach ($top as $i => $r): ?>
            <tr><td>#<?= $i + 1 ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= e($r['direferensikan_oleh'] ?? '-') ?></td>
                <td class="num"><?= e($r['jml_pesanan']) ?></td><td class="num"><?= rupiah($r['total_belanja']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$top): ?><tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr><?php endif; ?>
        </table>
        <p class="hint">Pesanan berstatus Dibatalkan tidak dihitung.</p>
    </div>
