<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

$user = current_user($pdo);
if ($user === null) {
    $user = require_login($pdo);
}
$owner = (($user['role'] ?? '') === 'owner');

$rows = [];
try {
    $rows = $pdo->query("
        SELECT
            kodebarang, namabarang, hargabeli, hargajual,
            stoktoko, stokgudang, nomorrak, kodearea, istoko, isgudang
        FROM barang
        ORDER BY kodebarang
    ")->fetchAll();
} catch (PDOException $e) {
    flash_set('error', map_db_error($e, 'memuat katalog stok'));
}

$colCount = $owner ? 8 : 6;

$toFlag = static function ($val): bool {
    if (is_bool($val)) return $val;
    if (is_int($val) || is_float($val)) return (int) $val !== 0;
    return (bool) filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
};

layout_header('Katalog Stok', 'katalog');
?>
<div class="card">
    <h3 style="margin-top:0"><?= $owner ? 'Katalog Stok & Margin (Owner)' : 'Cek Stok Aktif & Lokasi Rak (Staf)' ?></h3>
    <p class="muted" style="margin-top:0">
        Margin/unit dihitung dari harga jual standar dikurangi harga beli. Pengaturan master lokasi rak/area berada di bawah kendali Owner.
    </p>
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Nama</th>
                <?php if ($owner): ?><th>Harga Beli</th><th>Harga Jual</th><th>Margin/Unit</th><?php endif; ?>
                <th>Toko</th><th>Gudang</th><th>Rak / Area</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php
            $aktifToko   = $toFlag($r['istoko'] ?? false);
            $aktifGudang = $toFlag($r['isgudang'] ?? false);
            $hargaBeli   = (float) ($r['hargabeli'] ?? 0);
            $hargaJual   = (float) ($r['hargajual'] ?? 0);
            $marginUnit  = $hargaJual - $hargaBeli;
            $rak         = trim((string) ($r['nomorrak'] ?? ''));
            $area        = trim((string) ($r['kodearea'] ?? ''));
            $lokasiLabel = ($rak !== '' ? $rak : '-') . ' / ' . ($area !== '' ? $area : '-');
            ?>
            <tr>
                <td><?= h((string) $r['kodebarang']) ?></td>
                <td><?= h((string) $r['namabarang']) ?></td>
                <?php if ($owner): ?>
                    <td><?= h(rupiah($hargaBeli)) ?></td>
                    <td><?= h(rupiah($hargaJual)) ?></td>
                    <td><?= h(rupiah($marginUnit)) ?></td>
                <?php endif; ?>
                <td><?= $aktifToko ? h((string) ($r['stoktoko'] ?? 0)) : '<span class="muted">-</span>' ?></td>
                <td><?= $aktifGudang ? h((string) ($r['stokgudang'] ?? 0)) : '<span class="muted">-</span>' ?></td>
                <td><?= h($lokasiLabel) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="<?= $colCount ?>" class="muted">Belum ada data barang.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>