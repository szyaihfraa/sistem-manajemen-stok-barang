<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
$user = require_login();
$isStaff = ($user['role'] ?? '') === 'staff';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isStaff) {
        flash_set('error', 'Akun Owner hanya dapat memantau riwayat penerimaan (read-only).');
        redirect('transaksi/penerimaan.php');
    }

    $tgl   = trim((string) ($_POST['tanggalmasuk'] ?? ''));
    $lok   = trim((string) ($_POST['lokasimasuk'] ?? ''));
    $idPeg = strtoupper(trim((string) ($user['id_pegawai'] ?? '')));

    $kodes = $_POST['kodebarang'] ?? [];
    $qtys  = $_POST['jumlahmasuk'] ?? [];

    $kode = is_array($kodes) ? strtoupper(trim((string) ($kodes[0] ?? ''))) : strtoupper(trim((string) $kodes));
    $rawQ = is_array($qtys)  ? ($qtys[0] ?? null) : $qtys;
    $qty  = filter_var($rawQ, FILTER_VALIDATE_INT);

    $tglValid = false;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m)) {
        $tglValid = checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    if (!$tglValid) {
        flash_set('error', 'Tanggal masuk tidak valid.');
        redirect('transaksi/penerimaan.php');
    }
    if (!in_array($lok, ['Gudang', 'Toko'], true)) {
        flash_set('error', 'Lokasi masuk harus Gudang atau Toko.');
        redirect('transaksi/penerimaan.php');
    }
    if ($idPeg === '') {
        flash_set('error', 'ID pegawai wajib diisi.');
        redirect('transaksi/penerimaan.php');
    }
    if ($kode === '' || $qty === false || $qty <= 0) {
        flash_set('error', 'Barang dan jumlah masuk (> 0) wajib diisi.');
        redirect('transaksi/penerimaan.php');
    }

    try {
        $pdo->beginTransaction();

        $stPeg = $pdo->prepare("SELECT 1 FROM pegawai WHERE id_pegawai = :p");
        $stPeg->execute(['p' => $idPeg]);
        if (!$stPeg->fetchColumn()) {
            $pdo->rollBack();
            flash_set('error', "ID pegawai {$idPeg} tidak terdaftar.");
            redirect('transaksi/penerimaan.php');
        }

        $stH = $pdo->prepare(
            "INSERT INTO penerimaan_stok (tanggalmasuk, lokasimasuk, id_pegawai)
             VALUES (:t, :l, :p) RETURNING id_penerimaan"
        );
        $stH->execute(['t' => $tgl, 'l' => $lok, 'p' => $idPeg]);
        $idHdr = (int) $stH->fetchColumn();

        $stD = $pdo->prepare(
            "INSERT INTO detail_penerimaan (id_penerimaan, nomoritem, jumlahmasuk, kodebarang)
             VALUES (:id, 1, :q, :k)"
        );
        $stD->execute([
            'id' => $idHdr,
            'q'  => (int) $qty,
            'k'  => $kode,
        ]);

        $pdo->commit();
        flash_set('success', "Penerimaan #{$idHdr} berhasil disimpan & trigger stok dijalankan.");
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'penerimaan stok'));
    }
    redirect('transaksi/penerimaan.php');
}

$barang = [];
if ($isStaff) {
    $barang = $pdo->query("SELECT kodebarang, namabarang FROM barang ORDER BY kodebarang")->fetchAll();
    $riwayat = $pdo->prepare("
        SELECT * FROM penerimaan_stok
        WHERE id_pegawai = :p
        ORDER BY id_penerimaan DESC
        LIMIT 20
    ");
    $riwayat->execute(['p' => strtoupper(trim((string) ($user['id_pegawai'] ?? '')))]);
} else {
    $riwayat = $pdo->query("
        SELECT * FROM penerimaan_stok
        ORDER BY id_penerimaan DESC
        LIMIT 20
    ");
}
$rows = $riwayat->fetchAll();

layout_header('Penerimaan Stok', 'penerimaan');
?>
<?php if ($isStaff): ?>
<div class="card">
    <h3 style="margin-top:0">Input Penerimaan Stok</h3>
    <form method="post">
        <div class="grid-2">
            <div><label>Tanggal Masuk</label><input type="date" name="tanggalmasuk" required value="<?= date('Y-m-d') ?>"></div>
            <div>
                <label>Lokasi Masuk</label>
                <select name="lokasimasuk" required>
                    <option value="Gudang">Gudang</option>
                    <option value="Toko">Toko</option>
                </select>
            </div>
            <div>
                <label>ID Pegawai</label>
                <input value="<?= h((string) ($user['id_pegawai'] ?? '')) ?>" readonly>
            </div>
        </div>
        <div class="grid-2" style="margin-top:12px">
            <div>
                <label>Barang</label>
                <select name="kodebarang[]" required>
                    <option value="">-- pilih --</option>
                    <?php foreach ($barang as $b): ?>
                        <option value="<?= h($b['kodebarang']) ?>"><?= h($b['kodebarang'] . ' - ' . $b['namabarang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Jumlah Masuk</label>
                <input type="number" name="jumlahmasuk[]" min="1" step="1" required>
            </div>
        </div>
        <div style="margin-top:12px">
            <button class="btn" type="submit">Simpan Penerimaan</button>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h3 style="margin-top:0">Mode Pantau</h3>
    <p class="muted" style="margin:0">
        Halaman ini menampilkan riwayat seluruh pegawai untuk keperluan pengawasan.
    </p>
</div>
<?php endif; ?>
<div class="card">
    <h3 style="margin-top:0">Riwayat Penerimaan <?= $isStaff ? '(Milik Anda)' : '(Semua Pegawai)' ?></h3>
    <table>
        <thead><tr><th>ID</th><th>Tanggal</th><th>Lokasi</th><th>Pegawai</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?= h($r['id_penerimaan']) ?></td>
                <td><?= h(fmt_date($r['tanggalmasuk'])) ?></td>
                <td><?= h($r['lokasimasuk']) ?></td>
                <td><?= h($r['id_pegawai']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="4" class="muted">Belum ada riwayat penerimaan.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>