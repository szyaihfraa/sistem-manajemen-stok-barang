-- ============================================================
-- DUMMY DATA UNTUK SISTEM MANAJEMEN STOK BARANG UMKM
-- SISTEM MANAJEMEN STOK BARANG UMKM
-- KELOMPOK 8 | POSTGRESQL
-- ============================================================

SET search_path TO penjualan;

-- 1. Pemasok (ID_Pemasok otomatis terisi: 1, 2, ...)
INSERT INTO Pemasok (NamaPemasok, NoTelepon) VALUES
('CV Sumber Pangan', '081234567801'),
('PT Berkah Jaya', '081234567802');

-- 2. Barang (TotalStok awal 0)
INSERT INTO Barang (KodeBarang, NamaBarang, HargaBeli, HargaJual, TotalStok) VALUES
('BRG01', 'Beras Premium 5 Kg', 65000, 72000, 0),
('BRG02', 'Minyak Goreng 1 Liter', 15000, 18000, 0),
('BRG03', 'Gula Pasir 1 Kg', 14000, 16500, 0);

-- 3. Pemasok_Barang (HargaKhusus boleh NULL)
INSERT INTO Pemasok_Barang (ID_Pemasok, KodeBarang, HargaKhusus, LeadTimeHari) VALUES
(1, 'BRG01', 63500, 2),
(1, 'BRG02', NULL, 1),
(2, 'BRG03', 13500, 3);

-- 4. Barang_Toko & 5. Barang_Gudang
INSERT INTO Barang_Toko (KodeBarang, NomorRak) VALUES
('BRG01', 1),
('BRG02', 2),
('BRG03', 2);

INSERT INTO Barang_Gudang (KodeBarang, KodeArea) VALUES
('BRG01', 'GD-A1'),
('BRG02', 'GD-A2');

-- 6. Pegawai
INSERT INTO Pegawai (ID_Pegawai, NamaPegawai, Jabatan) VALUES
('PEG01', 'Siti Aminah', 'Staf Gudang'),
('PEG02', 'Budi Santoso', 'Kasir / Toko');

-- 7. Penerimaan_Stok & 8. Detail_Penerimaan
INSERT INTO Penerimaan_Stok (ID_Penerimaan, TanggalMasuk, ID_Pegawai) VALUES
('TRM-2026-001', '2026-11-25', 'PEG01');

INSERT INTO Detail_Penerimaan (ID_Penerimaan, NomorItem, JumlahMasuk, KodeBarang) VALUES
('TRM-2026-001', 1, 20, 'BRG01'),
('TRM-2026-001', 2, 30, 'BRG02');

-- 9. Dokumen_Penyesuaian & 10. Detail_Penyesuaian_Stok
INSERT INTO Dokumen_Penyesuaian (ID_Penyesuaian, TanggalOpname, Alasan, ID_Pegawai) VALUES
('OPN-2026-001', '2026-11-28', 'Selisih hasil stok opname akhir bulan', 'PEG01');

INSERT INTO Detail_Penyesuaian_Stok (ID_Penyesuaian, NomorItem, JumlahSelisih, KodeBarang) VALUES
('OPN-2026-001', 1, -2, 'BRG02');