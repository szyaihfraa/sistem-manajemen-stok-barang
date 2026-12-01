<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

// 1. CREATE: Tambah item detail penerimaan stok
if (isset($_POST['submit'])) {
    $idPenerimaan = strtoupper(trim($_POST['id_penerimaan'] ?? ''));
    $nomorItem    = filter_var($_POST['nomor_item'] ?? '', FILTER_VALIDATE_INT);
    $jumlahMasuk  = filter_var($_POST['jumlah_masuk'] ?? '', FILTER_VALIDATE_INT);
    $kodeBarang   = strtoupper(trim($_POST['kode_barang'] ?? ''));

    if (
        $idPenerimaan !== '' && mb_strlen($idPenerimaan) <= 25 &&
        $nomorItem !== false && $nomorItem > 0 &&
        $jumlahMasuk !== false && $jumlahMasuk > 0 &&
        $kodeBarang !== '' && mb_strlen($kodeBarang) <= 20
    ) {
        try {
            $sql = "INSERT INTO Detail_Penerimaan (ID_Penerimaan, NomorItem, JumlahMasuk, KodeBarang)
                    VALUES (:id_terima, :no_item, :jml_masuk, :kode_barang)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_terima'   => $idPenerimaan,
                ':no_item'     => $nomorItem,
                ':jml_masuk'   => $jumlahMasuk,
                ':kode_barang' => $kodeBarang,
            ]);

            $pesan = "Detail item #{$nomorItem} pada penerimaan {$idPenerimaan} ({$kodeBarang}) berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan detail penerimaan (pastikan Nomor Item belum ada pada ID Penerimaan tersebut): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pilih ID Penerimaan & Barang, serta pastikan Nomor Item > 0 dan Jumlah Masuk > 0.";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui JumlahMasuk dan KodeBarang berdasarkan (ID_Penerimaan, NomorItem)
if (isset($_POST['update'])) {
    $idPenerimaan = strtoupper(trim($_POST['id_penerimaan'] ?? ''));
    $nomorItem    = filter_var($_POST['nomor_item'] ?? '', FILTER_VALIDATE_INT);
    $jumlahMasuk  = filter_var($_POST['jumlah_masuk'] ?? '', FILTER_VALIDATE_INT);
    $kodeBarang   = strtoupper(trim($_POST['kode_barang'] ?? ''));

    if (
        $idPenerimaan !== '' && mb_strlen($idPenerimaan) <= 25 &&
        $nomorItem !== false && $nomorItem > 0 &&
        $jumlahMasuk !== false && $jumlahMasuk > 0 &&
        $kodeBarang !== '' && mb_strlen($kodeBarang) <= 20
    ) {
        try {
            $sql = "UPDATE Detail_Penerimaan
                    SET JumlahMasuk = :jml_masuk, KodeBarang = :kode_barang
                    WHERE ID_Penerimaan = :id_terima AND NomorItem = :no_item";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':jml_masuk'   => $jumlahMasuk,
                ':kode_barang' => $kodeBarang,
                ':id_terima'   => $idPenerimaan,
                ':no_item'     => $nomorItem,
            ]);

            $pesan = "Detail item #{$nomorItem} pada penerimaan {$idPenerimaan} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui detail penerimaan: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pilih Barang dan pastikan Jumlah Masuk > 0.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus item berdasarkan (ID_Penerimaan, NomorItem)
if (isset($_GET['delete_id'], $_GET['delete_item'])) {
    $idDelete   = strtoupper(trim($_GET['delete_id']));
    $itemDelete = filter_var($_GET['delete_item'], FILTER_VALIDATE_INT);

    if ($idDelete !== '' && $itemDelete !== false && $itemDelete > 0) {
        try {
            $sql = "DELETE FROM Detail_Penerimaan
                    WHERE ID_Penerimaan = :id_terima AND NomorItem = :no_item";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_terima' => $idDelete,
                ':no_item'   => $itemDelete,
            ]);

            $pesan = "Detail item #{$itemDelete} pada penerimaan {$idDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus detail penerimaan: " . $e->getMessage();
            $tipePesan = 'error';
        }
    }
}

// 4. AMBIL DATA EDIT berdasarkan (edit_id, edit_item)
$editData = null;
if (isset($_GET['edit_id'], $_GET['edit_item'])) {
    $idEdit   = strtoupper(trim($_GET['edit_id']));
    $itemEdit = filter_var($_GET['edit_item'], FILTER_VALIDATE_INT);

    if ($idEdit !== '' && $itemEdit !== false && $itemEdit > 0) {
        $sql = "SELECT dp.ID_Penerimaan, dp.NomorItem, dp.JumlahMasuk, dp.KodeBarang,
                       b.NamaBarang, ps.TanggalMasuk
                FROM Detail_Penerimaan dp
                JOIN Barang b ON dp.KodeBarang = b.KodeBarang
                JOIN Penerimaan_Stok ps ON dp.ID_Penerimaan = ps.ID_Penerimaan
                WHERE dp.ID_Penerimaan = :id_terima AND dp.NomorItem = :no_item";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_terima' => $idEdit,
            ':no_item'   => $itemEdit,
        ]);
        $editData = $stmt->fetch();
    }
}

