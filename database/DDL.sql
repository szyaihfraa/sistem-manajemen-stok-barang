DROP SCHEMA IF EXISTS stok_penjualan CASCADE;
CREATE SCHEMA stok_penjualan;
SET search_path TO stok_penjualan, public;

BEGIN;

CREATE TABLE pemasok (
    id_pemasok   SERIAL PRIMARY KEY,
    namapemasok  VARCHAR(100) NOT NULL,
    notelepon    VARCHAR(20)  NOT NULL UNIQUE
);

CREATE TABLE pegawai (
    id_pegawai   VARCHAR(3)   PRIMARY KEY,
    namapegawai  VARCHAR(100) NOT NULL,
    jabatan      VARCHAR(50)  NOT NULL
);

CREATE TABLE barang (
    kodebarang   VARCHAR(3)   PRIMARY KEY,
    namabarang   VARCHAR(150) NOT NULL,
    hargabeli    INTEGER      NOT NULL CHECK (hargabeli > 0),
    hargajual    INTEGER      NOT NULL CHECK (hargajual > 0),
    istoko       SMALLINT     NOT NULL CHECK (istoko IN (0, 1)),
    isgudang     SMALLINT     NOT NULL CHECK (isgudang IN (0, 1)),
    nomorrak     VARCHAR(3),
    kodearea     VARCHAR(3),
    stoktoko     INTEGER      CHECK (stoktoko >= 0),
    stokgudang   INTEGER      CHECK (stokgudang >= 0),
    CONSTRAINT chk_tipe_barang CHECK (
        (istoko = 1 OR isgudang = 1)
        AND ((istoko = 1 AND nomorrak IS NOT NULL AND stoktoko IS NOT NULL)
             OR (istoko = 0 AND nomorrak IS NULL AND stoktoko IS NULL))
        AND ((isgudang = 1 AND kodearea IS NOT NULL AND stokgudang IS NOT NULL)
             OR (isgudang = 0 AND kodearea IS NULL AND stokgudang IS NULL))
    )
);

CREATE TABLE pemasok_barang (
    id_pemasok   INTEGER     NOT NULL REFERENCES pemasok(id_pemasok) ON DELETE RESTRICT,
    kodebarang   VARCHAR(3)  NOT NULL REFERENCES barang(kodebarang) ON DELETE RESTRICT,
    hargakhusus  INTEGER     CHECK (hargakhusus > 0),
    leadtimehari INTEGER     NOT NULL CHECK (leadtimehari > 0),
    PRIMARY KEY (id_pemasok, kodebarang)
);

CREATE TABLE akun_pengguna (
    username     VARCHAR(32)  PRIMARY KEY,
    secret_hash  TEXT         NOT NULL,
    role         VARCHAR(16)  NOT NULL CHECK (role IN ('owner', 'staff')),
    id_pegawai   VARCHAR(3)   REFERENCES pegawai(id_pegawai) ON DELETE RESTRICT,
    nama         VARCHAR(100) NOT NULL,
    aktif        BOOLEAN      NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_staff_pegawai CHECK (
        (role = 'owner' AND id_pegawai IS NULL)
        OR (role = 'staff' AND id_pegawai IS NOT NULL)
    )
);

CREATE TABLE penerimaan_stok (
    id_penerimaan SERIAL      PRIMARY KEY,
    tanggalmasuk  DATE        NOT NULL DEFAULT CURRENT_DATE,
    lokasimasuk   VARCHAR(6)  NOT NULL CHECK (lokasimasuk IN ('Gudang', 'Toko')),
    id_pegawai    VARCHAR(3)  NOT NULL REFERENCES pegawai(id_pegawai) ON DELETE RESTRICT
);

CREATE TABLE detail_penerimaan (
    id_penerimaan INTEGER     NOT NULL REFERENCES penerimaan_stok(id_penerimaan) ON DELETE RESTRICT,
    nomoritem     INTEGER     NOT NULL CHECK (nomoritem > 0),
    jumlahmasuk   INTEGER     NOT NULL CHECK (jumlahmasuk > 0),
    kodebarang    VARCHAR(3)  NOT NULL REFERENCES barang(kodebarang) ON DELETE RESTRICT,
    PRIMARY KEY (id_penerimaan, nomoritem)
);

CREATE TABLE dokumen_penyesuaian (
    id_penyesuaian SERIAL     PRIMARY KEY,
    tanggalopname  DATE       NOT NULL DEFAULT CURRENT_DATE,
    lokasi         VARCHAR(6) NOT NULL CHECK (lokasi IN ('Gudang', 'Toko')),
    alasan         TEXT       NOT NULL,
    id_pegawai     VARCHAR(3) NOT NULL REFERENCES pegawai(id_pegawai) ON DELETE RESTRICT
);

