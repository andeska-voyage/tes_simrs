<?php
/** Store dokter baru. */
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Metode tidak diizinkan.'); }
csrf_verify();

$nip          = trim($_POST['nip'] ?? '');
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$spesialisasi = trim($_POST['spesialisasi'] ?? '');
$no_telepon   = trim($_POST['no_telepon'] ?? '');

if ($nip === '' || $nama_lengkap === '') {
    flash_set('danger', 'NIP dan nama wajib diisi.');
    redirect(APP_URL . '/dokter/index.php');
}

try {
    $stmt = db()->prepare("INSERT INTO dokter (nip, nama_lengkap, spesialisasi, no_telepon) VALUES (:n, :nl, :s, :t)");
    $stmt->bindValue(':n', $nip, PDO::PARAM_STR);
    $stmt->bindValue(':nl', $nama_lengkap, PDO::PARAM_STR);
    $stmt->bindValue(':s', $spesialisasi ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':t', $no_telepon ?: null, PDO::PARAM_STR);
    $stmt->execute();
    flash_set('success', 'Dokter berhasil ditambahkan.');
} catch (PDOException $e) {
    flash_set('danger', $e->getCode() === '23000' ? 'NIP sudah terdaftar.' : 'Gagal menyimpan dokter.');
}
redirect(APP_URL . '/dokter/index.php');
