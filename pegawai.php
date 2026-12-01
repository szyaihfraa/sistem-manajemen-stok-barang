<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

// 1. CREATE: Tambah data pegawai
if (isset($_POST['submit'])) {
    $idPegawai   = strtoupper(trim($_POST['id_pegawai'] ?? ''));
    $namaPegawai = trim($_POST['nama_pegawai'] ?? '');
    $jabatan     = trim($_POST['jabatan'] ?? '');

    if (
        $idPegawai !== '' && mb_strlen($idPegawai) <= 20 &&
        $namaPegawai !== '' && mb_strlen($namaPegawai) <= 100 &&
        $jabatan !== '' && mb_strlen($jabatan) <= 30
    ) {
        try {
            $sql = "INSERT INTO Pegawai (ID_Pegawai, NamaPegawai, Jabatan)
                    VALUES (:id, :nama, :jabatan)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id'      => $idPegawai,
                ':nama'    => $namaPegawai,
                ':jabatan' => $jabatan,
            ]);

            $pesan = "Pegawai {$idPegawai} ({$namaPegawai}) berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan pegawai (pastikan ID Pegawai belum terdaftar): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Isi ID Pegawai (maks. 20), Nama Pegawai (maks. 100), dan Jabatan (maks. 30 karakter).";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui data pegawai berdasarkan ID_Pegawai
if (isset($_POST['update'])) {
    $idPegawai   = strtoupper(trim($_POST['id_pegawai'] ?? ''));
    $namaPegawai = trim($_POST['nama_pegawai'] ?? '');
    $jabatan     = trim($_POST['jabatan'] ?? '');

    if (
        $idPegawai !== '' && mb_strlen($idPegawai) <= 20 &&
        $namaPegawai !== '' && mb_strlen($namaPegawai) <= 100 &&
        $jabatan !== '' && mb_strlen($jabatan) <= 30
    ) {
        try {
            $sql = "UPDATE Pegawai
                    SET NamaPegawai = :nama, Jabatan = :jabatan
                    WHERE ID_Pegawai = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nama'    => $namaPegawai,
                ':jabatan' => $jabatan,
                ':id'      => $idPegawai,
            ]);

            $pesan = "Data pegawai {$idPegawai} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui data pegawai: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Periksa kembali Nama Pegawai dan Jabatan.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus data pegawai berdasarkan ID_Pegawai
if (isset($_GET['delete'])) {
    $idDelete = strtoupper(trim($_GET['delete']));

    if ($idDelete !== '') {
        try {
            $sql = "DELETE FROM Pegawai WHERE ID_Pegawai = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $idDelete]);

            $pesan = "Pegawai {$idDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus pegawai (mungkin masih digunakan pada tabel transaksi): " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT
$editData = null;
if (isset($_GET['edit'])) {
    $idEdit = strtoupper(trim($_GET['edit']));

    if ($idEdit !== '') {
        $sql = "SELECT ID_Pegawai, NamaPegawai, Jabatan
                FROM Pegawai
                WHERE ID_Pegawai = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idEdit]);
        $editData = $stmt->fetch();
    }
}

// 5. READ: Ambil daftar seluruh pegawai
$stmtList = $pdo->query("
    SELECT ID_Pegawai, NamaPegawai, Jabatan
    FROM Pegawai
    ORDER BY ID_Pegawai ASC
");
$pegawaiList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Pegawai - Skema penjualan</title>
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
        .container { max-width: 980px; margin: 0 auto; }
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
        input[type="text"] {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            background: #fff;
        }
        input:focus {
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
        .badge-jabatan {
            display: inline-block;
            background: #eff6ff;
            color: var(--primary);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 999px;
        }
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
        <h1>Dashboard Pegawai</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Pegawai</strong></p>
    </div>

    <nav class="navbar">
        <a href="pegawai.php" class="active">Pegawai</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Data Pegawai</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="pegawai.php" class="form-grid">
            <div class="form-group">
                <label for="id_pegawai">ID Pegawai</label>
                <input id="id_pegawai" type="text" name="id_pegawai" maxlength="20" placeholder="Contoh: PEG01" required>
            </div>
            <div class="form-group">
                <label for="nama_pegawai">Nama Pegawai</label>
                <input id="nama_pegawai" type="text" name="nama_pegawai" maxlength="100" placeholder="Nama lengkap pegawai" required>
            </div>
            <div class="form-group">
                <label for="jabatan">Jabatan</label>
                <input id="jabatan" type="text" name="jabatan" maxlength="30" placeholder="Contoh: Kasir / Admin Gudang" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>Edit Data Pegawai (<?= htmlspecialchars($editData['id_pegawai']) ?>)</h2>
        <form method="POST" action="pegawai.php" class="form-grid">
            <input type="hidden" name="id_pegawai" value="<?= htmlspecialchars($editData['id_pegawai']) ?>">
            <div class="form-group">
                <label for="edit_nama">Nama Pegawai</label>
                <input id="edit_nama" type="text" name="nama_pegawai" maxlength="100"
                       value="<?= htmlspecialchars($editData['namapegawai']) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_jabatan">Jabatan</label>
                <input id="edit_jabatan" type="text" name="jabatan" maxlength="30"
                       value="<?= htmlspecialchars($editData['jabatan']) ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="pegawai.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Pegawai</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Pegawai</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Pegawai</th>
                        <th>Nama Pegawai</th>
                        <th>Jabatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pegawaiList)): ?>
                        <tr>
                            <td colspan="4">Belum ada data pegawai.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pegawaiList as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['id_pegawai']) ?></strong></td>
                                <td><?= htmlspecialchars($row['namapegawai']) ?></td>
                                <td><span class="badge-jabatan"><?= htmlspecialchars($row['jabatan']) ?></span></td>
                                <td class="action-links">
                                    <a href="?edit=<?= urlencode($row['id_pegawai']) ?>" class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete=<?= urlencode($row['id_pegawai']) ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus pegawai <?= htmlspecialchars($row['id_pegawai']) ?>?');">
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