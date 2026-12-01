-- ============================================================
-- PEMBUATAN TABEL
-- SISTEM MANAJEMEN STOK BARANG WARUNG UMKM
-- KELOMPOK 8 | POSTGRESQL
-- ============================================================

DROP SCHEMA IF EXISTS penjualan CASCADE;
CREATE SCHEMA penjualan;
SET search_path TO penjualan;

-- 1. Tabel Pemasok
CREATE TABLE Pemasok (
    ID_Pemasok INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    NamaPemasok VARCHAR(50) NOT NULL,
    NoTelepon VARCHAR(25) NOT NULL UNIQUE
);

-- 2. Tabel Barang
CREATE TABLE Barang (
    KodeBarang VARCHAR(20) NOT NULL PRIMARY KEY,
    NamaBarang VARCHAR(100) NOT NULL UNIQUE,
    HargaBeli INT NOT NULL CHECK (HargaBeli > 0),
    HargaJual INT NOT NULL CHECK (HargaJual > 0),
    TotalStok INT NOT NULL DEFAULT 0 CHECK (TotalStok >= 0)
);

-- 3. Tabel Pemasok_Barang (relasi M:N antara Pemasok dan Barang)
CREATE TABLE Pemasok_Barang (
    ID_Pemasok INT NOT NULL,
    KodeBarang VARCHAR(20) NOT NULL,
    HargaKhusus INT NULL CHECK (HargaKhusus IS NULL OR HargaKhusus >= 0),
    LeadTimeHari INT NOT NULL CHECK (LeadTimeHari > 0),
    PRIMARY KEY (ID_Pemasok, KodeBarang),
    CONSTRAINT fk_pb_pemasok FOREIGN KEY (ID_Pemasok)
        REFERENCES Pemasok (ID_Pemasok)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_pb_barang FOREIGN KEY (KodeBarang)
        REFERENCES Barang (KodeBarang)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 4. Tabel Barang_Toko
CREATE TABLE Barang_Toko (
    KodeBarang VARCHAR(20) NOT NULL PRIMARY KEY,
    NomorRak INT NOT NULL CHECK (NomorRak > 0),
    CONSTRAINT fk_bt_barang FOREIGN KEY (KodeBarang)
        REFERENCES Barang (KodeBarang)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 5. Tabel Barang_Gudang
CREATE TABLE Barang_Gudang (
    KodeBarang VARCHAR(20) NOT NULL PRIMARY KEY,
    KodeArea VARCHAR(15) NOT NULL,
    CONSTRAINT fk_bg_barang FOREIGN KEY (KodeBarang)
        REFERENCES Barang (KodeBarang)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 6. Tabel Pegawai
CREATE TABLE Pegawai (
    ID_Pegawai VARCHAR(20) NOT NULL PRIMARY KEY,
    NamaPegawai VARCHAR(100) NOT NULL,
    Jabatan VARCHAR(30) NOT NULL
);

-- 7. Tabel Penerimaan_Stok
CREATE TABLE Penerimaan_Stok (
    ID_Penerimaan VARCHAR(25) NOT NULL PRIMARY KEY,
    TanggalMasuk DATE NOT NULL DEFAULT CURRENT_DATE,
    ID_Pegawai VARCHAR(20) NOT NULL,
    CONSTRAINT fk_ps_pegawai FOREIGN KEY (ID_Pegawai)
        REFERENCES Pegawai (ID_Pegawai)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 8. Tabel Detail_Penerimaan
CREATE TABLE Detail_Penerimaan (
    ID_Penerimaan VARCHAR(25) NOT NULL,
    NomorItem INT NOT NULL,
    JumlahMasuk INT NOT NULL CHECK (JumlahMasuk > 0),
    KodeBarang VARCHAR(20) NOT NULL,
    PRIMARY KEY (ID_Penerimaan, NomorItem),
    CONSTRAINT fk_dp_penerimaan FOREIGN KEY (ID_Penerimaan)
        REFERENCES Penerimaan_Stok (ID_Penerimaan)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_dp_barang FOREIGN KEY (KodeBarang)
        REFERENCES Barang (KodeBarang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 9. Tabel Dokumen_Penyesuaian
CREATE TABLE Dokumen_Penyesuaian (
    ID_Penyesuaian VARCHAR(15) NOT NULL PRIMARY KEY,
    TanggalOpname DATE NOT NULL,
    Alasan TEXT NOT NULL,
    ID_Pegawai VARCHAR(20) NOT NULL,
    CONSTRAINT fk_dpen_pegawai FOREIGN KEY (ID_Pegawai)
        REFERENCES Pegawai (ID_Pegawai)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 10. Tabel Detail_Penyesuaian_Stok
CREATE TABLE Detail_Penyesuaian_Stok (
    ID_Penyesuaian VARCHAR(15) NOT NULL,
    NomorItem INT NOT NULL,
    JumlahSelisih INT NOT NULL CHECK (JumlahSelisih <> 0),
    KodeBarang VARCHAR(20) NOT NULL,
    PRIMARY KEY (ID_Penyesuaian, NomorItem),
    CONSTRAINT fk_dps_dokumen FOREIGN KEY (ID_Penyesuaian)
        REFERENCES Dokumen_Penyesuaian (ID_Penyesuaian)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_dps_barang FOREIGN KEY (KodeBarang)
        REFERENCES Barang (KodeBarang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);



-- INSERT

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