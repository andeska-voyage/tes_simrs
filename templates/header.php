<?php
/**
 * Header global SIMRS - Bootstrap 5 + navbar responsif.
 * Dipanggil di setiap halaman setelah require functions.php.
 *
 * Variabel yang bisa di-override oleh halaman pemanggil:
 *   $page_title  : judul tab browser
 *   $active_menu : key menu aktif ('dashboard','pasien','poliklinik','dokter','jadwal','pendaftaran','antrian')
 */
if (!function_exists('e')) {
    require_once __DIR__ . '/../includes/functions.php';
}
require_login();

$page_title  = $page_title  ?? APP_NAME;
$active_menu = $active_menu ?? 'dashboard';
$user        = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> &middot; <?= e(APP_NAME) ?></title>
    <!-- Bootstrap 5 CSS (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= e(APP_URL) ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(APP_URL) ?>/index.php">
            <i class="bi bi-hospital"></i> <?= e(APP_NAME) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php
                $menu = [
                    'dashboard'   => ['Dashboard',   '/index.php',                 'bi-speedometer2'],
                    'pasien'      => ['Pasien',      '/pasien/index.php',          'bi-people'],
                    'poliklinik'  => ['Poliklinik',  '/poliklinik/index.php',      'bi-building'],
                    'dokter'      => ['Dokter',      '/dokter/index.php',          'bi-person-vcard'],
                    'jadwal'      => ['Jadwal',      '/jadwal/index.php',          'bi-calendar3'],
                    'pendaftaran' => ['Pendaftaran', '/pendaftaran/index.php',     'bi-clipboard-plus'],
                    'antrian'     => ['Antrian',     '/antrian/index.php',         'bi-list-ol'],
                ];
                foreach ($menu as $key => [$label, $url, $icon]):
                    $cls = $active_menu === $key ? 'active' : '';
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $cls ?>" href="<?= e(APP_URL . $url) ?>">
                        <i class="bi <?= $icon ?>"></i> <?= $label ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">
                        <i class="bi bi-person-circle"></i>
                        <?= e($user['nama_lengkap'] ?? 'Pengguna') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted">Login sebagai <?= e($user['role'] ?? '') ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(APP_URL) ?>/auth/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php foreach (flash_get() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
