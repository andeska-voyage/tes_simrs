<?php

require_once __DIR__ . '/../includes/functions.php';

$action = $_GET['action'] ?? '';
$csrf   = $_GET['_csrf'] ?? '';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    flash_set('danger', 'CSRF token tidak valid.');
    redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
}

$allowed = ['panggil','selesai','lewati'];
if (!in_array($action, $allowed, true)) {
    flash_set('danger', 'Aksi tidak valid.');
    redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
}

$pdo = db();
try {
    if ($action === 'selesai' || $action === 'lewati') {
        $id = input_int($_GET['id'] ?? 0);
        if ($id <= 0) {
            flash_set('danger', 'ID tidak valid.');
            redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
        }
        
        $stmt = $pdo->prepare("SELECT status FROM pendaftaran WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $cur = $stmt->fetchColumn();
        if ($cur === false) {
            flash_set('danger', 'Pendaftaran tidak ditemukan.');
            redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
        }
        if ($action === 'selesai') {
            if ($cur !== 'dipanggil') {
                flash_set('warning', 'Hanya antrian berstatus dipanggil yang bisa diselesaikan.');
                redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
            }
            $stmt = $pdo->prepare("UPDATE pendaftaran SET status='selesai' WHERE id=:id");
        } else { 
            if ($cur !== 'dipanggil') {
                flash_set('warning', 'Hanya antrian berstatus dipanggil yang bisa dilewati.');
                redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
            }
            $stmt = $pdo->prepare("UPDATE pendaftaran SET status='menunggu' WHERE id=:id");
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        flash_set('success', $action === 'selesai' ? 'Antrian diselesaikan.' : 'Antrian dilewati (kembali ke menunggu).');

    } elseif ($action === 'panggil') {
        $poli_id = input_int($_GET['poli'] ?? 0);
        if ($poli_id <= 0) {
            flash_set('danger', 'Poliklinik tidak valid.');
            redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
        }
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            SELECT p.id FROM pendaftaran p
            JOIN jadwal j ON j.id = p.jadwal_id
            WHERE j.poliklinik_id = :pid AND p.tanggal = :tgl AND p.status = 'dipanggil'
            LIMIT 1 FOR UPDATE
        ");
        $stmt->bindValue(':pid', $poli_id, PDO::PARAM_INT);
        $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
        $stmt->execute();
        if ($stmt->fetch()) {
            $pdo->rollBack();
            flash_set('warning', 'Masih ada antrian yang sedang dipanggil untuk poliklinik ini. Selesaikan/lewati dulu.');
            redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
        }
        // Ambil antrian menunggu terkecil
        $stmt = $pdo->prepare("
            SELECT p.id FROM pendaftaran p
            JOIN jadwal j ON j.id = p.jadwal_id
            WHERE j.poliklinik_id = :pid AND p.tanggal = :tgl AND p.status = 'menunggu'
            ORDER BY p.no_antrian ASC LIMIT 1 FOR UPDATE
        ");
        $stmt->bindValue(':pid', $poli_id, PDO::PARAM_INT);
        $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
        $stmt->execute();
        $next_id = (int)$stmt->fetchColumn();
        if ($next_id <= 0) {
            $pdo->rollBack();
            flash_set('info', 'Tidak ada antrian menunggu untuk poliklinik ini.');
            redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
        }
        $stmt = $pdo->prepare("UPDATE pendaftaran SET status='dipanggil' WHERE id=:id");
        $stmt->bindValue(':id', $next_id, PDO::PARAM_INT);
        $stmt->execute();
        $pdo->commit();
        flash_set('success', "Antrian No. $next_id dipanggil.");
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash_set('danger', 'Terjadi kesalahan saat memproses antrian.');
}

redirect(APP_URL . '/antrian/index.php?tanggal=' . urlencode($tanggal));
