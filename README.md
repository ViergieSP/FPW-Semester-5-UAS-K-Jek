# K-JEK — Komunitas Ojek Mahasiswa UNSIKA

Platform pemesanan ojek kampus berbasis web untuk civitas akademika **Universitas Singaperbangsa Karawang (UNSIKA)**. Aplikasi ini menggantikan pemesanan manual di grup WhatsApp dengan papan pesanan (_order board_) terpusat, perhitungan jarak dan tarif otomatis berbasis peta, verifikasi mahasiswa oleh admin, serta sistem rating driver.

---

## Fitur Utama

- **Admin (`/admin/*`)**
    - Ringkasan statistik harian pada dashboard.
    - Verifikasi pendaftar mahasiswa (setujui/tolak dengan alasan) serta aktivasi/nonaktifkan akun.
    - Pengelolaan **Master Lokasi** (Kampus, Fakultas, Gerbang, Halte, Kos/Kontrakan, Lainnya) dan **Master Tarif** (satu skema tarif aktif).
    - Rekapitulasi transaksi per rentang tanggal dan ekspor laporan ke Excel (`.xlsx`).
- **Customer (`/customer/*`)**
    - Pemesanan tebengan dengan pemilihan zona kampus, penandaan titik di peta OpenStreetMap (Leaflet), estimasi jarak rute jalan raya (OSRM dengan _fallback_ Haversine), serta kalkulasi tarif otomatis.
    - Pelacakan progres status pesanan (`open` → `taken` → `on_the_way` → `completed` / `cancelled`), pembatalan pesanan terbuka, dan koordinasi langsung ke driver via tautan WhatsApp.
    - Riwayat perjalanan serta pemberian rating bintang dan ulasan setelah perjalanan selesai.
- **Driver (`/driver/*`)**
    - _Board_ pesanan terbuka lengkap dengan pencarian kata kunci serta filter titik jemput dan tujuan.
    - Pengambilan pesanan (memerlukan data kendaraan & plat nomor di profil) dan pembaruan status perjalanan (`taken` → `on_the_way` → `completed`).
    - Dashboard ringkasan pesanan selesai harian, estimasi pendapatan hari ini, dan rating rata-rata driver.

---

## Prasyarat Sistem

Pastikan perangkat Anda telah terpasang:

- **PHP** `^8.3` beserta ekstensi umum Laravel & paket proyek:
    - `pdo_pgsql` (untuk PostgreSQL sesuai konfigurasi bawaan `.env.example`), atau `pdo_sqlite` (untuk pengujian PHPUnit)
    - `ctype`, `fileinfo`, `filter`, `gd`, `mbstring`, `openssl`, `tokenizer`, `xml`, `zip` (diperlukan oleh Laravel dan `maatwebsite/excel` / PhpSpreadsheet)
- **Composer** (`^2.x`)
- **PostgreSQL** (bawaan proyek menggunakan `pgsql`)
- **Node.js & NPM** (untuk mengompilasi aset Tailwind CSS, Alpine.js, dan Vite)

---

## Panduan Instalasi (Step-by-Step)

### 1. Clone Repositori

```bash
git clone <url-repositori-anda>
cd viergiesp-fpw-semester-5-uas-k-jek
```

### 2. Instal Dependensi PHP

```bash
composer install
```

### 3. Salin File Konfigurasi Environment

Salin `.env.example` menjadi `.env`:

- **Linux / macOS / Git Bash:**
    ```bash
    cp .env.example .env
    ```
- **Windows (Command Prompt):**
    ```cmd
    copy .env.example .env
    ```
- **Windows (PowerShell):**
    ```powershell
    Copy-Item .env.example .env
    ```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Konfigurasi Database & Storage pada `.env`

Buat database kosong di PostgreSQL (misalnya `kjek_db`), lalu sesuaikan konfigurasi database di file `.env`:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kjek_db
DB_USERNAME=postgres
DB_PASSWORD=password_postgres_anda
```

> **Catatan Konfigurasi Tambahan:**
>
> - **Session, Cache, & Queue:** Bawaan `.env.example` menggunakan driver `database` (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`), sehingga migrasi wajib dijalankan sebelum mengakses aplikasi.
> - **Upload Berkas Verifikasi (S3):** Proses registrasi pengguna baru mengunggah foto/berkas KTM ke disk `s3` (`profile_photos`). Jika ingin menguji alur pendaftaran pengguna baru, isi kredensial S3-compatible storage (AWS S3 / Supabase Storage / Cloudflare R2 / MinIO) pada `.env`:
>     ```env
>     AWS_ACCESS_KEY_ID=
>     AWS_SECRET_ACCESS_KEY=
>     AWS_DEFAULT_REGION=us-east-1
>     AWS_BUCKET=
>     AWS_ENDPOINT=
>     AWS_URL=
>     AWS_USE_PATH_STYLE_ENDPOINT=false
>     ```
> - **Layanan Peta & Email:** Penghitungan rute jalan menggunakan OSRM publik (`https://router.project-osrm.org`, dapat diubah via `OSRM_BASE_URL`), dan email reset password dikirim ke `storage/logs/laravel.log` (`MAIL_MAILER=log`).

