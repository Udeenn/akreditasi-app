# Sistem Statistik & Akreditasi Perpustakaan UMS

Aplikasi web berbasis **Laravel 13** untuk pelaporan statistik perpustakaan, kebutuhan akreditasi, pemantauan sirkulasi/koleksi/kunjungan, serta Asisten Data AI berbasis data Koha dan Visitor History.

---

## Fitur Utama

### 1. Dashboard & Laporan Statistik
- **Dashboard Utama** (`/dashboard`): Ringkasan kunjungan harian, sebaran fakultas, jumlah judul, eksemplar, peminjaman aktif, dan pre-warm cache berkala (`php artisan dashboard:warm`).
- **Statistik Kunjungan**: Keseluruhan (filter lokasi/periode + export PDF), Harian, Per Fakultas, Per Prodi, dan Cek Kehadiran anggota.
- **Statistik Koleksi**: Textbook, E-Book, Jurnal, E-Jurnal, Periodikal, Referensi, Prosiding, Koleksi Per Prodi, Rekap Fakultas, dan Tren Pertambahan Koleksi (khusus pustakawan).
- **Statistik Peminjaman (Sirkulasi)**: Keseluruhan (breakdown issue/renew/return + PDF/CSV), Peminjaman Berlangsung (DataTables), Per Prodi, Per Fakultas, Buku Terlaris Prodi, dan Cek Pinjaman anggota.
- **Statistik Penggunaan**: Keterpakaian Koleksi (PDF + detail), Cek Histori Buku, dan Buku Terlaris.
- **Reward**: Leaderboard Pemustaka & Peminjam Teraktif beserta export CSV.

### 2. Administrasi & Pengaturan (Khusus Pustakawan)
- **Pengaturan CN Class & Fakultas**: Pemetaan aturan DDC (`cnclass_rulesets`) dan prodi/fakultas (`faculties`) dengan caching Redis.
- **Whitelist Prodi Tampil**: Pengelolaan kode prodi aktif di `storage/app/prodi_whitelist.json`.
- **Audit Trail (`activity_logs`)**: Pencatatan aktivitas request web dan export CSV log.
- **Asisten Data AI**: Query analitik read-only tervalidasi (`AiSafeQueryService`) untuk data Koha dan kunjungan dengan redaksi PII sebelum dikirim ke LLM.

### 3. REST API v1
- Endpoint JSON read-only (`/api/v1/*`) dengan header `X-API-KEY` (atau Bearer Token) dan rate limiting 60 req/menit. Lihat detail lengkap di [API_DOCUMENTATION.md](API_DOCUMENTATION.md).

---

## Stack Teknologi

- **Backend**: Laravel 13, PHP 8.2+ (8.4 pada image Docker), Pest PHP
- **Database** (terpisah berdasarkan fungsi):
  - `mysql` (default): DB internal aplikasi (`users`, `activity_logs`, `cnclass_rulesets`, `cnclass_prodi_mappings`, `faculties`, `faculty_prodi_mappings`)
  - `mysql2`: DB Koha utama (read-only)
  - `satellite`: DB kunjungan (`visitorhistory`, `visitorcorner`, read-only — fallback ke `DB_*` bila `DB_SATELLITE_*` belum diisi)
- **Cache, Session & Queue**: Redis (`phpredis`)
- **Frontend**: Blade, Bootstrap 5.3.3, ApexCharts, DataTables, jQuery — seluruh aset CSS/JS/ikon dilayani lokal dari `public/vendor/` (tanpa CDN eksternal)
- **Autentikasi & Keamanan**: CAS SSO UMS (`apereo/phpcas`) dengan verifikasi wajib patron Koha, `SecurityHeaders` (HSTS, CSP, Permissions-Policy), `SessionTimeout`, `TrustProxies`, dan `ApiKeyMiddleware`.

---

## Setup Lokal (Ringkas)

1. Salin environment dan lengkapi konfigurasi:
   ```bash
   cp .env.example .env
   ```
2. Jalankan stack Docker lokal & install dependensi (lihat [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) untuk panduan lengkap):
   ```bash
   docker compose up -d --build
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```
3. Jalankan pengujian otomatis (menggunakan SQLite `:memory:`, aman tanpa menyentuh Koha/Satellite):
   ```bash
   docker compose exec app php artisan test
   ```

---

## Hak Akses

- **`librarian` (Pustakawan)**: Patron Koha dengan `categorycode = LIBRARIAN`. Memiliki akses ke seluruh laporan statistik ditambah menu **Pengaturan**, **Tren Pertambahan**, **Audit Trail**, **Asisten Data AI**, dan dokumentasi Swagger (jika diaktifkan).
- **`patron` (Pemustaka Terdaftar Koha)**: Pengguna CAS SSO UMS yang memiliki data patron valid di Koha (`koha_patron_id` terisi). Dapat mengakses dashboard dan laporan statistik non-admin.
- **Pengguna CAS Non-Koha**: Ditolak saat callback CAS dan tidak dibuatkan akun lokal.

---

## Kontak & Lisensi

- Email: perpus@ums.ac.id
- Website: https://library.ums.ac.id
- Lisensi: [MIT License](LICENSE)
