<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
$user = require_login();
$isStaff = ($user['role'] ?? '') === 'staff';

$rakStandar  = ['R01', 'R02', 'R03', 'R04', 'R05'];
$areaStandar = ['A1', 'A2', 'A3', 'A4', 'A5'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isStaff) {
        flash_set('error', 'Akun Owner hanya dapat memantau riwayat perpindahan (read-only).');
        redirect('transaksi/perpindahan.php');
    }

    $kode      = strtoupper(trim((string) ($_POST['kodebarang'] ?? '')));
    $tgl       = trim((string) ($_POST['tanggal'] ?? ''));
    $jml       = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
    $asal      = trim((string) ($_POST['asal'] ?? ''));
    $tuj       = trim((string) ($_POST['tujuan'] ?? ''));
    $rakPilih  = strtoupper(trim((string) ($_POST['nomorrak_pilihan'] ?? '')));
    $rakLain   = strtoupper(trim((string) ($_POST['nomorrak_manual'] ?? '')));
    $areaPilih = strtoupper(trim((string) ($_POST['kodearea_pilihan'] ?? '')));
    $areaLain  = strtoupper(trim((string) ($_POST['kodearea_manual'] ?? '')));
    $idPeg     = strtoupper(trim((string) ($user['id_pegawai'] ?? '')));

    $rakIn  = $rakPilih === '__OTHER__' ? $rakLain : $rakPilih;
    $areaIn = $areaPilih === '__OTHER__' ? $areaLain : $areaPilih;

    if ($kode === '') {
        flash_set('error', 'Barang wajib dipilih.');
        redirect('transaksi/perpindahan.php');
    }

    $tglValid = false;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m)) {
        $tglValid = checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
    if (!$tglValid) {
        flash_set('error', 'Tanggal perpindahan tidak valid.');
        redirect('transaksi/perpindahan.php');
    }

    if ($jml === false || $jml <= 0) {
        flash_set('error', 'Jumlah perpindahan harus berupa bilangan bulat lebih dari 0.');
        redirect('transaksi/perpindahan.php');
    }
    if (!in_array($asal, ['Gudang', 'Toko'], true) || !in_array($tuj, ['Gudang', 'Toko'], true)) {
        flash_set('error', 'Asal dan tujuan harus Gudang atau Toko.');
        redirect('transaksi/perpindahan.php');
    }
    if ($asal === $tuj) {
        flash_set('error', 'Lokasi asal dan tujuan tidak boleh sama.');
        redirect('transaksi/perpindahan.php');
    }
    if ($idPeg === '') {
        flash_set('error', 'ID pegawai wajib diisi.');
        redirect('transaksi/perpindahan.php');
    }

    // Tolak input lokasi yang bertentangan dengan arah tujuan agar tidak diam-diam diabaikan.
    if ($tuj === 'Toko' && $areaIn !== '') {
        flash_set('error', 'Kode Area tidak boleh diisi untuk perpindahan dengan tujuan Toko.');
        redirect('transaksi/perpindahan.php');
    }
    if ($tuj === 'Gudang' && $rakIn !== '') {
        flash_set('error', 'Nomor Rak tidak boleh diisi untuk perpindahan dengan tujuan Gudang.');
        redirect('transaksi/perpindahan.php');
    }

    if ($tuj === 'Toko' && $rakPilih === '__OTHER__' && $rakLain === '') {
        flash_set('error', 'Nomor Rak manual wajib diisi jika memilih Lainnya.');
        redirect('transaksi/perpindahan.php');
    }
    if ($tuj === 'Gudang' && $areaPilih === '__OTHER__' && $areaLain === '') {
        flash_set('error', 'Kode Area manual wajib diisi jika memilih Lainnya.');
        redirect('transaksi/perpindahan.php');
    }

    $rak  = ($tuj === 'Toko'  && $rakIn  !== '') ? $rakIn  : null;
    $area = ($tuj === 'Gudang' && $areaIn !== '') ? $areaIn : null;

    if ($rak !== null && mb_strlen($rak) > 3) {
        flash_set('error', 'Nomor Rak maksimal 3 karakter (contoh: R01, R02).');
        redirect('transaksi/perpindahan.php');
    }
    if ($area !== null && mb_strlen($area) > 3) {
        flash_set('error', 'Kode Area maksimal 3 karakter (contoh: A1, A2).');
        redirect('transaksi/perpindahan.php');
    }

    try {
        $pdo->beginTransaction();

        $stPeg = $pdo->prepare("SELECT 1 FROM pegawai WHERE id_pegawai = :p");
        $stPeg->execute(['p' => $idPeg]);
        if (!$stPeg->fetchColumn()) {
            $pdo->rollBack();
            flash_set('error', "ID pegawai {$idPeg} tidak terdaftar.");
            redirect('transaksi/perpindahan.php');
        }

        $st = $pdo->prepare("
            INSERT INTO perpindahan_stok (kodebarang, tanggal, jumlah, asal, tujuan, nomorrak, kodearea, id_pegawai)
            VALUES (:k, :t, :j, :a, :tu, :r, :ar, :p)
        ");
        $st->execute([
            'k'  => $kode,
            't'  => $tgl,
            'j'  => (int) $jml,
            'a'  => $asal,
            'tu' => $tuj,
            'r'  => $rak,
            'ar' => $area,
            'p'  => $idPeg,
        ]);
        $pdo->commit();
        flash_set('success', 'Perpindahan stok berhasil dicatat.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'perpindahan stok'));
    }
    redirect('transaksi/perpindahan.php');
}

$barang = [];
if ($isStaff) {
    $barang = $pdo->query("SELECT kodebarang, namabarang FROM barang ORDER BY kodebarang")->fetchAll();
    $riwayat = $pdo->prepare("
        SELECT * FROM perpindahan_stok
        WHERE id_pegawai = :p
        ORDER BY id_perpindahan DESC
        LIMIT 20
    ");
    $riwayat->execute(['p' => strtoupper(trim((string) ($user['id_pegawai'] ?? '')))]);
} else {
    $riwayat = $pdo->query("
        SELECT * FROM perpindahan_stok
        ORDER BY id_perpindahan DESC
        LIMIT 20
    ");
}
$rows = $riwayat->fetchAll();

layout_header('Perpindahan Stok', 'perpindahan');
?>
<?php if ($isStaff): ?>
<div class="card">
    <h3 style="margin-top:0">Input Perpindahan Stok</h3>
    <form method="post">
        <div class="grid-2">
            <div>
                <label>Barang</label>
                <select name="kodebarang" required>
                    <?php foreach ($barang as $b): ?>
                        <option value="<?= h($b['kodebarang']) ?>"><?= h($b['kodebarang'] . ' - ' . $b['namabarang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Tanggal</label><input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>"></div>
            <div><label>Jumlah</label><input type="number" name="jumlah" min="1" step="1" required></div>
            <div>
                <label>ID Pegawai</label>
                <input value="<?= h((string) ($user['id_pegawai'] ?? '')) ?>" readonly>
            </div>
            <div>
                <label>Asal</label>
                <select name="asal" id="asal">
                    <option value="Gudang">Gudang</option>
                    <option value="Toko">Toko</option>
                </select>
            </div>
            <div>
                <label>Tujuan</label>
                <select name="tujuan" id="tujuan">
                    <option value="Toko">Toko</option>
                    <option value="Gudang">Gudang</option>
                </select>
            </div>
            <div>
                <label>Nomor Rak (bila ke Toko)</label>
                <select name="nomorrak_pilihan" id="nomorrak_pilihan">
                    <option value="">-- pilih rak --</option>
                    <?php foreach ($rakStandar as $rOpt): ?>
                        <option value="<?= h($rOpt) ?>"><?= h($rOpt) ?></option>
                    <?php endforeach; ?>
                    <option value="__OTHER__">Lainnya (isi manual)</option>
                </select>
                <div id="wrap_nomorrak_manual" style="display:none; margin-top:8px">
                    <input name="nomorrak_manual" id="nomorrak_manual" maxlength="3" placeholder="Manual (maks. 3 kar.)">
                </div>
            </div>
            <div>
                <label>Kode Area (bila ke Gudang)</label>
                <select name="kodearea_pilihan" id="kodearea_pilihan">
                    <option value="">-- pilih area --</option>
                    <?php foreach ($areaStandar as $aOpt): ?>
                        <option value="<?= h($aOpt) ?>"><?= h($aOpt) ?></option>
                    <?php endforeach; ?>
                    <option value="__OTHER__">Lainnya (isi manual)</option>
                </select>
                <div id="wrap_kodearea_manual" style="display:none; margin-top:8px">
                    <input name="kodearea_manual" id="kodearea_manual" maxlength="3" placeholder="Manual (maks. 3 kar.)">
                </div>
            </div>
        </div>
        <div style="margin-top:12px">
            <button class="btn" type="submit">Simpan Perpindahan</button>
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
    <h3 style="margin-top:0">Riwayat Perpindahan <?= $isStaff ? '(Milik Anda)' : '(Semua Pegawai)' ?></h3>
    <table>
        <thead><tr><th>ID</th><th>Barang</th><th>Tanggal</th><th>Jumlah</th><th>Arah</th><th>Pegawai</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?= h($r['id_perpindahan']) ?></td>
                <td><?= h($r['kodebarang']) ?></td>
                <td><?= h(fmt_date($r['tanggal'])) ?></td>
                <td><?= h($r['jumlah']) ?></td>
                <td><?= h($r['asal'] . ' -> ' . $r['tujuan']) ?></td>
                <td><?= h($r['id_pegawai']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="6" class="muted">Belum ada riwayat perpindahan.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($isStaff): ?>
<script>
(() => {
    const tujuan = document.getElementById('tujuan');
    const rakSelect = document.getElementById('nomorrak_pilihan');
    const rakWrap = document.getElementById('wrap_nomorrak_manual');
    const rakManual = document.getElementById('nomorrak_manual');
    const areaSelect = document.getElementById('kodearea_pilihan');
    const areaWrap = document.getElementById('wrap_kodearea_manual');
    const areaManual = document.getElementById('kodearea_manual');
    if (!tujuan || !rakSelect || !rakWrap || !rakManual || !areaSelect || !areaWrap || !areaManual) return;

    const syncManual = (selectEl, wrapEl, manualEl, enabled) => {
        const isOther = enabled && selectEl.value === '__OTHER__';
        wrapEl.style.display = isOther ? '' : 'none';
        manualEl.disabled = !isOther;
        manualEl.required = isOther;
        if (!isOther) {
            manualEl.value = '';
        }
    };

    const syncLokasi = () => {
        if (tujuan.value === 'Toko') {
            rakSelect.disabled = false;
            areaSelect.value = '';
            areaSelect.disabled = true;
            syncManual(rakSelect, rakWrap, rakManual, true);
            syncManual(areaSelect, areaWrap, areaManual, false);
        } else {
            areaSelect.disabled = false;
            rakSelect.value = '';
            rakSelect.disabled = true;
            syncManual(areaSelect, areaWrap, areaManual, true);
            syncManual(rakSelect, rakWrap, rakManual, false);
        }
    };

    tujuan.addEventListener('change', syncLokasi);
    rakSelect.addEventListener('change', syncLokasi);
    areaSelect.addEventListener('change', syncLokasi);
    syncLokasi();
})();
</script>
<?php endif; ?>
<?php layout_footer(); ?>