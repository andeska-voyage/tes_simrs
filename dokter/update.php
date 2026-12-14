<?php
/** Update dokter. */
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Metode tidak diizinkan.'); }
csrf_verify();

$id           = input_int($_POST['id'] ?? 0);
$nip          = trim($_POST['nip'] ?? '');
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$spesialisasi = trim($_POST['spesialisasi'] ?? '');
$no_telepon   = trim($_POST['no_telepon'] ?? '');

if ($id <= 0 || $nip === '' || $nama_lengkap === '') {
    flash_set('danger', 'Input tidak valid.');
    redirect(APP_URL . '/dokter/index.php');
}

try {
    $stmt = db()->prepare("UPDATE dokter SET nip=:n, nama_lengkap=:nl, spesialisasi=:s, no_telepon=:t WHERE id=:id");
    $stmt->bindValue(':n', $nip, PDO::PARAM_STR);
    $stmt->bindValue(':nl', $nama_lengkap, PDO::PARAM_STR);
    $stmt->bindValue(':s', $spesialisasi ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':t', $no_telepon ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    flash_set('success', 'Dokter berhasil diperbarui.');
} catch (PDOException $e) {
    flash_set('danger', $e->getCode() === '23000' ? 'NIP sudah dipakai dokter lain.' : 'Gagal memperbarui dokter.');
}
redirect(APP_URL . '/dokter/index.php');
