# SIAMA — Sistem Informasi Alih Media Arsip

**SIAMA (Sistem Informasi Alih Media Arsip)** adalah aplikasi web berbasis **CodeIgniter 4** untuk digitalisasi, autentikasi *watermark* PDF, verifikasi berjenjang, manajemen Jadwal Retensi Arsip (JRA) dinamis, penerbitan Surat Perintah Tugas (SPT), serta pengesahan Berita Acara Alih Media Arsip dengan **Tanda Tangan Elektronik (TTE Barcode / QR Code)** di lingkungan **Pemerintah Kabupaten Buleleng**.

Landasan regulasi & arsitektur inti:
- **Regulasi:** UU Nomor 43 Tahun 2009 tentang Kearsipan, PP Nomor 28 Tahun 2012, Peraturan ANRI Nomor 6 Tahun 2021, serta Perbup Buleleng Nomor 31 & Nomor 41 Tahun 2024.
- **UUID v4 Primary Key:** Seluruh entitas menggunakan UUID v4 (36 karakter), bukan `INT AUTO_INCREMENT`.
- **Audit Trail & RBAC 6 Peran:** Kolom `created_at`, `updated_at`, `created_by`, `updated_by`, pencatatan Audit Log akses & aktivitas, serta pemisahan hak akses 6 peran (`Super_Admin`, `Admin_Pemkab`, `Pimpinan`, `Admin_OPD`, `Kepala_Bidang`, `Arsiparis`).
- **Transaksi ACID & Keamanan:** Operasi kritis (pembuatan/pengesahan Berita Acara, pengisian detail, dan integrasi penilaian) menggunakan transaksi database ACID dan *Force Password Change* pada login perdana.

---

## 🛠️ Prasyarat Sistem & Ekstensi PHP

Pastikan lingkungan lokal/server memenuhi kebutuhan berikut sebelum meng-clone dan menjalankan SIAMA:

1. **PHP >= 8.2** (disarankan **PHP 8.3**).
2. **MySQL >= 8.0** atau **MariaDB >= 10.6** (melalui Laragon / XAMPP / server Linux).
3. **Composer >= 2.x** dan **Git**.
4. **Ekstensi PHP yang wajib aktif di `php.ini`:**
   - `intl` (CodeIgniter 4 i18n & format lokal)
   - `mbstring` (manipulasi string multibyte & Dompdf)
   - `json`, `dom`, `xml`, `zlib`, `fileinfo`
   - `mysqli` (driver database MySQLi)
   - **`gd`** (**wajib aktif** untuk pembuatan gambar QR Code PNG *offline* pada TTE Barcode Berita Acara serta pemrosesan gambar Dompdf)
   - `curl` & `openssl` (integrasi opsional API SIMPEG/SSO & kriptografi)
5. **Rekomendasi `php.ini` untuk unggahan berkas PDF arsip & rendering:**
   ```ini
   upload_max_filesize = 25M
   post_max_size = 30M
   memory_limit = 256M
   max_execution_time = 120
   ```

---

## 📦 Daftar Dependensi Composer (`composer.json`)

| Paket | Tipe | Fungsi di SIAMA |
| :--- | :--- | :--- |
| `codeigniter4/framework` (`^4.7`) | Utama | Framework utama aplikasi, routing, CLI `spark`, migrasi, & keamanan |
| `dompdf/dompdf` (`^3.1`) | Utama | Render PDF resmi SPT otomatis dan Berita Acara Alih Media Arsip |
| `setasign/fpdf` (`^1.9`) & `setasign/fpdi` (`^2.6`) | Utama | Pembubuhan *diagonal watermark* transparan nama OPD ke PDF arsip |
| `chillerlan/php-qrcode` (`^6.0`) | Utama | Generator QR Code PNG *offline* (inline Base64) untuk TTE Barcode Berita Acara |
| `zircote/swagger-php` (`^6.8`) | Utama | Generator spesifikasi OpenAPI 3.0 (`/swagger/json`) untuk Swagger UI |
| `phpunit/phpunit` (`^10.5.16`) | Dev | Menjalankan suite pengujian fitur & unit otomatis |
| `fakerphp/faker` & `mikey179/vfsstream` | Dev | Utilitas data dummy dan simulasi filesystem saat pengujian |

---

## 🚀 Langkah Instalasi (Clone hingga Siap Jalan)

### 1. Clone Repository
```bash
git clone https://github.com/Gianmaharta/SIAMA.git
cd SIAMA
```

### 2. Pasang Seluruh Dependensi Composer
```bash
composer install
```
> Untuk server produksi tanpa kebutuhan testing, Anda dapat menambahkan flag `--no-dev --optimize-autoloader`.

### 3. Konfigurasi File `.env`
Buat file `.env` pada root proyek (sejajar dengan `spark` dan `composer.json`), lalu sesuaikan konfigurasi berikut dengan lingkungan lokal Anda:

