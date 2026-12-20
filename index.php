<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$user = require_login($pdo);
$role = $user['role'];

layout_header('Dashboard', 'home');

if ($role === 'owner') {
    $kpiBarang = $pdo->query("
        SELECT
            COUNT(*) AS total_sku,
            COALESCE(SUM(COALESCE(stoktoko, 0) + COALESCE(stokgudang, 0)), 0) AS total_stok,
            COALESCE(SUM((COALESCE(stoktoko, 0) + COALESCE(stokgudang, 0)) * hargabeli), 0) AS nilai_beli,
            COALESCE(SUM((COALESCE(stoktoko, 0) + COALESCE(stokgudang, 0)) * hargajual), 0) AS nilai_jual
        FROM barang
    ")->fetch();

    $mutasiHariIni = (int) $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM penerimaan_stok WHERE tanggalmasuk = CURRENT_DATE)
          + (SELECT COUNT(*) FROM dokumen_penyesuaian WHERE tanggalopname = CURRENT_DATE)
          + (SELECT COUNT(*) FROM perpindahan_stok WHERE tanggal::date = CURRENT_DATE)
    ")->fetchColumn();

    $stokKritis = $pdo->query("
        SELECT kodebarang, namabarang, stoktoko, stokgudang, istoko, isgudang
        FROM barang
        WHERE (istoko = 1 AND COALESCE(stoktoko, 0) <= 5) OR (isgudang = 1 AND COALESCE(stokgudang, 0) <= 5)
        ORDER BY kodebarang
        LIMIT 8
    ")->fetchAll();

    $aktivitas = $pdo->query("
        SELECT 'Penerimaan' AS jenis, id_penerimaan::text AS ref, tanggalmasuk::text AS tgl, id_pegawai, lokasimasuk AS info
        FROM penerimaan_stok
        UNION ALL
        SELECT 'Penyesuaian', id_penyesuaian::text, tanggalopname::text, id_pegawai, lokasi
        FROM dokumen_penyesuaian
        UNION ALL
        SELECT 'Perpindahan', id_perpindahan::text, tanggal::date::text, id_pegawai, asal || ' -> ' || tujuan
        FROM perpindahan_stok
        ORDER BY tgl DESC, ref DESC
        LIMIT 5
    ")->fetchAll();

    $margin = (float) $kpiBarang['nilai_jual'] - (float) $kpiBarang['nilai_beli'];
    ?>
    <div class="grid-4">
        <div class="card">
            <div class="muted">Total SKU Aktif</div>
            <div class="kpi-val"><?= h($kpiBarang['total_sku']) ?></div>
            <div class="muted">Stok gabungan: <?= h($kpiBarang['total_stok']) ?> unit</div>
        </div>
        <div class="card">
            <div class="muted">Estimasi Nilai Beli</div>
            <div class="kpi-val"><?= h(rupiah($kpiBarang['nilai_beli'])) ?></div>
            <div class="muted">Nilai jual: <?= h(rupiah($kpiBarang['nilai_jual'])) ?></div>
        </div>
        <div class="card">
            <div class="muted">Estimasi Margin</div>
            <div class="kpi-val"><?= h(rupiah($margin)) ?></div>
            <div class="muted">HargaJual - HargaBeli</div>
        </div>
        <div class="card">
            <div class="muted">Mutasi Hari Ini</div>
            <div class="kpi-val"><?= h($mutasiHariIni) ?></div>
            <div class="muted"><a href="<?= h(base_url('laporan/rekonsiliasi.php')) ?>">Cek rekonsiliasi</a></div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3 style="margin-top:0">Peringatan Stok Kritis (≤ 5)</h3>
            <table>
                <thead><tr><th>Kode</th><th>Barang</th><th>Toko</th><th>Gudang</th></tr></thead>
                <tbody>
                <?php foreach ($stokKritis as $r): ?>
                    <tr>
                        <td><?= h($r['kodebarang']) ?></td>
                        <td><?= h($r['namabarang']) ?></td>
                        <td><?= (int) $r['istoko'] === 1 ? h($r['stoktoko'] ?? 0) : '<span class="muted">-</span>' ?></td>
                        <td><?= (int) $r['isgudang'] === 1 ? h($r['stokgudang'] ?? 0) : '<span class="muted">-</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$stokKritis): ?><tr><td colspan="4" class="muted">Tidak ada stok kritis.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <div class="row-gap" style="margin-top:12px">
                <a class="btn" href="<?= h(base_url('master/barang.php')) ?>">Kelola Barang</a>
                <a class="btn btn-secondary" href="<?= h(base_url('master/akun_staf.php')) ?>">Kelola ID Staf</a>
                <a class="btn btn-secondary" href="<?= h(base_url('laporan/rekonsiliasi.php')) ?>">Rekonsiliasi</a>
            </div>
        </div>

        <div class="card">
            <h3 style="margin-top:0">Aktivitas Terbaru (Maks. 5)</h3>
            <table>
                <thead><tr><th>Jenis</th><th>Ref</th><th>Tanggal</th><th>Pegawai</th><th>Info</th></tr></thead>
                <tbody>
                <?php foreach ($aktivitas as $a): ?>
                    <tr>
                        <td><?= h($a['jenis']) ?></td>
                        <td>#<?= h($a['ref']) ?></td>
                        <td><?= h(fmt_date($a['tgl'])) ?></td>
                        <td><?= h($a['id_pegawai']) ?></td>
                        <td><?= h($a['info']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
} else {
    $idPeg = $user['id_pegawai'];
    $st = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM penerimaan_stok WHERE id_pegawai = :id AND tanggalmasuk = CURRENT_DATE)
          + (SELECT COUNT(*) FROM dokumen_penyesuaian WHERE id_pegawai = :id AND tanggalopname = CURRENT_DATE)
          + (SELECT COUNT(*) FROM perpindahan_stok WHERE id_pegawai = :id AND tanggal::date = CURRENT_DATE)
    ");
    $st->execute(['id' => $idPeg]);
    $jumlahHariIni = (int) $st->fetchColumn();

    $barangAktif = $pdo->query("
        SELECT kodebarang, namabarang, nomorrak, kodearea, stoktoko, stokgudang, istoko, isgudang
        FROM barang
        WHERE istoko = 1 OR isgudang = 1
        ORDER BY kodebarang
    ")->fetchAll();
    ?>
    <div class="card">
        <h2 style="margin:0 0 4px">Halo, <?= h($user['nama']) ?> (<?= h($idPeg) ?>)</h2>
        <div class="muted">Transaksi hari ini oleh ID Anda: <strong><?= h($jumlahHariIni) ?> dokumen</strong>. Aturan mutasi & stok negatif dijaga trigger Lapis 2.</div>
    </div>

    <div class="grid-3">
        <div class="card">
            <h3 style="margin-top:0">Penerimaan Barang</h3>
            <p class="muted">Catat stok masuk dari pemasok ke Gudang/Toko.</p>
            <a class="btn" href="<?= h(base_url('transaksi/penerimaan.php')) ?>">Input Penerimaan</a>
        </div>
        <div class="card">
            <h3 style="margin-top:0">Penyesuaian / Opname</h3>
            <p class="muted">Koreksi selisih stok dengan alasan wajib.</p>
            <a class="btn" href="<?= h(base_url('transaksi/penyesuaian.php')) ?>">Input Penyesuaian</a>
        </div>
        <div class="card">
            <h3 style="margin-top:0">Perpindahan Stok</h3>
            <p class="muted">Mutasi antar lokasi aktif sesuai rak/area.</p>
            <a class="btn" href="<?= h(base_url('transaksi/perpindahan.php')) ?>">Input Perpindahan</a>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0">Daftar Cepat Barang Aktif</h3>
        <table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Rak / Area</th><th>Toko</th><th>Gudang</th></tr></thead>
            <tbody>
            <?php foreach ($barangAktif as $b): ?>
                <tr>
                    <td><?= h($b['kodebarang']) ?></td>
                    <td><?= h($b['namabarang']) ?></td>
                    <td><?= h($b['nomorrak'] ?: '-') ?> / <?= h($b['kodearea'] ?: '-') ?></td>
                    <td><?= (int) $b['istoko'] === 1 ? h($b['stoktoko'] ?? 0) : '<span class="muted">Nonaktif</span>' ?></td>
                    <td><?= (int) $b['isgudang'] === 1 ? h($b['stokgudang'] ?? 0) : '<span class="muted">Nonaktif</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

layout_footer();