CREATE TABLE detail_penyesuaian_stok (
    id_penyesuaian INTEGER    NOT NULL REFERENCES dokumen_penyesuaian(id_penyesuaian) ON DELETE RESTRICT,
    nomoritem      INTEGER    NOT NULL CHECK (nomoritem > 0),
    jumlahselisih  INTEGER    NOT NULL CHECK (jumlahselisih <> 0),
    kodebarang     VARCHAR(3) NOT NULL REFERENCES barang(kodebarang) ON DELETE RESTRICT,
    PRIMARY KEY (id_penyesuaian, nomoritem)
);

CREATE TABLE perpindahan_stok (
    id_perpindahan SERIAL     PRIMARY KEY,
    kodebarang     VARCHAR(3) NOT NULL REFERENCES barang(kodebarang) ON DELETE RESTRICT,
    tanggal        DATE       NOT NULL DEFAULT CURRENT_DATE,
    jumlah         INTEGER    NOT NULL CHECK (jumlah > 0),
    asal           VARCHAR(6) NOT NULL CHECK (asal IN ('Gudang', 'Toko')),
    tujuan         VARCHAR(6) NOT NULL CHECK (tujuan IN ('Gudang', 'Toko')),
    nomorrak       VARCHAR(3),
    kodearea       VARCHAR(3),
    id_pegawai     VARCHAR(3) NOT NULL REFERENCES pegawai(id_pegawai) ON DELETE RESTRICT,
    CONSTRAINT chk_asal_tujuan_beda CHECK (asal <> tujuan),
    CONSTRAINT chk_lokasi_tujuan CHECK (
        (tujuan = 'Gudang' AND nomorrak IS NULL)
        OR (tujuan = 'Toko' AND kodearea IS NULL)
    )
);

CREATE INDEX idx_pemasok_barang_kode ON pemasok_barang(kodebarang);
CREATE INDEX idx_detail_terima_kode   ON detail_penerimaan(kodebarang);
CREATE INDEX idx_detail_sesuai_kode   ON detail_penyesuaian_stok(kodebarang);
CREATE INDEX idx_pindah_kode          ON perpindahan_stok(kodebarang);
CREATE INDEX idx_pindah_pegawai       ON perpindahan_stok(id_pegawai);
CREATE INDEX idx_terima_pegawai       ON penerimaan_stok(id_pegawai);
CREATE INDEX idx_sesuai_pegawai       ON dokumen_penyesuaian(id_pegawai);

CREATE OR REPLACE FUNCTION fn_apply_penerimaan_stok()
RETURNS TRIGGER
LANGUAGE plpgsql
SET search_path = stok_penjualan, public
AS $$
DECLARE
    v_lokasi  VARCHAR(6);
    v_is_toko SMALLINT;
    v_is_gdg  SMALLINT;
BEGIN
    SELECT lokasimasuk INTO v_lokasi
    FROM penerimaan_stok
    WHERE id_penerimaan = NEW.id_penerimaan;

    IF v_lokasi IS NULL THEN
        RAISE EXCEPTION 'penerimaan_stok % tidak ditemukan', NEW.id_penerimaan;
    END IF;

    SELECT istoko, isgudang INTO v_is_toko, v_is_gdg
    FROM barang
    WHERE kodebarang = NEW.kodebarang
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'barang % tidak ditemukan', NEW.kodebarang;
    END IF;

    IF v_lokasi = 'Toko' THEN
        IF v_is_toko = 0 THEN
            RAISE EXCEPTION 'barang % tidak aktif di Toko', NEW.kodebarang;
        END IF;
        UPDATE barang SET stoktoko = stoktoko + NEW.jumlahmasuk WHERE kodebarang = NEW.kodebarang;
    ELSE
        IF v_is_gdg = 0 THEN
            RAISE EXCEPTION 'barang % tidak aktif di Gudang', NEW.kodebarang;
        END IF;
        UPDATE barang SET stokgudang = stokgudang + NEW.jumlahmasuk WHERE kodebarang = NEW.kodebarang;
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION fn_apply_penyesuaian_stok()
RETURNS TRIGGER
LANGUAGE plpgsql
SET search_path = stok_penjualan, public
AS $$
DECLARE
    v_lokasi    VARCHAR(6);
    v_is_toko   SMALLINT;
    v_is_gdg    SMALLINT;
    v_stok_toko INTEGER;
    v_stok_gdg  INTEGER;
