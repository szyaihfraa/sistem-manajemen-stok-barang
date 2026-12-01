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

// 1. CREATE: Tambah data penerimaan stok
if (isset($_POST['submit'])) {
    $idPenerimaan = strtoupper(trim($_POST['id_penerimaan'] ?? ''));
    $tanggalMasuk = trim($_POST['tanggal_masuk'] ?? '');
    $idPegawai    = strtoupper(trim($_POST['id_pegawai'] ?? ''));

    if (
        $idPenerimaan !== '' && mb_strlen($idPenerimaan) <= 25 &&
        $tanggalMasuk !== '' && isValidDateYmd($tanggalMasuk) &&
        $idPegawai !== '' && mb_strlen($idPegawai) <= 20
    ) {
        try {
            $sql = "INSERT INTO Penerimaan_Stok (ID_Penerimaan, TanggalMasuk, ID_Pegawai)
                    VALUES (:id_terima, :tgl_masuk, :id_pegawai)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_terima'  => $idPenerimaan,
                ':tgl_masuk'  => $tanggalMasuk,
                ':id_pegawai' => $idPegawai,
            ]);

            $pesan = "Penerimaan stok {$idPenerimaan} berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan penerimaan stok (pastikan ID Penerimaan belum terdaftar dan ID Pegawai valid): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Isi ID Penerimaan (maks. 25), Tanggal Masuk valid (YYYY-MM-DD), dan pilih Pegawai.";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui TanggalMasuk dan ID_Pegawai berdasarkan ID_Penerimaan
if (isset($_POST['update'])) {
    $idPenerimaan = strtoupper(trim($_POST['id_penerimaan'] ?? ''));
    $tanggalMasuk = trim($_POST['tanggal_masuk'] ?? '');
    $idPegawai    = strtoupper(trim($_POST['id_pegawai'] ?? ''));

    if (
        $idPenerimaan !== '' && mb_strlen($idPenerimaan) <= 25 &&
        $tanggalMasuk !== '' && isValidDateYmd($tanggalMasuk) &&
        $idPegawai !== '' && mb_strlen($idPegawai) <= 20
    ) {
        try {
            $sql = "UPDATE Penerimaan_Stok
                    SET TanggalMasuk = :tgl_masuk, ID_Pegawai = :id_pegawai
                    WHERE ID_Penerimaan = :id_terima";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':tgl_masuk'  => $tanggalMasuk,
                ':id_pegawai' => $idPegawai,
                ':id_terima'  => $idPenerimaan,
            ]);

            $pesan = "Data penerimaan stok {$idPenerimaan} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui penerimaan stok: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Periksa kembali Tanggal Masuk dan Pegawai.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus data penerimaan stok berdasarkan ID_Penerimaan
if (isset($_GET['delete'])) {
    $idDelete = strtoupper(trim($_GET['delete']));

    if ($idDelete !== '') {
        try {
            $sql = "DELETE FROM Penerimaan_Stok WHERE ID_Penerimaan = :id_terima";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_terima' => $idDelete]);

            $pesan = "Penerimaan stok {$idDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus penerimaan stok (mungkin masih memiliki detail penerimaan): " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT
$editData = null;
if (isset($_GET['edit'])) {
    $idEdit = strtoupper(trim($_GET['edit']));

    if ($idEdit !== '') {
        $sql = "SELECT ID_Penerimaan, TanggalMasuk, ID_Pegawai
                FROM Penerimaan_Stok
                WHERE ID_Penerimaan = :id_terima";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_terima' => $idEdit]);
        $editData = $stmt->fetch();
    }
}

// 5. AMBIL OPSI PEGAWAI untuk dropdown
$opsiPegawai = $pdo->query("
    SELECT ID_Pegawai, NamaPegawai, Jabatan
    FROM Pegawai
    ORDER BY NamaPegawai ASC, ID_Pegawai ASC
")->fetchAll();

// 6. READ: Gabungkan Penerimaan_Stok dengan Pegawai
$stmtList = $pdo->query("
    SELECT ps.ID_Penerimaan, ps.TanggalMasuk, ps.ID_Pegawai,
           pg.NamaPegawai, pg.Jabatan
    FROM Penerimaan_Stok ps
    JOIN Pegawai pg ON ps.ID_Pegawai = pg.ID_Pegawai
    ORDER BY ps.TanggalMasuk DESC, ps.ID_Penerimaan ASC
");
$penerimaanList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
$defaultTanggal = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Penerimaan Stok - Skema penjualan</title>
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
        .container { max-width: 1040px; margin: 0 auto; }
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
        <h1>Dashboard Penerimaan Stok</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Penerimaan_Stok</strong></p>
    </div>

    <nav class="navbar">
        <a href="penerimaan_stok.php" class="active">Penerimaan Stok</a>
        <a href="detail_penerimaan.php">Detail Penerimaan</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Data Penerimaan Stok</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="penerimaan_stok.php" class="form-grid">
            <div class="form-group">
                <label for="id_penerimaan">ID Penerimaan</label>
                <input id="id_penerimaan" type="text" name="id_penerimaan" maxlength="25" placeholder="Contoh: PNR01" required>
            </div>
            <div class="form-group">
                <label for="tanggal_masuk">Tanggal Masuk</label>
                <input id="tanggal_masuk" type="date" name="tanggal_masuk" value="<?= htmlspecialchars($defaultTanggal) ?>" required>
            </div>
            <div class="form-group">
                <label for="id_pegawai">Pegawai Penanggung Jawab</label>
                <select id="id_pegawai" name="id_pegawai" required>
                    <option value="">-- Pilih Pegawai --</option>
                    <?php foreach ($opsiPegawai as $pg): ?>
                        <option value="<?= htmlspecialchars($pg['id_pegawai']) ?>">
                            <?= htmlspecialchars($pg['namapegawai'] . ' (' . $pg['id_pegawai'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>Edit Penerimaan Stok (<?= htmlspecialchars($editData['id_penerimaan']) ?>)</h2>
        <form method="POST" action="penerimaan_stok.php" class="form-grid">
            <input type="hidden" name="id_penerimaan" value="<?= htmlspecialchars($editData['id_penerimaan']) ?>">
            <div class="form-group">
                <label for="edit_tanggal">Tanggal Masuk</label>
                <input id="edit_tanggal" type="date" name="tanggal_masuk"
                       value="<?= htmlspecialchars($editData['tanggalmasuk']) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_pegawai">Pegawai Penanggung Jawab</label>
                <select id="edit_pegawai" name="id_pegawai" required>
                    <?php foreach ($opsiPegawai as $pg): ?>
                        <?php $selected = ($pg['id_pegawai'] === $editData['id_pegawai']) ? 'selected' : ''; ?>
                        <option value="<?= htmlspecialchars($pg['id_pegawai']) ?>" <?= $selected ?>>
                            <?= htmlspecialchars($pg['namapegawai'] . ' (' . $pg['id_pegawai'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="penerimaan_stok.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Penerimaan Stok</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Penerimaan Stok</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Penerimaan</th>
                        <th>Tanggal Masuk</th>
                        <th>Pegawai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($penerimaanList)): ?>
                        <tr>
                            <td colspan="4">Belum ada data penerimaan stok.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($penerimaanList as $row): ?>
                            <?php
                            $tglFormatted = $row['tanggalmasuk'];
                            $dtObj = DateTime::createFromFormat('Y-m-d', $row['tanggalmasuk']);
                            if ($dtObj !== false) {
                                $tglFormatted = $dtObj->format('d/m/Y');
                            }
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['id_penerimaan']) ?></strong></td>
                                <td><?= htmlspecialchars($tglFormatted) ?></td>
                                <td>
                                    <?= htmlspecialchars($row['namapegawai']) ?>
                                    <span class="muted-sub">(<?= htmlspecialchars($row['id_pegawai']) ?> &bull; <?= htmlspecialchars($row['jabatan']) ?>)</span>
                                </td>
                                <td class="action-links">
                                    <a href="?edit=<?= urlencode($row['id_penerimaan']) ?>" class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete=<?= urlencode($row['id_penerimaan']) ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus penerimaan stok <?= htmlspecialchars($row['id_penerimaan']) ?>?');">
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