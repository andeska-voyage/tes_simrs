<?php
/**
 * Batalkan pendaftaran (set status = 'batal').
 */
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Metode tidak diizinkan.'); }
csrf_verify();

$id = input_int($_POST['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID tidak valid.');
    redirect(APP_URL . '/pendaftaran/index.php');
}

// Ambil dulu untuk cek status
$stmt = db()->prepare("SELECT status FROM pendaftaran WHERE id = :id");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$status = $stmt->fetchColumn();

if ($status === 'selesai' || $status === 'batal') {
    flash_set('warning', 'Pendaftaran dengan status selesai/batal tidak bisa dibatalkan lagi.');
    redirect(APP_URL . '/pendaftaran/index.php');
}

$stmt = db()->prepare("UPDATE pendaftaran SET status='batal' WHERE id=:id");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
flash_set('success', 'Pendaftaran berhasil dibatalkan.');
redirect(APP_URL . '/pendaftaran/index.php');
