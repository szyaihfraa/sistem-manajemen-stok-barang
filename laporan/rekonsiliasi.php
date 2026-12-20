<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_role(['owner'], $pdo);

$sql = "
    WITH masuk_toko AS (
        SELECT dp.kodebarang, COALESCE(SUM(dp.jumlahmasuk), 0) AS qty
        FROM detail_penerimaan dp
        JOIN penerimaan_stok ps ON ps.id_penerimaan = dp.id_penerimaan
        WHERE ps.lokasimasuk = 'Toko'
        GROUP BY dp.kodebarang
    ),
    masuk_gudang AS (
        SELECT dp.kodebarang, COALESCE(SUM(dp.jumlahmasuk), 0) AS qty
        FROM detail_penerimaan dp
        JOIN penerimaan_stok ps ON ps.id_penerimaan = dp.id_penerimaan
        WHERE ps.lokasimasuk = 'Gudang'
        GROUP BY dp.kodebarang
    ),
    adj_toko AS (
        SELECT dps.kodebarang, COALESCE(SUM(dps.jumlahselisih), 0) AS qty
        FROM detail_penyesuaian_stok dps
        JOIN dokumen_penyesuaian dp ON dp.id_penyesuaian = dps.id_penyesuaian
        WHERE dp.lokasi = 'Toko'
        GROUP BY dps.kodebarang
    ),
    adj_gudang AS (
        SELECT dps.kodebarang, COALESCE(SUM(dps.jumlahselisih), 0) AS qty
        FROM detail_penyesuaian_stok dps
        JOIN dokumen_penyesuaian dp ON dp.id_penyesuaian = dps.id_penyesuaian
        WHERE dp.lokasi = 'Gudang'
        GROUP BY dps.kodebarang
    ),
    pindah AS (
        SELECT kodebarang,
            COALESCE(SUM(CASE WHEN tujuan = 'Toko' THEN jumlah ELSE 0 END), 0)
            - COALESCE(SUM(CASE WHEN asal = 'Toko' THEN jumlah ELSE 0 END), 0) AS net_toko
        FROM perpindahan_stok
        GROUP BY kodebarang
    )
    SELECT
        b.kodebarang, b.namabarang, b.istoko, b.isgudang,
        COALESCE(mt.qty, 0) + COALESCE(adt.qty, 0) + COALESCE(p.net_toko, 0) AS toko_hitung,
        b.stoktoko AS toko_aktual,
        COALESCE(mg.qty, 0) + COALESCE(adg.qty, 0) - COALESCE(p.net_toko, 0) AS gudang_hitung,
        b.stokgudang AS gudang_aktual
    FROM barang b
    LEFT JOIN masuk_toko mt ON mt.kodebarang = b.kodebarang
    LEFT JOIN masuk_gudang mg ON mg.kodebarang = b.kodebarang
    LEFT JOIN adj_toko adt ON adt.kodebarang = b.kodebarang
    LEFT JOIN adj_gudang adg ON adg.kodebarang = b.kodebarang
    LEFT JOIN pindah p ON p.kodebarang = b.kodebarang
    ORDER BY b.kodebarang
";

$rows = [];
try {
    $rows = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    flash_set('error', map_db_error($e, 'rekonsiliasi stok'));
}

layout_header('Rekonsiliasi Stok', 'rekonsiliasi');
?>
<div class="card">
    <h3 style="margin-top:0">Rekonsiliasi Mutasi vs Stok Aktual (Owner)</h3>
    <p class="muted" style="margin-top:0">
        Perhitungan <em>Hitung</em> menjumlahkan akumulasi mutasi transaksi. Data seed historis pra-trigger dapat menimbulkan selisih awal.
    </p>
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Barang</th>
                <th>Toko Hitung</th><th>Toko Aktual</th><th>Selisih Toko</th>
                <th>Gudang Hitung</th><th>Gudang Aktual</th><th>Selisih Gudang</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php
            $aktifToko    = (int) ($r['istoko'] ?? 0) === 1;
            $aktifGudang  = (int) ($r['isgudang'] ?? 0) === 1;
            $tokoHitung   = (int) ($r['toko_hitung'] ?? 0);
            $gudangHitung = (int) ($r['gudang_hitung'] ?? 0);
            $tokoAktual   = $r['toko_aktual'] !== null ? (int) $r['toko_aktual'] : null;
            $gudangAktual = $r['gudang_aktual'] !== null ? (int) $r['gudang_aktual'] : null;
            $st = $tokoAktual !== null ? $tokoAktual - $tokoHitung : null;
            $sg = $gudangAktual !== null ? $gudangAktual - $gudangHitung : null;
            ?>
            <tr>
                <td><?= h($r['kodebarang']) ?></td>
                <td><?= h($r['namabarang']) ?></td>
                <td><?= h($tokoHitung) ?></td>
                <td><?= $aktifToko && $tokoAktual !== null ? h($tokoAktual) : '<span class="muted">-</span>' ?></td>
                <td><strong><?= $st === null ? '<span class="muted">-</span>' : ($st === 0 ? '0 (Sesuai)' : h($st)) ?></strong></td>
                <td><?= h($gudangHitung) ?></td>
                <td><?= $aktifGudang && $gudangAktual !== null ? h($gudangAktual) : '<span class="muted">-</span>' ?></td>
                <td><strong><?= $sg === null ? '<span class="muted">-</span>' : ($sg === 0 ? '0 (Sesuai)' : h($sg)) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="8" class="muted">Belum ada data barang untuk direkonsiliasi.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>