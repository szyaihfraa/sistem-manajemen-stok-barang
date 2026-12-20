<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_role(['owner'], $pdo);

function save_akun_pengguna_db(PDO $pdo, array $acc): void
{
    if (!accounts_has_db_table($pdo)) {
        return;
    }
    $st = $pdo->prepare("
        INSERT INTO akun_pengguna (username, secret_hash, role, id_pegawai, nama, aktif)
        VALUES (:u, :h, :r, :p, :n, :a)
        ON CONFLICT (username) DO UPDATE SET
            secret_hash = EXCLUDED.secret_hash,
            role        = EXCLUDED.role,
            id_pegawai  = EXCLUDED.id_pegawai,
            nama        = EXCLUDED.nama,
            aktif       = EXCLUDED.aktif
    ");
    $st->bindValue(':u', (string) $acc['username'], PDO::PARAM_STR);
    $st->bindValue(':h', (string) $acc['secret_hash'], PDO::PARAM_STR);
    $st->bindValue(':r', (string) $acc['role'], PDO::PARAM_STR);
    $st->bindValue(':p', $acc['id_pegawai'], $acc['id_pegawai'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $st->bindValue(':n', (string) $acc['nama'], PDO::PARAM_STR);
    $st->bindValue(':a', (bool) $acc['aktif'], PDO::PARAM_BOOL);
    $st->execute();
}

$accounts = accounts_store($pdo);

$pegawai = $pdo->query("SELECT id_pegawai, namapegawai FROM pegawai ORDER BY id_pegawai")->fetchAll();
$pegawaiMap = [];
foreach ($pegawai as $p) {
    $id = strtoupper(trim((string) $p['id_pegawai']));
    $pegawaiMap[$id] = (string) $p['namapegawai'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act   = (string) ($_POST['act'] ?? '');
    $uname = strtolower(trim((string) ($_POST['username'] ?? '')));

    try {
        if ($act === 'create_staff') {
            $idPeg = strtoupper(trim((string) ($_POST['id_pegawai'] ?? '')));
            $nama  = trim((string) ($_POST['nama'] ?? ''));
            $pass  = (string) ($_POST['password'] ?? '');
            if ($pass === '') {
                $pass = 'staf123';
            }

            if ($uname === '' || $idPeg === '' || $nama === '') {
                flash_set('error', 'Username staf, ID Pegawai, dan Nama wajib diisi.');
                redirect('master/akun_staf.php');
            }
            if (!preg_match('/^[a-z0-9._-]{3,32}$/', $uname)) {
                flash_set('error', 'Username staf harus 3–32 karakter (huruf kecil, angka, titik, underscore, atau strip).');
                redirect('master/akun_staf.php');
            }
            if (!isset($pegawaiMap[$idPeg])) {
                flash_set('error', "ID Pegawai {$idPeg} tidak terdaftar di tabel pegawai.");
                redirect('master/akun_staf.php');
            }

            foreach ($accounts as $existingKey => $existingAcc) {
                if (strtolower((string) $existingKey) === $uname && ($existingAcc['role'] ?? '') !== 'staff') {
                    flash_set('error', "Username {$uname} dipakai oleh akun non-staf dan tidak bisa ditimpa.");
                    redirect('master/akun_staf.php');
                }
            }

            $newAcc = [
                'username'    => $uname,
                'secret_hash' => password_hash($pass, PASSWORD_DEFAULT),
                'role'        => 'staff',
                'id_pegawai'  => $idPeg,
                'nama'        => $nama,
                'aktif'       => true,
            ];

            $pdo->beginTransaction();
            $stPeg = $pdo->prepare("
                UPDATE pegawai
                SET namapegawai = :nama
                WHERE id_pegawai = :id
            ");
            $stPeg->execute(['nama' => $nama, 'id' => $idPeg]);
            save_akun_pengguna_db($pdo, $newAcc);
            $pdo->commit();

            $_SESSION['accounts'][$uname] = $newAcc;
            flash_set('success', "ID staf {$uname} ({$idPeg}) dibuat/diperbarui & nama pegawai disinkronkan.");
        } elseif ($act === 'toggle') {
            $target = $accounts[$uname] ?? null;
            if (is_array($target) && ($target['role'] ?? '') === 'staff') {
                $target['aktif'] = !((bool) ($target['aktif'] ?? false));

                $pdo->beginTransaction();
                save_akun_pengguna_db($pdo, $target);
                $pdo->commit();

                $_SESSION['accounts'][$uname] = $target;
                $label = $target['aktif'] ? 'diaktifkan' : 'dinonaktifkan';
                flash_set('info', "Status akses {$uname} berhasil {$label}.");
            } else {
                flash_set('error', 'Hanya akun staf yang dapat diubah status aktifnya.');
            }
        } elseif ($act === 'reset_pass') {
            $target = $accounts[$uname] ?? null;
            if (is_array($target) && ($target['role'] ?? '') === 'staff') {
                $newPass = (string) ($_POST['new_password'] ?? '');
                if ($newPass === '') {
                    $newPass = 'staf123';
                }
                $target['secret_hash'] = password_hash($newPass, PASSWORD_DEFAULT);

                $pdo->beginTransaction();
                save_akun_pengguna_db($pdo, $target);
                $pdo->commit();

                $_SESSION['accounts'][$uname] = $target;
                flash_set('success', "Password/kode akses {$uname} direset.");
            } else {
                flash_set('error', 'Reset password di halaman ini hanya berlaku untuk akun staf.');
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', map_db_error($e, 'kelola akun staf'));
    }
    redirect('master/akun_staf.php');
}

$accounts = accounts_store($pdo);

layout_header('Kelola ID Staf', 'akun_staf');
?>
<div class="card">
    <h3 style="margin-top:0">Buat / Perbarui ID Login Staf</h3>
    <div class="muted" style="margin-bottom:10px">
        Perubahan disimpan ke tabel <code>akun_pengguna</code> jika tersedia di database, atau ke sesi aplikasi jika belum ada. Menyimpan nama staf juga menyelaraskan <code>namapegawai</code> pada ID Pegawai terkait.
    </div>
    <form method="post" class="grid-2">
        <input type="hidden" name="act" value="create_staff">
        <div><label>ID Login Staf</label><input name="username" required placeholder="mis. caldero123 / nina123"></div>
        <div>
            <label>Tautkan ke ID Pegawai</label>
            <select name="id_pegawai" id="select_id_pegawai" required>
                <?php foreach ($pegawai as $p): ?>
                    <option value="<?= h($p['id_pegawai']) ?>" data-nama="<?= h($p['namapegawai']) ?>">
                        <?= h($p['id_pegawai'] . ' - ' . $p['namapegawai']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>Nama Tampilan</label><input name="nama" id="input_nama_staf" required placeholder="Nama Staf"></div>
        <div><label>Password / Kode Akses Awal</label><input name="password" value="staf123"></div>
        <div><button class="btn" type="submit">Simpan ID Staf</button></div>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0">Daftar Akun (Owner & Staf)</h3>
    <table>
        <thead><tr><th>ID Login</th><th>Role</th><th>ID Pegawai</th><th>Nama</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($accounts as $a): ?>
            <?php $isStaff = ($a['role'] ?? '') === 'staff'; ?>
            <tr>
                <td><?= h($a['username']) ?></td>
                <td><?= h($a['role']) ?></td>
                <td><?= h($a['id_pegawai'] ?? '-') ?></td>
                <td><?= h($a['nama']) ?></td>
                <td><?= !empty($a['aktif']) ? 'Aktif' : 'Nonaktif' ?></td>
                <td class="row-gap">
                    <?php if ($isStaff): ?>
                        <form class="inline" method="post">
                            <input type="hidden" name="act" value="toggle">
                            <input type="hidden" name="username" value="<?= h($a['username']) ?>">
                            <button class="btn btn-secondary"><?= !empty($a['aktif']) ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <form class="inline" method="post" onsubmit="return confirm('Reset password akun ini ke staf123?');">
                            <input type="hidden" name="act" value="reset_pass">
                            <input type="hidden" name="username" value="<?= h($a['username']) ?>">
                            <input type="hidden" name="new_password" value="staf123">
                            <button class="btn btn-secondary">Reset</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">Terkunci</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$accounts): ?>
            <tr><td colspan="6" class="muted">Belum ada akun terdaftar.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script>
(function () {
    const sel = document.getElementById('select_id_pegawai');
    const inp = document.getElementById('input_nama_staf');
    if (!sel || !inp) return;
    const syncName = () => {
        if (inp.value.trim() !== '') return;
        const opt = sel.options[sel.selectedIndex];
        if (opt && opt.dataset.nama) inp.value = opt.dataset.nama;
    };
    sel.addEventListener('change', () => {
        const opt = sel.options[sel.selectedIndex];
        if (opt && opt.dataset.nama) inp.value = opt.dataset.nama;
    });
    syncName();
})();
</script>
<?php layout_footer(); ?>

php -l helpers.php master/akun_staf.php master/pegawai.php