```env
#--------------------------------------------------------------------
# ENVIRONMENT
#--------------------------------------------------------------------
CI_ENVIRONMENT = development

#--------------------------------------------------------------------
# APP
#--------------------------------------------------------------------
# Sesuaikan dengan URL lokal/server Anda (akhiri dengan tanda /)
# Contoh Laragon: https://siama.test/ atau spark serve: http://localhost:8080/
app.baseURL = 'https://siama.test/'

#--------------------------------------------------------------------
# DATABASE
#--------------------------------------------------------------------
database.default.hostname = 127.0.0.1
database.default.database = db_siama
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.DBPrefix =
database.default.port = 3306

#--------------------------------------------------------------------
# ENCRYPTION (Wajib diisi kunci acak untuk session, cookie, & hash TTE)
#--------------------------------------------------------------------
# Anda dapat men-generate key dengan: php spark key:generate
encryption.key =

#--------------------------------------------------------------------
# INTEGRASI API SIMPEG / SSO PEMKAB BULELENG (OPSIONAL)
#--------------------------------------------------------------------
# Diperlukan hanya jika Anda menjalankan sinkronisasi Master OPD & Bidang
# lewat tombol "Sync API" (/opd/sync-api & /bidang/sync-api).
SIMPEG_API_BASE_URL = 'https://sso.bllkom.site/api/v1'
SIMPEG_API_TOKEN = ''
# Opsional: set false hanya di lingkungan dev jika sertifikat SSL lokal bermasalah
# SIMPEG_API_VERIFY_SSL = true
# SIMPEG_API_CA_BUNDLE = ''
```

### 4. Siapkan Direktori Storage & Izin Tulis
Pastikan direktori berikut tersedia dan dapat ditulisi (*writable*) oleh web server dan CLI PHP:
- `writable/` (`cache/`, `logs/`, `session/`, `uploads/`, `debugbar/`)
- `public/uploads/arsip/` (berkas PDF arsip & hasil *watermark*)
- `public/uploads/spt/` (berkas SPT unggahan & auto-generated PDF)
- `public/uploads/branding/` (logo instansi dari menu Pengaturan Website)

Pada **Linux/macOS**, pastikan izin direktori sesuai:
```bash
mkdir -p writable/{cache,logs,session,uploads,debugbar} public/uploads/{arsip,spt,branding}
chmod -R 775 writable public/uploads
```

### 5. Buat Database, Jalankan Migrasi, & Seeder
Buat database kosong bernama `db_siama` di MySQL/MariaDB (`utf8mb4_general_ci`):
```sql
CREATE DATABASE IF NOT EXISTS db_siama CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

Lalu jalankan perintah berikut secara berurutan dari root proyek:

1. **Jalankan seluruh migrasi database (27 migrasi):**
   ```bash
   php spark migrate
   ```
   > Migrasi ini otomatis membuat seluruh tabel utama, kolom *Audit Trail*, tabel `website_settings`, kolom TTE Barcode (`tte_token`, `tte_hash`, `tte_signed_at`, `kabid_verified_at`), kolom `id_bidang` & `id_kabid_tujuan` pada SPT, serta **role dan akun default `Super_Admin`** (`superadmin@siama.test`).

2. **Jalankan Seeder Awal (`SiamaSeeder`):**
   ```bash
   php spark db:seed SiamaSeeder
   ```
   > Mengisi 22 OPD Kabupaten Buleleng, bidang awal, 5 role operasional, **5 akun pengujian**, data awal kode klasifikasi, serta sampel SPT dan arsip.

3. **Jalankan Seeder Master JRA Lengkap (`MasterJraSeeder` — Sangat Direkomendasikan):**
   ```bash
   php spark db:seed MasterJraSeeder
   ```
   > Mengisi **2.987 Kode Klasifikasi** dan **2.444 Jadwal Retensi Arsip (JRA)** berdasarkan Lampiran Perbup Buleleng No. 41 Tahun 2024. Seeder ini bersifat *idempotent* sehingga aman dijalankan ulang.

### 6. Menjalankan Aplikasi (Web Server)
- **Laragon (Windows):** Pastikan *DocumentRoot* Virtual Host mengarah ke folder `public/` (contoh: `c:\laragon\www\SIAMA\public`), aktifkan *Auto Virtual Hosts* (`https://siama.test` atau `http://siama.test`), dan pastikan `app.baseURL` pada `.env` sama persis dengan protokol & domain yang dipakai.
- **Apache / Nginx:** Arahkan *DocumentRoot* ke direktori `public/` dan pastikan `mod_rewrite` aktif (`public/.htaccess` sudah tersedia).
- **Development Server Bawaan CI4:**
  ```bash
  php spark serve
  ```
  Akses aplikasi di `http://localhost:8080` (ubah `app.baseURL = 'http://localhost:8080/'` di `.env`).

