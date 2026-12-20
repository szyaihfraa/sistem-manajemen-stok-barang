<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_role(['owner']);

function sync_pegawai_from_accounts(PDO $pdo): array
{
    $accounts = accounts_store($pdo);
    $staffRows = [];
    foreach ($accounts as $acc) {
        if (($acc['role'] ?? '') !== 'staff') {
            continue;
        }
        $idPeg = strtoupper(trim((string) ($acc['id_pegawai'] ?? '')));
        $nama  = trim((string) ($acc['nama'] ?? ''));
        if ($idPeg === '' || mb_strlen($idPeg) > 3 || $nama === '') {
            continue;
        }
        $staffRows[$idPeg] = $nama;
    }

    if ($staffRows === []) {
        return ['synced' => 0, 'skipped' => []];
    }

    $pdo->beginTransaction();
    try {
        $upsert = $pdo->prepare("
            INSERT INTO pegawai (id_pegawai, namapegawai, jabatan)
            VALUES (:id, :n, :j)
            ON CONFLICT (id_pegawai) DO UPDATE
                SET namapegawai = EXCLUDED.namapegawai
        ");
        foreach ($staffRows as $idPeg => $nama) {
            $upsert->execute([
                'id' => $idPeg,
                'n'  => $nama,
                'j'  => 'Staf',
            ]);
        }

        $existingIds = $pdo->query("SELECT id_pegawai FROM pegawai")->fetchAll(PDO::FETCH_COLUMN);
        $deleteStmt  = $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai = :id");
        $skipped     = [];

        foreach ($existingIds as $existingId) {
            $idStr = strtoupper((string) $existingId);
            if (isset($staffRows[$idStr])) {
                continue;
            }
            if (pegawai_has_relations($pdo, $idStr)) {
                $skipped[] = $idStr;
                continue;
            }
            $deleteStmt->execute(['id' => $idStr]);
        }

        $pdo->commit();
        return ['synced' => count($staffRows), 'skipped' => $skipped];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string) ($_POST['act'] ?? '');
    try {
        if ($act === 'sync_staff') {
            $res = sync_pegawai_from_accounts($pdo);
            if (!empty($res['skipped'])) {
                flash_set(
                    'info',
                    'Pegawai disinkronkan dengan akun staf. ID lama berelasi dilewati: ' . implode(', ', $res['skipped']) . '.'
                );
            } else {
                flash_set('success', 'Data pegawai disinkronkan dengan akun staf.');
            }
        } elseif ($act === 'save') {
            $id       = strtoupper(trim((string) ($_POST['id_pegawai'] ?? '')));
            $nama     = trim((string) ($_POST['namapegawai'] ?? ''));
            $jabPilih = trim((string) ($_POST['jabatan_pilihan'] ?? ''));
            $jabLain  = trim((string) ($_POST['jabatan_lainnya'] ?? ''));
            $jab      = $jabPilih === '__OTHER__' ? $jabLain : $jabPilih;

            if ($id === '' || mb_strlen($id) > 3) {
                flash_set('error', 'ID Pegawai wajib diisi (maksimal 3 karakter).');
                redirect('master/pegawai.php');
            }
            if ($nama === '') {
                flash_set('error', 'Nama Pegawai wajib diisi.');
                redirect('master/pegawai.php');
            }
            if ($jabPilih === '') {
                flash_set('error', 'Jabatan wajib dipilih.');
                redirect('master/pegawai.php');
            }
            if ($jab === '' || mb_strlen($jab) > 50) {
                flash_set('error', 'Jabatan wajib diisi (maksimal 50 karakter).');
                redirect('master/pegawai.php');
            }

            $st = $pdo->prepare("
                INSERT INTO pegawai (id_pegawai, namapegawai, jabatan)
                VALUES (:id, :n, :j)
                ON CONFLICT (id_pegawai) DO UPDATE
                    SET namapegawai = EXCLUDED.namapegawai,
                        jabatan = EXCLUDED.jabatan
            ");
            $st->execute(['id' => $id, 'n' => $nama, 'j' => $jab]);
            flash_set('success', "Pegawai {$id} tersimpan.");
        } elseif ($act === 'delete') {
            $id = strtoupper(trim((string) ($_POST['id_pegawai'] ?? '')));
            if ($id === '') {
                flash_set('error', 'ID Pegawai tidak valid.');
                redirect('master/pegawai.php');
            }
            if (pegawai_has_relations($pdo, $id)) {
                flash_set('error', "Pegawai {$id} tidak bisa dihapus karena sudah mencatat transaksi.");
                redirect('master/pegawai.php');
            }
            $pdo->beginTransaction();
            $st = $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai = :id");
            $st->execute(['id' => $id]);
            $pdo->commit();
            flash_set('success', "Pegawai {$id} dihapus.");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'kelola pegawai'));
    }
    redirect('master/pegawai.php');
}

// Sinkronisasi otomatis sekali per sesi jika tabel pegawai masih memuat nama seed lama
if (empty($_SESSION['pegawai_synced_v1'])) {
    try {
        sync_pegawai_from_accounts($pdo);
        $_SESSION['pegawai_synced_v1'] = true;
    } catch (Throwable $e) {
        flash_set('error', $e instanceof PDOException ? map_db_error($e, 'sinkronisasi pegawai') : 'Gagal sinkronisasi pegawai.');
    }
}

$rows = $pdo->query("
    SELECT
        pg.*,
        (
            EXISTS (SELECT 1 FROM penerimaan_stok ps WHERE ps.id_pegawai = pg.id_pegawai)
            OR EXISTS (SELECT 1 FROM dokumen_penyesuaian dp WHERE dp.id_pegawai = pg.id_pegawai)
            OR EXISTS (SELECT 1 FROM perpindahan_stok pts WHERE pts.id_pegawai = pg.id_pegawai)
        ) AS has_rel
    FROM pegawai pg
    ORDER BY pg.id_pegawai
")->fetchAll();

$jabatanOptions = ['Staf'];
foreach ($rows as $r) {
    $jExisting = trim((string) ($r['jabatan'] ?? ''));
    if ($jExisting !== '' && !in_array($jExisting, $jabatanOptions, true)) {
        $jabatanOptions[] = $jExisting;
    }
}

$staffAccounts = array_values(array_filter(
    accounts_store($pdo),
    static fn(array $a): bool => ($a['role'] ?? '') === 'staff'
));

layout_header('Master Pegawai', 'pegawai');
?>
<div class="card">
    <h3 style="margin-top:0">Sinkronisasi dengan Akun Staf</h3>
    <p class="muted" style="margin-top:0">
        Akun staf aktif di sesi saat ini:
        <?php if ($staffAccounts): ?>
            <?= h(implode(', ', array_map(
                static fn(array $a): string => ($a['nama'] ?? '-') . ' (' . ($a['id_pegawai'] ?? '-') . ')',
                $staffAccounts
            ))) ?>
        <?php else: ?>
            Belum ada akun staf.
        <?php endif; ?>
    </p>
    <form method="post" class="inline" onsubmit="return confirm('Sinkronkan tabel pegawai dengan akun staf (hapus pegawai lama yang tidak berelasi)?');">
        <input type="hidden" name="act" value="sync_staff">
        <button class="btn btn-secondary" type="submit">Sinkronkan ke Akun Staf</button>
    </form>
</div>
<div class="card">
    <h3 style="margin-top:0" id="judul_form_pegawai">Tambah / Ubah Pegawai</h3>
    <form method="post" id="form_pegawai">
        <input type="hidden" name="act" value="save">
        <div class="grid-2">
            <div><label>ID Pegawai</label><input name="id_pegawai" id="id_pegawai" maxlength="3" required placeholder="G03"></div>
            <div><label>Nama Pegawai</label><input name="namapegawai" id="namapegawai" maxlength="100" required></div>
            <div>
                <label>Jabatan</label>
                <select name="jabatan_pilihan" id="jabatan_pilihan" required>
                    <?php foreach ($jabatanOptions as $opt): ?>
                        <option value="<?= h($opt) ?>"><?= h($opt) ?></option>
                    <?php endforeach; ?>
                    <option value="__OTHER__">Lainnya (tambah jabatan manual)</option>
                </select>
            </div>
            <div id="wrap_jabatan_lainnya" style="display:none">
                <label>Jabatan Baru (maks. 50 karakter)</label>
                <input name="jabatan_lainnya" id="jabatan_lainnya" maxlength="50" placeholder="mis. Kepala Gudang / Kasir">
            </div>
        </div>
        <div class="row-gap" style="margin-top:12px">
            <button class="btn" type="submit">Simpan Pegawai</button>
            <button type="button" class="btn btn-secondary" id="btn_batal_pegawai" style="display:none" title="Batalkan edit" aria-label="Batalkan edit pegawai">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:4px" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>Batal
            </button>
        </div>
    </form>
</div>
<div class="card">
    <h3 style="margin-top:0">Daftar Pegawai</h3>
    <table>
        <thead><tr><th>ID</th><th>Nama</th><th>Jabatan</th><th>Relasi</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php $hasRel = !empty($r['has_rel']); ?>
            <tr>
                <td><?= h($r['id_pegawai']) ?></td>
                <td><?= h($r['namapegawai']) ?></td>
                <td><?= h($r['jabatan']) ?></td>
                <td><?= $hasRel ? '<span class="muted">Terkait</span>' : 'Bebas' ?></td>
                <td class="row-gap">
                    <button
                        type="button"
                        class="btn btn-secondary btn-edit-pegawai"
                        title="Edit pegawai"
                        aria-label="Edit <?= h($r['namapegawai']) ?>"
                        data-id="<?= h($r['id_pegawai']) ?>"
                        data-nama="<?= h($r['namapegawai']) ?>"
                        data-jabatan="<?= h($r['jabatan']) ?>"
                    >
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:4px" aria-hidden="true">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                        </svg>Edit
                    </button>
                    <form class="inline" method="post" onsubmit="return confirm('Hapus pegawai ini?');">
                        <input type="hidden" name="act" value="delete">
                        <input type="hidden" name="id_pegawai" value="<?= h($r['id_pegawai']) ?>">
                        <button class="btn btn-danger" <?= $hasRel ? 'disabled' : '' ?>>Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="5" class="muted">Belum ada data pegawai.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script>
(() => {
    const form    = document.getElementById('form_pegawai');
    const judul   = document.getElementById('judul_form_pegawai');
    const pilih   = document.getElementById('jabatan_pilihan');
    const wrap    = document.getElementById('wrap_jabatan_lainnya');
    const input   = document.getElementById('jabatan_lainnya');
    const idInp   = document.getElementById('id_pegawai');
    const nmInp   = document.getElementById('namapegawai');
    const btnBatal = document.getElementById('btn_batal_pegawai');
    if (!form || !pilih || !wrap || !input) return;

    const syncJabatan = (prefillValue = '') => {
        const isOther = pilih.value === '__OTHER__';
        wrap.style.display = isOther ? '' : 'none';
        input.required = isOther;
        if (isOther) {
            if (prefillValue !== '') {
                input.value = prefillValue;
            }
        } else {
            input.value = '';
        }
    };

    const resetEditMode = () => {
        form.reset();
        if (idInp) idInp.readOnly = false;
        if (judul) judul.textContent = 'Tambah / Ubah Pegawai';
        if (btnBatal) btnBatal.style.display = 'none';
        pilih.value = 'Staf';
        syncJabatan();
    };

    pilih.addEventListener('change', () => syncJabatan());
    syncJabatan();

    btnBatal?.addEventListener('click', resetEditMode);

    document.querySelectorAll('.btn-edit-pegawai').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id || '';
            const nama = btn.dataset.nama || '';
            const jabatan = btn.dataset.jabatan || 'Staf';

            if (idInp) {
                idInp.value = id;
                idInp.readOnly = true;
            }
            if (nmInp) nmInp.value = nama;
            if (judul) judul.textContent = `Ubah Pegawai ${id}`;
            if (btnBatal) btnBatal.style.display = '';

            const hasOption = Array.from(pilih.options).some(
                (opt) => opt.value !== '__OTHER__' && opt.value === jabatan
            );

            if (hasOption) {
                pilih.value = jabatan;
                syncJabatan();
            } else {
                pilih.value = '__OTHER__';
                syncJabatan(jabatan);
            }

            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
})();
</script>
<?php layout_footer(); ?>