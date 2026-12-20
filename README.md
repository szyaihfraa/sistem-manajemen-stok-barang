# Sistem Manajemen Stok Barang Warung UMKM (`stok_penjualan`)

Aplikasi web inventori modular (PHP PDO + PostgreSQL) dengan kontrol akses berbasis peran (*Owner* / *Staff*), transaksi atomik, pemetaan error terpusat (`helpers.php`), serta pengelolaan stok dan rekonsiliasi pada skema `stok_penjualan`.

Proyek Basis Data — Kelompok 8.

**Anggota Kelompok:**
1. Caldero Loritz (M0403251013)
2. Syifa Az Zahra (M0403251061)
3. Nina Salamah (M0403251146)

## Fitur Utama
- **RBAC (Role-Based Access Control):** Pemisahan hak akses antara *Owner* dan *Staff*.
- **Integritas Data & Stok:** *Foreign key* (`ON DELETE RESTRICT`), `CHECK` constraint, dan logika validasi/trigger untuk mencegah stok negatif.
- **Transaksi Atomik & Error Mapping:** Eksekusi mutasi stok yang konsisten dengan pemetaan pesan error terpusat di `helpers.php`.
- **Pelacakan & Rekonsiliasi:** Pencatatan penerimaan, perpindahan/penyesuaian stok, serta laporan rekonsiliasi.

## Proses Bisnis Utama

```text
Pemasok -> Penerimaan Stok -> Penyimpanan / Perpindahan Stok -> Penyesuaian & Rekonsiliasi
```

## Struktur Folder dan Isinya

- **`database/`** — Skrip DDL/DML, definisi skema `stok_penjualan`, constraint, trigger, dan data uji.
- **`laporan/`** — Halaman rekap dan rekonsiliasi stok (misalnya `rekonsiliasi.php`).
- **`master/`** — Pengelolaan data master & akun (`barang.php`, `pegawai.php`, `pemasok.php`, `akun_staf.php`).
- **`transaksi/`** — Alur mutasi dan perpindahan stok (misalnya `perpindahan.php`).
- **`db.php`** — Koneksi PDO ke PostgreSQL dan pengaturan `search_path` ke `stok_penjualan, public`.
- **`helpers.php`** — Fungsi bantu, validasi, dan pemetaan error database.
- **`index.php`** — Halaman utama / dashboard aplikasi.
- **`login.php`** — Autentikasi pengguna dan inisiasi sesi.
- **`logout.php`** — Penghapusan sesi / keluar dari aplikasi.

## Tools yang Dibutuhkan
- **XAMPP** — Menyediakan web server **Apache** untuk menjalankan PHP secara lokal.
- **PostgreSQL** — DBMS relasional dengan ekstensi PDO (`pdo_pgsql`) aktif di PHP.
- **DBeaver** — Klien database untuk membuat skema serta menjalankan skrip SQL di folder `database/`.
- **Visual Studio Code (VS Code)** — Editor untuk memeriksa kode dan menyesuaikan konfigurasi koneksi.
- **Web Browser** — Untuk mengakses aplikasi melalui `localhost`.

## Cara Menjalankan Proyek

### 1. Siapkan & Isi Database di DBeaver
1. Pastikan layanan **PostgreSQL** aktif, lalu hubungkan **DBeaver** ke database tujuan.
2. Jalankan skrip struktur/skema di folder `database/` terlebih dahulu untuk membuat skema `stok_penjualan`, tabel, constraint, dan fungsi/trigger.
3. Jalankan skrip data awal/uji (jika diperlukan) setelah seluruh objek terbentuk tanpa error.

### 2. Sesuaikan Konfigurasi Koneksi
1. Buka `db.php` di **VS Code** dan sesuaikan `host`, `port`, `dbname`, `user`, dan `password` PostgreSQL.
2. Simpan perubahan (`Ctrl + S`).
3. **Catatan keamanan:** Jangan menyimpan kredensial asli/rahasia di repositori publik; gunakan variabel *environment* atau file konfigurasi lokal yang diabaikan Git.

### 3. Tempatkan Proyek di `htdocs` & Jalankan Apache
1. Salin/letakkan folder proyek ke `C:\xampp\htdocs\stok_penjualan` (atau nama folder lain yang konsisten dengan URL).
2. Buka **XAMPP Control Panel** dan klik **Start** pada **Apache**.

### 4. Akses Aplikasi di Browser
- Halaman utama: `http://localhost/stok_penjualan/index.php`
- Login: `http://localhost/stok_penjualan/login.php`
- Master barang: `http://localhost/stok_penjualan/master/barang.php`
- Manajemen akun staf: `http://localhost/stok_penjualan/master/akun_staf.php`
- Perpindahan stok: `http://localhost/stok_penjualan/transaksi/perpindahan.php`
- Rekonsiliasi: `http://localhost/stok_penjualan/laporan/rekonsiliasi.php`
