<?php
/**
 * Form Tambah Pasien.
 * - Generate no_rm otomatis format RM-YYYYMM-XXXX
 * - Validasi NIK 16 digit (jika diisi)
 * - PREPARED STATEMENT untuk INSERT
 */
require_once __DIR__ . '/../includes/functions.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $nik           = clean_input($_POST['nik'] ?? '');
    $nama_lengkap  = clean_input($_POST['nama_lengkap'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $alamat        = clean_input($_POST['alamat'] ?? '');
    $no_telepon    = clean_input($_POST['no_telepon'] ?? '');

    // --- Validasi ---
    if ($nama_lengkap === '') {
        $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($nama_lengkap) > 120) {
        $errors['nama_lengkap'] = 'Nama maksimal 120 karakter.';
    }
    if (!in_array($jenis_kelamin, ['L','P'], true)) {
        $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
    }
    if ($nik !== '' && !preg_match('/^\d{16}$/', $nik)) {
        $errors['nik'] = 'NIK harus 16 digit angka jika diisi.';
    }
    if ($tanggal_lahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_lahir)) {
        $errors['tanggal_lahir'] = 'Format tanggal lahir tidak valid.';
    }

    // --- Cek NIK unik jika diisi ---
    if (!$errors && $nik !== '') {
        $stmt = db()->prepare('SELECT id FROM pasien WHERE nik = :nik LIMIT 1');
        $stmt->bindValue(':nik', $nik, PDO::PARAM_STR);
        $stmt->execute();
        if ($stmt->fetch()) {
            $errors['nik'] = 'NIK sudah terdaftar. Gunakan form edit atau cari pasien.';
        }
    }

    // --- Generate no RM otomatis ---
    
// --- Generate no RM otomatis ---
if (!$errors) {

    // Ambil nomor RM terakhir
    $stmt = db()->prepare("
        SELECT no_rm
        FROM pasien
        WHERE no_rm REGEXP '^[0-9]{7}$'
        ORDER BY no_rm DESC
        LIMIT 1
    ");

    $stmt->execute();
    $last = $stmt->fetchColumn();

    // Tentukan nomor berikutnya
    if ($last) {
        $next = (int)$last + 1;
    } else {
        $next = 1;
    }

    // Format menjadi 7 digit
    $no_rm = str_pad((string)$next, 7, '0', STR_PAD_LEFT);

    // --- INSERT dengan prepared statement ---
    $stmt = db()->prepare("
        INSERT INTO pasien
            (no_rm, nik, nama_lengkap, jenis_kelamin, tanggal_lahir, alamat, no_telepon)
        VALUES
            (:no_rm, :nik, :nama, :jk, :tgl, :alamat, :telp)
    ");

    $stmt->bindValue(':no_rm', $no_rm, PDO::PARAM_STR);
    $stmt->bindValue(':nik', $nik ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':nama', $nama_lengkap, PDO::PARAM_STR);
    $stmt->bindValue(':jk', $jenis_kelamin, PDO::PARAM_STR);
    $stmt->bindValue(':tgl', $tanggal_lahir ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':alamat', $alamat ?: null, PDO::PARAM_STR);
    $stmt->bindValue(':telp', $no_telepon ?: null, PDO::PARAM_STR);

    $stmt->execute();

    flash_set('success', "Pasien berhasil ditambahkan. No RM: $no_rm");
    redirect(APP_URL . '/pasien/index.php');
}

errors_set($errors);
old_set($_POST);

}

$page_title  = 'Tambah Pasien';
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
            <div class="card-header"><i class="bi bi-person-plus"></i> Tambah Pasien Baru</div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIK <small class="text-muted">(opsional, 16 digit)</small></label>
                            <input type="text" name="nik" class="form-control" maxlength="16"
                                   pattern="\d{16}" inputmode="numeric"
                                   value="<?= old('nik') ?>" placeholder="16 digit angka">
                            <?= error_for('nik') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" maxlength="120"
                                   value="<?= old('nama_lengkap') ?>" required>
                            <?= error_for('nama_lengkap') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select name="jenis_kelamin" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="L" <?= old('jenis_kelamin')==='L'?'selected':'' ?>>Laki-laki</option>
                                <option value="P" <?= old('jenis_kelamin')==='P'?'selected':'' ?>>Perempuan</option>
                            </select>
                            <?= error_for('jenis_kelamin') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" class="form-control" value="<?= old('tanggal_lahir') ?>">
                            <?= error_for('tanggal_lahir') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No Telepon</label>
                            <input type="text" name="no_telepon" class="form-control" maxlength="20"
                                   value="<?= old('no_telepon') ?>" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2"><?= old('alamat') ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Simpan Pasien
                        </button>
                        <a href="<?= e(APP_URL) ?>/pasien/index.php" class="btn btn-link">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Bersihkan input lama & error validasi setelah form dirender.
old_clear();
errors_clear();
require_once __DIR__ . '/../templates/footer.php';
