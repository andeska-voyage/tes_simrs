<?php
/**
 * Simpan pendaftaran baru.
 *
 * Keamanan:
 * - CSRF verify
 * - PREPARED STATEMENT untuk semua query
 * - Transaksi database untuk konsistensi no_antrian
 * - Validasi: pasien ada, jadwal aktif, jadwal sesuai hari tanggal, kuota tersisa > 0
 * - Cek duplikat: pasien tidak bisa daftar ke jadwal yang sama pada tanggal yang sama (kecuali batal)
 */
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); die('Metode tidak diizinkan.');
}
csrf_verify();

$pasien_id = input_int($_POST['pasien_id'] ?? 0);
$jadwal_id = input_int($_POST['jadwal_id'] ?? 0);
$tanggal   = $_POST['tanggal'] ?? '';
$keluhan   = trim($_POST['keluhan'] ?? '');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    flash_set('danger', 'Tanggal tidak valid.');
    redirect(APP_URL . '/pendaftaran/create.php');
}
if ($pasien_id <= 0 || $jadwal_id <= 0) {
    flash_set('danger', 'Pasien dan jadwal wajib dipilih.');
    redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
}

$pdo = db();
try {
    $pdo->beginTransaction();

    // 1) Ambil jadwal & kunci baris FOR UPDATE (cegah race condition kuota)
    $stmt = $pdo->prepare("
        SELECT j.*, p.kode AS poli_kode, p.nama AS poli_nama,
               d.nama_lengkap AS dokter
        FROM jadwal j
        JOIN poliklinik p ON p.id = j.poliklinik_id
        JOIN dokter d     ON d.id = j.dokter_id
        WHERE j.id = :id AND j.aktif = 1
        FOR UPDATE
    ");
    $stmt->bindValue(':id', $jadwal_id, PDO::PARAM_INT);
    $stmt->execute();
    $jadwal = $stmt->fetch();

    if (!$jadwal) {
        $pdo->rollBack();
        flash_set('danger', 'Jadwal tidak ditemukan atau tidak aktif.');
        redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
    }

    // 2) Validasi hari jadwal = hari tanggal yang dipilih
    $hari_tanggal = hari_id($tanggal);
    if ($jadwal['hari'] !== $hari_tanggal) {
        $pdo->rollBack();
        flash_set('danger', "Jadwal ini hanya berlaku hari {$jadwal['hari']}, tanggal yang dipilih adalah $hari_tanggal.");
        redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
    }

    // 3) Cek pasien valid
    $stmt = $pdo->prepare('SELECT id, no_rm, nama_lengkap FROM pasien WHERE id = :id FOR UPDATE');
    $stmt->bindValue(':id', $pasien_id, PDO::PARAM_INT);
    $stmt->execute();
    $pasien = $stmt->fetch();
    if (!$pasien) {
        $pdo->rollBack();
        flash_set('danger', 'Pasien tidak ditemukan.');
        redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
    }

    // 4) Cek duplikat: pasien sudah daftar jadwal yang sama pada tanggal yang sama & belum batal
    $stmt = $pdo->prepare("
        SELECT id FROM pendaftaran
        WHERE pasien_id = :pid AND jadwal_id = :jid AND tanggal = :tgl AND status <> 'batal'
        LIMIT 1
    ");
    $stmt->bindValue(':pid', $pasien_id, PDO::PARAM_INT);
    $stmt->bindValue(':jid', $jadwal_id, PDO::PARAM_INT);
    $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $stmt->execute();
    if ($stmt->fetch()) {
        $pdo->rollBack();
        flash_set('warning', 'Pasien sudah terdaftar di jadwal ini pada tanggal tersebut.');
        redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
    }

    // 5) Hitung jumlah pendaftaran (non-batal) untuk jadwal+tanggal & cek kuota
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM pendaftaran
        WHERE jadwal_id = :jid AND tanggal = :tgl AND status <> 'batal'
        FOR UPDATE
    ");
    $stmt->bindValue(':jid', $jadwal_id, PDO::PARAM_INT);
    $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $stmt->execute();
    $terpakai = (int)$stmt->fetchColumn();

    if ($terpakai >= (int)$jadwal['kuota']) {
        $pdo->rollBack();
        flash_set('danger', 'Kuota jadwal sudah penuh. Silakan pilih jadwal lain.');
        redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
    }

    // 6) No antrian = terpakai + 1
    $no_antrian = $terpakai + 1;

    // 7) Generate kode antrian unik: POLI-yyyymmdd-NNN
    $kode_antrian = $jadwal['poli_kode'] . '-' . date('Ymd', strtotime($tanggal)) . '-' . str_pad((string)$no_antrian, 3, '0', STR_PAD_LEFT);

    // 8) INSERT
    $stmt = $pdo->prepare("
        INSERT INTO pendaftaran (kode_antrian, pasien_id, jadwal_id, tanggal, no_antrian, keluhan, status)
        VALUES (:ka, :pid, :jid, :tgl, :no, :kel, 'menunggu')
    ");
    $stmt->bindValue(':ka', $kode_antrian, PDO::PARAM_STR);
    $stmt->bindValue(':pid', $pasien_id, PDO::PARAM_INT);
    $stmt->bindValue(':jid', $jadwal_id, PDO::PARAM_INT);
    $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $stmt->bindValue(':no', $no_antrian, PDO::PARAM_INT);
    $stmt->bindValue(':kel', $keluhan ?: null, PDO::PARAM_STR);
    $stmt->execute();

    $pendaftaran_id = (int)$pdo->lastInsertId();

    $pdo->commit();

    flash_set('success', "Pendaftaran berhasil. No antrian: $no_antrian ($kode_antrian).");
    redirect(APP_URL . '/pendaftaran/ticket.php?id=' . $pendaftaran_id);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Jangan expose detail error ke user di produksi
    flash_set('danger', 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.');
    redirect(APP_URL . '/pendaftaran/create.php?tanggal=' . urlencode($tanggal));
}
