<?php
/**
 * Form Edit Pasien.
 */
require_once __DIR__ . '/../includes/functions.php';

$id = input_int($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('danger', 'ID pasien tidak valid.');
    redirect(APP_URL . '/pasien/index.php');
}

// Ambil data pasien - PREPARED STATEMENT
$stmt = db()->prepare('SELECT * FROM pasien WHERE id = :id LIMIT 1');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$pasien = $stmt->fetch();

if (!$pasien) {
    flash_set('danger', 'Pasien tidak ditemukan.');
    redirect(APP_URL . '/pasien/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $nik           = clean_input($_POST['nik'] ?? '');
    $nama_lengkap  = clean_input($_POST['nama_lengkap'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $alamat        = clean_input($_POST['alamat'] ?? '');
    $no_telepon    = clean_input($_POST['no_telepon'] ?? '');

    if ($nama_lengkap === '') {
        $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
    }
    if (!in_array($jenis_kelamin, ['L','P'], true)) {
        $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
    }
    if ($nik !== '' && !preg_match('/^\d{16}$/', $nik)) {
        $errors['nik'] = 'NIK harus 16 digit angka jika diisi.';
    }

    // Cek NIK unik (kecuali pasien ini sendiri)
    if (!$errors && $nik !== '') {
        $stmt = db()->prepare('SELECT id FROM pasien WHERE nik = :nik AND id <> :id LIMIT 1');
        $stmt->bindValue(':nik', $nik, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetch()) {
            $errors['nik'] = 'NIK sudah dipakai pasien lain.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare("
            UPDATE pasien SET
                nik = :nik, nama_lengkap = :nama, jenis_kelamin = :jk,
                tanggal_lahir = :tgl, alamat = :alamat, no_telepon = :telp
            WHERE id = :id
        ");
        $stmt->bindValue(':nik', $nik ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':nama', $nama_lengkap, PDO::PARAM_STR);
        $stmt->bindValue(':jk', $jenis_kelamin, PDO::PARAM_STR);
        $stmt->bindValue(':tgl', $tanggal_lahir ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':alamat', $alamat ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':telp', $no_telepon ?: null, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        flash_set('success', 'Data pasien berhasil diperbarui.');
        redirect(APP_URL . '/pasien/index.php');
    }

    errors_set($errors);
    // Refill form dengan input POST (override data DB)
    $pasien = array_merge($pasien, [
        'nik' => $nik, 'nama_lengkap' => $nama_lengkap, 'jenis_kelamin' => $jenis_kelamin,
        'tanggal_lahir' => $tanggal_lahir, 'alamat' => $alamat, 'no_telepon' => $no_telepon,
    ]);
}

$page_title  = 'Edit Pasien';
$active_menu = 'pasien';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center mb-3">
            <a href="<?= e(APP_URL) ?>/pasien/index.php" class="btn btn-link text-decoration-none ps-0">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pencil"></i> Edit Pasien
                <span class="badge bg-secondary ms-2"><?= e($pasien['no_rm']) ?></span>
            </div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIK</label>
                            <input type="text" name="nik" class="form-control" maxlength="16" pattern="\d{16}"
                                   value="<?= e($pasien['nik'] ?? '') ?>">
                            <?= error_for('nik') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" maxlength="120"
                                   value="<?= e($pasien['nama_lengkap']) ?>" required>
                            <?= error_for('nama_lengkap') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select name="jenis_kelamin" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="L" <?= ($pasien['jenis_kelamin']??'')==='L'?'selected':'' ?>>Laki-laki</option>
                                <option value="P" <?= ($pasien['jenis_kelamin']??'')==='P'?'selected':'' ?>>Perempuan</option>
                            </select>
                            <?= error_for('jenis_kelamin') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($pasien['tanggal_lahir'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No Telepon</label>
                            <input type="text" name="no_telepon" class="form-control" maxlength="20" value="<?= e($pasien['no_telepon'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2"><?= e($pasien['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Simpan Perubahan
                        </button>
                        <a href="<?= e(APP_URL) ?>/pasien/index.php" class="btn btn-link">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php errors_clear();
require_once __DIR__ . '/../templates/footer.php';