---

## ⏰ Konfigurasi Cronjob & Perintah CLI (`php spark`)

SIAMA menyediakan perintah CLI bawaan pada `app/Commands/` untuk otomasi pemantauan retensi arsip dan pembersihan data operasional.

### 1. Cronjob Wajib — Pengecekan Jadwal Retensi Arsip (`php spark check:retensi`)
Perintah ini memeriksa arsip berstatus **Aktif** dan **Inaktif** yang telah melewati `tanggal_retensi_aktif_berakhir` atau `tanggal_retensi_inaktif_berakhir`, lalu mengirimkan **notifikasi otomatis** kepada Admin OPD terkait.

Jalankan sekali sehari (disarankan pukul **07:00 WITA**):

- **Linux / Server Produksi (`crontab -e`):**
  ```cron
  0 7 * * * cd /var/www/html/SIAMA && /usr/bin/php spark check:retensi >> /var/www/html/SIAMA/writable/logs/cron-retensi.log 2>&1
  ```

- **Windows / Laragon (Task Scheduler via PowerShell Administrator):**
  ```powershell
  schtasks /Create /TN "SIAMA_Check_Retensi_Harian" /SC DAILY /ST 07:00 /TR "cmd /c cd /d C:\laragon\www\SIAMA && C:\laragon\bin\php\php-8.3.30-nts-Win32-vs16-x86\php.exe spark check:retensi >> C:\laragon\www\SIAMA\writable\logs\cron-retensi.log 2>&1" /F
  ```
  *(Sesuaikan path `php.exe` dengan versi PHP Laragon Anda).*

- **Uji Manual di Terminal:**
  ```bash
  php spark check:retensi
  ```

### 2. CLI Data Cleansing / Reset Operasional (`php spark data:cleanse`)
Membersihkan seluruh tabel transaksi & file unggahan (`uploads/arsip`, `uploads/spt`) sekaligus mempertahankan data master (`opd`, `bidang`, `jra`, `kode_klasifikasi`, `roles`, `users`, `website_settings`):

```bash
# Simulasi tanpa menghapus data (aman untuk pengecekan awal)
php spark data:cleanse --dry-run

# Eksekusi pembersihan (membuat backup otomatis terlebih dahulu)
php spark data:cleanse --force

# Eksekusi tanpa backup (tidak direkomendasikan di produksi)
php spark data:cleanse --force --skip-backup
```

### 3. Perintah Pendukung Database
```bash
# Cek status seluruh migrasi
php spark migrate:status

# Reset total database secara manual (aman dari konflik Foreign Key UUID)
# 1. DROP DATABASE db_siama;
# 2. CREATE DATABASE db_siama CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
php spark migrate
php spark db:seed SiamaSeeder
php spark db:seed MasterJraSeeder
```

---

## 🔐 Daftar Akun Bawaan (6 Peran RBAC)

Seluruh akun bawaan menggunakan **Password Default: `Admin123!`**.

| Role | Email | Sumber Pembuatan | Keterangan |
| :--- | :--- | :--- | :--- |
| **Super_Admin** | `superadmin@siama.test` | Migrasi `2026-11-24-080000` | Pengaturan website, manajemen seluruh user, *Switch Role*, backup & *cleanse* |
| **Admin_Pemkab** | `admin.pemkab@siama.test` | `SiamaSeeder` | Penilaian arsip, pengawasan capaian OPD, master OPD/JRA, audit log |
| **Pimpinan** | `pimpinan@siama.test` | `SiamaSeeder` | Penerbitan SPT (auto-PDF + Kabid tujuan) & pengesahan TTE Berita Acara |
| **Admin_OPD** | `admin.opd@siama.test` | `SiamaSeeder` | Pengelolaan bidang/user OPD & tindak lanjut notifikasi retensi arsip |
| **Kepala_Bidang** | `kabid@siama.test` | `SiamaSeeder` | Penugasan SPT ke Arsiparis, verifikasi arsip, & verifikasi tahap 2 Berita Acara |
| **Arsiparis** | `arsiparis@siama.test` | `SiamaSeeder` | Pelaksanaan SPT, unggah arsip + watermark, & pembuatan draf Berita Acara |

> **Force Password Change:** Untuk 5 akun dari `SiamaSeeder`, setelah login perdana sistem otomatis mengarahkan ke `/change-password` untuk mengganti kata sandi (minimal 8 karakter).

---

## 🧪 Panduan Fitur & Testing Manual

