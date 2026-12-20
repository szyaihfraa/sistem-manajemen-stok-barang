<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_role(['owner']);

$rakStandar  = ['R01', 'R02', 'R03', 'R04', 'R05'];
$areaStandar = ['A1', 'A2', 'A3', 'A4', 'A5'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string) ($_POST['act'] ?? '');
    try {
        if ($act === 'save') {
            $kode      = strtoupper(trim((string) ($_POST['kodebarang'] ?? '')));
            $nama      = trim((string) ($_POST['namabarang'] ?? ''));
            $hbRaw     = filter_var($_POST['hargabeli'] ?? null, FILTER_VALIDATE_INT);
            $hjRaw     = filter_var($_POST['hargajual'] ?? null, FILTER_VALIDATE_INT);
            $it        = isset($_POST['istoko']) ? 1 : 0;
            $ig        = isset($_POST['isgudang']) ? 1 : 0;
            $rakPilih  = strtoupper(trim((string) ($_POST['nomorrak_pilihan'] ?? '')));
            $rakLain   = strtoupper(trim((string) ($_POST['nomorrak_manual'] ?? '')));
            $areaPilih = strtoupper(trim((string) ($_POST['kodearea_pilihan'] ?? '')));
            $areaLain  = strtoupper(trim((string) ($_POST['kodearea_manual'] ?? '')));

            $rak  = $rakPilih === '__OTHER__' ? $rakLain : $rakPilih;
            $area = $areaPilih === '__OTHER__' ? $areaLain : $areaPilih;

            if ($kode === '' || mb_strlen($kode) > 3) {
                flash_set('error', 'Kode Barang wajib diisi (maksimal 3 karakter).');
                redirect('master/barang.php' . ($kode !== '' ? '?edit=' . urlencode($kode) : ''));
            }
            if ($nama === '') {
                flash_set('error', 'Nama Barang wajib diisi.');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }
            if ($hbRaw === false || $hbRaw <= 0 || $hjRaw === false || $hjRaw <= 0) {
                flash_set('error', 'Harga Beli dan Harga Jual harus berupa bilangan bulat lebih dari 0.');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }
            if ($it === 0 && $ig === 0) {
                flash_set('error', 'Barang harus aktif di minimal satu lokasi (Toko atau Gudang).');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }

            if ($it === 1 && $rakPilih === '__OTHER__' && $rakLain === '') {
                flash_set('error', 'Nomor Rak manual wajib diisi jika memilih Lainnya.');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }
            if ($ig === 1 && $areaPilih === '__OTHER__' && $areaLain === '') {
                flash_set('error', 'Kode Area manual wajib diisi jika memilih Lainnya.');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }

            $rakVal  = $it === 1 ? ($rak !== '' ? $rak : null) : null;
            $areaVal = $ig === 1 ? ($area !== '' ? $area : null) : null;

            if ($it === 1 && $rakVal === null) {
                flash_set('error', 'Nomor Rak wajib diisi jika barang aktif di Toko.');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }
            if ($ig === 1 && $areaVal === null) {
                flash_set('error', 'Kode Area wajib diisi jika barang aktif di Gudang.');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }
            if ($rakVal !== null && mb_strlen($rakVal) > 3) {
                flash_set('error', 'Nomor Rak maksimal 3 karakter (contoh: R01, R02).');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }
            if ($areaVal !== null && mb_strlen($areaVal) > 3) {
                flash_set('error', 'Kode Area maksimal 3 karakter (contoh: A1, A2).');
                redirect('master/barang.php?edit=' . urlencode($kode));
            }

            $exists = $pdo->prepare("SELECT stoktoko, stokgudang FROM barang WHERE kodebarang = :k");
            $exists->execute(['k' => $kode]);
            $cur = $exists->fetch();

            if ($cur !== false) {
                $stokTokoVal   = $it === 1 ? (int) ($cur['stoktoko'] ?? 0) : null;
                $stokGudangVal = $ig === 1 ? (int) ($cur['stokgudang'] ?? 0) : null;

                $st = $pdo->prepare("
                    UPDATE barang
                    SET namabarang = :n,
                        hargabeli  = :hb,
                        hargajual  = :hj,
                        istoko     = :it,
                        isgudang   = :ig,
                        nomorrak   = :r,
                        kodearea   = :a,
                        stoktoko   = :st_toko,
                        stokgudang = :st_gudang
                    WHERE kodebarang = :k
                ");
            } else {
                $stokTokoVal   = $it === 1 ? 0 : null;
                $stokGudangVal = $ig === 1 ? 0 : null;

                $st = $pdo->prepare("
                    INSERT INTO barang (
                        kodebarang, namabarang, hargabeli, hargajual,
                        istoko, isgudang, nomorrak, kodearea, stoktoko, stokgudang
                    )
                    VALUES (
                        :k, :n, :hb, :hj,
                        :it, :ig, :r, :a, :st_toko, :st_gudang
                    )
                ");
            }

            $st->bindValue(':k', $kode, PDO::PARAM_STR);
            $st->bindValue(':n', $nama, PDO::PARAM_STR);
            $st->bindValue(':hb', (int) $hbRaw, PDO::PARAM_INT);
            $st->bindValue(':hj', (int) $hjRaw, PDO::PARAM_INT);
            $st->bindValue(':it', $it, PDO::PARAM_INT);
            $st->bindValue(':ig', $ig, PDO::PARAM_INT);
            $st->bindValue(':r', $rakVal, $rakVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $st->bindValue(':a', $areaVal, $areaVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $st->bindValue(':st_toko', $stokTokoVal, $stokTokoVal === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $st->bindValue(':st_gudang', $stokGudangVal, $stokGudangVal === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $st->execute();

            flash_set('success', "Barang {$kode} tersimpan.");
        } elseif ($act === 'delete') {
            $kode = strtoupper(trim((string) ($_POST['kodebarang'] ?? '')));
            if ($kode === '') {
                flash_set('error', 'Kode barang tidak valid.');
                redirect('master/barang.php');
            }
            if (barang_has_relations($pdo, $kode)) {
                flash_set('error', "Barang {$kode} tidak bisa dihapus karena masih memiliki relasi/transaksi.");
                redirect('master/barang.php');
            }
            $pdo->beginTransaction();
            $st = $pdo->prepare("DELETE FROM barang WHERE kodebarang = :k");
            $st->execute(['k' => $kode]);
            $pdo->commit();
            flash_set('success', "Barang {$kode} dihapus.");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'kelola barang'));
    }
    redirect('master/barang.php');
}

$edit = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM barang WHERE kodebarang = :k");
    $st->execute(['k' => strtoupper(trim((string) $_GET['edit']))]);
    $edit = $st->fetch() ?: null;
}

$editRak     = strtoupper(trim((string) ($edit['nomorrak'] ?? '')));
$editArea    = strtoupper(trim((string) ($edit['kodearea'] ?? '')));
$rakIsOther  = $editRak !== '' && !in_array($editRak, $rakStandar, true);
$areaIsOther = $editArea !== '' && !in_array($editArea, $areaStandar, true);

$rows = $pdo->query("
    SELECT
        b.*,
        (
            EXISTS (SELECT 1 FROM pemasok_barang pb WHERE pb.kodebarang = b.kodebarang)
            OR EXISTS (SELECT 1 FROM detail_penerimaan dp WHERE dp.kodebarang = b.kodebarang)
            OR EXISTS (SELECT 1 FROM detail_penyesuaian_stok ds WHERE ds.kodebarang = b.kodebarang)
            OR EXISTS (SELECT 1 FROM perpindahan_stok ps WHERE ps.kodebarang = b.kodebarang)
        ) AS has_rel
    FROM barang b
    ORDER BY b.kodebarang
")->fetchAll();

layout_header('Master Barang', 'barang');
?>
<div class="card">
    <h2 style="margin-top:0"><?= $edit ? 'Edit Barang ' . h($edit['kodebarang']) : 'Tambah / Edit Barang' ?></h2>
    <form method="post">
        <input type="hidden" name="act" value="save">
        <div class="grid-2">
            <div><label>Kode Barang</label><input name="kodebarang" maxlength="3" required value="<?= h($edit['kodebarang'] ?? '') ?>" <?= $edit ? 'readonly' : '' ?>></div>
            <div><label>Nama Barang</label><input name="namabarang" required value="<?= h($edit['namabarang'] ?? '') ?>"></div>
            <div><label>Harga Beli</label><input type="number" step="1" min="1" name="hargabeli" required value="<?= h($edit['hargabeli'] ?? 1) ?>"></div>
            <div><label>Harga Jual</label><input type="number" step="1" min="1" name="hargajual" required value="<?= h($edit['hargajual'] ?? 1) ?>"></div>
            <div>
                <label>Nomor Rak</label>
                <select name="nomorrak_pilihan" id="nomorrak_pilihan">
                    <option value="">-- pilih rak --</option>
                    <?php foreach ($rakStandar as $rOpt): ?>
                        <option value="<?= h($rOpt) ?>" <?= (!$rakIsOther && $editRak === $rOpt) ? 'selected' : '' ?>><?= h($rOpt) ?></option>
                    <?php endforeach; ?>
                    <option value="__OTHER__" <?= $rakIsOther ? 'selected' : '' ?>>Lainnya (isi manual)</option>
                </select>
                <div id="wrap_nomorrak_manual" style="display:<?= $rakIsOther ? '' : 'none' ?>; margin-top:8px">
                    <input name="nomorrak_manual" id="nomorrak_manual" maxlength="3" placeholder="Manual (maks. 3 kar.)" value="<?= h($rakIsOther ? $editRak : '') ?>">
                </div>
            </div>
            <div>
                <label>Kode Area</label>
                <select name="kodearea_pilihan" id="kodearea_pilihan">
                    <option value="">-- pilih area --</option>
                    <?php foreach ($areaStandar as $aOpt): ?>
                        <option value="<?= h($aOpt) ?>" <?= (!$areaIsOther && $editArea === $aOpt) ? 'selected' : '' ?>><?= h($aOpt) ?></option>
                    <?php endforeach; ?>
                    <option value="__OTHER__" <?= $areaIsOther ? 'selected' : '' ?>>Lainnya (isi manual)</option>
                </select>
                <div id="wrap_kodearea_manual" style="display:<?= $areaIsOther ? '' : 'none' ?>; margin-top:8px">
                    <input name="kodearea_manual" id="kodearea_manual" maxlength="3" placeholder="Manual (maks. 3 kar.)" value="<?= h($areaIsOther ? $editArea : '') ?>">
                </div>
            </div>
        </div>
        <div class="row-gap" style="margin-bottom:12px">
            <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" style="width:auto;margin:0" name="istoko" <?= !empty($edit['istoko']) ? 'checked' : '' ?>> Aktif Toko</label>
            <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" style="width:auto;margin:0" name="isgudang" <?= !empty($edit['isgudang']) ? 'checked' : '' ?>> Aktif Gudang</label>
        </div>
        <button class="btn" type="submit">Simpan</button>
        <?php if ($edit): ?><a class="btn btn-secondary" href="<?= h(base_url('master/barang.php')) ?>">Batal</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0">Daftar Barang</h3>
    <table>
        <thead><tr><th>Kode</th><th>Nama</th><th>Beli</th><th>Jual</th><th>Toko/Gudang</th><th>Rak/Area</th><th>Relasi</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php $hasRel = !empty($r['has_rel']); ?>
            <tr>
                <td><?= h($r['kodebarang']) ?></td>
                <td><?= h($r['namabarang']) ?></td>
                <td><?= h(rupiah($r['hargabeli'])) ?></td>
                <td><?= h(rupiah($r['hargajual'])) ?></td>
                <td><?= h($r['stoktoko'] ?? '-') ?> / <?= h($r['stokgudang'] ?? '-') ?></td>
                <td><?= h($r['nomorrak'] ?: '-') ?> / <?= h($r['kodearea'] ?: '-') ?></td>
                <td><?= $hasRel ? '<span class="muted">Terkait</span>' : 'Bebas' ?></td>
                <td class="row-gap">
                    <a class="btn btn-secondary" href="?edit=<?= urlencode((string) $r['kodebarang']) ?>" title="Edit barang" aria-label="Edit <?= h($r['namabarang']) ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:4px" aria-hidden="true">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                        </svg>Edit
                    </a>
                    <form class="inline" method="post" onsubmit="return confirm('Hapus barang ini?');">
                        <input type="hidden" name="act" value="delete">
                        <input type="hidden" name="kodebarang" value="<?= h($r['kodebarang']) ?>">
                        <button class="btn btn-danger" <?= $hasRel ? 'disabled' : '' ?>>Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="8" class="muted">Belum ada data barang.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script>
(() => {
    const bindOther = (selectId, wrapId, inputId) => {
        const selectEl = document.getElementById(selectId);
        const wrapEl = document.getElementById(wrapId);
        const inputEl = document.getElementById(inputId);
        if (!selectEl || !wrapEl || !inputEl) return;

        const sync = () => {
            const isOther = selectEl.value === '__OTHER__';
            wrapEl.style.display = isOther ? '' : 'none';
            inputEl.disabled = !isOther;
            inputEl.required = isOther;
            if (!isOther) {
                inputEl.value = '';
            }
        };

        selectEl.addEventListener('change', sync);
        sync();
    };

    bindOther('nomorrak_pilihan', 'wrap_nomorrak_manual', 'nomorrak_manual');
    bindOther('kodearea_pilihan', 'wrap_kodearea_manual', 'kodearea_manual');
})();
</script>
<?php layout_footer(); ?>