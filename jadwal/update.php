<?php
/** Update jadwal. */
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Metode tidak diizinkan.'); }
csrf_verify();

$id            = input_int($_POST['id'] ?? 0);
$dokter_id     = input_int($_POST['dokter_id'] ?? 0);
$poliklinik_id = input_int($_POST['poliklinik_id'] ?? 0);
$hari          = $_POST['hari'] ?? '';
$jam_mulai     = $_POST['jam_mulai'] ?? '';
$jam_selesai   = $_POST['jam_selesai'] ?? '';
$kuota         = input_int($_POST['kuota'] ?? 0);

if ($id <= 0 || !in_array($hari, ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'], true)
    || !preg_match('/^\d{2}:\d{2}$/', $jam_mulai) || !preg_match('/^\d{2}:\d{2}$/', $jam_selesai)
    || $jam_mulai >= $jam_selesai || $dokter_id <= 0 || $poliklinik_id <= 0 || $kuota <= 0) {
    flash_set('danger', 'Input tidak valid.');
    redirect(APP_URL . '/jadwal/index.php');
}

$stmt = db()->prepare("UPDATE jadwal SET dokter_id=:d, poliklinik_id=:p, hari=:h, jam_mulai=:jm, jam_selesai=:js, kuota=:k WHERE id=:id");
$stmt->bindValue(':d', $dokter_id, PDO::PARAM_INT);
$stmt->bindValue(':p', $poliklinik_id, PDO::PARAM_INT);
$stmt->bindValue(':h', $hari, PDO::PARAM_STR);
$stmt->bindValue(':jm', $jam_mulai . ':00', PDO::PARAM_STR);
$stmt->bindValue(':js', $jam_selesai . ':00', PDO::PARAM_STR);
$stmt->bindValue(':k', $kuota, PDO::PARAM_INT);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();

flash_set('success', 'Jadwal berhasil diperbarui.');
redirect(APP_URL . '/jadwal/index.php');