### A. Landing Page & Verifikasi Publik TTE Barcode
- **Landing Page & Cari Arsip Publik:** `/`, `/cari-arsip`
- **Verifikasi Keaslian TTE Berita Acara (Publik, Tanpa Login):** `/verifikasi-ba/{token}` — dipindai langsung dari QR Code pada PDF Berita Acara yang telah disahkan oleh Pimpinan.

### B. Dokumentasi API (Swagger UI)
- Akses `/swagger` (spesifikasi JSON di `/swagger/json`).
- Untuk endpoint terproteksi, login terlebih dahulu melalui `/login` atau endpoint `POST /login/process` agar cookie sesi aktif di browser yang sama.

### C. Alur Kerja Utama End-to-End
1. **Penerbitan SPT (`/spt` — `Pimpinan`):** Pilih Bidang/Kepala Bidang tujuan (wajib); jika tidak mengunggah PDF manual, sistem otomatis men-generate PDF resmi SPT lengkap dengan Kop Surat OPD terkait.
2. **Penugasan & Alih Media (`/spt`, `/arsip` — `Kepala_Bidang` → `Arsiparis`):** Kabid menugaskan Arsiparis; Arsiparis mengunggah PDF arsip dengan pilihan *watermark* diagonal resmi OPD, kode klasifikasi JRA otomatis, dan verifikasi berjenjang.
3. **Berita Acara & TTE Barcode (`/berita-acara`):**
   - `Arsiparis` membuat draf (`Draf_Kabid`) → `Kepala_Bidang` memverifikasi (`Draf_Pimpinan`) → `Pimpinan` mengesahkan (`Selesai`).
   - Saat disahkan `Pimpinan`, sistem menerbitkan `tte_token`, `tte_hash` (SHA-256), `tte_signed_at`, serta menyematkan **QR Barcode TTE** ke halaman detail dan PDF resmi Berita Acara OPD (patuh aturan **BR-11**: TTE tidak tampil sebelum status `Selesai`).
4. **Penilaian Arsip & Siklus Revisi (`/penilaian` — `Admin_Pemkab`):** Admin Pemkab memberi skor & status autentikasi; jika `Revisi Metadata` atau `Ditolak`, status arsip otomatis sinkron kembali ke Arsiparis untuk diperbaiki atau unggah ulang PDF + *regenerate watermark*.
5. **Testing Cronjob Notifikasi Retensi:**
   ```sql
   -- Simulasi arsip inaktif melewati masa retensi
   UPDATE arsip SET tanggal_retensi_inaktif_berakhir = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
   WHERE status_retensi_aktif = 'Inaktif' LIMIT 1;

   -- Simulasi arsip aktif melewati masa retensi
   UPDATE arsip SET tanggal_retensi_aktif_berakhir = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
   WHERE status_retensi_aktif = 'Aktif' LIMIT 1;
   ```
   Setelah query dijalankan, eksekusi `php spark check:retensi` lalu cek lonceng notifikasi pada akun **Admin_OPD**.

---

## ✅ Pengujian Otomatis (PHPUnit)

Konfigurasi pengujian (`phpunit.dist.xml`) menggunakan database terpisah **`siama_test`** (`127.0.0.1:3306`, user `root`, tanpa password).

1. Buat database `siama_test` dengan skema yang sama dengan `db_siama` (misalnya *export/clone* struktur dari `db_siama` setelah `php spark migrate`).
2. Jalankan seluruh suite PHPUnit:
   ```powershell
   # Windows
   .\vendor\bin\phpunit

   # Linux / macOS
   ./vendor/bin/phpunit
   ```
3. Atau jalankan suite fitur spesifik, misalnya:
   ```powershell
   .\vendor\bin\phpunit tests\app\Feature\BeritaAcaraTteBarcodeTest.php
   ```

---

## 🔧 Troubleshooting Umum

| Masalah | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| QR Code TTE gagal dibuat / error `GD` | Ekstensi `gd` belum aktif di PHP | Aktifkan `extension=gd` di `php.ini` lalu restart Apache/Nginx/PHP |
| `404 Not Found` di semua halaman selain `/` | DocumentRoot tidak mengarah ke `public/` atau `mod_rewrite` mati | Arahkan root virtual host ke folder `public/` dan aktifkan `mod_rewrite` |
| Swagger UI `Try it out` gagal / *Mixed Content* | Protokol `app.baseURL` di `.env` (`http://` vs `https://`) berbeda dengan browser | Samakan `app.baseURL` di `.env` dengan URL yang dibuka di browser |
| Gagal unggah PDF arsip berukuran besar | Batas default PHP (`2M`) terlalu kecil | Naikkan `upload_max_filesize = 25M` & `post_max_size = 30M` di `php.ini` |
| Error saat klik *Sync API* OPD/Bidang | `SIMPEG_API_TOKEN` belum diisi di `.env` | Isi `SIMPEG_API_BASE_URL` dan `SIMPEG_API_TOKEN` yang valid di `.env` |
