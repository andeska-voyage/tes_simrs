<?php
/**
 * Konfigurasi database SIMRS.
 * Sesuaikan nilai $DB_* dengan server MySQL Anda.
 * Gunakan PDO dengan mode error EXCEPTION dan prepared statement
 * untuk mencegah SQL injection.
 */

// ----- Konfigurasi database -----
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'tes_simrs';
const DB_USER = 'tes_simrs';
const DB_PASS = '8HLXKiPLHFAKC6Ea';   // ganti sesuai password MySQL Anda
const DB_CHARSET = 'utf8mb4';

// ----- Konfigurasi aplikasi -----
const APP_NAME = 'SIMRS Sederhana';
const APP_URL  = 'https://apps.deskamitratech.web.id/tes_simrs/';   // sesuaikan base URL Anda
const TIMEZONE = 'Asia/Jakarta';

date_default_timezone_set(TIMEZONE);

/**
 * Membuka koneksi PDO tunggal (singleton).
 *
 * @return PDO
 * @throws PDOException jika koneksi gagal
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        // Lempar exception saat ada error SQL (wajib untuk prepared statement aman)
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Default fetch mode associative array
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Nonaktifkan emulasi prepare agar placeholder benar-benar dipisahkan
        // dari query oleh driver MySQL -> SQL injection sulit ditembus.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Jangan pernah tampilkan pesan error mentah ke user di produksi.
        http_response_code(500);
        die('Koneksi database gagal. Periksa konfigurasi pada config/database.php.');
    }

    return $pdo;
}