// 5. AMBIL OPSI PENERIMAAN STOK DAN BARANG untuk dropdown
$opsiPenerimaan = $pdo->query("
    SELECT ID_Penerimaan, TanggalMasuk
    FROM Penerimaan_Stok
    ORDER BY TanggalMasuk DESC, ID_Penerimaan ASC
")->fetchAll();

$opsiBarang = $pdo->query("
    SELECT KodeBarang, NamaBarang
    FROM Barang
    ORDER BY KodeBarang ASC
")->fetchAll();

// 6. READ: Gabungkan Detail_Penerimaan dengan Penerimaan_Stok dan Barang
$stmtList = $pdo->query("
    SELECT dp.ID_Penerimaan, ps.TanggalMasuk, dp.NomorItem,
           dp.KodeBarang, b.NamaBarang, dp.JumlahMasuk
    FROM Detail_Penerimaan dp
    JOIN Penerimaan_Stok ps ON dp.ID_Penerimaan = ps.ID_Penerimaan
    JOIN Barang b ON dp.KodeBarang = b.KodeBarang
    ORDER BY dp.ID_Penerimaan ASC, dp.NomorItem ASC
");
$detailList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Detail Penerimaan - Skema penjualan</title>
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
        .container { max-width: 1080px; margin: 0 auto; }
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
        input[type="number"], select {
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
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .badge-item {
            display: inline-block;
            background: #eff6ff;
            color: var(--primary);
            font-size: 0.82rem;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 999px;
        }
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
        <h1>Dashboard Detail Penerimaan</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Detail_Penerimaan</strong></p>
    </div>

    <nav class="navbar">
        <a href="penerimaan_stok.php">Penerimaan Stok</a>
        <a href="detail_penerimaan.php" class="active">Detail Penerimaan</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Detail Penerimaan</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="detail_penerimaan.php" class="form-grid">
            <div class="form-group">
                <label for="id_penerimaan">ID Penerimaan</label>
                <select id="id_penerimaan" name="id_penerimaan" required>
                    <option value="">-- Pilih Penerimaan --</option>
                    <?php foreach ($opsiPenerimaan as $pnr): ?>
                        <option value="<?= htmlspecialchars($pnr['id_penerimaan']) ?>">
                            <?= htmlspecialchars($pnr['id_penerimaan'] . ' (' . $pnr['tanggalmasuk'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="nomor_item">Nomor Item</label>
                <input id="nomor_item" type="number" name="nomor_item" min="1" placeholder="Contoh: 1" required>
            </div>
            <div class="form-group">
                <label for="kode_barang">Barang</label>
                <select id="kode_barang" name="kode_barang" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($opsiBarang as $brg): ?>
                        <option value="<?= htmlspecialchars($brg['kodebarang']) ?>">
                            <?= htmlspecialchars($brg['kodebarang'] . ' - ' . $brg['namabarang']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="jumlah_masuk">Jumlah Masuk</label>
                <input id="jumlah_masuk" type="number" name="jumlah_masuk" min="1" placeholder="Contoh: 20" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>
            Edit Detail Penerimaan
            (<?= htmlspecialchars($editData['id_penerimaan']) ?> &bull; Item #<?= (int) $editData['nomoritem'] ?>)
        </h2>
        <form method="POST" action="detail_penerimaan.php" class="form-grid">
            <input type="hidden" name="id_penerimaan" value="<?= htmlspecialchars($editData['id_penerimaan']) ?>">
            <input type="hidden" name="nomor_item" value="<?= (int) $editData['nomoritem'] ?>">
            <div class="form-group">
                <label for="edit_kode_barang">Barang</label>
                <select id="edit_kode_barang" name="kode_barang" required>
                    <?php foreach ($opsiBarang as $brg): ?>
                        <?php $selected = ($brg['kodebarang'] === $editData['kodebarang']) ? 'selected' : ''; ?>
                        <option value="<?= htmlspecialchars($brg['kodebarang']) ?>" <?= $selected ?>>
                            <?= htmlspecialchars($brg['kodebarang'] . ' - ' . $brg['namabarang']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="edit_jumlah_masuk">Jumlah Masuk</label>
                <input id="edit_jumlah_masuk" type="number" name="jumlah_masuk" min="1"
                       value="<?= (int) $editData['jumlahmasuk'] ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="detail_penerimaan.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Detail Penerimaan</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Detail Penerimaan</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Penerimaan</th>
                        <th>No. Item</th>
                        <th>Barang</th>
                        <th class="num">Jumlah Masuk</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($detailList)): ?>
                        <tr>
                            <td colspan="5">Belum ada data detail penerimaan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($detailList as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($row['id_penerimaan']) ?></strong>
                                    <div class="muted-sub"><?= htmlspecialchars($row['tanggalmasuk']) ?></div>
                                </td>
                                <td><span class="badge-item">#<?= (int) $row['nomoritem'] ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['kodebarang']) ?></strong>
                                    &mdash; <?= htmlspecialchars($row['namabarang']) ?>
                                </td>
                                <td class="num"><?= (int) $row['jumlahmasuk'] ?></td>
                                <td class="action-links">
                                    <a href="?edit_id=<?= urlencode($row['id_penerimaan']) ?>&amp;edit_item=<?= (int) $row['nomoritem'] ?>"
                                       class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete_id=<?= urlencode($row['id_penerimaan']) ?>&amp;delete_item=<?= (int) $row['nomoritem'] ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus item #<?= (int) $row['nomoritem'] ?> dari penerimaan <?= htmlspecialchars($row['id_penerimaan']) ?>?');">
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