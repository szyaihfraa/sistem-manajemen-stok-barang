<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_role(['owner']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string) ($_POST['act'] ?? '');
    try {
        if ($act === 'save_pemasok') {
            $nama  = trim((string) ($_POST['namapemasok'] ?? ''));
            $telp  = trim((string) ($_POST['notelepon'] ?? ''));
            $idRaw = trim((string) ($_POST['id_pemasok'] ?? ''));

            if ($nama === '' || $telp === '') {
                flash_set('error', 'Nama Pemasok dan No. Telepon wajib diisi.');
                redirect('master/pemasok.php' . ($idRaw !== '' ? '?edit=' . urlencode($idRaw) : ''));
            }

            if ($idRaw !== '') {
                $id = filter_var($idRaw, FILTER_VALIDATE_INT);
                if ($id === false || $id <= 0) {
                    flash_set('error', 'ID Pemasok tidak valid.');
                    redirect('master/pemasok.php');
                }
                $st = $pdo->prepare("
                    UPDATE pemasok
                    SET namapemasok = :n, notelepon = :t
                    WHERE id_pemasok = :id
                ");
                $st->execute(['n' => $nama, 't' => $telp, 'id' => (int) $id]);
                if ($st->rowCount() === 0) {
                    $cek = $pdo->prepare("SELECT 1 FROM pemasok WHERE id_pemasok = :id");
                    $cek->execute(['id' => (int) $id]);
                    if (!$cek->fetchColumn()) {
                        flash_set('error', "Pemasok #{$id} tidak ditemukan.");
                        redirect('master/pemasok.php');
                    }
                }
                flash_set('success', "Data pemasok #{$id} diperbarui.");
            } else {
                $st = $pdo->prepare("
                    INSERT INTO pemasok (namapemasok, notelepon)
                    VALUES (:n, :t)
                ");
                $st->execute(['n' => $nama, 't' => $telp]);
                flash_set('success', 'Data pemasok ditambahkan.');
            }
            redirect('master/pemasok.php');
        } elseif ($act === 'delete_pemasok') {
            $id = (int) ($_POST['id_pemasok'] ?? 0);
            if ($id <= 0) {
                flash_set('error', 'ID pemasok tidak valid.');
                redirect('master/pemasok.php');
            }
            if (pemasok_has_relations($pdo, $id)) {
                flash_set('error', 'Pemasok tidak bisa dihapus karena masih terhubung ke pemasok_barang.');
                redirect('master/pemasok.php');
            }
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM pemasok WHERE id_pemasok = :id")->execute(['id' => $id]);
            $pdo->commit();
            flash_set('success', 'Pemasok dihapus.');
            redirect('master/pemasok.php');
        } elseif ($act === 'save_relasi') {
            $idP  = (int) ($_POST['id_pemasok'] ?? 0);
            $kode = strtoupper(trim((string) ($_POST['kodebarang'] ?? '')));
            $hk   = filter_var($_POST['hargakhusus'] ?? null, FILTER_VALIDATE_INT);
            $lt   = filter_var($_POST['leadtimehari'] ?? null, FILTER_VALIDATE_INT);

            if ($idP <= 0 || $kode === '') {
                flash_set('error', 'Pemasok dan Barang wajib dipilih.');
                redirect('master/pemasok.php');
            }
            if ($hk === false || $hk <= 0) {
                flash_set('error', 'Harga Khusus harus berupa bilangan bulat lebih dari 0.');
                redirect('master/pemasok.php');
            }
            if ($lt === false || $lt <= 0) {
                flash_set('error', 'Lead Time (Hari) harus berupa bilangan bulat lebih dari 0.');
                redirect('master/pemasok.php');
            }

            $st = $pdo->prepare("
                INSERT INTO pemasok_barang (id_pemasok, kodebarang, hargakhusus, leadtimehari)
                VALUES (:p, :k, :hk, :lt)
                ON CONFLICT (id_pemasok, kodebarang)
                DO UPDATE SET hargakhusus = EXCLUDED.hargakhusus, leadtimehari = EXCLUDED.leadtimehari
            ");
            $st->execute([
                'p'  => $idP,
                'k'  => $kode,
                'hk' => (int) $hk,
                'lt' => (int) $lt,
            ]);
            flash_set('success', 'Relasi Pemasok Barang diperbarui.');
            redirect('master/pemasok.php');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'kelola pemasok'));
    }
    redirect('master/pemasok.php');
}

$editPemasok = null;
if (!empty($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId !== false && $editId > 0) {
        $stEdit = $pdo->prepare("SELECT * FROM pemasok WHERE id_pemasok = :id");
        $stEdit->execute(['id' => (int) $editId]);
        $editPemasok = $stEdit->fetch() ?: null;
    }
}

$pemasok = $pdo->query("
    SELECT
        p.*,
        EXISTS (SELECT 1 FROM pemasok_barang pb WHERE pb.id_pemasok = p.id_pemasok) AS has_rel
    FROM pemasok p
    ORDER BY p.id_pemasok
")->fetchAll();

$barang = $pdo->query("SELECT kodebarang, namabarang FROM barang ORDER BY kodebarang")->fetchAll();

$relasi = $pdo->query("
    SELECT pb.*, p.namapemasok, b.namabarang
    FROM pemasok_barang pb
    JOIN pemasok p ON p.id_pemasok = pb.id_pemasok
    JOIN barang b ON b.kodebarang = pb.kodebarang
    ORDER BY pb.id_pemasok, pb.kodebarang
")->fetchAll();

layout_header('Master Pemasok', 'pemasok');
?>
<div class="grid-2">
    <div class="card">
        <h3 style="margin-top:0"><?= $editPemasok ? 'Ubah Pemasok #' . h($editPemasok['id_pemasok']) : 'Tambah / Ubah Pemasok' ?></h3>
        <form method="post">
            <input type="hidden" name="act" value="save_pemasok">
            <label>ID Pemasok (kosongkan untuk baru)</label>
            <input name="id_pemasok" type="number" min="1" step="1" value="<?= h($editPemasok['id_pemasok'] ?? '') ?>" <?= $editPemasok ? 'readonly' : '' ?>>
            <label>Nama Pemasok</label>
            <input name="namapemasok" required value="<?= h($editPemasok['namapemasok'] ?? '') ?>">
            <label>No. Telepon</label>
            <input name="notelepon" required value="<?= h($editPemasok['notelepon'] ?? '') ?>">
            <div class="row-gap" style="margin-top:12px">
                <button class="btn" type="submit">Simpan Pemasok</button>
                <?php if ($editPemasok): ?>
                    <a class="btn btn-secondary" href="<?= h(base_url('master/pemasok.php')) ?>">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">Relasi Pemasok Barang</h3>
        <form method="post">
            <input type="hidden" name="act" value="save_relasi">
            <label>Pemasok</label>
            <select name="id_pemasok" required>
                <?php foreach ($pemasok as $p): ?><option value="<?= h($p['id_pemasok']) ?>"><?= h($p['namapemasok']) ?></option><?php endforeach; ?>
            </select>
            <label>Barang</label>
            <select name="kodebarang" required>
                <?php foreach ($barang as $b): ?><option value="<?= h($b['kodebarang']) ?>"><?= h($b['kodebarang'] . ' - ' . $b['namabarang']) ?></option><?php endforeach; ?>
            </select>
            <label>Harga Khusus</label><input type="number" step="1" min="1" name="hargakhusus" required>
            <label>Lead Time (Hari)</label><input type="number" step="1" min="1" name="leadtimehari" required>
            <button class="btn" type="submit">Simpan Relasi</button>
        </form>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">Daftar Pemasok</h3>
    <table>
        <thead><tr><th>ID</th><th>Nama</th><th>Telepon</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($pemasok as $p): ?>
            <?php $hasRel = !empty($p['has_rel']); ?>
            <tr>
                <td><?= h($p['id_pemasok']) ?></td>
                <td><?= h($p['namapemasok']) ?></td>
                <td><?= h($p['notelepon'] ?: '-') ?></td>
                <td class="row-gap">
                    <a class="btn btn-secondary" href="?edit=<?= urlencode((string) $p['id_pemasok']) ?>" title="Edit pemasok" aria-label="Edit <?= h($p['namapemasok']) ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:4px" aria-hidden="true">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                        </svg>Edit
                    </a>
                    <form class="inline" method="post" onsubmit="return confirm('Hapus pemasok ini?');">
                        <input type="hidden" name="act" value="delete_pemasok">
                        <input type="hidden" name="id_pemasok" value="<?= h($p['id_pemasok']) ?>">
                        <button class="btn btn-danger" <?= $hasRel ? 'disabled' : '' ?>>Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pemasok): ?>
            <tr><td colspan="4" class="muted">Belum ada data pemasok.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0">Tabel Pemasok Barang</h3>
    <table>
        <thead><tr><th>Pemasok</th><th>Barang</th><th>Harga Khusus</th><th>Lead Time</th></tr></thead>
        <tbody>
        <?php foreach ($relasi as $r): ?>
            <tr>
                <td><?= h($r['namapemasok']) ?></td>
                <td><?= h($r['kodebarang'] . ' - ' . $r['namabarang']) ?></td>
                <td><?= h(rupiah($r['hargakhusus'])) ?></td>
                <td><?= h($r['leadtimehari']) ?> hari</td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$relasi): ?>
            <tr><td colspan="4" class="muted">Belum ada relasi pemasok-barang.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>