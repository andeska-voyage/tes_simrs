<?php
/**
 * Dashboard SIMRS - ringkasan jumlah pasien, poliklinik, dokter,
 * jadwal aktif, dan antrian hari ini.
 */
require_once __DIR__ . '/includes/functions.php';

// Hitung statistik
$pdo = db();

$stat = [
    'pasien'       => (int)$pdo->query('SELECT COUNT(*) FROM pasien')->fetchColumn(),
    'poliklinik'   => (int)$pdo->query('SELECT COUNT(*) FROM poliklinik')->fetchColumn(),
    'dokter'       => (int)$pdo->query('SELECT COUNT(*) FROM dokter')->fetchColumn(),
    'jadwal_aktif' => (int)$pdo->query("SELECT COUNT(*) FROM jadwal WHERE aktif = 1")->fetchColumn(),
];

// Antrian hari ini per status - prepared statement (meski hanya bind tanggal)
$stmt = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM pendaftaran
    WHERE tanggal = :tgl
    GROUP BY status
");
$stmt->bindValue(':tgl', date('Y-m-d'), PDO::PARAM_STR);
$stmt->execute();
$antrian_today = ['menunggu'=>0,'dipanggil'=>0,'selesai'=>0,'batal'=>0];
foreach ($stmt->fetchAll() as $row) {
    $antrian_today[$row['status']] = (int)$row['total'];
}
$total_antrian = array_sum($antrian_today);

// Jadwal yang aktif hari ini
$hari_ini = hari_id();
$stmt = $pdo->prepare("
    SELECT j.id, j.jam_mulai, j.jam_selesai, j.kuota,
           d.nama_lengkap AS dokter,
           p.nama AS poliklinik
    FROM jadwal j
    JOIN dokter d     ON d.id = j.dokter_id
    JOIN poliklinik p ON p.id = j.poliklinik_id
    WHERE j.hari = :h AND j.aktif = 1
    ORDER BY j.jam_mulai
");
$stmt->bindValue(':h', $hari_ini, PDO::PARAM_STR);
$stmt->execute();
$jadwal_today = $stmt->fetchAll();

$page_title  = 'Dashboard';
$active_menu = 'dashboard';
require_once __DIR__ . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Dashboard</h4>
        <p class="text-muted mb-0">
            <i class="bi bi-calendar"></i> <?= e(tanggal_id()) ?> &middot;
            <i class="bi bi-clock"></i> <?= e($hari_ini) ?>
        </p>
    </div>
</div>

<!-- Kartu statistik -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total Pasien</div>
                <div class="stat-value"><?= $stat['pasien'] ?></div>
                <a href="<?= e(APP_URL) ?>/pasien/index.php" class="small text-decoration-none">
                    Kelola pasien <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-success h-100">
            <div class="card-body">
                <div class="stat-label">Poliklinik</div>
                <div class="stat-value"><?= $stat['poliklinik'] ?></div>
                <a href="<?= e(APP_URL) ?>/poliklinik/index.php" class="small text-decoration-none">
                    Kelola poli <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-warning h-100">
            <div class="card-body">
                <div class="stat-label">Dokter</div>
                <div class="stat-value"><?= $stat['dokter'] ?></div>
                <a href="<?= e(APP_URL) ?>/dokter/index.php" class="small text-decoration-none">
                    Kelola dokter <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-danger h-100">
            <div class="card-body">
                <div class="stat-label">Jadwal Aktif</div>
                <div class="stat-value"><?= $stat['jadwal_aktif'] ?></div>
                <a href="<?= e(APP_URL) ?>/jadwal/index.php" class="small text-decoration-none">
                    Kelola jadwal <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Antrian hari ini -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ol"></i> Antrian Hari Ini</span>
                <span class="badge bg-primary"><?= $total_antrian ?> pasien</span>
            </div>
            <div class="card-body">
                <?php if ($total_antrian === 0): ?>
                    <p class="text-muted text-center my-4">
                        <i class="bi bi-inbox" style="font-size:2rem"></i><br>
                        Belum ada pendaftaran hari ini.
                    </p>
                <?php else: ?>
                <div class="row g-2 text-center">
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded bg-warning bg-opacity-10">
                            <div class="fs-4 fw-bold text-warning"><?= $antrian_today['menunggu'] ?></div>
                            <small>Menunggu</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded bg-primary bg-opacity-10">
                            <div class="fs-4 fw-bold text-primary"><?= $antrian_today['dipanggil'] ?></div>
                            <small>Dipanggil</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded bg-success bg-opacity-10">
                            <div class="fs-4 fw-bold text-success"><?= $antrian_today['selesai'] ?></div>
                            <small>Selesai</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded bg-danger bg-opacity-10">
                            <div class="fs-4 fw-bold text-danger"><?= $antrian_today['batal'] ?></div>
                            <small>Batal</small>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <a href="<?= e(APP_URL) ?>/antrian/index.php" class="btn btn-outline-primary w-100 mt-3">
                    <i class="bi bi-display"></i> Buka Layar Antrian
                </a>
            </div>
        </div>
    </div>

    <!-- Jadwal praktek hari ini -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar3"></i> Jadwal Praktek Hari Ini (<?= e($hari_ini) ?>)</span>
                <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg"></i> Daftarkan Pasien
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (!$jadwal_today): ?>
                    <p class="text-muted text-center my-4">
                        <i class="bi bi-calendar-x" style="font-size:2rem"></i><br>
                        Tidak ada jadwal praktek aktif hari ini.
                    </p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Dokter</th><th>Poliklinik</th><th>Jam</th><th>Kuota</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jadwal_today as $j): ?>
                            <tr>
                                <td><?= e($j['dokter']) ?></td>
                                <td><?= e($j['poliklinik']) ?></td>
                                <td><?= e(substr($j['jam_mulai'],0,5)) ?> - <?= e(substr($j['jam_selesai'],0,5)) ?></td>
                                <td><span class="badge bg-secondary"><?= (int)$j['kuota'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/templates/footer.php';
