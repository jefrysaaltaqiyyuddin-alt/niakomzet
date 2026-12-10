# NaikOmzet 🛒📈
### Smart Cashier & Manajemen UMKM Berbasis Digital
**Mitra: Toko Firman (Labuhan Ratu, Kedaton, Bandar Lampung)**

---

## 👥 Tim Pengembang (Kelas IF 23 Dx)
* **Faurel Ridho Permana** — NPM: 24312107
* **Jefry Altaqqiyuddin** — NPM: 24312109
* **Alfin Triwahyudi** — NPM: 24312135
* **M. Rizky Arya Seto** — NPM: 24312187
* **Ferdi Kurniawan** — NPM: 24312108

---

## 🛠️ Technology Stack (Sesuai `composer.json` & `package.json`)
* **Backend**: Laravel `^13.17` (PHP `^8.3`)
* **Frontend**: Vue.js `^3.4.0` (Composition API)
* **Bridge**: Inertia.js (`inertiajs/inertia-laravel ^2.0`, `@inertiajs/vue3 ^2.0.0`)
* **CSS Framework**: Tailwind CSS `^3.2.1`
* **Build Tool**: Vite `^8.0.0`
* **PDF Export**: `barryvdh/laravel-dompdf ^3.1`
* **Database**: MySQL (konfigurasi utama produksi) & SQLite (`:memory:` untuk pengujian PHPUnit)

---

## 🚀 Fitur Utama Sistem
1. **Dashboard Operasional & Analitik**:
   - Ringkasan Omzet Hari Ini, Estimasi Laba Kotor Hari Ini, Transaksi Hari Ini, Total Produk, Stok Menipis, dan Stok Habis.
   - Grafik tren omzet (7 Hari, 12 Minggu, Bulanan, Tahunan) beserta perbandingan persentase pertumbuhan antarperiode.
   - Daftar 5 Produk Terlaris, Produk Keuntungan Terbesar, Produk Penjualan Terendah, Stok Menipis, dan Transaksi Terbaru.
2. **Smart Cashier / POS (Pembayaran Tunai)**:
   - Pemilihan produk aktif dengan pencarian instan & filter kategori.
   - Agregasi otomatis item duplikat di keranjang sebelum validasi stok & `lockForUpdate()` di database.
   - Kalkulasi total & kembalian di backend, snapshot harga jual (`unit_price`) dan harga modal (`cost_price`), nomor invoice unik (`TRX-YYYYMMDD-XXXX`).
   - Modal struk siap cetak via browser (`window.print()`).
3. **Manajemen Produk & Kategori**:
   - CRUD Produk dengan pagination, sorting, filter kategori, filter status stok, upload foto via Laravel Storage (`public` disk), dan penghapusan foto lama saat diganti.
   - CRUD Kategori dengan pencarian, jumlah produk per kategori, dan proteksi hapus jika masih digunakan produk.
4. **Manajemen Stok (`stock_movements`)**:
   - Pencatatan otomatis setiap pergerakan stok (masuk, keluar, penyesuaian opname, penjualan POS, pembelian supplier).
   - Halaman khusus pemantauan status stok (Tersedia, Menipis, Habis) & riwayat pergerakan stok.
5. **Manajemen Supplier & Pembelian Barang (`purchases`)**:
   - CRUD Supplier dengan validasi relasi pembelian dan halaman detail supplier.
   - Pencatatan Pembelian/Restock (`PO-YYYYMMDD-XXXX`) terpisah dari transaksi penjualan, dengan konfirmasi stok atomik dan pencatatan `stock_movements`.
6. **Riwayat & Detail Transaksi**:
   - Filter invoice/pelanggan/barang, tanggal, kasir (khusus Admin), dan rentang nominal.
   - Pembatasan akses: Kasir hanya dapat melihat riwayat dan detail transaksi miliknya sendiri.
7. **Laporan Penjualan, Omzet & Laba Kotor + Ekspor**:
   - Rekap harian, mingguan, bulanan, tahunan berdasarkan rentang tanggal.
   - Perhitungan Laba Kotor berdasarkan snapshot HPP (`cost_price`) di `transaction_items`.
   - Ekspor **PDF** dan **Excel** sesuai filter aktif.
8. **Manajemen Pengguna & Activity Log**:
   - CRUD akun Admin/Kasir, reset password, aktivasi/nonaktivasi akun, proteksi Admin aktif terakhir, dan proteksi hapus akun berelasi.
   - Activity Log (hanya Admin) mencatat login, logout, transaksi, produk, stok, kategori, supplier, dan perubahan akun.

---

## 👥 Pembagian Role
* **Admin (Pemilik Toko)**: Akses penuh ke Dashboard, POS, Produk, Kategori, Stok, Supplier, Pembelian, seluruh Riwayat Transaksi, Laporan & Ekspor, Manajemen Pengguna, dan Activity Log.
* **Kasir (Petugas Kasir)**: Akses ke halaman POS, melakukan transaksi penjualan tunai, serta melihat riwayat & struk transaksi miliknya sendiri.

---

## ⚙️ Konfigurasi `.env` & Instalasi
1. **Install dependensi**:
   ```bash
   composer install
   npm install
   ```
2. **Konfigurasi `.env`**:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   Untuk **MySQL**, sesuaikan bagian berikut di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=naikomzet
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. **Storage link, migrasi, & seeder**:
   ```bash
   php artisan storage:link
   php artisan migrate --seed
   ```
4. **Build & jalankan server**:
   ```bash
   npm run build
   php artisan serve
   ```
   Akses di browser: **http://127.0.0.1:8000**

### Akun Demo (Hasil Seeder)
* **Pemilik Toko (Admin)**: `admin@naikomzet.com` | Password: `password`
* **Petugas Kasir (POS)**: `kasir@naikomzet.com` | Password: `password`

---

## 🧪 Pengujian Otomatis
```bash
php artisan test
```
Atau langsung via PHPUnit:
```bash
vendor/bin/phpunit
```
Cakupan pengujian meliputi autentikasi, otorisasi role, validasi produk & foto, agregasi keranjang & `lockForUpdate`, invoice unik, `stock_movements`, supplier & pembelian, laporan laba kotor berbasis snapshot HPP, ekspor PDF/Excel, serta proteksi akun Admin terakhir.
