<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

// 1. CREATE: Tambah data pemasok (ID_Pemasok otomatis dari IDENTITY)
if (isset($_POST['submit'])) {
    $namaPemasok = trim($_POST['nama_pemasok'] ?? '');
    $noTelepon   = trim($_POST['no_telepon'] ?? '');

    if (
        $namaPemasok !== '' && mb_strlen($namaPemasok) <= 50 &&
        $noTelepon !== '' && mb_strlen($noTelepon) <= 25
    ) {
        try {
            $sql = "INSERT INTO Pemasok (NamaPemasok, NoTelepon)
                    VALUES (:nama, :telp)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nama' => $namaPemasok,
                ':telp' => $noTelepon,
            ]);

            $pesan = "Pemasok \"{$namaPemasok}\" berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan pemasok (pastikan nomor telepon belum terdaftar): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Isi Nama Pemasok (maks. 50 karakter) dan No. Telepon (maks. 25 karakter).";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui data pemasok berdasarkan ID_Pemasok
if (isset($_POST['update'])) {
    $idPemasok   = filter_var($_POST['id_pemasok'] ?? '', FILTER_VALIDATE_INT);
    $namaPemasok = trim($_POST['nama_pemasok'] ?? '');
    $noTelepon   = trim($_POST['no_telepon'] ?? '');

    if (
        $idPemasok !== false && $idPemasok > 0 &&
        $namaPemasok !== '' && mb_strlen($namaPemasok) <= 50 &&
        $noTelepon !== '' && mb_strlen($noTelepon) <= 25
    ) {
        try {
            $sql = "UPDATE Pemasok
                    SET NamaPemasok = :nama, NoTelepon = :telp
                    WHERE ID_Pemasok = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nama' => $namaPemasok,
                ':telp' => $noTelepon,
                ':id'   => $idPemasok,
            ]);

            $pesan = "Data pemasok ID #{$idPemasok} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui pemasok (pastikan nomor telepon unik): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Periksa kembali Nama Pemasok dan No. Telepon.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus data pemasok berdasarkan ID_Pemasok
if (isset($_GET['delete'])) {
    $idDelete = filter_var($_GET['delete'], FILTER_VALIDATE_INT);

    if ($idDelete !== false && $idDelete > 0) {
        try {
            $sql = "DELETE FROM Pemasok WHERE ID_Pemasok = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $idDelete]);

            $pesan = "Pemasok ID #{$idDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus pemasok (mungkin masih digunakan pada tabel lain): " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT
$editData = null;
if (isset($_GET['edit'])) {
    $idEdit = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($idEdit !== false && $idEdit > 0) {
        $sql = "SELECT ID_Pemasok, NamaPemasok, NoTelepon
                FROM Pemasok
                WHERE ID_Pemasok = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idEdit]);
        $editData = $stmt->fetch();
    }
}

// 5. READ: Ambil daftar seluruh pemasok
$stmtList = $pdo->query("
    SELECT ID_Pemasok, NamaPemasok, NoTelepon
    FROM Pemasok
    ORDER BY ID_Pemasok ASC
");
$pemasokList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Pemasok - Skema penjualan</title>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        <h1>Dashboard Pemasok</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Pemasok</strong></p>
    </div>

    <nav class="navbar">
        <a href="pemasok.php" class="active">Pemasok</a>
        <a href="pemasok_barang.php">Pemasok Barang</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Data Pemasok</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="pemasok.php" class="form-grid">
            <div class="form-group">
                <label for="nama_pemasok">Nama Pemasok</label>
                <input id="nama_pemasok" type="text" name="nama_pemasok" maxlength="50" placeholder="PT Sumber Makmur" required>
            </div>
            <div class="form-group">
                <label for="no_telepon">No. Telepon</label>
                <input id="no_telepon" type="text" name="no_telepon" maxlength="25" placeholder="081234567890" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>Edit Data Pemasok (#<?= (int) $editData['id_pemasok'] ?>)</h2>
        <form method="POST" action="pemasok.php" class="form-grid">
            <input type="hidden" name="id_pemasok" value="<?= (int) $editData['id_pemasok'] ?>">
            <div class="form-group">
                <label for="edit_nama">Nama Pemasok</label>
                <input id="edit_nama" type="text" name="nama_pemasok" maxlength="50" value="<?= htmlspecialchars($editData['namapemasok']) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_telp">No. Telepon</label>
                <input id="edit_telp" type="text" name="no_telepon" maxlength="25" value="<?= htmlspecialchars($editData['notelepon']) ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="pemasok.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Pemasok</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Pemasok</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Pemasok</th>
                        <th>No. Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pemasokList)): ?>
                        <tr>
                            <td colspan="4">Belum ada data pemasok.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pemasokList as $row): ?>
                            <tr>
                                <td><strong>#<?= (int) $row['id_pemasok'] ?></strong></td>
                                <td><?= htmlspecialchars($row['namapemasok']) ?></td>
                                <td><?= htmlspecialchars($row['notelepon']) ?></td>
                                <td class="action-links">
                                    <a href="?edit=<?= (int) $row['id_pemasok'] ?>" class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete=<?= (int) $row['id_pemasok'] ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus pemasok <?= htmlspecialchars($row['namapemasok']) ?>?');">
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