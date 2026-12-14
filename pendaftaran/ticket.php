<?php
/**
 * Halaman Tiket Antrian Pasien - siap dicetak.
 * Buka di tab baru, klik tombol "Cetak" atau Ctrl+P.
 */
require_once __DIR__ . '/../includes/functions.php';

$id = input_int($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID pendaftaran tidak valid.');
    redirect(APP_URL . '/pendaftaran/index.php');
}

// PREPARED STATEMENT dengan JOIN lengkap
$stmt = db()->prepare("
    SELECT p.*, ps.no_rm, ps.nama_lengkap, ps.jenis_kelamin, ps.no_telepon,
           j.jam_mulai, j.jam_selesai, j.hari,
           d.nama_lengkap AS dokter,
           pl.kode AS poli_kode, pl.nama AS poliklinik, pl.lokasi
    FROM pendaftaran p
    JOIN pasien ps    ON ps.id = p.pasien_id
    JOIN jadwal j     ON j.id = p.jadwal_id
    JOIN dokter d     ON d.id = j.dokter_id
    JOIN poliklinik pl ON pl.id = j.poliklinik_id
    WHERE p.id = :id
    LIMIT 1
");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch();

if (!$row) {
    flash_set('danger', 'Tiket tidak ditemukan.');
    redirect(APP_URL . '/pendaftaran/index.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket Antrian - <?= e($row['kode_antrian']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background:#f5f7fb; }
        .ticket-print {
            width: 380px;
            margin: 30px auto;
            padding: 24px;
            border: 2px dashed #94a3b8;
            border-radius: 10px;
            background: #fff;
        }
        .ticket-print .hospital-name { font-size:1.2rem; font-weight:700; }
        .ticket-print .queue-num {
            font-size: 4.5rem;
            font-weight: 800;
            line-height: 1;
            color: #0d6efd;
            margin: 10px 0;
        }
        .ticket-print .poli-name { font-size: 1.1rem; font-weight:600; }
        .ticket-print hr { border-color: #cbd5e1; }
        .ticket-print .row-line {
            display:flex; justify-content:space-between; padding:4px 0; font-size:.9rem;
        }
        .ticket-print .row-line .lbl { color:#64748b; }
        .ticket-print .row-line .val { font-weight:600; }
        @media print {
            body { background:#fff !important; }
            .no-print { display:none !important; }
            .ticket-print { border: 1px solid #999; margin: 0 auto; }
        }
    </style>
</head>
<body class="py-4">
<div class="container">
    <div class="no-print text-center mb-3">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> Cetak Tiket
        </button>
        <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-link">Kembali</a>
    </div>

    <div class="ticket-print">
        <div class="text-center">
            <div class="hospital-name"><i class="bi bi-hospital text-primary"></i> SIMRS SEDERHANA</div>
            <div class="small text-muted">Tiket Antrian Poliklinik</div>
            <hr>
            <div class="small text-muted">No. Antrian</div>
            <div class="queue-num"><?= (int)$row['no_antrian'] ?></div>
            <div class="poli-name"><?= e($row['poliklinik']) ?></div>
            <div class="small text-muted"><?= e($row['lokasi'] ?? '') ?></div>
        </div>
        <hr>
        <div class="row-line"><span class="lbl">Kode Antrian</span><span class="val"><?= e($row['kode_antrian']) ?></span></div>
        <div class="row-line"><span class="lbl">No. RM</span><span class="val"><?= e($row['no_rm']) ?></span></div>
        <div class="row-line"><span class="lbl">Nama Pasien</span><span class="val"><?= e($row['nama_lengkap']) ?></span></div>
        <div class="row-line"><span class="lbl">Dokter</span><span class="val"><?= e($row['dokter']) ?></span></div>
        <div class="row-line"><span class="lbl">Tanggal</span><span class="val"><?= e(tanggal_id($row['tanggal'])) ?></span></div>
        <div class="row-line"><span class="lbl">Jam Praktek</span><span class="val"><?= e(substr($row['jam_mulai'],0,5)) ?> - <?= e(substr($row['jam_selesai'],0,5)) ?></span></div>
        <div class="row-line"><span class="lbl">Status</span><span class="val"><?= ucfirst(e($row['status'])) ?></span></div>
        <?php if (!empty($row['keluhan'])): ?>
        <div class="row-line"><span class="lbl">Keluhan</span><span class="val text-end"><?= e($row['keluhan']) ?></span></div>
        <?php endif; ?>
        <hr>
        <div class="text-center small text-muted">
            Dibuat: <?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?><br>
            <em>Mohon datang 15 menit sebelum jam praktek dimulai.</em>
        </div>
    </div>
</div>
</body>
</html>
