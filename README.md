# Bank Sampah Pak Toni

Sistem operasional **bank sampah** berbasis web untuk mengelola setoran sampah nasabah menjadi saldo dan poin, merekap stok, menangani pencairan dana, menjual hasil setoran ke mitra, mengolah sampah menjadi produk bernilai, serta memublikasikan konten edukasi dan katalog merchandise ke publik.

Dibangun menggunakan **Laravel 13**, **Livewire 4 SFC**, dan **MaryUI** dengan tema **GreenNature** (*dark forest green* & *warm cream*).

---

## Tech Stack

| Area | Tools & Packages |
| --- | --- |
| Backend | PHP 8.3, Laravel 13, Fortify 1 (Authentication & 2FA) |
| Frontend | Livewire 4 (SFC), MaryUI, Tailwind CSS 4, DaisyUI 5 |
| Database | PostgreSQL (Production), SQLite In-Memory (Testing) |
| Tooling | Laravel Boost MCP, Laravel Pail, Laravel Pint, PHPUnit 12 |

---

## Fitur Utama

### Halaman Publik
- **Landing Page**: Ringkasan statistik, artikel edukasi terbaru, produk unggulan, dan alur kerja sistem.
- **Edukasi**: Kumpulan artikel publik lengkap dengan galeri foto.
- **Merchandise**: Katalog produk hasil olahan sampah.

### Panel Nasabah
- **Dashboard**: Informasi saldo tersedia, saldo tertahan, dan total poin.
- **Histori Tabungan**: Riwayat transaksi setoran sampah nasabah.
- **Pencairan Saldo**: Pengajuan penarikan saldo (tunai maupun transfer).
- **Poin & Merchandise**: Riwayat perolehan/penggunaan poin serta penukaran merchandise.

### Panel Admin & Owner
- **Master Data**: Manajemen Nasabah, Kategori Sampah, Barang Sampah (beserta riwayat harga), Produk, dan Mitra.
- **Transaksi**: Pencatatan Nabung, Sedekah, Pencairan, Penjualan ke Mitra, Pengolahan, dan Tukar Poin.
- **Inventory & Release Saldo**: *Snapshot* stok per kategori serta alur pelepasan (*release*) saldo nasabah setelah mitra melakukan pembayaran.
- **Histori Poin & Edukasi**: Riwayat mutasi poin serta CMS artikel edukasi (gambar sampul + galeri).
- **Dashboard Operasional**: Ringkasan saldo, kategori aktif, dan rekap transaksi bulan berjalan.

---

## Setup Lokal

Pastikan **PHP 8.3**, **Composer**, **Node.js & npm**, serta **PostgreSQL** sudah terpasang di lingkungan lokal Anda.

```bash
# 1. Install dependencies
composer install
npm install

# 2. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 3. Migrasi & seeding database (pastikan PostgreSQL aktif dan konfigurasi .env sudah sesuai)
php artisan migrate --seed

# 4. Jalankan server, queue, dan Vite
composer run dev
