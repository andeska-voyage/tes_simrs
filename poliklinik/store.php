<?php
/** Store poliklinik baru - POST, CSRF, prepared statement. */
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); die('Metode tidak diizinkan.');
}
csrf_verify();

$kode   = trim($_POST['kode'] ?? '');
$nama   = trim($_POST['nama'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');

if ($kode === '' || $nama === '') {
    flash_set('danger', 'Kode dan nama poliklinik wajib diisi.');
    redirect(APP_URL . '/poliklinik/index.php');
}

try {
    $stmt = db()->prepare("INSERT INTO poliklinik (kode, nama, lokasi) VALUES (:k, :n, :l)");
    $stmt->bindValue(':k', $kode, PDO::PARAM_STR);
    $stmt->bindValue(':n', $nama, PDO::PARAM_STR);
    $stmt->bindValue(':l', $lokasi ?: null, PDO::PARAM_STR);
    $stmt->execute();
    flash_set('success', 'Poliklinik berhasil ditambahkan.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('danger', 'Kode poliklinik sudah dipakai. Gunakan kode lain.');
    } else {
        flash_set('danger', 'Gagal menyimpan poliklinik.');
    }
}
redirect(APP_URL . '/poliklinik/index.php');
