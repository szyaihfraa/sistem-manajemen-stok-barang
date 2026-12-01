<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

// 1. CREATE: Tambah relasi pemasok & barang
if (isset($_POST['submit'])) {
    $idPemasok     = filter_var($_POST['id_pemasok'] ?? '', FILTER_VALIDATE_INT);
    $kodeBarang    = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $hargaKhususRaw = trim($_POST['harga_khusus'] ?? '');
    $leadTimeHari  = filter_var($_POST['lead_time_hari'] ?? '', FILTER_VALIDATE_INT);

    $hargaKhususValid = true;
    $hargaKhusus = null;
    if ($hargaKhususRaw !== '') {
        $parsedHarga = filter_var($hargaKhususRaw, FILTER_VALIDATE_INT);
        if ($parsedHarga === false || $parsedHarga < 0) {
            $hargaKhususValid = false;
        } else {
            $hargaKhusus = $parsedHarga;
        }
    }

    if (
        $idPemasok !== false && $idPemasok > 0 &&
        $kodeBarang !== '' &&
        $hargaKhususValid &&
        $leadTimeHari !== false && $leadTimeHari > 0
    ) {
        try {
            $sql = "INSERT INTO Pemasok_Barang (ID_Pemasok, KodeBarang, HargaKhusus, LeadTimeHari)
                    VALUES (:id_pemasok, :kode_barang, :harga_khusus, :lead_time)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_pemasok', $idPemasok, PDO::PARAM_INT);
            $stmt->bindValue(':kode_barang', $kodeBarang, PDO::PARAM_STR);
            if ($hargaKhusus === null) {
                $stmt->bindValue(':harga_khusus', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':harga_khusus', $hargaKhusus, PDO::PARAM_INT);
            }
            $stmt->bindValue(':lead_time', $leadTimeHari, PDO::PARAM_INT);
            $stmt->execute();

            $pesan = "Relasi Pemasok #{$idPemasok} dengan barang {$kodeBarang} berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan data (pastikan kombinasi Pemasok & Barang belum terdaftar): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pilih Pemasok dan Barang, pastikan Harga Khusus >= 0 (atau kosong), dan Lead Time > 0.";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui HargaKhusus dan LeadTimeHari berdasarkan (ID_Pemasok, KodeBarang)
if (isset($_POST['update'])) {
    $idPemasok      = filter_var($_POST['id_pemasok'] ?? '', FILTER_VALIDATE_INT);
    $kodeBarang     = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $hargaKhususRaw = trim($_POST['harga_khusus'] ?? '');
    $leadTimeHari   = filter_var($_POST['lead_time_hari'] ?? '', FILTER_VALIDATE_INT);

    $hargaKhususValid = true;
    $hargaKhusus = null;
    if ($hargaKhususRaw !== '') {
        $parsedHarga = filter_var($hargaKhususRaw, FILTER_VALIDATE_INT);
        if ($parsedHarga === false || $parsedHarga < 0) {
            $hargaKhususValid = false;
        } else {
            $hargaKhusus = $parsedHarga;
        }
    }

    if (
        $idPemasok !== false && $idPemasok > 0 &&
        $kodeBarang !== '' &&
        $hargaKhususValid &&
        $leadTimeHari !== false && $leadTimeHari > 0
    ) {
        try {
            $sql = "UPDATE Pemasok_Barang
                    SET HargaKhusus = :harga_khusus, LeadTimeHari = :lead_time
                    WHERE ID_Pemasok = :id_pemasok AND KodeBarang = :kode_barang";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_pemasok', $idPemasok, PDO::PARAM_INT);
            $stmt->bindValue(':kode_barang', $kodeBarang, PDO::PARAM_STR);
            if ($hargaKhusus === null) {
                $stmt->bindValue(':harga_khusus', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':harga_khusus', $hargaKhusus, PDO::PARAM_INT);
            }
            $stmt->bindValue(':lead_time', $leadTimeHari, PDO::PARAM_INT);
            $stmt->execute();

            $pesan = "Data Pemasok #{$idPemasok} untuk barang {$kodeBarang} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui data: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pastikan Harga Khusus >= 0 (atau kosong) dan Lead Time > 0.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus data berdasarkan (ID_Pemasok, KodeBarang)
if (isset($_GET['delete_id'], $_GET['delete_kode'])) {
    $idDelete   = filter_var($_GET['delete_id'], FILTER_VALIDATE_INT);
    $kodeDelete = strtoupper(trim($_GET['delete_kode']));

    if ($idDelete !== false && $idDelete > 0 && $kodeDelete !== '') {
        try {
            $sql = "DELETE FROM Pemasok_Barang
                    WHERE ID_Pemasok = :id_pemasok AND KodeBarang = :kode_barang";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_pemasok'  => $idDelete,
                ':kode_barang' => $kodeDelete,
            ]);

            $pesan = "Data Pemasok #{$idDelete} untuk barang {$kodeDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus data: " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT berdasarkan (edit_id, edit_kode)
$editData = null;
if (isset($_GET['edit_id'], $_GET['edit_kode'])) {
    $idEdit   = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    $kodeEdit = strtoupper(trim($_GET['edit_kode']));

    if ($idEdit !== false && $idEdit > 0 && $kodeEdit !== '') {
        $sql = "SELECT pb.ID_Pemasok, p.NamaPemasok, pb.KodeBarang, b.NamaBarang,
                       pb.HargaKhusus, pb.LeadTimeHari
                FROM Pemasok_Barang pb
                JOIN Pemasok p ON pb.ID_Pemasok = p.ID_Pemasok
                JOIN Barang b ON pb.KodeBarang = b.KodeBarang
                WHERE pb.ID_Pemasok = :id_pemasok AND pb.KodeBarang = :kode_barang";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_pemasok'  => $idEdit,
            ':kode_barang' => $kodeEdit,
        ]);
        $editData = $stmt->fetch();
    }
}

// 5. AMBIL OPSI PEMASOK DAN BARANG untuk dropdown
$opsiPemasok = $pdo->query("SELECT ID_Pemasok, NamaPemasok FROM Pemasok ORDER BY NamaPemasok ASC")->fetchAll();
$opsiBarang  = $pdo->query("SELECT KodeBarang, NamaBarang FROM Barang ORDER BY KodeBarang ASC")->fetchAll();

// 6. READ: Gabungkan Pemasok_Barang dengan Pemasok dan Barang
$stmtList = $pdo->query("
    SELECT pb.ID_Pemasok, p.NamaPemasok, pb.KodeBarang, b.NamaBarang,
           b.HargaBeli, pb.HargaKhusus, pb.LeadTimeHari
    FROM Pemasok_Barang pb
    JOIN Pemasok p ON pb.ID_Pemasok = p.ID_Pemasok
    JOIN Barang b ON pb.KodeBarang = b.KodeBarang
    ORDER BY p.NamaPemasok ASC, pb.KodeBarang ASC
");
$pemasokBarangList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Pemasok Barang - Skema penjualan</title>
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .form-group { display: flex; flex-direction: column; gap: 4px; }
        .form-group label { font-size: 0.85rem; font-weight: 600; color: #374151; }
        select, input[type="number"] {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            background: #fff;
        }
        select:focus, input:focus {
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
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .muted-text { color: var(--muted); font-style: italic; }
        .badge-lt {
            display: inline-block;
            background: #eff6ff;
            color: var(--primary);
            font-size: 0.82rem;
            font-weight: 700;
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
        <h1>Dashboard Pemasok Barang</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Pemasok_Barang</strong></p>
    </div>

    <nav class="navbar">
        <a href="pemasok.php">Pemasok</a>
        <a href="pemasok_barang.php" class="active">Pemasok Barang</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Pemasok Barang</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="pemasok_barang.php" class="form-grid">
            <div class="form-group">
                <label for="id_pemasok">Pemasok</label>
                <select id="id_pemasok" name="id_pemasok" required>
                    <option value="">-- Pilih Pemasok --</option>
                    <?php foreach ($opsiPemasok as $p): ?>
                        <option value="<?= (int) $p['id_pemasok'] ?>">
                            <?= htmlspecialchars($p['namapemasok'] . ' (#' . (int) $p['id_pemasok'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="kode_barang">Barang</label>
                <select id="kode_barang" name="kode_barang" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($opsiBarang as $b): ?>
                        <option value="<?= htmlspecialchars($b['kodebarang']) ?>">
                            <?= htmlspecialchars($b['kodebarang'] . ' - ' . $b['namabarang']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="harga_khusus">Harga Khusus (Opsional)</label>
                <input id="harga_khusus" type="number" name="harga_khusus" min="0" placeholder="Kosongkan jika sama">
            </div>
            <div class="form-group">
                <label for="lead_time_hari">Lead Time (Hari)</label>
                <input id="lead_time_hari" type="number" name="lead_time_hari" min="1" placeholder="Contoh: 3" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>
            Edit Pemasok Barang
            (<?= htmlspecialchars($editData['namapemasok']) ?> &bull; <?= htmlspecialchars($editData['kodebarang']) ?>)
        </h2>
        <form method="POST" action="pemasok_barang.php" class="form-grid">
            <input type="hidden" name="id_pemasok" value="<?= (int) $editData['id_pemasok'] ?>">
            <input type="hidden" name="kode_barang" value="<?= htmlspecialchars($editData['kodebarang']) ?>">
            <div class="form-group">
                <label for="edit_harga_khusus">Harga Khusus (Opsional)</label>
                <input id="edit_harga_khusus" type="number" name="harga_khusus" min="0"
                       value="<?= $editData['hargakhusus'] !== null ? (int) $editData['hargakhusus'] : '' ?>"
                       placeholder="Kosongkan jika sama">
            </div>
            <div class="form-group">
                <label for="edit_lead_time">Lead Time (Hari)</label>
                <input id="edit_lead_time" type="number" name="lead_time_hari" min="1"
                       value="<?= (int) $editData['leadtimehari'] ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="pemasok_barang.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Pemasok Barang</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Pemasok Barang</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pemasok</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th class="num">Harga Beli</th>
                        <th class="num">Harga Khusus</th>
                        <th>Lead Time</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pemasokBarangList)): ?>
                        <tr>
                            <td colspan="7">Belum ada data pemasok barang.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pemasokBarangList as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['namapemasok']) ?></strong></td>
                                <td><?= htmlspecialchars($row['kodebarang']) ?></td>
                                <td><?= htmlspecialchars($row['namabarang']) ?></td>
                                <td class="num">Rp <?= number_format((int) $row['hargabeli'], 0, ',', '.') ?></td>
                                <td class="num">
                                    <?php if ($row['hargakhusus'] !== null): ?>
                                        Rp <?= number_format((int) $row['hargakhusus'], 0, ',', '.') ?>
                                    <?php else: ?>
                                        <span class="muted-text">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge-lt"><?= (int) $row['leadtimehari'] ?> hari</span></td>
                                <td class="action-links">
                                    <a href="?edit_id=<?= (int) $row['id_pemasok'] ?>&amp;edit_kode=<?= urlencode($row['kodebarang']) ?>"
                                       class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete_id=<?= (int) $row['id_pemasok'] ?>&amp;delete_kode=<?= urlencode($row['kodebarang']) ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus <?= htmlspecialchars($row['kodebarang']) ?> dari pemasok <?= htmlspecialchars($row['namapemasok']) ?>?');">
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