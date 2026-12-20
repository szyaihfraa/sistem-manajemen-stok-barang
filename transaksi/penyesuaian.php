<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
$user = require_login();
$isStaff = ($user['role'] ?? '') === 'staff';

$alasanStandar = [
    'Hitungan selisih',
    'Salah catat',
    'Barang cacat',
    'Kemasan rusak / kadaluwarsa',
    'Hilang / susut',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isStaff) {
        flash_set('error', 'Akun Owner hanya dapat memantau riwayat penyesuaian (read-only).');
        redirect('transaksi/penyesuaian.php');
    }

    $tgl         = trim((string) ($_POST['tanggalopname'] ?? $_POST['tanggal'] ?? date('Y-m-d')));
    $lok         = trim((string) ($_POST['lokasi'] ?? ''));
    $alasanPilih = trim((string) ($_POST['alasan_pilihan'] ?? ''));
    $alasanLain  = trim((string) ($_POST['alasan_lainnya'] ?? ''));
    $catatan     = trim((string) ($_POST['catatan_alasan'] ?? ''));
    $idPeg       = strtoupper(trim((string) ($user['id_pegawai'] ?? '')));
    $kodes       = $_POST['kodebarang'] ?? [];
    $selis       = $_POST['jumlahselisih'] ?? [];

    if ($alasanPilih === '__OTHER__') {
        $alasan = $alasanLain;
    } else {
        $alasan = $alasanPilih;
        if ($alasan !== '' && $catatan !== '') {
            $alasan .= ': ' . $catatan;
        }
    }

    $items = [];
    if (is_array($kodes) && is_array($selis)) {
        foreach ($kodes as $i => $k) {
            $kode = strtoupper(trim((string) $k));
            $rawS = $selis[$i] ?? '';
            $s    = filter_var($rawS, FILTER_VALIDATE_INT);

            if ($kode === '' && trim((string) $rawS) === '') {
                continue;
            }
            if ($kode === '' || $s === false || $s === 0) {
                flash_set('error', 'Setiap baris detail yang diisi harus memilih barang dan jumlah selisih ≠ 0.');
                redirect('transaksi/penyesuaian.php');
            }
            $items[$kode] = ($items[$kode] ?? 0) + (int) $s;
        }
    }

    foreach ($items as $kode => $netSelisih) {
        if ($netSelisih === 0) {
            unset($items[$kode]);
        }
    }

    $tglValid = false;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m)) {
        $tglValid = checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
    if (!$tglValid) {
        flash_set('error', 'Tanggal opname tidak valid.');
        redirect('transaksi/penyesuaian.php');
    }
    if (!in_array($lok, ['Gudang', 'Toko'], true)) {
        flash_set('error', 'Lokasi harus Gudang atau Toko.');
        redirect('transaksi/penyesuaian.php');
    }
    if ($alasanPilih === '') {
        flash_set('error', 'Alasan penyesuaian wajib dipilih.');
        redirect('transaksi/penyesuaian.php');
    }
    if ($alasan === '') {
        flash_set('error', 'Uraian alasan pada opsi Lainnya wajib diisi.');
        redirect('transaksi/penyesuaian.php');
    }
    if ($idPeg === '') {
        flash_set('error', 'ID pegawai wajib diisi.');
        redirect('transaksi/penyesuaian.php');
    }
    if (!$items) {
        flash_set('error', 'Minimal satu baris barang dengan jumlah selisih ≠ 0 wajib diisi.');
        redirect('transaksi/penyesuaian.php');
    }

    try {
        $pdo->beginTransaction();

        $stPeg = $pdo->prepare("SELECT 1 FROM pegawai WHERE id_pegawai = :p");
        $stPeg->execute(['p' => $idPeg]);
        if (!$stPeg->fetchColumn()) {
            $pdo->rollBack();
            flash_set('error', "ID pegawai {$idPeg} tidak terdaftar.");
            redirect('transaksi/penyesuaian.php');
        }

        $stH = $pdo->prepare(
            "INSERT INTO dokumen_penyesuaian (tanggalopname, lokasi, id_pegawai, alasan)
             VALUES (:t, :l, :p, :a) RETURNING id_penyesuaian"
        );
        $stH->execute([
            't' => $tgl,
            'l' => $lok,
            'p' => $idPeg,
            'a' => $alasan,
        ]);
        $idHdr = (int) $stH->fetchColumn();

        $stD = $pdo->prepare(
            "INSERT INTO detail_penyesuaian_stok (id_penyesuaian, nomoritem, kodebarang, jumlahselisih)
             VALUES (:id, :no, :k, :s)"
        );
        $noItem = 1;
        foreach ($items as $kode => $s) {
            $stD->execute([
                'id' => $idHdr,
                'no' => $noItem++,
                'k'  => $kode,
                's'  => $s,
            ]);
        }

        $pdo->commit();
        flash_set('success', "Penyesuaian #{$idHdr} berhasil diproses.");
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'penyesuaian stok'));
    }
    redirect('transaksi/penyesuaian.php');
}

