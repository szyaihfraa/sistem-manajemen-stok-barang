<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

$counts = [
    'barang'                  => 0,
    'barang_toko'             => 0,
    'barang_gudang'           => 0,
    'pemasok'                 => 0,
    'pemasok_barang'          => 0,
    'pegawai'                 => 0,
    'penerimaan_stok'         => 0,
    'detail_penerimaan'       => 0,
    'dokumen_penyesuaian'     => 0,
    'detail_penyesuaian_stok' => 0,
];

try {
    foreach (array_keys($counts) as $tbl) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM {$tbl}");
        $counts[$tbl] = (int) $stmt->fetchColumn();
    }
} catch (PDOException $e) {
    // Biarkan nilai default 0 jika ada tabel yang belum tersedia
}

$kelompokModul = [
    'Barang' => [
        'keterangan' => 'Katalog utama & lokasi rak/gudang.',
        'items' => [
            [
                'nama'      => 'Data Barang',
                'tabel'     => 'Barang',
                'file'      => 'barang.php',
                'deskripsi' => 'Katalog utama barang, harga beli, harga jual, dan total stok.',
                'jumlah'    => $counts['barang'],
            ],
            [
                'nama'      => 'Barang Toko',
                'tabel'     => 'Barang_Toko',
                'file'      => 'barang_toko.php',
                'deskripsi' => 'Pemetaan nomor rak barang yang dipajang di area toko.',
                'jumlah'    => $counts['barang_toko'],
            ],
            [
                'nama'      => 'Barang Gudang',
                'tabel'     => 'Barang_Gudang',
                'file'      => 'barang_gudang.php',
                'deskripsi' => 'Pemetaan kode area penyimpanan stok di gudang.',
                'jumlah'    => $counts['barang_gudang'],
            ],
        ],
    ],
    'Pemasok' => [
        'keterangan' => 'Data pemasok & kesepakatan barang.',
        'items' => [
            [
                'nama'      => 'Pemasok',
                'tabel'     => 'Pemasok',
                'file'      => 'pemasok.php',
                'deskripsi' => 'Data pemasok dan nomor telepon unik dengan ID otomatis.',
                'jumlah'    => $counts['pemasok'],
            ],
            [
                'nama'      => 'Pemasok Barang',
                'tabel'     => 'Pemasok_Barang',
                'file'      => 'pemasok_barang.php',
                'deskripsi' => 'Harga khusus (opsional) dan lead time pengiriman per barang.',
                'jumlah'    => $counts['pemasok_barang'],
            ],
        ],
    ],
    'Pegawai' => [
        'keterangan' => 'Daftar pegawai & jabatan operasional.',
        'items' => [
            [
                'nama'      => 'Pegawai',
                'tabel'     => 'Pegawai',
                'file'      => 'pegawai.php',
                'deskripsi' => 'Daftar pegawai beserta jabatan penanggung jawab di toko.',
                'jumlah'    => $counts['pegawai'],
            ],
        ],
    ],
    'Penerimaan Stok' => [
        'keterangan' => 'Dokumen & rincian barang masuk.',
        'items' => [
            [
                'nama'      => 'Penerimaan Stok',
                'tabel'     => 'Penerimaan_Stok',
                'file'      => 'penerimaan_stok.php',
                'deskripsi' => 'Dokumen header kedatangan barang berdasarkan tanggal dan pegawai.',
                'jumlah'    => $counts['penerimaan_stok'],
            ],
            [
                'nama'      => 'Detail Penerimaan',
                'tabel'     => 'Detail_Penerimaan',
                'file'      => 'detail_penerimaan.php',
                'deskripsi' => 'Rincian nomor item, barang, dan jumlah masuk per dokumen.',
                'jumlah'    => $counts['detail_penerimaan'],
            ],
        ],
    ],
    'Penyesuaian Stok' => [
        'keterangan' => 'Dokumen opname & rincian selisih.',
        'items' => [
            [
                'nama'      => 'Dokumen Penyesuaian',
                'tabel'     => 'Dokumen_Penyesuaian',
                'file'      => 'dokumen_penyesuaian.php',
                'deskripsi' => 'Dokumen header opname, tanggal, alasan, dan pegawai.',
                'jumlah'    => $counts['dokumen_penyesuaian'],
            ],
            [
                'nama'      => 'Detail Penyesuaian',
                'tabel'     => 'Detail_Penyesuaian_Stok',
                'file'      => 'detail_penyesuaian_stok.php',
                'deskripsi' => 'Rincian selisih stok (positif/negatif, bukan 0) per dokumen.',
                'jumlah'    => $counts['detail_penyesuaian_stok'],
            ],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Utama - Sistem Inventaris & Penjualan</title>
    <style>
        :root {
            --bg: #f4f6f9;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --soft-bg: #f8fafc;
            --col-bg: #f9fafb;
            --badge-bg: #eff6ff;
        }
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 32px 16px;
            line-height: 1.55;
        }
        .container { max-width: 1280px; margin: 0 auto; }
        .page-header { text-align: center; margin-bottom: 18px; }
        .page-header h1 { margin: 0 0 6px; font-size: 1.8rem; }
        .page-header p { margin: 0; color: var(--muted); font-size: 0.95rem; }
        .navbar {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .navbar a {
            text-decoration: none;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 0.88rem;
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
            padding: 22px 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }
        .card h2 { margin: 0 0 8px; font-size: 1.2rem; }
        .section-sub { margin: 0 0 14px; color: var(--muted); font-size: 0.92rem; }
        .info-list { margin: 0; padding-left: 20px; }
        .info-list li { margin-bottom: 8px; font-size: 0.95rem; }
        .info-list li:last-child { margin-bottom: 0; }

        /* Setiap kategori menjadi satu kolom; kartu di dalamnya menurun ke bawah */
        .columns-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            align-items: start;
        }
        .category-col {
            background: var(--col-bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px;
        }
        .category-col-header {
            padding-bottom: 10px;
            margin-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        .category-col-header h3 {
            margin: 0 0 3px;
            font-size: 1rem;
            color: #111827;
        }
        .category-col-desc {
            margin: 0;
            font-size: 0.8rem;
            color: var(--muted);
        }
        .column-stack {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .gallery-item {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .gallery-item:hover {
            border-color: #cbd5e1;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.04);
        }
        .gallery-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
        }
        .gallery-title { margin: 0; font-size: 0.96rem; font-weight: 700; }
        .gallery-table {
            display: inline-block;
            margin-top: 2px;
            font-size: 0.78rem;
            color: var(--muted);
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .count-pill {
            background: var(--badge-bg);
            color: var(--primary);
            font-size: 0.75rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .gallery-desc {
            margin: 0;
            font-size: 0.85rem;
            color: #4b5563;
        }
        .gallery-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 2px;
        }
        .btn-open {
            display: inline-block;
            text-decoration: none;
            background: var(--primary);
            color: #fff;
            padding: 6px 12px;
            border-radius: 7px;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .btn-open:hover { background: var(--primary-hover); }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1>Dashboard Utama Toko Berkah Selalu</h1>
        <p>Pusat informasi aturan toko, panduan penggunaan sistem, dan galeri modul skema <strong>penjualan</strong></p>
    </div>

    <!-- 1. PERATURAN TOKO -->
    <section class="card">
        <h2>1. Peraturan Toko</h2>
        <p class="section-sub">Ketentuan operasional dasar yang berlaku bagi seluruh pegawai dan pengelola toko.</p>
        <ul class="info-list">
            <li><strong>Kesesuaian lokasi fisik &amp; sistem:</strong> Barang yang dipajang di rak area toko wajib tercatat di <em>Barang Toko</em>, sedangkan stok cadangan di area gudang wajib tercatat di <em>Barang Gudang</em>.</li>
            <li><strong>Pemisahan barang bermasalah:</strong> Barang rusak, cacat kemasan, atau mendekati kedaluwarsa tidak boleh dicampur dengan stok siap jual dan harus dicatat melalui dokumen penyesuaian.</li>
            <li><strong>Kerahasiaan data usaha:</strong> Informasi harga beli, harga khusus pemasok, serta data transaksi bersifat internal toko dan tidak dibagikan kepada pihak yang tidak berkepentingan.</li>
            <li><strong>Penghormatan terhadap batasan relasi data:</strong> Data master atau transaksi yang masih terikat oleh aturan <code>RESTRICT</code> tidak dihapus sembarangan sebelum dipastikan aman secara operasional.</li>
        </ul>
    </section>

    <!-- 2. ATURAN PAKAI SISTEM -->
    <section class="card">
        <h2>2. Aturan Pakai Sistem</h2>
        <p class="section-sub">Panduan urutan dan tata cara penginputan data agar catatan di database tetap konsisten.</p>
        <ul class="info-list">
            <li><strong>Lengkapi data utama terlebih dahulu:</strong> Pastikan <em>Barang</em>, <em>Pemasok</em>, dan <em>Pegawai</em> sudah tersedia sebelum mengisi relasi atau transaksi.</li>
            <li><strong>Input header sebelum detail:</strong> Buat dokumen utama di <em>Penerimaan Stok</em> atau <em>Dokumen Penyesuaian</em> terlebih dahulu, lalu tambahkan baris rinciannya di <em>Detail Penerimaan</em> atau <em>Detail Penyesuaian</em> dengan <em>Nomor Item</em> berurutan.</li>
            <li><strong>Perhatikan aturan nilai &amp; selisih:</strong> Pada detail penerimaan, <em>Jumlah Masuk</em> harus lebih dari <code>0</code>. Pada detail penyesuaian stok, <em>Jumlah Selisih</em> tidak boleh <code>0</code>—gunakan angka negatif (misalnya <code>-3</code>) jika stok berkurang dan angka positif (misalnya <code>4</code>) jika stok berlebih.</li>
            <li><strong>Cantumkan alasan opname yang jelas:</strong> Setiap dokumen penyesuaian wajib menyertakan <em>Alasan</em> yang spesifik (misalnya selisih fisik rak, barang rusak, atau koreksi pencatatan) serta pegawai penanggung jawab.</li>
        </ul>
    </section>

    <!-- 3. GALERI NAVIGASI PER KATEGORI (KOLOM MENURUN) -->
    <section class="card">
        <h2>3. Navigasi Modul per Kategori</h2>
        <p class="section-sub">Setiap kategori tampil dalam satu kolom dengan daftar modul menurun ke bawah.</p>

        <div class="columns-grid">
            <?php foreach ($kelompokModul as $namaKategori => $grup): ?>
                <div class="category-col">
                    <div class="category-col-header">
                        <h3><?= htmlspecialchars($namaKategori) ?></h3>
                        <p class="category-col-desc"><?= htmlspecialchars($grup['keterangan']) ?></p>
                    </div>

                    <div class="column-stack">
                        <?php foreach ($grup['items'] as $mod): ?>
                            <article class="gallery-item">
                                <div class="gallery-top">
                                    <div>
                                        <h4 class="gallery-title"><?= htmlspecialchars($mod['nama']) ?></h4>
                                        <span class="gallery-table"><?= htmlspecialchars($mod['tabel']) ?></span>
                                    </div>
                                    <span class="count-pill"><?= (int) $mod['jumlah'] ?> data</span>
                                </div>
                                <p class="gallery-desc">
                                    <?= htmlspecialchars($mod['deskripsi']) ?>
                                </p>
                                <div class="gallery-footer">
                                    <a href="<?= htmlspecialchars($mod['file']) ?>" class="btn-open">Buka &rarr;</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
</body>
</html>