# Sistem Informasi Peminjaman Barang & Inventaris Sekolah (Pinjam)

Sistem Informasi Peminjaman Barang dan Inventaris Sekolah adalah aplikasi berbasis web yang dirancang untuk membantu sekolah dalam mengelola aset barang inventaris secara terpusat, mengotomatisasi pengajuan peminjaman barang, serta menyediakan riwayat pengembalian barang yang transparan dan akurat.

---

## 🛠️ Framework & Teknologi yang Digunakan

*   **Backend**: Native PHP dengan arsitektur **MVC (Model-View-Controller)** murni tanpa framework eksternal (seperti Laravel/CodeIgniter) untuk efisiensi performa maksimal.
*   **Database**: MySQL / MariaDB dengan koneksi **PDO (PHP Data Objects)** yang aman terhadap SQL Injection.
*   **Autoloading**: Autoloader kustom yang kompatibel dengan standar **PSR-4** namespace.
*   **Frontend**: Vanilla HTML5, CSS3 kustom (desain modern premium ala SaaS dengan font Inter & ikon FontAwesome), dan Vanilla Javascript untuk interaksi dinamis (AJAX autocomplete, notifikasi, dan pengelolaan modal).
*   **Routing**: Front Controller Pattern (`public/index.php`) yang memetakan URL secara bersih dan dinamis.

---

## 📐 Arsitektur Folder Proyek

```text
Pinjam/
├── app/                    # Kode Inti Aplikasi (Akses Dibatasi)
│   ├── Config/             # Konfigurasi Sistem (Database & Autoloader)
│   ├── Controllers/        # Logika Pengendali HTTP Request (Controller)
│   ├── Models/             # Struktur Data & Kueri Database (Model)
│   └── Views/              # File Tampilan HTML/PHP (View)
│       ├── auth/           # Halaman Login
│       ├── layouts/        # Header & Footer Sidebar Utama
│       └── [modul]/        # Tampilan untuk barang, peminjaman, pengguna, dll.
├── public/                 # Publik Web Root (Hanya folder ini yang diakses web)
│   ├── assets/             # File CSS & JS Frontend
│   ├── favicon.svg         # Logo Tab Browser Kustom (Favicon)
│   ├── index.php           # File Pertama yang Dieksekusi (Front Controller)
│   └── .htaccess           # Aturan URL Rewrite untuk folder public
├── .htaccess               # Aturan URL Rewrite utama untuk Server/Hosting
├── config.php              # Pengaturan Database & Domain Utama
└── database.sql            # Ekspor Database Awal Siap Impor
```

---

## 🌟 Fitur Utama Aplikasi

1.  **Dashboard Informatif**: Statistik jumlah barang, total peminjaman aktif, grafik tren, serta daftar aktivitas sistem terbaru secara sekilas.
2.  **Manajemen Aset & Barang**: Kelola kode barang unik, merk, model, nomor seri, lokasi simpan, stok total, stok tersedia, kondisi fisik (Baik, Rusak, Hilang), serta kategori barang.
3.  **Role-Based Access Control (RBAC)**: Pembatasan akses berdasarkan 4 peran utama:
    *   **Administrator**: Akses penuh ke seluruh fitur sistem termasuk data pengguna dan pengaturan sistem.
    *   **Petugas Inventaris**: Mengelola data barang, kategori, lokasi, serta menyetujui peminjaman dan memproses pengembalian.
    *   **Guru**: Mengajukan pinjaman barang untuk KBM dan mengelola profil pribadi.
    *   **Murid**: Mengajukan pinjaman barang untuk praktikum/kegiatan sekolah.
4.  **Sistem Pengaturan Dinamis**: Mengubah nama sekolah/aplikasi, alamat, telepon, email, dan teks footer secara langsung dari menu pengaturan tanpa menyentuh baris kode.
5.  **Log Audit Aktivitas**: Mencatat setiap aksi pengguna (login, logout, tambah barang, dll.) lengkap dengan timestamp dan deteksi IP Address yang bersih (`127.0.0.1`).
6.  **Sistem Notifikasi Real-time**: Pemberitahuan otomatis ketika pengajuan pinjaman disetujui, ditolak, atau jatuh tempo pengembalian.
7.  **Import Pengguna Massal via CSV**: Mengimpor puluhan hingga ratusan pengguna baru sekaligus menggunakan template CSV bawaan dengan fitur validasi duplikat username/email secara instan.

---

## 📝 Daftar Perubahan Terbaru (Changelog)

*   **Pembaruan Keamanan & Deployment**:
    *   Menghapus berkas `install.php` demi mencegah instalasi ulang ilegal di server publik.
    *   Menambahkan file `database.sql` berisi struktur skema terbaru dan seeder awal siap pakai.
    *   Menambahkan konfigurasi `.htaccess` root agar aplikasi dapat berjalan mulus di hosting biasa (*Shared Hosting*).
*   **Modul Pengaturan Identitas Sekolah & Footer**:
    *   Membuat tabel database `settings` dan model `Setting.php` untuk memuat data instansi dinamis.
    *   Membuat interface `SettingController.php` dan menu Pengaturan di dashboard Admin.
    *   Sinkronisasi otomatis antara pengisian Nama Sekolah dan Teks Footer via Javascript di form pengaturan.
*   **Redesain Halaman Login**:
    *   Mengubah halaman masuk menjadi *Split Screen Layout* premium.
    *   Menghilangkan panel pembantu akun demo untuk meningkatkan aspek privasi & keamanan.
*   **Penyelarasan Favicon**:
    *   Mengganti favicon standar XAMPP dengan desain logo 3D Box kustom SVG (`favicon.svg`) beraksen biru-indigo.
*   **Perbaikan IP Address di Log Audit**:
    *   Menormalisasi IP loopback IPv6 (`::1`) pada server lokal menjadi IPv4 (`127.0.0.1`) agar log audit terlihat rapi.
*   **Fix Namespace Footer**:
    *   Mengatasi fatal error Class `AppConfig` not found pada layout footer dengan menggunakan *fully qualified class name*.