BEGIN
    SELECT lokasi INTO v_lokasi
    FROM dokumen_penyesuaian
    WHERE id_penyesuaian = NEW.id_penyesuaian;

    IF v_lokasi IS NULL THEN
        RAISE EXCEPTION 'dokumen_penyesuaian % tidak ditemukan', NEW.id_penyesuaian;
    END IF;

    SELECT istoko, isgudang, stoktoko, stokgudang
    INTO v_is_toko, v_is_gdg, v_stok_toko, v_stok_gdg
    FROM barang
    WHERE kodebarang = NEW.kodebarang
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'barang % tidak ditemukan', NEW.kodebarang;
    END IF;

    IF v_lokasi = 'Toko' THEN
        IF v_is_toko = 0 OR v_stok_toko IS NULL THEN
            RAISE EXCEPTION 'barang % tidak aktif di Toko', NEW.kodebarang;
        END IF;
        IF v_stok_toko + NEW.jumlahselisih < 0 THEN
            RAISE EXCEPTION 'Stok Toko % tidak cukup (saat ini %, selisih %)', NEW.kodebarang, v_stok_toko, NEW.jumlahselisih;
        END IF;
        UPDATE barang SET stoktoko = stoktoko + NEW.jumlahselisih WHERE kodebarang = NEW.kodebarang;
    ELSE
        IF v_is_gdg = 0 OR v_stok_gdg IS NULL THEN
            RAISE EXCEPTION 'barang % tidak aktif di Gudang', NEW.kodebarang;
        END IF;
        IF v_stok_gdg + NEW.jumlahselisih < 0 THEN
            RAISE EXCEPTION 'Stok Gudang % tidak cukup (saat ini %, selisih %)', NEW.kodebarang, v_stok_gdg, NEW.jumlahselisih;
        END IF;
        UPDATE barang SET stokgudang = stokgudang + NEW.jumlahselisih WHERE kodebarang = NEW.kodebarang;
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION fn_apply_perpindahan_stok()
RETURNS TRIGGER
LANGUAGE plpgsql
SET search_path = stok_penjualan, public
AS $$
DECLARE
    v_is_toko   SMALLINT;
    v_is_gdg    SMALLINT;
    v_stok_toko INTEGER;
    v_stok_gdg  INTEGER;
BEGIN
    SELECT istoko, isgudang, stoktoko, stokgudang
    INTO v_is_toko, v_is_gdg, v_stok_toko, v_stok_gdg
    FROM barang
    WHERE kodebarang = NEW.kodebarang
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'barang % tidak ditemukan', NEW.kodebarang;
    END IF;

    IF NEW.asal = 'Gudang' AND NEW.tujuan = 'Toko' THEN
        IF v_is_gdg = 0 OR v_stok_gdg IS NULL OR v_stok_gdg < NEW.jumlah THEN
            RAISE EXCEPTION 'Stok Gudang % tidak cukup untuk pindah (tersedia %, diminta %)', NEW.kodebarang, COALESCE(v_stok_gdg, 0), NEW.jumlah;
        END IF;
        IF v_is_toko = 0 OR v_stok_toko IS NULL THEN
            RAISE EXCEPTION 'barang % belum aktif di Toko', NEW.kodebarang;
        END IF;
        UPDATE barang
        SET stokgudang = stokgudang - NEW.jumlah,
            stoktoko   = stoktoko + NEW.jumlah,
            nomorrak   = COALESCE(nomorrak, NEW.nomorrak)
        WHERE kodebarang = NEW.kodebarang;
    ELSIF NEW.asal = 'Toko' AND NEW.tujuan = 'Gudang' THEN
        IF v_is_toko = 0 OR v_stok_toko IS NULL OR v_stok_toko < NEW.jumlah THEN
            RAISE EXCEPTION 'Stok Toko % tidak cukup untuk pindah (tersedia %, diminta %)', NEW.kodebarang, COALESCE(v_stok_toko, 0), NEW.jumlah;
        END IF;
        IF v_is_gdg = 0 OR v_stok_gdg IS NULL THEN
            RAISE EXCEPTION 'barang % belum aktif di Gudang', NEW.kodebarang;
        END IF;
        UPDATE barang
        SET stoktoko   = stoktoko - NEW.jumlah,
            stokgudang = stokgudang + NEW.jumlah,
            kodearea   = COALESCE(kodearea, NEW.kodearea)
        WHERE kodebarang = NEW.kodebarang;
    END IF;

    RETURN NEW;
END;
$$;