# Warunghub

Direktori warung lokal untuk area kampus: pencarian warung, cakupan antar terverifikasi, status menu harian, dan rekomendasi makan sesuai budget yang bisa langsung ditanyakan ke warung lewat WhatsApp. Tidak ada akun pelanggan, checkout, atau pembayaran di aplikasi.

Acuan produk: `Warunghub_PRD_v1.1.md`.

## Stack

- Laravel 12, PHP 8.2+
- MySQL 8
- Blade, Tailwind CSS 3, Alpine.js, Vite
- Tanpa framework frontend tambahan

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Isi kredensial MySQL di `.env`, lalu:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Seed membuat dua akun dan tiga warung contoh (satu terbit lengkap, satu terbit dengan tarif perlu konfirmasi, satu draf).

Akun admin (internal, tidak bisa didaftarkan publik):

- Email: `admin@warunghub.id`
- Kata sandi: `password`

Akun pemilik warung contoh:

- Email: `pemilik@warunghub.id`
- Kata sandi: `password`
- Warung contoh `Ayam Bakar Sultan` sudah terhubung ke akun ini.

Ganti kata sandi ini sebelum dipakai di jaringan mana pun.

## Deployment produksi

Checklist minimum sebelum rilis:

1. Isi `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, dan kredensial MySQL khusus aplikasi (bukan `root`).
2. Install dan build di server:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

3. **Jangan jalankan `db:seed` di production.** Seeder berisi data demo dan akun dengan kata sandi default. Seeder otomatis dilewati saat `APP_ENV=production`. Buat akun admin pertama dengan:

```bash
php artisan warunghub:create-admin
```

4. Arahkan document root web server ke folder `public/`, aktifkan HTTPS, dan pastikan folder `storage/` serta `bootstrap/cache/` dapat ditulis oleh proses PHP.
5. Jalankan `php artisan about` dan cek `/up` setelah deploy, lalu uji login admin, direktori, dan form Pilih Budget.
6. Backup database dan `storage/app/public` secara berkala (lihat bagian Backup).

## Peran pengguna

| Peran | Akses |
| --- | --- |
| Admin | `/admin` — semua warung, kategori, lokasi, cakupan antar, ketersediaan, analitik, audit, publikasi |
| Pemilik warung | `/pemilik` — profil warung miliknya, menu dan kombinasi, konfirmasi ketersediaan harian, ajukan verifikasi |

Pemilik dapat mendaftar sendiri lewat `/daftar`. Registrasi selalu membuat peran pemilik; peran admin tidak bisa dipilih dari form. Setelah data warung lengkap, pemilik mengajukan verifikasi dan admin menerbitkan warung ke direktori publik. Aturan cakupan, tarif, dan verifikasi wilayah tetap dikelola admin.

## Perintah harian

```bash
php artisan migrate            # migration baru
php artisan db:seed            # data contoh (setelah migrate:fresh)
npm run dev                    # Vite dev server
npm run build                  # aset produksi
php artisan test               # seluruh test
```

Test memakai database `warunghub_test` (lihat `phpunit.xml`). Buat dulu database tersebut:

```sql
CREATE DATABASE warunghub_test;
```

## Alur pembeli

1. Tujuan antar hanya dari GPS: Warunghub menyimpan koordinat persis perangkat, tanpa memilih titik publik mana pun dan tanpa memilih titik terdekat.
2. Koordinat tersebut dicocokkan ke wilayah layanan (kelurahan) yang memuatnya lewat radius geofence yang ditetapkan admin. Tidak ada snap ke "GKU" atau "Kantor Kecamatan".
3. Titik GPS diingat di sesi, jadi navigasi ke detail warung atau halaman Pilih Budget tidak perlu mengaktifkan GPS ulang. Tombol "Lupakan lokasi" mengosongkannya.
4. Kalau GPS ditolak atau koordinat berada di luar semua radius wilayah, sistem menyatakannya dan tidak menebak area.
5. Filter cepat "Buka sekarang" dan "Termurah" di direktori.
6. Kartu warung menampilkan status buka, harga mulai, jumlah menu tersedia, ongkir, dan minimum pembelian.
7. Di halaman warung, tambah menu dengan stepper, isi jumlah orang dan waktu layanan. Panel pesanan menghitung estimasi atau menandai biaya yang belum pasti.
8. Tombol WhatsApp menyusun pesan pesanan lengkap berisi koordinat tujuan; tombol salin nomor tetap tersedia. Tidak ada transaksi di aplikasi.

Halaman publik yang tersedia hanya direktori (`/`), detail warung (`/warung/{slug}`), dan Pilih Budget (`/rekomendasi`). Halaman daftar wilayah dihapus; pencocokan wilayah terjadi otomatis dari GPS.

## Alur kerja admin

1. Tambah draf warung: profil, wilayah, jadwal tujuh hari, kategori.
2. Tambah menu (harga > 0) dan kombinasi makan (paket satu orang atau nasi + lauk).
3. Tambah aturan cakupan per titik tujuan atau wilayah, lengkapi ongkir, kemasan, biaya pesanan, lalu verifikasi tarif.
4. Uji kecocokan lewat form di halaman cakupan sebelum menerbitkan.
5. Terbitkan warung. Sistem menolak publikasi bila syarat PRD belum lengkap.
6. Konfirmasi status menu harian satu per satu atau massal; masa berlaku maksimal sampai tengah malam lokal.

Dokumentasi perilaku inti ada di:

- `app/Domain/RecommendationEngine.php` untuk aturan REC01-REC04
- `app/Domain/Schedule.php` untuk irisan jam buka dan jam antar, termasuk lintas tengah malam
- `app/Http/Controllers/Pemilik/` untuk area pemilik warung
- `tests/Feature/RecommendationRulesTest.php` untuk kasus uji hitungan dan kelayakan

## Backup

- Database: `mysqldump -u root warunghub > backup-$(date +%F).sql`
- Media: arsipkan folder `storage/app/public` (foto warung dan menu)
- Usulan retensi 7 hari; uji restore sebelum rilis.

## Konfigurasi waktu

Zona waktu default aplikasi `Asia/Jakarta` lewat `APP_TIMEZONE`. Setiap warung menyimpan zonanya sendiri, dan perhitungan jadwal memakai zona waktu warung.
