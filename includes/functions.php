<?php
/**
 * Helper keamanan & utilitas umum SIMRS.
 * Berisi: session bootstrap, CSRF token, sanitasi output,
 * flash message, redirect, autentikasi, konversi tanggal/hari.
 */

require_once __DIR__ . '/../config/database.php';

// ----- Session bootstrap -----
if (session_status() === PHP_SESSION_NONE) {
    // Cookie session hanya HTTP & HSTS-friendly
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// ============================================================
// CSRF TOKEN
// ============================================================

/**
 * Ambil / generate token CSRF untuk sesi ini.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi token CSRF dari POST/GET.
 * Akan menghentikan eksekusi jika tidak cocok.
 */
function csrf_verify(): void
{
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        die('Permintaan tidak valid (CSRF token tidak cocok). Silakan kembali dan coba lagi.');
    }
}

/**
 * Field hidden berisi CSRF token untuk form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// ============================================================
// AUTENTIKASI
// ============================================================

function require_login(): void
{
    if (!isset($_SESSION['user_id'])) {
        redirect(APP_URL . '/auth/login.php');
    }
}

function current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'           => $_SESSION['user_id'],
        'username'     => $_SESSION['username'] ?? '',
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? '',
        'role'         => $_SESSION['role'] ?? 'petugas',
    ];
}

// ============================================================
// SANITASI OUTPUT (XSS)
// ============================================================

/**
 * Escape string sebelum ditampilkan ke HTML.
 * Selalu pakai ini ketika echo data dari DB/user.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Bersihkan input string dari spasi berlebih.
 * CATATAN: ini bukan pengganti prepared statement. Prepared statement
 * tetap wajib untuk semua query SQL.
 */
function clean_input(string $value): string
{
    return trim($value);
}

/**
 * Validasi integer dari input user.
 */
function input_int($value, int $default = 0): int
{
    $v = filter_var($value, FILTER_VALIDATE_INT);
    return $v === false ? $default : $v;
}

// ============================================================
// FLASH MESSAGE
// ============================================================

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ============================================================
// REDIRECT
// ============================================================

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

// ============================================================
// UTIL TANGGAL & HARI (Indonesia)
// ============================================================

const HARI_ID = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
];

const BULAN_ID = [1=>'Januari','Februari','Maret','April','Mei','Juni',
    'Juli','Agustus','September','Oktober','November','Desember'];

/** Konversi nama hari Inggris -> Indonesia (sesuai enum DB). */
function hari_id(?string $tanggal = null): string
{
    $tanggal = $tanggal ?? date('Y-m-d');
    $en = date('l', strtotime($tanggal));
    return HARI_ID[$en] ?? $en;
}

/** Format tanggal Indonesia: 14 Desember 2026 */
function tanggal_id(?string $tanggal = null): string
{
    $tanggal = $tanggal ?? date('Y-m-d');
    $ts = strtotime($tanggal);
    return date('j', $ts) . ' ' . BULAN_ID[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

// ============================================================
// VALIDASI INPUT - HELPER UNTUK FORM
// ============================================================

/** Ambil nilai lama dari input untuk refill form setelah validasi gagal. */
function old(string $key, ?string $default = ''): string
{
    return e($_SESSION['old_input'][$key] ?? $default);
}

/** Simpan input lama (dipanggil saat validasi gagal sebelum redirect). */
function old_set(array $input): void
{
    $_SESSION['old_input'] = $input;
}

/** Bersihkan input lama setelah form dirender. */
function old_clear(): void
{
    unset($_SESSION['old_input']);
}

/** Simpan daftar error validasi. */
function errors_set(array $errors): void
{
    $_SESSION['errors'] = $errors;
}

/** Ambil error validasi untuk field tertentu. */
function error_for(string $field): string
{
    $errors = $_SESSION['errors'] ?? [];
    if (!isset($errors[$field])) return '';
    $html = '';
    foreach ((array)$errors[$field] as $msg) {
        $html .= '<div class="invalid-feedback d-block">' . e($msg) . '</div>';
    }
    return $html;
}

/** Bersihkan error setelah dirender. */
function errors_clear(): void
{
    unset($_SESSION['errors']);
}

// 
// 
function hitung_usia(?string $tanggal_lahir): string
{
    if (empty($tanggal_lahir) || $tanggal_lahir === '0000-00-00') {
        return '-';
    }

    try {
        $lahir    = new DateTime($tanggal_lahir);
        $hari_ini = new DateTime('today');

        if ($lahir > $hari_ini) {
            return '0 hr';
        }

        $diff = $hari_ini->diff($lahir);

        if ($diff->y === 0) {
            if ($diff->m === 0) {
                return $diff->d . ' hr';
            }
            return $diff->m . ' bln ' . $diff->d . ' hr';
        }

        return $diff->y . ' thn';
    } catch (Exception $e) {
        return '-';
    }
}



