<img width="949" height="471" alt="Screenshot 2026-12-14 123247" src="https://github.com/user-attachments/assets/5c0e76e0-464d-4871-afe5-4fda50b43dcd" />


# SIMRS Sederhana - PHP & MySQL

Aplikasi Sistem Informasi Manajemen Rumah Sakit sederhana berbasis **PHP murni** (tanpa framework) dan **MySQL/MariaDB**, dengan fokus pada **keamanan SQL injection** dan kemudahan operasional petugas.

## Fitur

1. **Manajemen Pasien** - CRUD data pasien (no RM otomatis, NIK, nama, jenis kelamin, tanggal lahir, alamat, telepon). Pencarian by no RM / NIK / nama.
2. **Manajemen Poliklinik** - CRUD master poliklinik beserta lokasi.
3. **Manajemen Dokter** - CRUD master dokter (NIP, nama, spesialisasi, telepon).
4. **Jadwal Praktek** - kelola jadwal dokter per poliklinik & hari, dengan kuota pasien per jadwal, filter, dan toggle aktif/nonaktif.
5. **Pendaftaran Pasien** - daftarkan pasien ke jadwal yang tersedia pada tanggal tertentu; sistem otomatis memfilter jadwal yang:
   - aktif,
   - sesuai dengan hari tanggal yang dipilih,
   - masih punya sisa kuota.
   - Generate no antrian & kode antrian otomatis.
   - Cegah duplikat (pasien tidak bisa daftar 2x ke jadwal yang sama pada tanggal yang sama).
   - Cetak **tiket antrian** siap print.
6. **Layar Antrian Harian** - pantau antrian per poliklinik:
   - Ringkasan: total, menunggu, dipanggil, selesai.
   - Antrian sedang dipanggil ditampilkan besar.
   - 5 antrian menunggu berikutnya.
   - Tombol: **Panggil Berikutnya**, **Selesai**, **Lewati**.
   - **Auto-refresh 15 detik** (mode petugas) dan 10 detik (mode layar penuh TV ruang tunggu).
7. **Autentikasi Petugas** - login dengan password hash bcrypt (`password_verify`), session regenerated setelah login (anti session fixation).

## Struktur Folder

```
simrs/
├── index.php                  # Dashboard
├── auth/
│   ├── login.php              # Form + proses login
│   └── logout.php
├── pasien/
│   ├── index.php              # Daftar + pencarian
│   ├── create.php             # Tambah
│   ├── edit.php               # Edit
│   └── delete.php             # Hapus (POST)
├── poliklinik/
│   ├── index.php              # Daftar + modal tambah/edit
│   ├── store.php              # Insert
│   ├── update.php             # Update
│   └── delete.php             # Delete (POST)
├── dokter/
│   ├── index.php, store.php, update.php, delete.php
├── jadwal/
│   ├── index.php              # Daftar + filter
│   ├── store.php, update.php, delete.php
│   └── toggle.php             # Aktif/nonaktif
├── pendaftaran/
│   ├── index.php              # Daftar pendaftaran
│   ├── create.php             # Form pendaftaran
│   ├── store.php              # Simpan + generate antrian (TRANSAKSI)
│   ├── edit.php               # Edit keluhan
│   ├── cancel.php             # Batalkan
│   └── ticket.php             # Tiket antrian (cetak)
├── antrian/
│   ├── index.php              # Layar pantau petugas (auto refresh 15s)
│   ├── action.php             # Panggil/selesai/lewati (transaksi)
│   └── display.php            # Layar TV ruang tunggu (auto refresh 10s)
├── config/
│   └── database.php           # Konfigurasi & koneksi PDO singleton
├── includes/
│   └── functions.php          # CSRF, sanitasi, flash, tanggal ID, dll.
├── templates/
│   ├── header.php             # Navbar Bootstrap 5
│   └── footer.php
├── assets/
│   ├── css/app.css
│   └── js/app.js
└── database/
    └── simrs.sql              # Skema + data seeder
```

## Instalasi

### Persyaratan
- PHP **7.4+** (rekomendasi 8.x) dengan ekstensi `pdo_mysql`, `mbstring`.
- MySQL 5.7+ / MariaDB 10.3+.
- Web server: Apache (mod_rewrite opsional) atau Nginx, atau cukup `php -S localhost:8000` untuk development.

### Langkah

1. **Salin folder `simrs/`** ke document root web server Anda:
   - XAMPP: `C:\xampp\htdocs\simrs`
   - Laragon: `C:\laragon\www\simrs`
   - Linux Apache: `/var/www/html/simrs`

2. **Buat database & import skema:**
   - Buka phpMyAdmin atau CLI MySQL.
   - Import file `database/simrs.sql`. Database `simrs` beserta seluruh tabel dan data seeder akan dibuat otomatis.
   - Atau via CLI:
     ```bash
     mysql -u root -p < database/simrs.sql
     ```

3. **Sesuaikan konfigurasi database** di `config/database.php`:
   ```php
   const DB_HOST = '127.0.0.1';
   const DB_PORT = '3306';
   const DB_NAME = 'simrs';
   const DB_USER = 'root';
   const DB_PASS = '';            // ganti jika MySQL punya password
   const APP_URL = 'http://localhost/simrs';  // sesuaikan dengan URL deploy
   ```

