# Panduan Instalasi dan Deployment Aplikasi Pinjam

Dokumen ini berisi langkah-langkah lengkap untuk memasang (menginstal) aplikasi Sistem Informasi Peminjaman Barang & Inventaris Sekolah (Pinjam) baik di lingkungan pengembangan lokal (localhost) maupun di server hosting internet (web host).

---

## 💻 1. Instalasi di Lingkungan Lokal (Localhost via XAMPP)

### Persyaratan Sistem:
*   XAMPP dengan **PHP 8.0 s/d 8.2** (atau versi lebih baru).
*   Database MySQL / MariaDB.
*   Modul Apache `mod_rewrite` diaktifkan (sudah aktif secara bawaan di XAMPP).

### Langkah-langkah:

1.  **Pindahkan Project**:
    Ekstrak atau salin folder proyek `Pinjam` ke dalam direktori root XAMPP Anda, biasanya di:
    *   Windows: `C:\xampp\htdocs\Pinjam`
    *   Linux: `/opt/lampp/htdocs/Pinjam`
    *   macOS: `/Applications/XAMPP/htdocs/Pinjam`

2.  **Aktifkan XAMPP**:
    Buka XAMPP Control Panel, lalu jalankan modul **Apache** dan **MySQL**.

3.  **Buat Database**:
    *   Buka browser dan akses halaman **phpMyAdmin** Anda (`http://localhost/phpmyadmin`).
    *   Buat database baru dengan nama **`db_pinjam`** (pilih collation `utf8mb4_general_ci`).

4.  **Impor Skema Database**:
    *   Pilih database `db_pinjam` yang baru saja Anda buat.
    *   Pilih tab **Import** (Impor) di menu atas phpMyAdmin.
    *   Klik **Choose File** (Pilih Berkas) dan cari berkas **`database.sql`** yang berada di dalam folder root proyek (`Pinjam/database.sql`).
    *   Gulir ke bawah dan klik tombol **Import** (Kirim/Go).
    *   Tunggu hingga semua tabel dan data seeder awal selesai dimasukkan.

5.  **Verifikasi Konfigurasi Lokal (`config.php`)**:
    Buka berkas `config.php` di dalam folder root proyek menggunakan teks editor Anda. Pastikan pengaturan di dalamnya sesuai dengan konfigurasi lokal XAMPP Anda:
    ```php
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'db_pinjam');
    define('BASE_URL', 'http://localhost/pinjam/public'); // Sesuaikan folder jika berbeda
    ```

6.  **Akses Aplikasi**:
    *   Buka browser dan buka alamat: **`http://localhost/pinjam/public`** (atau `http://localhost/Pinjam/public`).
    *   Gunakan akun bawaan sistem untuk masuk:
        *   **Administrator**: Username `admin` | Password `admin123`
        *   **Petugas**: Username `petugas` | Password `petugas123`
        *   **Guru**: Username `guru` | Password `guru123`
        *   **Murid**: Username `murid` | Password `murid123`

---

## 🌐 2. Deployment ke Server Web Hosting (cPanel / Shared Hosting)

### Persyaratan Hosting:
*   Penyedia Hosting yang mendukung **PHP 8.0 s/d 8.2** (atau versi lebih tinggi).
*   Basis data MySQL/MariaDB dengan phpMyAdmin.
*   Akses ke cPanel File Manager.

### Langkah-langkah:

1.  **Arsipkan File Proyek**:
    Kemas seluruh file di dalam direktori proyek lokal Anda (kecuali berkas `database.sql` untuk mengurangi ukuran file jika diinginkan) ke dalam format berkas **`.zip`**.

2.  **Unggah File ke cPanel**:
    *   Masuk ke akun cPanel hosting Anda, lalu pilih **File Manager**.
    *   Masuk ke direktori tujuan (biasanya **`public_html`** jika ini domain utama Anda, atau folder subdomain jika menggunakan subdomain).
    *   Klik tombol **Upload**, pilih file `.zip` proyek Anda, lalu tunggu hingga proses unggah selesai.
    *   Ekstrak file `.zip` tersebut di dalam direktori hosting Anda.

3.  **Buat Database MySQL Baru di Hosting**:
    *   Di cPanel, cari dan buka menu **MySQL® Database Wizard** atau **MySQL® Databases**.
    *   Buat database baru (misalnya: `namapengguna_dbpinjam`).
    *   Buat user database baru (misalnya: `namapengguna_userpinjam`) beserta kata sandinya. **Catat nama database, user, dan kata sandi ini!**
    *   Tambahkan user tersebut ke database baru dengan mencentang pilihan **ALL PRIVILEGES** (Semua Hak Akses).

4.  **Impor Database via phpMyAdmin Hosting**:
    *   Kembali ke halaman utama cPanel, buka **phpMyAdmin**.
    *   Pilih nama database baru yang telah Anda buat di kolom sebelah kiri.
    *   Pilih tab **Import**, unggah berkas **`database.sql`** yang berasal dari komputer Anda, lalu klik tombol **Import** (Kirim).

5.  **Edit File Konfigurasi Produksi (`config.php`)**:
    Di dalam File Manager cPanel, edit file **`config.php`** di folder root proyek Anda. Ubah nilainya agar sesuai dengan detail hosting Anda:
    ```php
    define('DB_HOST', 'localhost'); // Sebagian besar hosting menggunakan localhost
    define('DB_USER', 'namapengguna_userpinjam'); // Masukkan user database hosting
    define('DB_PASS', 'kata_sandi_anda');         // Masukkan password database hosting
    define('DB_NAME', 'namapengguna_dbpinjam');   // Masukkan nama database hosting
    define('BASE_URL', 'https://nama-domain-anda.com'); // Masukkan domain HTTPS Anda
    ```

6.  **Pengaturan Document Root (PENTING untuk Keamanan)**:
    Ada dua cara agar domain Anda mengarah ke folder `public/`:
    *   **Metode A (Rekomendasi Utama - Melalui cPanel)**:
        Jika hosting Anda mendukung pengaturan Document Root domain, ubah Document Root domain tersebut agar mengarah ke folder **`public_html/public`** (bukan sekadar `public_html/`). Ini akan menyembunyikan source code core di folder `app/` agar aman dari akses web langsung.
    *   **Metode B (Menggunakan `.htaccess` bawaan)**:
        Jika hosting Anda tidak mengizinkan pengubahan Document Root (misalnya shared hosting standar), Anda tidak perlu khawatir. File **`.htaccess`** yang ada di folder root proyek akan secara otomatis mengalihkan semua lalu lintas pengunjung ke folder `public/` dengan aman.

7.  **Konfigurasi Tambahan untuk Keamanan Produksi**:
    *   **Matikan Display Errors**:
        Di cPanel, cari menu **Select PHP Version** -> pilih tab **Options**, lalu hilangkan centang atau setel **`display_errors`** ke **`Off`**. Hal ini mencegah bocornya pesan debug database/path folder saat terjadi kendala sistem.
    *   **Keberadaan `install.php`**:
        Pastikan berkas `install.php` sudah dihapus dari direktori proyek hosting Anda (sudah kami hapus di rilis ini).

8.  **Uji Coba Domain**:
    Buka browser Anda dan akses alamat domain Anda (misalnya: `https://nama-domain-anda.com`). Halaman login modern Sistem Peminjaman & Inventaris akan tampil dan siap digunakan.
