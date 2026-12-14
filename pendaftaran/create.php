<?php
/**
 * Form Pendaftaran pasien ke jadwal.
 * - Pilih tanggal
 * - Sistem otomatis menyaring jadwal yang sesuai hari & aktif
 * - Pilih pasien (bisa cari existing atau link ke create baru)
 * - Pilih jadwal (hanya yang masih ada kuota pada tanggal itu)
 * - Sistem generate no_antrian & kode_antrian otomatis (transaksi aman)
 */
require_once __DIR__ . '/../includes/functions.php';

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}
$hari_pilihan = hari_id($tanggal);

// Ambil pasien untuk dropdown
$pasien_list = db()->query("SELECT id, no_rm, nama_lengkap, nik FROM pasien ORDER BY nama_lengkap LIMIT 500")->fetchAll();

// Ambil jadwal aktif untuk hari yang dipilih, beserta info sisa kuota
// PREPARED STATEMENT
$sql_jadwal = "
    SELECT j.id, j.jam_mulai, j.jam_selesai, j.kuota,
           d.nama_lengkap AS dokter, d.nip,
           pl.kode AS poli_kode, pl.nama AS poliklinik
    FROM jadwal j
    JOIN dokter d     ON d.id = j.dokter_id
    JOIN poliklinik pl ON pl.id = j.poliklinik_id
    WHERE j.hari = :h AND j.aktif = 1
    ORDER BY pl.kode, j.jam_mulai
";
$stmt = db()->prepare($sql_jadwal);
$stmt->bindValue(':h', $hari_pilihan, PDO::PARAM_STR);
$stmt->execute();
$jadwal_all = $stmt->fetchAll();

// Hitung sisa kuota per jadwal pada tanggal yang dipilih
$jadwal_tersedia = [];
foreach ($jadwal_all as $j) {
    $stmt2 = db()->prepare("
        SELECT COUNT(*) FROM pendaftaran
        WHERE jadwal_id = :jid AND tanggal = :tgl AND status <> 'batal'
    ");
    $stmt2->bindValue(':jid', $j['id'], PDO::PARAM_INT);
    $stmt2->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $stmt2->execute();
    $terpakai = (int)$stmt2->fetchColumn();
    $sisa = (int)$j['kuota'] - $terpakai;
    if ($sisa > 0) {
        $j['terpakai'] = $terpakai;
        $j['sisa'] = $sisa;
        $jadwal_tersedia[] = $j;
    }
}

$page_title  = 'Pendaftaran Baru';
$active_menu = 'pendaftaran';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex align-items-center mb-3">
            <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-link text-decoration-none ps-0">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card">
            <div class="card-header"><i class="bi bi-clipboard-plus"></i> Daftarkan Pasien ke Jadwal</div>
            <div class="card-body">

                <!-- Pilih tanggal -->
                <form method="get" class="row g-2 mb-4">
                    <div class="col-md-4">
                        <label class="form-label small">Tanggal Kunjungan</label>
                        <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($tanggal) ?>" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-8 d-flex align-items-end">
                        <div class="small text-muted">
                            Hari: <strong><?= e($hari_pilihan) ?></strong> &middot;
                            Jadwal tersedia: <strong><?= count($jadwal_tersedia) ?></strong> dari <?= count($jadwal_all) ?> jadwal aktif
                        </div>
                    </div>
                </form>

                <?php if (!$jadwal_tersedia): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    Tidak ada jadwal praktek aktif dengan kuota tersisa pada tanggal <strong><?= e(tanggal_id($tanggal)) ?></strong>.
                    Silakan pilih tanggal lain.
                </div>
                <?php else: ?>

                <form method="post" action="<?= e(APP_URL) ?>/pendaftaran/store.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">


                    <div class="mb-3">
                        <label class="form-label">Pilih Pasien</label>

                        <input type="text"
                               id="searchPasien"
                               class="form-control"
                               placeholder="Cari nama pasien, No. RM, atau NIK..."
                               autocomplete="off"
                               required>

                        <input type="hidden" name="pasien_id" id="pasien_id" required>

                        <div id="hasilPasien"
                             class="list-group mt-1"
                             style="display:none; max-height:250px; overflow-y:auto;">
                        </div>

                        <small class="text-muted" id="pasienTerpilih">
                            Belum ada pasien dipilih.
                        </small>
                    </div>


                    <div class="mb-3">
                        <label class="form-label">Pilih Jadwal <span class="text-danger">*</span></label>
                        <div class="list-group">
                            <?php foreach ($jadwal_tersedia as $j): ?>
                            <label class="list-group-item list-group-item-action">
                                <input type="radio" name="jadwal_id" value="<?= (int)$j['id'] ?>" required class="form-check-input me-2">
                                <span class="badge bg-primary"><?= e($j['poli_kode']) ?></span>
                                <strong><?= e($j['poliklinik']) ?></strong> &middot;
                                <?= e($j['dokter']) ?> &middot;
                                Jam <?= e(substr($j['jam_mulai'],0,5)) ?>-<?= e(substr($j['jam_selesai'],0,5)) ?> &middot;
                                <span class="badge bg-success">Sisa <?= (int)$j['sisa'] ?> / <?= (int)$j['kuota'] ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Keluhan (opsional)</label>
                        <textarea name="keluhan" class="form-control" rows="2" maxlength="255"
                                  placeholder="Deskripsi singkat keluhan pasien"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Daftarkan & Buat Antrian
                    </button>
                    <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-link">Batal</a>
                </form>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
