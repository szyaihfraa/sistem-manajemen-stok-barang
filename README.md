# Sistem Manajemen Stok Barang UMKM

Aplikasi web CRUD (PHP + PostgreSQL) untuk mengelola stok barang, alur keluar-masuk dan penyesuaian stok, serta data operasional terkait pada skema `penjualan`[cite: 1, 9, 12].

Proyek Basis Data — Kelompok 8[cite: 1, 11].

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
  - `db.php` — Pengaturan dan koneksi database PostgreSQL[cite: 9, 12]
- **`dashboard utama/`**
  - `index.php` — Halaman utama / dashboard aplikasi[cite: 9]
- **`database/`**
  - `skema.sql` — Pembuatan skema `penjualan`, tabel, relasi (*foreign key*), dan validasi (*check constraint*)[cite: 9, 12]
  - `dummy_data.sql` — Data awal / data contoh untuk pengujian[cite: 9, 12]
- **`tabel/`**
  - `barang.php` — Pengelolaan data barang utama[cite: 6, 9, 12]
  - `barang_gudang.php` — Pengelolaan stok di gudang[cite: 6, 9, 12]
  - `barang_toko.php` — Pengelolaan stok di toko[cite: 6, 9, 12]
  - `detail_penerimaan.php` — Rincian penerimaan barang[cite: 6, 9, 12]
  - `detail_penyesuaian_stok.php` — Rincian penyesuaian stok[cite: 6, 9, 12]
  - *(Sesuaikan atau tambahkan file lain yang ada di dalam folder `tabel/`)*[cite: 1, 6, 9]

## Cara menjalankan

1. Buka **DBeaver** (atau klien PostgreSQL), lalu jalankan `database/skema.sql` terlebih dahulu, disusul `database/dummy_data.sql`[cite: 9, 12].
2. Sesuaikan konfigurasi koneksi database pada `config/db.php`[cite: 9, 12].
3. Pastikan proyek berada di dalam folder `htdocs` pada **XAMPP**, aktifkan **Apache**, lalu buka di browser melalui `http://localhost/<nama-folder>/`[cite: 1, 9, 12].
