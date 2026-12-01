<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$pesan = '';
$tipePesan = '';

// 1. CREATE: Tambah item detail penyesuaian stok
if (isset($_POST['submit'])) {
    $idPenyesuaian = strtoupper(trim($_POST['id_penyesuaian'] ?? ''));
    $nomorItem     = filter_var($_POST['nomor_item'] ?? '', FILTER_VALIDATE_INT);
    $jumlahSelisih = filter_var($_POST['jumlah_selisih'] ?? '', FILTER_VALIDATE_INT);
    $kodeBarang    = strtoupper(trim($_POST['kode_barang'] ?? ''));

    if (
        $idPenyesuaian !== '' && mb_strlen($idPenyesuaian) <= 15 &&
        $nomorItem !== false && $nomorItem > 0 &&
        $jumlahSelisih !== false && $jumlahSelisih !== 0 &&
        $kodeBarang !== '' && mb_strlen($kodeBarang) <= 20
    ) {
        try {
            $sql = "INSERT INTO Detail_Penyesuaian_Stok (ID_Penyesuaian, NomorItem, JumlahSelisih, KodeBarang)
                    VALUES (:id_penyesuaian, :no_item, :jml_selisih, :kode_barang)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_penyesuaian' => $idPenyesuaian,
                ':no_item'        => $nomorItem,
                ':jml_selisih'    => $jumlahSelisih,
                ':kode_barang'    => $kodeBarang,
            ]);

            $pesan = "Detail item #{$nomorItem} pada dokumen {$idPenyesuaian} ({$kodeBarang}) berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan detail penyesuaian (pastikan Nomor Item belum ada pada Dokumen tersebut): " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pilih Dokumen & Barang, pastikan Nomor Item > 0, dan Jumlah Selisih bukan 0.";
        $tipePesan = 'error';
    }
}

// 2. UPDATE: Perbarui JumlahSelisih dan KodeBarang berdasarkan (ID_Penyesuaian, NomorItem)
if (isset($_POST['update'])) {
    $idPenyesuaian = strtoupper(trim($_POST['id_penyesuaian'] ?? ''));
    $nomorItem     = filter_var($_POST['nomor_item'] ?? '', FILTER_VALIDATE_INT);
    $jumlahSelisih = filter_var($_POST['jumlah_selisih'] ?? '', FILTER_VALIDATE_INT);
    $kodeBarang    = strtoupper(trim($_POST['kode_barang'] ?? ''));

    if (
        $idPenyesuaian !== '' && mb_strlen($idPenyesuaian) <= 15 &&
        $nomorItem !== false && $nomorItem > 0 &&
        $jumlahSelisih !== false && $jumlahSelisih !== 0 &&
        $kodeBarang !== '' && mb_strlen($kodeBarang) <= 20
    ) {
        try {
            $sql = "UPDATE Detail_Penyesuaian_Stok
                    SET JumlahSelisih = :jml_selisih, KodeBarang = :kode_barang
                    WHERE ID_Penyesuaian = :id_penyesuaian AND NomorItem = :no_item";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':jml_selisih'    => $jumlahSelisih,
                ':kode_barang'    => $kodeBarang,
                ':id_penyesuaian' => $idPenyesuaian,
                ':no_item'        => $nomorItem,
            ]);

            $pesan = "Detail item #{$nomorItem} pada dokumen {$idPenyesuaian} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui detail penyesuaian: " . $e->getMessage();
            $tipePesan = 'error';
        }
    } else {
        $pesan = "Input tidak valid. Pilih Barang dan pastikan Jumlah Selisih bukan 0.";
        $tipePesan = 'error';
    }
}

// 3. DELETE: Hapus item berdasarkan (ID_Penyesuaian, NomorItem)
if (isset($_GET['delete_id'], $_GET['delete_item'])) {
    $idDelete   = strtoupper(trim($_GET['delete_id']));
    $itemDelete = filter_var($_GET['delete_item'], FILTER_VALIDATE_INT);

    if ($idDelete !== '' && $itemDelete !== false && $itemDelete > 0) {
        try {
            $sql = "DELETE FROM Detail_Penyesuaian_Stok
                    WHERE ID_Penyesuaian = :id_penyesuaian AND NomorItem = :no_item";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_penyesuaian' => $idDelete,
                ':no_item'        => $itemDelete,
            ]);

            $pesan = "Detail item #{$itemDelete} pada dokumen {$idDelete} berhasil dihapus.";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal menghapus detail penyesuaian: " . $e->getMessage();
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
        $sql = "SELECT dps.ID_Penyesuaian, dps.NomorItem, dps.JumlahSelisih, dps.KodeBarang,
                       b.NamaBarang, dpen.TanggalOpname
                FROM Detail_Penyesuaian_Stok dps
                JOIN Barang b ON dps.KodeBarang = b.KodeBarang
                JOIN Dokumen_Penyesuaian dpen ON dps.ID_Penyesuaian = dpen.ID_Penyesuaian
                WHERE dps.ID_Penyesuaian = :id_penyesuaian AND dps.NomorItem = :no_item";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_penyesuaian' => $idEdit,
            ':no_item'        => $itemEdit,
        ]);
        $editData = $stmt->fetch();
    }
}

