<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

function isValidDateYmd(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

// 1. CREATE: Tambah dokumen penyesuaian stok
if (isset($_POST['submit'])) {
    $idPenyesuaian = strtoupper(trim($_POST['id_penyesuaian'] ?? ''));
    $tanggalOpname = trim($_POST['tanggal_opname'] ?? '');
    $alasan         = trim($_POST['alasan'] ?? '');
    $idPegawai      = strtoupper(trim($_POST['id_pegawai'] ?? ''));

    if (
        $idPenyesuaian !== '' && mb_strlen($idPenyesuaian) <= 15 &&
        $tanggalOpname !== '' && isValidDateYmd($tanggalOpname) &&
        $alasan !== '' &&
        $idPegawai !== '' && mb_strlen($idPegawai) <= 20
    ) {
        try {
            $sql = "INSERT INTO Dokumen_Penyesuaian (ID_Penyesuaian, TanggalOpname, Alasan, ID_Pegawai)
                    VALUES (:id_penyesuaian, :tgl_opname, :alasan, :id_pegawai)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_penyesuaian' => $idPenyesuaian,
                ':tgl_opname'    => $tanggalOpname,
                ':alasan'         => $alasan,
                ':id_pegawai'     => $idPegawai,
            ]);

            $pesan = "Dokumen penyesuaian {$idPenyesuaian} berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan dokumen penyesuaian (pastikan ID Penyesuaian belum terdaftar dan Pegawai valid): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Isi ID Penyesuaian (maks. 15), Tanggal Opname valid, Alasan, dan pilih Pegawai.";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui TanggalOpname, Alasan, dan ID_Pegawai berdasarkan ID_Penyesuaian
if (isset($_POST['update'])) {
    $idPenyesuaian = strtoupper(trim($_POST['id_penyesuaian'] ?? ''));
    $tanggalOpname = trim($_POST['tanggal_opname'] ?? '');
    $alasan         = trim($_POST['alasan'] ?? '');
    $idPegawai      = strtoupper(trim($_POST['id_pegawai'] ?? ''));

    if (
        $idPenyesuaian !== '' && mb_strlen($idPenyesuaian) <= 15 &&
        $tanggalOpname !== '' && isValidDateYmd($tanggalOpname) &&
        $alasan !== '' &&
        $idPegawai !== '' && mb_strlen($idPegawai) <= 20
    ) {
        try {
            $sql = "UPDATE Dokumen_Penyesuaian
                    SET TanggalOpname = :tgl_opname, Alasan = :alasan, ID_Pegawai = :id_pegawai
                    WHERE ID_Penyesuaian = :id_penyesuaian";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':tgl_opname'    => $tanggalOpname,
                ':alasan'         => $alasan,
                ':id_pegawai'     => $idPegawai,
                ':id_penyesuaian' => $idPenyesuaian,
            ]);

            $pesan = "Dokumen penyesuaian {$idPenyesuaian} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui dokumen penyesuaian: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Periksa kembali Tanggal Opname, Alasan, dan Pegawai.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus dokumen penyesuaian berdasarkan ID_Penyesuaian
if (isset($_GET['delete'])) {
    $idDelete = strtoupper(trim($_GET['delete']));

    if ($idDelete !== '') {
        try {
            $sql = "DELETE FROM Dokumen_Penyesuaian WHERE ID_Penyesuaian = :id_penyesuaian";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_penyesuaian' => $idDelete]);

            $pesan = "Dokumen penyesuaian {$idDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus dokumen penyesuaian: " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT
$editData = null;
if (isset($_GET['edit'])) {
    $idEdit = strtoupper(trim($_GET['edit']));

    if ($idEdit !== '') {
        $sql = "SELECT ID_Penyesuaian, TanggalOpname, Alasan, ID_Pegawai
                FROM Dokumen_Penyesuaian
                WHERE ID_Penyesuaian = :id_penyesuaian";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_penyesuaian' => $idEdit]);
        $editData = $stmt->fetch();
    }
}

// 5. AMBIL OPSI PEGAWAI untuk dropdown
$opsiPegawai = $pdo->query("
    SELECT ID_Pegawai, NamaPegawai, Jabatan
    FROM Pegawai
    ORDER BY NamaPegawai ASC, ID_Pegawai ASC
")->fetchAll();

// 6. READ: Gabungkan Dokumen_Penyesuaian dengan Pegawai
$stmtList = $pdo->query("
    SELECT dp.ID_Penyesuaian, dp.TanggalOpname, dp.Alasan,
           dp.ID_Pegawai, pg.NamaPegawai, pg.Jabatan
    FROM Dokumen_Penyesuaian dp
    JOIN Pegawai pg ON dp.ID_Pegawai = pg.ID_Pegawai
    ORDER BY dp.TanggalOpname DESC, dp.ID_Penyesuaian ASC
");
$dokumenList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
$defaultTanggal = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Dokumen Penyesuaian - Skema penjualan</title>
    <style>
        :root {
            --bg: #f4f6f9;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --danger: #dc2626;
            --success-bg: #ecfdf5;
            --success-text: #065f46;
            --error-bg: #fef2f2;
            --error-text: #991b1b;
        }
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 32px 16px;
            line-height: 1.5;
        }
        .container { max-width: 1120px; margin: 0 auto; }
        .page-header { text-align: center; margin-bottom: 18px; }
        .page-header h1 { margin: 0 0 6px; font-size: 1.75rem; }
        .page-header p { margin: 0; color: var(--muted); font-size: 0.95rem; }
        .navbar {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .navbar a {
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--muted);
            background: var(--card);
            border: 1px solid var(--border);
        }
        .navbar a:hover { color: var(--text); background: #f9fafb; }
        .navbar a.active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .card-header h2, .card h2 { margin: 0; font-size: 1.15rem; }
        .card > h2 { margin-bottom: 16px; }
        .form-hidden { display: none; }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .form-group { display: flex; flex-direction: column; gap: 4px; }
        .form-group label { font-size: 0.85rem; font-weight: 600; color: #374151; }
        input[type="text"], input[type="date"], select {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            background: #fff;
        }
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .form-actions { display: flex; gap: 8px; align-items: center; }
        button {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 9px 16px;
            font-size: 0.92rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: var(--primary-hover); }
        .btn-secondary { background: #eff6ff; color: var(--primary); border: 1px solid #bfdbfe; }
        .btn-secondary:hover { background: #dbeafe; }
        .btn-cancel {
            text-decoration: none;
            color: var(--muted);
            font-size: 0.9rem;
            padding: 8px 10px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
        }
        .btn-cancel:hover { color: var(--text); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-weight: 500; }
        .alert-success { background: var(--success-bg); color: var(--success-text); border: 1px solid #a7f3d0; }
        .alert-error { background: var(--error-bg); color: var(--error-text); border: 1px solid #fecaca; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 12px; border-bottom: 1px solid var(--border); text-align: left; font-size: 0.92rem; }
        th { background: #f9fafb; font-weight: 600; color: #374151; }
        tbody tr:hover { background: #f8fafc; }
        .muted-sub { color: var(--muted); font-size: 0.84rem; }
        .action-links a { text-decoration: none; font-weight: 600; font-size: 0.88rem; }
        .link-edit { color: var(--primary); }
        .link-delete { color: var(--danger); }
        
        .bottom-nav {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            margin-top: 24px;
            padding-top: 8px;
        }
        .btn-home-bottom {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            background: var(--card);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .btn-home-bottom:hover {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: var(--primary);
        }

    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1>Dashboard Dokumen Penyesuaian</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Dokumen_Penyesuaian</strong></p>
    </div>

    <nav class="navbar">
        <a href="dokumen_penyesuaian.php" class="active">Dokumen Penyesuaian</a>
        <a href="detail_penyesuaian_stok.php">Detail Penyesuaian Stok</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Dokumen Penyesuaian</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="dokumen_penyesuaian.php" class="form-grid">
            <div class="form-group">
                <label for="id_penyesuaian">ID Penyesuaian</label>
                <input id="id_penyesuaian" type="text" name="id_penyesuaian" maxlength="15" placeholder="Contoh: OPN-01" required>
            </div>
            <div class="form-group">
                <label for="tanggal_opname">Tanggal Opname</label>
                <input id="tanggal_opname" type="date" name="tanggal_opname" value="<?= htmlspecialchars($defaultTanggal) ?>" required>
            </div>
            <div class="form-group">
                <label for="id_pegawai">Pegawai</label>
                <select id="id_pegawai" name="id_pegawai" required>
                    <option value="">-- Pilih Pegawai --</option>
                    <?php foreach ($opsiPegawai as $pg): ?>
                        <option value="<?= htmlspecialchars($pg['id_pegawai']) ?>">
                            <?= htmlspecialchars($pg['namapegawai'] . ' (' . $pg['id_pegawai'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="alasan">Alasan</label>
                <input id="alasan" type="text" name="alasan" placeholder="Contoh: Selisih hasil stok opname" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>Edit Dokumen Penyesuaian (<?= htmlspecialchars($editData['id_penyesuaian']) ?>)</h2>
        <form method="POST" action="dokumen_penyesuaian.php" class="form-grid">
            <input type="hidden" name="id_penyesuaian" value="<?= htmlspecialchars($editData['id_penyesuaian']) ?>">
            <div class="form-group">
                <label for="edit_tanggal">Tanggal Opname</label>
                <input id="edit_tanggal" type="date" name="tanggal_opname"
                       value="<?= htmlspecialchars($editData['tanggalopname']) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_pegawai">Pegawai</label>
                <select id="edit_pegawai" name="id_pegawai" required>
                    <?php foreach ($opsiPegawai as $pg): ?>
                        <?php $selected = ($pg['id_pegawai'] === $editData['id_pegawai']) ? 'selected' : ''; ?>
                        <option value="<?= htmlspecialchars($pg['id_pegawai']) ?>" <?= $selected ?>>
                            <?= htmlspecialchars($pg['namapegawai'] . ' (' . $pg['id_pegawai'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="edit_alasan">Alasan</label>
                <input id="edit_alasan" type="text" name="alasan"
                       value="<?= htmlspecialchars($editData['alasan']) ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="dokumen_penyesuaian.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Dokumen Penyesuaian</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Dokumen Penyesuaian</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Penyesuaian</th>
                        <th>Tanggal Opname</th>
                        <th>Pegawai</th>
                        <th>Alasan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dokumenList)): ?>
                        <tr>
                            <td colspan="5">Belum ada data dokumen penyesuaian.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dokumenList as $row): ?>
                            <?php
                            $tglFormatted = $row['tanggalopname'];
                            $dtObj = DateTime::createFromFormat('Y-m-d', $row['tanggalopname']);
                            if ($dtObj !== false) {
                                $tglFormatted = $dtObj->format('d/m/Y');
                            }
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['id_penyesuaian']) ?></strong></td>
                                <td><?= htmlspecialchars($tglFormatted) ?></td>
                                <td>
                                    <?= htmlspecialchars($row['namapegawai']) ?>
                                    <span class="muted-sub">(<?= htmlspecialchars($row['id_pegawai']) ?> &bull; <?= htmlspecialchars($row['jabatan']) ?>)</span>
                                </td>
                                <td><?= htmlspecialchars($row['alasan']) ?></td>
                                <td class="action-links">
                                    <a href="?edit=<?= urlencode($row['id_penyesuaian']) ?>" class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete=<?= urlencode($row['id_penyesuaian']) ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus dokumen penyesuaian <?= htmlspecialchars($row['id_penyesuaian']) ?>?');">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="bottom-nav">
        <a href="index.php" class="btn-home-bottom">&larr; Kembali Ke Menu Utama</a>
    </div>
    
</div>
</div>

<script>
function toggleFormTambah(forceState) {
    const card = document.getElementById('formTambahCard');
    if (!card) return;
    if (typeof forceState === 'boolean') {
        card.classList.toggle('form-hidden', !forceState);
    } else {
        card.classList.toggle('form-hidden');
    }
}
</script>
</body>
</html>