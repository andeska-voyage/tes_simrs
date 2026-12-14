<?php
/** Toggle aktif/nonaktif jadwal - GET dengan CSRF token. */
require_once __DIR__ . '/../includes/functions.php';

$id    = input_int($_GET['id'] ?? 0);
$aktif = input_int($_GET['aktif'] ?? 1);
$csrf  = $_GET['_csrf'] ?? '';

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    flash_set('danger', 'CSRF token tidak valid.');
    redirect(APP_URL . '/jadwal/index.php');
}
if ($id <= 0) {
    flash_set('danger', 'ID tidak valid.');
    redirect(APP_URL . '/jadwal/index.php');
}

$stmt = db()->prepare("UPDATE jadwal SET aktif = :a WHERE id = :id");
$stmt->bindValue(':a', $aktif ? 1 : 0, PDO::PARAM_INT);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();

flash_set('success', $aktif ? 'Jadwal diaktifkan.' : 'Jadwal dinonaktifkan.');
redirect(APP_URL . '/jadwal/index.php');
