<?php
/**
 * Layar Antrian Harian - dipantau petugas.
 * - Auto refresh tiap 15 detik
 * - Tampilkan antrian per poliklinik
 * - Highlight antrian sedang dipanggil
 * - Tombol Panggil / Selesai / Lewati
 */
require_once __DIR__ . '/../includes/functions.php';

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}

// Ambil ringkasan per poliklinik
$stmt = db()->prepare("
    SELECT pl.id, pl.kode, pl.nama, pl.lokasi,
           COUNT(p.id) AS total,
           SUM(CASE WHEN p.status='menunggu' THEN 1 ELSE 0 END) AS menunggu,
           SUM(CASE WHEN p.status='dipanggil' THEN 1 ELSE 0 END) AS dipanggil,
           SUM(CASE WHEN p.status='selesai' THEN 1 ELSE 0 END) AS selesai
    FROM poliklinik pl
    LEFT JOIN jadwal j   ON j.poliklinik_id = pl.id AND j.aktif = 1
    LEFT JOIN pendaftaran p ON p.jadwal_id = j.id AND p.tanggal = :tgl AND p.status <> 'batal'
    GROUP BY pl.id, pl.kode, pl.nama, pl.lokasi
    ORDER BY pl.kode
");
$stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
$stmt->execute();
$poli_summary = $stmt->fetchAll();

// Ambil antrian sedang dipanggil (per poliklinik) - prioritas no_antrian terkecil
$dipanggil = [];
foreach ($poli_summary as $p) {
    $stmt = db()->prepare("
        SELECT p.id, p.kode_antrian, p.no_antrian, p.status,
               ps.nama_lengkap AS pasien, ps.no_rm,
               d.nama_lengkap AS dokter
        FROM pendaftaran p
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN jadwal j  ON j.id = p.jadwal_id
        JOIN dokter d  ON d.id = j.dokter_id
        WHERE j.poliklinik_id = :pid AND p.tanggal = :tgl AND p.status = 'dipanggil'
        ORDER BY p.no_antrian ASC LIMIT 1
    ");
    $stmt->bindValue(':pid', $p['id'], PDO::PARAM_INT);
    $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $stmt->execute();
    if ($row = $stmt->fetch()) {
        $dipanggil[$p['id']] = $row;
    }
}

// Daftar antrian lengkap (5 menunggu berikutnya per poli)
$menunggu = [];
foreach ($poli_summary as $p) {
    $stmt = db()->prepare("
        SELECT p.id, p.kode_antrian, p.no_antrian, p.status,
               ps.nama_lengkap AS pasien, ps.no_rm,
               d.nama_lengkap AS dokter
        FROM pendaftaran p
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN jadwal j  ON j.id = p.jadwal_id
        JOIN dokter d  ON d.id = j.dokter_id
        WHERE j.poliklinik_id = :pid AND p.tanggal = :tgl AND p.status = 'menunggu'
        ORDER BY p.no_antrian ASC LIMIT 5
    ");
    $stmt->bindValue(':pid', $p['id'], PDO::PARAM_INT);
    $stmt->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $stmt->execute();
    $menunggu[$p['id']] = $stmt->fetchAll();
}

$page_title  = 'Layar Antrian';
$active_menu = 'antrian';
require_once __DIR__ . '/../templates/header.php';
?>
<script>var AUTO_REFRESH = true;</script>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold"><i class="bi bi-display"></i> Layar Antrian</h4>
        <small class="text-muted">
            <i class="bi bi-calendar"></i> <?= e(tanggal_id($tanggal)) ?> &middot;
            <i class="bi bi-clock"></i> Auto-refresh tiap 15 detik &middot;
            <span class="text-success"><i class="bi bi-circle-fill"></i> Live</span>
        </small>
    </div>
    <div>
        <a href="<?= e(APP_URL) ?>/antrian/display.php?tanggal=<?= e($tanggal) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-tv"></i> Mode Layar Penuh
        </a>
    </div>
</div>

<!-- Filter tanggal -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="get" class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1">Tanggal</label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($tanggal) ?>">
            </div>
            <button class="btn btn-sm btn-primary"><i class="bi bi-arrow-clockwise"></i> Tampilkan</button>
        </form>
    </div>
</div>

<!-- Ringkasan per poli -->
<div class="row g-3 mb-3">
<?php foreach ($poli_summary as $p): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <span class="badge bg-primary"><?= e($p['kode']) ?></span>
                    <strong><?= e($p['nama']) ?></strong>
                </div>
                <small class="text-muted"><?= (int)$p['total'] ?> pasien</small>
            </div>
            <div class="card-body p-3">
                <!-- Antrian sedang dipanggil -->
                <?php if (isset($dipanggil[$p['id']])): $cur = $dipanggil[$p['id']]; ?>
                    <div class="bg-primary bg-opacity-10 border border-primary rounded p-3 mb-3">
                        <div class="small text-primary fw-semibold">SEDANG DIPANGGIL</div>
                        <div class="display-5 fw-bold text-primary"><?= (int)$cur['no_antrian'] ?></div>
                        <div class="small">
                            <?= e($cur['pasien']) ?> (<?= e($cur['no_rm']) ?>)<br>
                            <small>Dokter: <?= e($cur['dokter']) ?></small>
                        </div>
                        <div class="btn-group btn-group-sm mt-2 w-100">
                            <a href="<?= e(APP_URL) ?>/antrian/action.php?id=<?= (int)$cur['id'] ?>&action=selesai&_csrf=<?= e(csrf_token()) ?>"
                               class="btn btn-success"><i class="bi bi-check-lg"></i> Selesai</a>
                            <a href="<?= e(APP_URL) ?>/antrian/action.php?id=<?= (int)$cur['id'] ?>&action=lewati&_csrf=<?= e(csrf_token()) ?>"
                               class="btn btn-outline-secondary"
                               onclick="return confirm('Lewati antrian ini? Status akan kembali menunggu.');">
                                <i class="bi bi-skip-forward"></i> Lewati
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-light rounded p-3 mb-3 text-center text-muted">
                        <i class="bi bi-hourglass-split"></i>
                        <?php if ((int)$p['menunggu'] > 0): ?>
                            Belum ada yang dipanggil. <br>
                            <a href="<?= e(APP_URL) ?>/antrian/action.php?poli=<?= (int)$p['id'] ?>&tanggal=<?= e($tanggal) ?>&action=panggil&_csrf=<?= e(csrf_token()) ?>"
                               class="btn btn-primary btn-sm mt-2">
                                <i class="bi bi-megaphone"></i> Panggil Antrian Berikutnya (<?= (int)$p['menunggu'] ?> menunggu)
                            </a>
                        <?php else: ?>
                            Tidak ada antrian menunggu.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Ringkasan angka -->
                <div class="row text-center small g-2 mb-2">
                    <div class="col-4"><div class="text-warning fw-bold"><?= (int)$p['menunggu'] ?></div><div class="text-muted">Menunggu</div></div>
                    <div class="col-4"><div class="text-primary fw-bold"><?= (int)$p['dipanggil'] ?></div><div class="text-muted">Dipanggil</div></div>
                    <div class="col-4"><div class="text-success fw-bold"><?= (int)$p['selesai'] ?></div><div class="text-muted">Selesai</div></div>
                </div>

                <!-- Daftar 5 menunggu berikut -->
                <?php if (!empty($menunggu[$p['id']])): ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <thead><tr><th>No</th><th>Nama</th><th>Kode</th></tr></thead>
                            <tbody>
                            <?php foreach ($menunggu[$p['id']] as $m): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?= (int)$m['no_antrian'] ?></span></td>
                                    <td><?= e($m['pasien']) ?></td>
                                    <td><small><?= e($m['kode_antrian']) ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