// 5. AMBIL OPSI DOKUMEN PENYESUAIAN DAN BARANG untuk dropdown
$opsiDokumen = $pdo->query("
    SELECT ID_Penyesuaian, TanggalOpname, Alasan
    FROM Dokumen_Penyesuaian
    ORDER BY TanggalOpname DESC, ID_Penyesuaian ASC
")->fetchAll();

$opsiBarang = $pdo->query("
    SELECT KodeBarang, NamaBarang
    FROM Barang
    ORDER BY KodeBarang ASC
")->fetchAll();

// 6. READ: Gabungkan Detail_Penyesuaian_Stok dengan Dokumen_Penyesuaian dan Barang
$stmtList = $pdo->query("
    SELECT dps.ID_Penyesuaian, dpen.TanggalOpname, dpen.Alasan,
           dps.NomorItem, dps.KodeBarang, b.NamaBarang, dps.JumlahSelisih
    FROM Detail_Penyesuaian_Stok dps
    JOIN Dokumen_Penyesuaian dpen ON dps.ID_Penyesuaian = dpen.ID_Penyesuaian
    JOIN Barang b ON dps.KodeBarang = b.KodeBarang
    ORDER BY dps.ID_Penyesuaian ASC, dps.NomorItem ASC
");
$detailPenyesuaianList = $stmtList->fetchAll();

$bukaFormTambah = ($tipePesan === 'error' && isset($_POST['submit']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Detail Penyesuaian Stok - Skema penjualan</title>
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
        .container { max-width: 1140px; margin: 0 auto; }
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
        .selisih-plus { color: #065f46; font-weight: 700; }
        .selisih-minus { color: #991b1b; font-weight: 700; }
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
        <h1>Dashboard Detail Penyesuaian Stok</h1>
        <p>Schema <strong>penjualan</strong> &bull; Tabel <strong>Detail_Penyesuaian_Stok</strong></p>
    </div>

    <nav class="navbar">
        <a href="dokumen_penyesuaian.php">Dokumen Penyesuaian</a>
        <a href="detail_penyesuaian_stok.php" class="active">Detail Penyesuaian Stok</a>
    </nav>

    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section id="formTambahCard" class="card <?= $bukaFormTambah ? '' : 'form-hidden' ?>">
        <div class="card-header">
            <h2>Tambah Detail Penyesuaian Stok</h2>
            <button type="button" class="btn-cancel" onclick="toggleFormTambah(false)">Tutup</button>
        </div>
        <form method="POST" action="detail_penyesuaian_stok.php" class="form-grid">
            <div class="form-group">
                <label for="id_penyesuaian">ID Penyesuaian</label>
                <select id="id_penyesuaian" name="id_penyesuaian" required>
                    <option value="">-- Pilih Dokumen --</option>
                    <?php foreach ($opsiDokumen as $dok): ?>
                        <option value="<?= htmlspecialchars($dok['id_penyesuaian']) ?>">
                            <?= htmlspecialchars($dok['id_penyesuaian'] . ' (' . $dok['tanggalopname'] . ')') ?>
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
                <label for="jumlah_selisih">Jumlah Selisih (Bukan 0)</label>
                <input id="jumlah_selisih" type="number" name="jumlah_selisih" step="1" placeholder="Contoh: -2 atau 5" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit">Simpan</button>
            </div>
        </form>
    </section>

    <?php if ($editData): ?>
    <section class="card">
        <h2>
            Edit Detail Penyesuaian
            (<?= htmlspecialchars($editData['id_penyesuaian']) ?> &bull; Item #<?= (int) $editData['nomoritem'] ?>)
        </h2>
        <form method="POST" action="detail_penyesuaian_stok.php" class="form-grid">
            <input type="hidden" name="id_penyesuaian" value="<?= htmlspecialchars($editData['id_penyesuaian']) ?>">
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
                <label for="edit_jumlah_selisih">Jumlah Selisih (Bukan 0)</label>
                <input id="edit_jumlah_selisih" type="number" name="jumlah_selisih" step="1"
                       value="<?= (int) $editData['jumlahselisih'] ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="update">Update</button>
                <a href="detail_penyesuaian_stok.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-header">
            <h2>Daftar Detail Penyesuaian Stok</h2>
            <button type="button" class="btn-secondary" onclick="toggleFormTambah()">+ Tambah Detail Penyesuaian</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Penyesuaian</th>
                        <th>No. Item</th>
                        <th>Barang</th>
                        <th class="num">Jumlah Selisih</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($detailPenyesuaianList)): ?>
                        <tr>
                            <td colspan="5">Belum ada data detail penyesuaian stok.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($detailPenyesuaianList as $row): ?>
                            <?php
                            $selisih = (int) $row['jumlahselisih'];
                            $selisihLabel = ($selisih > 0) ? '+' . $selisih : (string) $selisih;
                            $selisihClass = ($selisih > 0) ? 'selisih-plus' : 'selisih-minus';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($row['id_penyesuaian']) ?></strong>
                                    <div class="muted-sub"><?= htmlspecialchars($row['tanggalopname']) ?></div>
                                </td>
                                <td><span class="badge-item">#<?= (int) $row['nomoritem'] ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['kodebarang']) ?></strong>
                                    &mdash; <?= htmlspecialchars($row['namabarang']) ?>
                                </td>
                                <td class="num <?= $selisihClass ?>"><?= htmlspecialchars($selisihLabel) ?></td>
                                <td class="action-links">
                                    <a href="?edit_id=<?= urlencode($row['id_penyesuaian']) ?>&amp;edit_item=<?= (int) $row['nomoritem'] ?>"
                                       class="link-edit">Edit</a>
                                    &bull;
                                    <a href="?delete_id=<?= urlencode($row['id_penyesuaian']) ?>&amp;delete_item=<?= (int) $row['nomoritem'] ?>"
                                       class="link-delete"
                                       onclick="return confirm('Yakin ingin menghapus item #<?= (int) $row['nomoritem'] ?> dari dokumen <?= htmlspecialchars($row['id_penyesuaian']) ?>?');">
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