$barang = [];
if ($isStaff) {
    $barang = $pdo->query("SELECT kodebarang, namabarang FROM barang ORDER BY kodebarang")->fetchAll();
    $riwayat = $pdo->prepare("
        SELECT * FROM dokumen_penyesuaian
        WHERE id_pegawai = :p
        ORDER BY id_penyesuaian DESC
        LIMIT 20
    ");
    $riwayat->execute(['p' => strtoupper(trim((string) ($user['id_pegawai'] ?? '')))]);
} else {
    $riwayat = $pdo->query("
        SELECT * FROM dokumen_penyesuaian
        ORDER BY id_penyesuaian DESC
        LIMIT 20
    ");
}
$rows = $riwayat->fetchAll();

layout_header('Penyesuaian Stok', 'penyesuaian');
?>
<?php if ($isStaff): ?>
<div class="card">
    <h3 style="margin-top:0">Input Penyesuaian / Opname</h3>
    <form method="post">
        <div class="grid-2">
            <div><label>Tanggal Opname</label><input type="date" name="tanggalopname" required value="<?= date('Y-m-d') ?>"></div>
            <div>
                <label>Lokasi</label>
                <select name="lokasi" required>
                    <option value="Gudang">Gudang</option>
                    <option value="Toko">Toko</option>
                </select>
            </div>
            <div>
                <label>ID Pegawai</label>
                <input value="<?= h((string) ($user['id_pegawai'] ?? '')) ?>" readonly>
            </div>
            <div>
                <label>Alasan (wajib)</label>
                <select name="alasan_pilihan" id="alasan_pilihan" required>
                    <option value="">-- pilih alasan --</option>
                    <?php foreach ($alasanStandar as $opt): ?>
                        <option value="<?= h($opt) ?>"><?= h($opt) ?></option>
                    <?php endforeach; ?>
                    <option value="__OTHER__">Lainnya (isi manual)</option>
                </select>
            </div>
        </div>

        <div class="grid-2" style="margin-top:12px">
            <div id="wrap_alasan_lainnya" style="display:none">
                <label>Uraian Alasan Lainnya (wajib)</label>
                <input name="alasan_lainnya" id="alasan_lainnya" placeholder="Tulis alasan penyesuaian">
            </div>
            <div id="wrap_catatan_alasan">
                <label>Catatan Tambahan (opsional)</label>
                <input name="catatan_alasan" id="catatan_alasan" placeholder="mis. rak R1 / no. nota">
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
            <div><label>Jumlah Selisih (≠ 0, boleh minus)</label><input type="number" name="jumlahselisih[]" step="1" required placeholder="mis. -2 atau 5"></div>
        </div>
        <div style="margin-top:12px">
            <button class="btn" type="submit">Simpan Penyesuaian</button>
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
    <h3 style="margin-top:0">Riwayat Penyesuaian <?= $isStaff ? '(Milik Anda)' : '(Semua Pegawai)' ?></h3>
    <table>
        <thead><tr><th>ID</th><th>Tanggal</th><th>Lokasi</th><th>Pegawai</th><th>Alasan</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?= h($r['id_penyesuaian']) ?></td>
                <td><?= h(fmt_date($r['tanggalopname'])) ?></td>
                <td><?= h($r['lokasi']) ?></td>
                <td><?= h($r['id_pegawai']) ?></td>
                <td><?= h($r['alasan']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="5" class="muted">Belum ada riwayat penyesuaian.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($isStaff): ?>
<script>
(() => {
    const pilih = document.getElementById('alasan_pilihan');
    const wrapLain = document.getElementById('wrap_alasan_lainnya');
    const inputLain = document.getElementById('alasan_lainnya');
    const wrapCatatan = document.getElementById('wrap_catatan_alasan');
    const inputCatatan = document.getElementById('catatan_alasan');
    if (!pilih || !wrapLain || !inputLain || !wrapCatatan || !inputCatatan) return;

    const syncAlasan = () => {
        const isOther = pilih.value === '__OTHER__';
        wrapLain.style.display = isOther ? '' : 'none';
        inputLain.required = isOther;
        if (!isOther) {
            inputLain.value = '';
        }
        wrapCatatan.style.display = isOther ? 'none' : '';
        if (isOther) {
            inputCatatan.value = '';
        }
    };

    pilih.addEventListener('change', syncAlasan);
    syncAlasan();
})();
</script>
<?php endif; ?>
<?php layout_footer(); ?>