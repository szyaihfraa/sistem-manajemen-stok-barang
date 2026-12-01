<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

// 1. CREATE: Proses tambah data barang baru
if (isset($_POST['submit'])) {
    $kodeBarang = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $namaBarang = trim($_POST['nama_barang'] ?? '');
    $hargaBeli  = filter_var($_POST['harga_beli'] ?? '', FILTER_VALIDATE_INT);
    $hargaJual  = filter_var($_POST['harga_jual'] ?? '', FILTER_VALIDATE_INT);
    $totalStok  = filter_var($_POST['total_stok'] ?? '', FILTER_VALIDATE_INT);

    if (
        $kodeBarang !== '' &&
        $namaBarang !== '' &&
        $hargaBeli !== false && $hargaBeli > 0 &&
        $hargaJual !== false && $hargaJual > 0 &&
        $totalStok !== false && $totalStok >= 0
    ) {
        try {
            $sql = "INSERT INTO Barang (KodeBarang, NamaBarang, HargaBeli, HargaJual, TotalStok)
                    VALUES (:kode, :nama, :beli, :jual, :stok)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':kode' => $kodeBarang,
                ':nama' => $namaBarang,
                ':beli' => $hargaBeli,
                ':jual' => $hargaJual,
                ':stok' => $totalStok,
            ]);

            $pesan = "Data barang {$kodeBarang} berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan data: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pastikan semua kolom terisi, Harga Beli > 0, Harga Jual > 0, dan Total Stok >= 0.";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Proses perbarui data barang
if (isset($_POST['update'])) {
    $kodeBarang = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $namaBarang = trim($_POST['nama_barang'] ?? '');
    $hargaBeli  = filter_var($_POST['harga_beli'] ?? '', FILTER_VALIDATE_INT);
    $hargaJual  = filter_var($_POST['harga_jual'] ?? '', FILTER_VALIDATE_INT);
    $totalStok  = filter_var($_POST['total_stok'] ?? '', FILTER_VALIDATE_INT);

    if (
        $kodeBarang !== '' &&
        $namaBarang !== '' &&
        $hargaBeli !== false && $hargaBeli > 0 &&
        $hargaJual !== false && $hargaJual > 0 &&
        $totalStok !== false && $totalStok >= 0
    ) {
        try {
            $sql = "UPDATE Barang
                    SET NamaBarang = :nama,
                        HargaBeli  = :beli,
                        HargaJual  = :jual,
                        TotalStok  = :stok
                    WHERE KodeBarang = :kode";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nama' => $namaBarang,
                ':beli' => $hargaBeli,
                ':jual' => $hargaJual,
                ':stok' => $totalStok,
                ':kode' => $kodeBarang,
            ]);

            $pesan = "Data barang {$kodeBarang} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui data: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pastikan Harga Beli > 0, Harga Jual > 0, dan Total Stok >= 0.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Proses hapus data barang berdasarkan KodeBarang
if (isset($_GET['delete'])) {
    $kodeDelete = trim($_GET['delete']);

    if ($kodeDelete !== '') {
        try {
            $sql = "DELETE FROM Barang WHERE KodeBarang = :kode";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':kode' => $kodeDelete]);

            $pesan = "Data barang dengan kode {$kodeDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            // Biasanya gagal jika KodeBarang masih direferensikan tabel lain (foreign key)
            $pesan = "Gagal menghapus data: " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT: Jika parameter ?edit=KODE ada di URL
$editData = null;
if (isset($_GET['edit'])) {
    $kodeEdit = trim($_GET['edit']);

    if ($kodeEdit !== '') {
        $sql = "SELECT KodeBarang, NamaBarang, HargaBeli, HargaJual, TotalStok
                FROM Barang
                WHERE KodeBarang = :kode";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':kode' => $kodeEdit]);
        $editData = $stmt->fetch();
    }
}

// 5. READ: Ambil seluruh daftar barang
$stmtList = $pdo->query("SELECT KodeBarang, NamaBarang, HargaBeli, HargaJual, TotalStok FROM Barang ORDER BY KodeBarang ASC");
$barangList = $stmtList->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Barang - Skema penjualan</title>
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

        * {
            box-sizing: border-box;
        }

        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 32px 16px;
            line-height: 1.5;
        }

        .container {
            max-width: 980px;
            margin: 0 auto;
        }

        .page-header {
            text-align: center;
            margin-bottom: 18px;
        }

        .page-header h1 {
            margin: 0 0 6px;
            font-size: 1.75rem;
        }

        .page-header p {
            margin: 0;
            color: var(--muted);
            font-size: 0.95rem;
        }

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

        .navbar a:hover {
            color: var(--text);
            background: #f9fafb;
        }

        .navbar a.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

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

        .card-header h2,
        .card h2 {
            margin: 0;
            font-size: 1.15rem;
        }

        .card > h2 {
            margin-bottom: 16px;
        }

        .form-hidden {
            display: none;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .form-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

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

        button:hover {
            background: var(--primary-hover);
        }

        .btn-secondary {
            background: #eff6ff;
            color: var(--primary);
            border: 1px solid #bfdbfe;
        }

        .btn-secondary:hover {
            background: #dbeafe;
        }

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

        .btn-cancel:hover {
            color: var(--text);
            background: none;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-weight: 500;
        }

        .alert-success {
            background: var(--success-bg);
            color: var(--success-text);
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: var(--error-bg);
            color: var(--error-text);
            border: 1px solid #fecaca;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 11px 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 0.92rem;
        }

        th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .badge-empty {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .action-links a {
            text-decoration: none;
            font-weight: 600;
            font-size: 0.88rem;
        }

        .link-edit {
            color: var(--primary);
        }

        .link-delete {
            color: var(--danger);
        }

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
<?php $bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit'])); ?>
<div class="container">
    <div class="page-header">
        <h1>Dashboard Data Barang</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Barang</strong></p>
    </div>

    <nav class="navbar">
    <a href="barang.php" class="active">Data Barang</a>
    <a href="barang_toko.php">Barang Toko</a>
    <a href="barang_gudang.php">Barang Gudang</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Data Barang</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="barang.php" class="form-grid">
            <div class="form-group">
                <label for="kode_barang">Kode Barang</label>
                <input id="kode_barang" type="text" name="kode_barang" placeholder="BRG04" maxlength="20" required>
            </div>
            <div class="form-group">
                <label for="nama_barang">Nama Barang</label>
                <input id="nama_barang" type="text" name="nama_barang" placeholder="Nama barang" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="harga_beli">Harga Beli</label>
                <input id="harga_beli" type="number" name="harga_beli" placeholder="10000" min="1" required>
            </div>
            <div class="form-group">
                <label for="harga_jual">Harga Jual</label>
                <input id="harga_jual" type="number" name="harga_jual" placeholder="12500" min="1" required>
            </div>
            <div class="form-group">
                <label for="total_stok">Total Stok</label>
                <input id="total_stok" type="number" name="total_stok" min="0" value="0" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>Edit Data Barang (<?= htmlspecialchars($editData['kodebarang']) ?>)</h2>
        <form method="POST" action="barang.php" class="form-grid">
            <input type="hidden" name="kode_barang" value="<?= htmlspecialchars($editData['kodebarang']) ?>">
            <div class="form-group">
                <label for="edit_nama">Nama Barang</label>
                <input id="edit_nama" type="text" name="nama_barang" value="<?= htmlspecialchars($editData['namabarang']) ?>" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="edit_beli">Harga Beli</label>
                <input id="edit_beli" type="number" name="harga_beli" value="<?= (int) $editData['hargabeli'] ?>" min="1" required>
            </div>
            <div class="form-group">
                <label for="edit_jual">Harga Jual</label>
                <input id="edit_jual" type="number" name="harga_jual" value="<?= (int) $editData['hargajual'] ?>" min="1" required>
            </div>
            <div class="form-group">
                <label for="edit_stok">Total Stok</label>
                <input id="edit_stok" type="number" name="total_stok" value="<?= (int) $editData['totalstok'] ?>" min="0" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="barang.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Barang</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Data Barang</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th class="num">Harga Beli</th>
                        <th class="num">Harga Jual</th>
                        <th class="num">Total Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($barangList)): ?>
                        <tr>
                            <td colspan="6">Belum ada data barang.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($barangList as $row): ?>
                            <?php $stok = (int) $row['totalstok']; ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['kodebarang']) ?></strong></td>
                                <td><?= htmlspecialchars($row['namabarang']) ?></td>
                                <td class="num">Rp <?= number_format((int) $row['hargabeli'], 0, ',', '.') ?></td>
                                <td class="num">Rp <?= number_format((int) $row['hargajual'], 0, ',', '.') ?></td>
                                <td class="num">
                                    <?php if ($stok === 0): ?>
                                        <span class="badge-empty">0 (Habis)</span>
                                    <?php else: ?>
                                        <?= $stok ?>
                                    <?php endif; ?>
                                </td>
                                <td class="action-links">
                                    <a href="?edit=<?= urlencode($row['kodebarang']) ?>" class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete=<?= urlencode($row['kodebarang']) ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus barang <?= htmlspecialchars($row['kodebarang']) ?>?');">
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

    if (!card.classList.contains('form-hidden')) {
        const firstInput = document.getElementById('kode_barang');
        if (firstInput) firstInput.focus();
    }
}
</script>
</body>
</html>