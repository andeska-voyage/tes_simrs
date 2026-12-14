<?php
/**
 * Hapus Pasien - POST only, verifikasi CSRF, prepared statement.
 */
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Metode tidak diizinkan.');
}

csrf_verify();

$id = input_int($_POST['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID pasien tidak valid.');
    redirect(APP_URL . '/pasien/index.php');
}

// Cek apakah pasien punya pendaftaran aktif (menunggu/dipanggil)
$stmt = db()->prepare("
    SELECT COUNT(*) FROM pendaftaran
    WHERE pasien_id = :id AND status IN ('menunggu','dipanggil')
");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
if ((int)$stmt->fetchColumn() > 0) {
    flash_set('warning', 'Pasien tidak bisa dihapus karena masih punya antrian aktif. Batalkan antrian dulu.');
    redirect(APP_URL . '/pasien/index.php');
}

// Hapus - ON DELETE CASCADE akan menghapus pendaftaran terkait
$stmt = db()->prepare('DELETE FROM pasien WHERE id = :id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    flash_set('success', 'Pasien berhasil dihapus.');
} else {
    flash_set('warning', 'Pasien tidak ditemukan atau sudah dihapus.');
}
redirect(APP_URL . '/pasien/index.php');
