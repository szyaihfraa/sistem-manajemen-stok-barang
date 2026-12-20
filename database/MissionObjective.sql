SET search_path TO stok_penjualan, public;

SELECT
    b.kodebarang,
    b.namabarang,
    EXISTS (SELECT 1 FROM pemasok_barang pb WHERE pb.kodebarang = b.kodebarang)          AS dipakai_pemasok,
    EXISTS (SELECT 1 FROM detail_penerimaan dp WHERE dp.kodebarang = b.kodebarang)        AS ada_penerimaan,
    EXISTS (SELECT 1 FROM detail_penyesuaian_stok ds WHERE ds.kodebarang = b.kodebarang) AS ada_penyesuaian,
    EXISTS (SELECT 1 FROM perpindahan_stok ps WHERE ps.kodebarang = b.kodebarang)       AS ada_perpindahan
FROM barang b
ORDER BY b.kodebarang;

SELECT
    b.kodebarang,
    b.namabarang,
    b.hargabeli,
    b.hargajual,
    COALESCE(b.stoktoko, 0) + COALESCE(b.stokgudang, 0) AS total_stok,
    p.namapemasok,
    pb.hargakhusus,
    pb.leadtimehari
FROM barang b
LEFT JOIN pemasok_barang pb ON pb.kodebarang = b.kodebarang
LEFT JOIN pemasok p ON p.id_pemasok = pb.id_pemasok
ORDER BY b.kodebarang, pb.hargakhusus NULLS LAST;

SELECT
    ps.lokasimasuk,
    dp.kodebarang,
    b.namabarang,
    SUM(dp.jumlahmasuk) AS total_masuk
FROM detail_penerimaan dp
JOIN penerimaan_stok ps ON ps.id_penerimaan = dp.id_penerimaan
JOIN barang b ON b.kodebarang = dp.kodebarang
GROUP BY ps.lokasimasuk, dp.kodebarang, b.namabarang
ORDER BY dp.kodebarang, ps.lokasimasuk;

SELECT
    dp.id_penyesuaian,
    dp.tanggalopname,
    dp.lokasi,
    dp.alasan,
    pg.namapegawai,
    dps.kodebarang,
    dps.jumlahselisih
FROM dokumen_penyesuaian dp
JOIN pegawai pg ON pg.id_pegawai = dp.id_pegawai
JOIN detail_penyesuaian_stok dps ON dps.id_penyesuaian = dp.id_penyesuaian
ORDER BY dp.tanggalopname, dp.id_penyesuaian, dps.nomoritem;

WITH masuk AS (
    SELECT kodebarang, SUM(jumlahmasuk) AS qty_masuk
    FROM detail_penerimaan
    GROUP BY kodebarang
),
koreksi AS (
    SELECT kodebarang, SUM(jumlahselisih) AS qty_koreksi
    FROM detail_penyesuaian_stok
    GROUP BY kodebarang
),
pindah_toko AS (
    SELECT kodebarang,
           SUM(CASE WHEN tujuan = 'Toko' THEN jumlah ELSE -jumlah END) AS net_toko
    FROM perpindahan_stok
    GROUP BY kodebarang
)
SELECT
    b.kodebarang,
    b.namabarang,
    COALESCE(m.qty_masuk, 0)     AS total_masuk,
    COALESCE(k.qty_koreksi, 0)   AS total_selisih_opname,
    COALESCE(pt.net_toko, 0)     AS net_perpindahan_toko,
    -COALESCE(pt.net_toko, 0)    AS net_perpindahan_gudang,
    COALESCE(b.stoktoko, 0)      AS stok_toko_aktual,
    COALESCE(b.stokgudang, 0)    AS stok_gudang_aktual
FROM barang b
LEFT JOIN masuk m ON m.kodebarang = b.kodebarang
LEFT JOIN koreksi k ON k.kodebarang = b.kodebarang
LEFT JOIN pindah_toko pt ON pt.kodebarang = b.kodebarang
ORDER BY b.kodebarang;