# Sistem Informasi IPL

Aplikasi web manajemen **Iuran Pemeliharaan Lingkungan (IPL)** untuk perumahan, dibangun dengan **Laravel 11** dan **PHP 8.2**. Aplikasi ini menangani penagihan IPL untuk unit **rumah** dan **kios**, pembayaran online melalui **Midtrans**, pencatatan keuangan, tunggakan, laporan, serta prediksi risiko tunggakan menggunakan metode **C4.5**.

> **Disclaimer:** Seluruh data di dalam aplikasi dan file `db_ipl.sql` (warga, properti, tagihan, pembayaran, transaksi keuangan, dan sebagainya) adalah **data fiktif/dummy** yang dibuat untuk keperluan demo, pembelajaran, dan penelitian. Data tersebut bukan data warga atau transaksi nyata.

## Fitur

**Admin**
- Dashboard ringkasan tagihan, pembayaran, dan tunggakan.
- Manajemen pengguna (warga) dan properti (rumah/kios, pemilik/penyewa).
- Pengaturan komponen dan tarif IPL berbasis periode.
- Generate tagihan bulanan (termasuk generate khusus properti kosong).
- Verifikasi dan riwayat pembayaran, termasuk pembayaran massal.
- Manajemen keuangan per jenis dana (pemasukan/pengeluaran).
- Monitoring tunggakan dengan status penanganan.
- Laporan dan ekspor data.
- Prediksi risiko tunggakan dengan metode C4.5 (7 periode bergulir).

**Warga**
- Dashboard tagihan pribadi.
- Lihat detail properti, tagihan, dan riwayat pembayaran.
- Pembayaran tagihan tunggal maupun massal melalui Midtrans.
- Ubah profil, nomor telepon, dan kata sandi.

## Teknologi

- Laravel 11 / PHP 8.2
- MySQL/MariaDB (SQLite didukung untuk pengembangan)
- Blade + Vite + Tailwind CSS
- Midtrans (Snap) untuk pembayaran online

## Kredensial Admin

| Username | Password |
|----------|----------|
| `administrator` | `Admin@12345` |

> Segera ubah kata sandi default setelah login, terutama jika aplikasi dipublikasikan. Akun warga hasil seeding wajib mengganti kata sandi saat login pertama.

## Cara Menjalankan

### Prasyarat

- PHP 8.2+ beserta ekstensi standar Laravel
- Composer
- Node.js 18+ dan npm
- MySQL/MariaDB (disarankan) atau SQLite

### Langkah

1. **Install dependency**

   ```bash
   composer install
   npm install
   ```

2. **Siapkan environment**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Sesuaikan koneksi database pada `.env`, contoh:

   ```env
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_ipl
   DB_USERNAME=root
   DB_PASSWORD=

   # Untuk development HTTP lokal, set false agar cookie login tersimpan
   SESSION_SECURE_COOKIE=false
   ```

3. **Siapkan database** (pilih salah satu)

   **Opsi A — Import data demo (disarankan, sudah berisi akun admin dan data fiktif):**

   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_ipl"
   mysql -u root -p db_ipl < db_ipl.sql
   ```

   **Opsi B — Migrasi database kosong:**

   ```bash
   php artisan migrate
   php artisan db:seed
   ```

   Catatan: `db:seed` menjalankan `ResearchDatasetSeeder` yang membutuhkan akun admin dan file dataset C4.5 di `storage/app/c45/`, serta menghapus data IPL non-admin. Untuk database kosong tanpa dataset, cukup jalankan `php artisan migrate` lalu buat akun admin secara manual. Jenis dana (`fund_types`) juga perlu dibuat manual sebelum memakai fitur keuangan.

4. **Build frontend**

   ```bash
   # Mode development (hot reload)
   npm run dev

   # Atau build untuk produksi
   npm run build
   ```

5. **Jalankan server**

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`, lalu login dengan akun admin di atas.

### Konfigurasi Midtrans (opsional)

Isi variabel berikut pada `.env` untuk mengaktifkan pembayaran online:

```env
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```

Tanpa kredensial Midtrans, alur pembuatan pembayaran Midtrans tidak akan berfungsi, tetapi fitur lain tetap dapat digunakan.

## Pengujian

```bash
php artisan test
```

Untuk menjalankan satu test tertentu:

```bash
php artisan test --filter=NamaTest
```

> `phpunit.xml` tidak mengganti database ke SQLite. Test yang memakai `DatabaseTransactions` akan berjalan pada database yang aktif di `.env`, jadi migrasikan database tersebut terlebih dahulu dan jangan gunakan perintah refresh yang merusak data penting.

## Struktur Singkat

```text
app/
  Http/Controllers/   Controller Admin, Auth, User, dan Payment
  Models/             Model Eloquent (User, Property, Invoice, dsb.)
  Services/           Logika bisnis (tagihan, pembayaran, C4.5, keuangan)
config/c45.php        Pohon keputusan C4.5 (read-only)
database/             Migrasi dan seeder
resources/views/      Tampilan Blade (admin, user, auth, layouts)
routes/web.php        Routing web
storage/app/c45/      Dataset/model C4.5
db_ipl.sql            Dump database demo (data fiktif)
```

## Lisensi

Proyek ini menggunakan lisensi MIT.
