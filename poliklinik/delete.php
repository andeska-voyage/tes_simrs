<?php
/** Hapus poliklinik - POST, CSRF. */
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); die('Metode tidak diizinkan.');
}
csrf_verify();

$id = input_int($_POST['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID tidak valid.');
    redirect(APP_URL . '/poliklinik/index.php');
}

// Cek pendaftaran aktif
$stmt = db()->prepare("
    SELECT COUNT(*) FROM pendaftaran p
    JOIN jadwal j ON j.id = p.jadwal_id
    WHERE j.poliklinik_id = :id AND p.status IN ('menunggu','dipanggil')
");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
if ((int)$stmt->fetchColumn() > 0) {
    flash_set('warning', 'Tidak bisa dihapus: masih ada antrian aktif untuk poliklinik ini.');
    redirect(APP_URL . '/poliklinik/index.php');
}

$stmt = db()->prepare('DELETE FROM poliklinik WHERE id = :id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();

flash_set($stmt->rowCount() ? 'success' : 'warning',
          $stmt->rowCount() ? 'Poliklinik berhasil dihapus.' : 'Poliklinik tidak ditemukan.');
redirect(APP_URL . '/poliklinik/index.php');
