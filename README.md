# Sistem Manajemen Stok Barang UMKM

Aplikasi web CRUD (PHP + PostgreSQL) untuk mengelola stok barang, alur keluar-masuk dan penyesuaian stok, serta data operasional terkait pada skema `penjualan`.

Proyek Basis Data — Kelompok 8.

Nama Anggota Kelompok:
1. Caldero Loritz (M0403251013)
2. Syifa Az Zahra (M0403251061)
3. Nina Salamah (M0403251146)

## Proses bisnis utama

Alur pengelolaan stok & transaksi pada sistem:

```text
Pemasok -> Penerimaan Stok -> Barang Gudang / Barang Toko -> Penyesuaian Stok
```

## Struktur folder dan isinya

- **`config/`**
  - `db.php` — Pengaturan dan koneksi database PostgreSQL.
- **`dashboard utama/`**
  - `index.php` — Halaman utama / dashboard aplikasi.
- **`database/`**
  - `skema.sql` — Pembuatan skema `penjualan`, tabel, relasi (*foreign key*), dan validasi (*check constraint*).
  - `dummy_data.sql` — Data awal / data contoh untuk pengujian.
- **`tabel/`**
  - `barang.php` — Pengelolaan data barang utama.
  - `barang_gudang.php` — Pengelolaan stok di gudang.
  - `barang_toko.php` — Pengelolaan stok di toko.
  - `detail_penerimaan.php` — Rincian penerimaan barang.
  - `detail_penyesuaian_stok.php` — Rincian penyesuaian stok.
  - *(Sesuaikan atau tambahkan file lain yang ada di dalam folder `tabel/`).

## Cara menjalankan

1. Buka **DBeaver** (atau klien PostgreSQL), lalu jalankan `database/skema.sql` terlebih dahulu, disusul `database/dummy_data.sql`.
2. Sesuaikan konfigurasi koneksi database pada `config/db.php`.
3. Pastikan proyek berada di dalam folder `htdocs` pada **XAMPP**, aktifkan **Apache**, lalu buka di browser melalui `http://localhost/<nama-folder>/`.
