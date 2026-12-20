INSERT INTO pemasok (id_pemasok, namapemasok, notelepon) VALUES
    (1, 'Sumber Makmur', '0812-113'),
    (2, 'Makmur Jaya',   '0831-768'),
    (3, 'Jaya Sentosa',  '0833-143');
SELECT setval(pg_get_serial_sequence('pemasok', 'id_pemasok'), COALESCE((SELECT MAX(id_pemasok) FROM pemasok), 1));

INSERT INTO pegawai (id_pegawai, namapegawai, jabatan) VALUES
    ('G01', 'Caldero', 'Staf'),
    ('G02', 'Nina',    'Staf');

INSERT INTO barang (kodebarang, namabarang, hargabeli, hargajual, istoko, isgudang, nomorrak, kodearea, stoktoko, stokgudang) VALUES
    ('B01', 'Gula 1kg',  12000, 16000, 1, 1, 'R01', 'A1',   20,   100),
    ('B02', 'Minyak 2L', 30000, 33000, 0, 1, NULL,  'A2',   NULL, 50);

INSERT INTO pemasok_barang (id_pemasok, kodebarang, hargakhusus, leadtimehari) VALUES
    (1, 'B01', 11000, 2),
    (1, 'B02', 28500, 5),
    (2, 'B01', 11200, 3),
    (3, 'B02', 28000, 1);

INSERT INTO akun_pengguna (username, secret_hash, role, id_pegawai, nama, aktif) VALUES
    ('syifa123',   '<HASH_OWNER_123>', 'owner', NULL,  'Syifa (Owner)', TRUE),
    ('caldero123', '<HASH_STAF_123>',  'staff', 'G01', 'Caldero',       TRUE),
    ('nina123',    '<HASH_STAF_123>',  'staff', 'G02', 'Nina',          TRUE);

INSERT INTO penerimaan_stok (id_penerimaan, tanggalmasuk, lokasimasuk, id_pegawai) VALUES
    (1, DATE '2025-12-10', 'Gudang', 'G01'),
    (2, DATE '2025-12-10', 'Toko',   'G02'),
    (3, DATE '2025-12-11', 'Gudang', 'G01');
SELECT setval(pg_get_serial_sequence('penerimaan_stok', 'id_penerimaan'), COALESCE((SELECT MAX(id_penerimaan) FROM penerimaan_stok), 1));

INSERT INTO detail_penerimaan (id_penerimaan, nomoritem, jumlahmasuk, kodebarang) VALUES
    (1, 1, 50, 'B01'),
    (1, 2, 50, 'B02'),
    (2, 1, 40, 'B01'),
    (3, 1, 36, 'B02');

INSERT INTO dokumen_penyesuaian (id_penyesuaian, tanggalopname, lokasi, alasan, id_pegawai) VALUES
    (1, DATE '2025-12-11', 'Gudang', 'Hitungan selisih', 'G01'),
    (2, DATE '2025-12-12', 'Toko',   'Salah catat',      'G02'),
    (3, DATE '2025-12-12', 'Gudang', 'Barang cacat',     'G01');
SELECT setval(pg_get_serial_sequence('dokumen_penyesuaian', 'id_penyesuaian'), COALESCE((SELECT MAX(id_penyesuaian) FROM dokumen_penyesuaian), 1));

INSERT INTO detail_penyesuaian_stok (id_penyesuaian, nomoritem, jumlahselisih, kodebarang) VALUES
    (1, 1, -2, 'B01'),
    (1, 2,  1, 'B02'),
    (2, 1, -3, 'B01'),
    (3, 1,  3, 'B02');

INSERT INTO perpindahan_stok (id_perpindahan, kodebarang, tanggal, jumlah, asal, tujuan, nomorrak, kodearea, id_pegawai) VALUES
    (1, 'B01', DATE '2025-11-21', 10, 'Gudang', 'Toko', NULL, NULL, 'G01'),
    (2, 'B01', DATE '2025-12-11',  4, 'Gudang', 'Toko', NULL, NULL, 'G01'),
    (3, 'B02', DATE '2025-12-27',  6, 'Gudang', 'Toko', 'R02', NULL, 'G02');
SELECT setval(pg_get_serial_sequence('perpindahan_stok', 'id_perpindahan'), COALESCE((SELECT MAX(id_perpindahan) FROM perpindahan_stok), 1));

CREATE TRIGGER trg_apply_penerimaan_stok
BEFORE INSERT ON detail_penerimaan
FOR EACH ROW EXECUTE FUNCTION fn_apply_penerimaan_stok();

CREATE TRIGGER trg_apply_penyesuaian_stok
BEFORE INSERT ON detail_penyesuaian_stok
FOR EACH ROW EXECUTE FUNCTION fn_apply_penyesuaian_stok();

CREATE TRIGGER trg_apply_perpindahan_stok
BEFORE INSERT ON perpindahan_stok
FOR EACH ROW EXECUTE FUNCTION fn_apply_perpindahan_stok();

COMMIT;