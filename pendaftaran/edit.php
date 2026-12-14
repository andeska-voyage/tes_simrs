<?php
/**
 * Edit keluhan pendaftaran (selama status masih menunggu).
 */
require_once __DIR__ . '/../includes/functions.php';

$id = input_int($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID tidak valid.');
    redirect(APP_URL . '/pendaftaran/index.php');
}

$stmt = db()->prepare("
    SELECT p.*, ps.nama_lengkap AS pasien, d.nama_lengkap AS dokter, pl.nama AS poliklinik
    FROM pendaftaran p
    JOIN pasien ps    ON ps.id = p.pasien_id
    JOIN jadwal j     ON j.id = p.jadwal_id
    JOIN dokter d     ON d.id = j.dokter_id
    JOIN poliklinik pl ON pl.id = j.poliklinik_id
    WHERE p.id = :id
");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch();

if (!$row) {
    flash_set('danger', 'Pendaftaran tidak ditemukan.');
    redirect(APP_URL . '/pendaftaran/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $keluhan = trim($_POST['keluhan'] ?? '');
    if (mb_strlen($keluhan) > 255) {
        flash_set('danger', 'Keluhan maksimal 255 karakter.');
        redirect(APP_URL . '/pendaftaran/edit.php?id=' . $id);
    }
    $stmt = db()->prepare("UPDATE pendaftaran SET keluhan = :k WHERE id = :id");
    $stmt->bindValue(':k', $keluhan ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    flash_set('success', 'Keluhan berhasil diperbarui.');
    redirect(APP_URL . '/pendaftaran/index.php');
}

$page_title  = 'Edit Pendaftaran';
$active_menu = 'pendaftaran';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="d-flex align-items-center mb-3">
            <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-link text-decoration-none ps-0">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card">
            <div class="card-header"><i class="bi bi-pencil"></i> Edit Keluhan Pasien</div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6"><small class="text-muted">Kode Antrian</small><div class="fw-semibold"><?= e($row['kode_antrian']) ?></div></div>
                    <div class="col-6"><small class="text-muted">No. Antrian</small><div class="fw-semibold"><?= (int)$row['no_antrian'] ?></div></div>
                    <div class="col-6 mt-2"><small class="text-muted">Pasien</small><div><?= e($row['pasien']) ?></div></div>
                    <div class="col-6 mt-2"><small class="text-muted">Poliklinik / Dokter</small><div><?= e($row['poliklinik']) ?> / <?= e($row['dokter']) ?></div></div>
                </div>
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Keluhan</label>
                        <textarea name="keluhan" class="form-control" rows="3" maxlength="255"><?= e($row['keluhan'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                    <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-link">Batal</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