### 6. Jalankan Migrasi & Seeder

Jalankan seluruh migrasi tabel sekaligus mengisi data awal (akun uji, tarif standar, dan 36 data pesanan _dummy_):

```bash
php artisan migrate --seed
```

Atau jika ingin menjalankan secara terpisah:

```bash
php artisan migrate
php artisan db:seed
```

_(Jika suatu saat ingin mengulang database dari awal beserta data seeder: `php artisan migrate:fresh --seed`.)_

### 7. Instal Dependensi Frontend & Build Aset

```bash
npm install
npm run build
```

> Untuk mode pengembangan dengan _hot reload_ aset frontend, gunakan `npm run dev` di terminal terpisah.

### 8. Jalankan Aplikasi

Jalankan server pengembangan lokal Laravel:

```bash
php artisan serve
```

Lalu buka browser dan akses:

```text
http://localhost:8000
```

_(Alternatif singkat: Anda juga dapat menjalankan `composer run dev` yang memanggil `php artisan dev` jika lingkungan lokal mendukung.)_

---

## Daftar Kredensial Akun Uji

Seluruh akun di bawah ini dibuat otomatis oleh `database/seeders/DatabaseSeeder.php` dengan status verifikasi **`approved`** dan password yang sama: **`password123`**.

### Akun Admin

| Nama        | Email           | Password      | NPM             | No. HP         |
| :---------- | :-------------- | :------------ | :-------------- | :------------- |
| Admin K-JEK | `admin@kjek.id` | `password123` | `2410631170001` | `081234567890` |

### Akun Driver

| Nama                   | Email            | Password      | NPM             | No. HP         | Kendaraan & Plat Nomor          |
| :--------------------- | :--------------- | :------------ | :-------------- | :------------- | :------------------------------ |
| Budi Driver Mahasiswa  | `driver@kjek.id` | `password123` | `2410631170099` | `089876543210` | Honda Vario 125 (`B 1234 CD`)   |
| Andi Sopir Sepedamotor | `andi@kjek.id`   | `password123` | `2410631170098` | `081234567891` | Yamaha Mio Sporty (`D 5678 EF`) |
| Coco Pengemuda         | `coco@kjek.id`   | `password123` | `2410631170097` | `081234567892` | Scoopy Beat (`F 9012 GH`)       |

### Akun Customer

| Nama                    | Email              | Password      | NPM             | No. HP         |
| :---------------------- | :----------------- | :------------ | :-------------- | :------------- |
| Siti Customer Mahasiswi | `customer@kjek.id` | `password123` | `2410631170088` | `085678901234` |
| Raka Mahasiswa          | `raka@kjek.id`     | `password123` | `2410631170087` | `085678901235` |
| Dewi Mahasiswi          | `dewi@kjek.id`     | `password123` | `2410631170086` | `085678901236` |
| Eka Mahasiswa           | `eka@kjek.id`      | `password123` | `2410631170085` | `085678901237` |

### Data Awal Lainnya dari Seeder

- **Master Tarif Aktif:** `Tarif Dasar Kampus Unsika` (Tarif dasar `Rp5.000`, Tarif per km `Rp3.500`, Jarak minimum `1,00 km`).
- **Transaksi Dummy:** 36 data pesanan (`open`, `taken`, `on_the_way`, `completed`, `cancelled`) beserta ulasan pada sebagian pesanan yang selesai.
- **Master Lokasi:** Belum terisi dari seeder; Admin dapat menambahkannya melalui menu **Master Lokasi** (`/admin/locations`).

---

## Menjalankan Pengujian (Testing)

Konfigurasi `phpunit.xml` secara bawaan menggunakan SQLite `:memory:` sehingga pengujian dapat dijalankan tanpa memengaruhi database utama:

```bash
php artisan test
```

Atau menggunakan script Composer:

```bash
composer test
```

---

## Kredit

Dikembangkan oleh **Kelompok 1 (5E Informatika)** — Fakultas Ilmu Komputer, Universitas Singaperbangsa Karawang:

- Haris Al Khanan (2410631170024)
- Abdul Aziz Awan (2410631170051)
- Mahardika Sheva Anggito (2410631170081)
- Taqi Hamizan (2410631170113)
- Viergie Sabda Paganini (2410631170115)
