# Sistem Manajemen Stok Barang Warung UMKM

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
  - `dokumen_penyesuaian` — Pengelolaan dokumen penyesuaian stok.
  - `pegawai` — Pengelolaan data pegawai
  - `pemasok` — Pengelolaan data pemasok
  - `pemasok_barang` — Pengelolaan relasi/data barang per pemasok
  - `penerimaan_stok` — Pengelolaan data penerimaan stok

## Tools yang Dibutuhkan
- **XAMPP** — Menyediakan web server **Apache** untuk menjalankan file PHP secara lokal.
- **PostgreSQL** — Sistem manajemen basis data relasional tempat menyimpan skema, tabel, dan data aplikasi.
- **DBeaver** — Klien database untuk menghubungkan ke PostgreSQL serta mengeksekusi skrip SQL (`skema.sql` dan `dummy_data.sql`).
- **Visual Studio Code (VS Code)** — Editor kode untuk membuka, memeriksa, dan menyesuaikan konfigurasi koneksi database pada file `config/db.php`.
- **Web Browser** — Untuk membuka dan menguji halaman aplikasi melalui `localhost`.

## Cara Menjalankan Proyek

> **Catatan penting:** Tetapkan terlebih dahulu nama folder proyek yang akan digunakan di dalam direktori `htdocs` (misalnya `penjualan` atau nama lain yang disepakati) sebelum menjalankan aplikasi, agar URL `localhost` dan alur akses halamannya konsisten saat dijalankan maupun diuji.

### 1. Siapkan & Isi Database di DBeaver
1. Pastikan layanan **PostgreSQL** sudah aktif, lalu buka **DBeaver** dan hubungkan ke koneksi PostgreSQL lokalmu.
2. Buka dan jalankan file `database/skema.sql` terlebih dahulu untuk membuat skema `penjualan`, seluruh tabel, relasi (*foreign key*), dan aturan validasi (*check constraint*).
3. Setelah seluruh objek database terbuat tanpa *error*, buka dan jalankan file `database/dummy_data.sql` untuk mengisi data awal/contoh ke dalam tabel.

### 2. Sesuaikan Konfigurasi Koneksi di VS Code
1. Buka folder proyek di **Visual Studio Code**.
2. Buka file `config/db.php`, lalu sesuaikan parameter koneksi PostgreSQL (seperti *host*, *port*, nama database, *username*, dan *password* pribadi PostgreSQL milikmu).
3. Simpan perubahan (`Ctrl + S`) dan pastikan tidak ada kredensial sensitif/rahasia yang ikut ter-*commit* ke repositori publik.

### 3. Tetapkan Folder Proyek & Aktifkan Apache di XAMPP
1. Tentukan nama folder proyek yang dipakai, lalu tempatkan folder tersebut di dalam direktori `htdocs` pada **XAMPP** (contoh: `C:\xampp\htdocs\<nama-folder>`).
2. Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** hingga statusnya aktif/berjalan.

### 4. Akses Halaman Aplikasi di Browser
1. Buka browser dan akses halaman utama aplikasi menggunakan `<nama-folder>` yang sudah ditetapkan:
   `http://localhost/<nama-folder>/dashboard%20utama/index.php`
2. Untuk membuka modul/entitas tertentu secara langsung, akses file di dalam folder `tabel/`, misalnya:
   - `http://localhost/<nama-folder>/tabel/barang.php`
   - `http://localhost/<nama-folder>/tabel/barang_gudang.php`
   - `http://localhost/<nama-folder>/tabel/barang_toko.php`
   - `http://localhost/<nama-folder>/tabel/penerimaan_stok.php`
   - `http://localhost/<nama-folder>/tabel/dokumen_penyesuaian.php`
