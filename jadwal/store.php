<?php
/** Store jadwal baru. */
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Metode tidak diizinkan.'); }
csrf_verify();

$dokter_id     = input_int($_POST['dokter_id'] ?? 0);
$poliklinik_id = input_int($_POST['poliklinik_id'] ?? 0);
$hari          = $_POST['hari'] ?? '';
$jam_mulai     = $_POST['jam_mulai'] ?? '';
$jam_selesai   = $_POST['jam_selesai'] ?? '';
$kuota         = input_int($_POST['kuota'] ?? 0);

if (!in_array($hari, ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'], true)) {
    flash_set('danger', 'Hari tidak valid.');
    redirect(APP_URL . '/jadwal/index.php');
}
if (!preg_match('/^\d{2}:\d{2}$/', $jam_mulai) || !preg_match('/^\d{2}:\d{2}$/', $jam_selesai)) {
    flash_set('danger', 'Format jam tidak valid.');
    redirect(APP_URL . '/jadwal/index.php');
}
if ($jam_mulai >= $jam_selesai) {
    flash_set('danger', 'Jam mulai harus lebih awal dari jam selesai.');
    redirect(APP_URL . '/jadwal/index.php');
}
if ($dokter_id <= 0 || $poliklinik_id <= 0 || $kuota <= 0) {
    flash_set('danger', 'Dokter, poliklinik, dan kuota wajib diisi dengan benar.');
    redirect(APP_URL . '/jadwal/index.php');
}

try {
    $stmt = db()->prepare("INSERT INTO jadwal (dokter_id, poliklinik_id, hari, jam_mulai, jam_selesai, kuota) VALUES (:d, :p, :h, :jm, :js, :k)");
    $stmt->bindValue(':d', $dokter_id, PDO::PARAM_INT);
    $stmt->bindValue(':p', $poliklinik_id, PDO::PARAM_INT);
    $stmt->bindValue(':h', $hari, PDO::PARAM_STR);
    $stmt->bindValue(':jm', $jam_mulai . ':00', PDO::PARAM_STR);
    $stmt->bindValue(':js', $jam_selesai . ':00', PDO::PARAM_STR);
    $stmt->bindValue(':k', $kuota, PDO::PARAM_INT);
    $stmt->execute();
    flash_set('success', 'Jadwal berhasil ditambahkan.');
} catch (PDOException $e) {
    flash_set('danger', 'Gagal menyimpan jadwal.');
}
redirect(APP_URL . '/jadwal/index.php');