4. **Akses aplikasi** via browser:
   ```
   http://localhost/simrs/
   ```
   Anda akan dialihkan ke halaman login.

5. **Login default:**
   - Username: `admin`
   - Password: `admin123`
   - **Ganti password** setelah login (bisa lewat phpMyAdmin: ubah kolom `password_hash` di tabel `users` dengan hash baru dari `php -r "echo password_hash('passwordBaru', PASSWORD_DEFAULT);"`).

## Keamanan SQL Injection - Penjelasan Teknis

Aplikasi ini dirancang dengan **lapisan pertahanan berganda** terhadap SQL injection:

### 1. PDO Prepared Statement (utama)
**Semua** query yang melibatkan input user menggunakan `PDO::prepare()` dengan placeholder bernama (`:param`) dan `bindValue()`/`bindParam()`. Tidak ada query yang merakit string SQL dengan concatenation input user.

Contoh di `auth/login.php`:
```php
$stmt = db()->prepare('SELECT id, username, password_hash, nama_lengkap, role
                       FROM users WHERE username = :u LIMIT 1');
$stmt->bindValue(':u', $username, PDO::PARAM_STR);
$stmt->execute();
```
Meski user input `' OR '1'='1`, driver MySQL memisahkan parameter dari query — string tersebut dikirim sebagai literal, bukan dieksekusi sebagai SQL.

### 2. Emulasi prepared statement DIMATIKAN
Di `config/database.php`:
```php
PDO::ATTR_EMULATE_PREPARES => false
```
Dengan demikian, prepared statement benar-benar dijalankan di sisi server MySQL (native prepared statement), bukan diemulasikan di sisi PHP. Lebih aman terhadap edge-case SQL injection di driver.

### 3. PDO::ERRMODE_EXCEPTION
Error SQL dilempar sebagai exception, menghindari pesan error mentah yang bisa membocorkan struktur query ke penyerang.

### 4. Validasi & Whitelist Input
- Integer dari query string divalidasi via `filter_var($v, FILTER_VALIDATE_INT)`.
- Enum (jenis_kelamin, hari, status) divalidasi dengan `in_array(..., true)` (strict).
- Tanggal divalidasi dengan regex `^\d{4}-\d{2}-\d{2}$`.
- NIK divalidasi regex `^\d{16}$`.

### 5. CSRF Token
Setiap POST form menyertakan token CSRF acak (`bin2hex(random_bytes(32))`). Token diverifikasi dengan `hash_equals()` (timing-safe) sebelum eksekusi logika. Tombol GET juga membawa `_csrf` yang diverifikasi dengan `hash_equals()`. Mencegah eksekusi aksi sensitif via link palsu/cross-site.

### 6. Output Escaping (XSS)
Semua data yang ditampilkan ke HTML di-escape via helper `e()` yang memakai `htmlspecialchars(..., ENT_QUOTES | ENT_HTML5, 'UTF-8')`. Tidak ada `echo` langsung data user tanpa escape.

### 7. Password Hashing
Password disimpan dengan `password_hash(..., PASSWORD_DEFAULT)` (bcrypt cost 10) dan diverifikasi dengan `password_verify()` (timing-safe). Tidak pernah disimpan plain-text.

### 8. Session Security
- `session_regenerate_id(true)` setelah login sukses (anti session fixation).
- Cookie session: `httponly=true`, `samesite=Lax`, `secure=true` jika HTTPS.

### 9. Transaksi & Row Locking (untuk konsistensi antrian)
Pendaftaran dan aksi antrian (`panggil`, `selesai`, `lewati`) dijalankan dalam transaksi dengan `FOR UPDATE` pada baris jadwal/pendaftaran yang relevan, mencegah race condition saat dua petugas mendaftarkan pasien bersamaan ke jadwal yang sama dan kuota yang sama.

### 10. Tidak ada error detail ke user
Pesan exception ditangkap dan ditampilkan sebagai flash message generik ("Terjadi kesalahan, coba lagi"). Detail teknis error hanya tersedia di log server (development).

## Praktik Baik yang Direkomendasikan untuk Produksi

- Gunakan **HTTPS** (Let's Encrypt gratis). Set `secure=true` di session cookie.
- Pindahkan file config database di luar document root web server jika memungkinkan.
- Buat **user MySQL khusus** untuk aplikasi ini dengan privilege hanya pada database `simrs` (CRUD saja, tanpa DROP/ALTER).
- Aktifkan **error_log** PHP ke file, dan `display_errors=Off` di php.ini produksi.
- Lakukan **backup berkala** database `simrs`.
- Tambahkan rate limiting pada halaman login untuk mencegah brute force.
- Pertimbangkan upgrade ke HTTPS-only + HSTS + CSP header.

## Lisensi

Bebas digunakan dan dimodifikasi untuk keperluan internal rumah sakit / pembelajaran. Tidak ada jaminan. Lakukan audit keamanan independen sebelum digunakan di produksi yang menangani data pasien riil.

## Akun Demo

| Username | Password  | Role   |
|----------|-----------|--------|
| admin    | admin123  | admin  |

## Data Seeder Awal

- **Poliklinik:** Umum, Gigi, Anak, Penyakit Dalam.
- **Dokter:** 4 dokter dengan NIP DOK-001 s/d DOK-004.
- **Jadwal:** 10 jadwal praktek tersebar di Senin-Jumat.
