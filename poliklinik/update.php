<?php
/** Update poliklinik - POST, CSRF, prepared statement. */
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); die('Metode tidak diizinkan.');
}
csrf_verify();

$id     = input_int($_POST['id'] ?? 0);
$kode   = trim($_POST['kode'] ?? '');
$nama   = trim($_POST['nama'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');

if ($id <= 0 || $kode === '' || $nama === '') {
    flash_set('danger', 'Input tidak valid.');
    redirect(APP_URL . '/poliklinik/index.php');
}

try {
    $stmt = db()->prepare("UPDATE poliklinik SET kode=:k, nama=:n, lokasi=:l WHERE id=:id");
    $stmt->bindValue(':k', $kode, PDO::PARAM_STR);
    $stmt->bindValue(':n', $nama, PDO::PARAM_STR);
    $stmt->bindValue(':l', $lokasi ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    flash_set('success', 'Poliklinik berhasil diperbarui.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('danger', 'Kode poliklinik sudah dipakai.');
    } else {
        flash_set('danger', 'Gagal memperbarui poliklinik.');
    }
}
redirect(APP_URL . '/poliklinik/index.php');
