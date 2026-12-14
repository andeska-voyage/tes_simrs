<?php
/**
 * Daftar Pendaftaran (registrasi pasien ke jadwal -> antrian).
 * Filter berdasarkan tanggal & status.
 */
require_once __DIR__ . '/../includes/functions.php';

$tanggal_filter = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_filter)) {
    $tanggal_filter = date('Y-m-d');
}
$status_filter = $_GET['status'] ?? '';
if (!in_array($status_filter, ['menunggu','dipanggil','selesai','batal',''], true)) {
    $status_filter = '';
}

// Query - PREPARED STATEMENT
$sql = "
    SELECT p.id, p.kode_antrian, p.no_antrian, p.status, p.keluhan, p.created_at,
           ps.no_rm, ps.nama_lengkap AS nama_pasien, ps.jenis_kelamin,
           j.jam_mulai, j.jam_selesai,
           d.nama_lengkap AS dokter,
           pl.nama AS poliklinik, pl.kode AS poli_kode
    FROM pendaftaran p
    JOIN pasien ps    ON ps.id = p.pasien_id
    JOIN jadwal j     ON j.id = p.jadwal_id
    JOIN dokter d     ON d.id = j.dokter_id
    JOIN poliklinik pl ON pl.id = j.poliklinik_id
    WHERE p.tanggal = :tgl
";
$params = [':tgl' => $tanggal_filter];
if ($status_filter !== '') {
    $sql .= " AND p.status = :st";
    $params[':st'] = $status_filter;
}
$sql .= " ORDER BY p.no_antrian ASC";

$stmt = db()->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->execute();
$list = $stmt->fetchAll();

$page_title  = 'Pendaftaran';
$active_menu = 'pendaftaran';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 fw-bold"><i class="bi bi-clipboard-plus"></i> Pendaftaran Pasien</h4>
    <a href="<?= e(APP_URL) ?>/pendaftaran/create.php" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Daftarkan Pasien
    </a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Tanggal</label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($tanggal_filter) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach (['menunggu'=>'Menunggu','dipanggil'=>'Dipanggil','selesai'=>'Selesai','batal'=>'Batal'] as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= $status_filter===$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            </div>
            <div class="col-md-2 d-grid">
                <a href="<?= e(APP_URL) ?>/pendaftaran/index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between">
        <span>Pendaftaran tanggal <strong><?= e(tanggal_id($tanggal_filter)) ?></strong></span>
        <span class="badge bg-primary"><?= count($list) ?> pasien</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>No</th><th>Kode Antrian</th><th>Pasien</th><th>Poliklinik / Dokter</th><th>Jam</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php if (!$list): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size:1.8rem"></i><br>
                        Tidak ada pendaftaran pada tanggal ini.
                    </td></tr>
                <?php else: foreach ($list as $row): ?>
                    <tr>
                        <td><span class="badge bg-secondary fs-6"><?= (int)$row['no_antrian'] ?></span></td>
                        <td><span class="fw-semibold"><?= e($row['kode_antrian']) ?></span></td>
                        <td>
                            <?= e($row['nama_pasien']) ?><br>
                            <small class="text-muted">RM: <?= e($row['no_rm']) ?> &middot; <?= e($row['jenis_kelamin']) ?></small>
                        </td>
                        <td><?= e($row['poliklinik']) ?><br><small class="text-muted"><?= e($row['dokter']) ?></small></td>
                        <td><small><?= e(substr($row['jam_mulai'],0,5)) ?>-<?= e(substr($row['jam_selesai'],0,5)) ?></small></td>
                        <td><span class="badge badge-status-<?= e($row['status']) ?>"><?= ucfirst(e($row['status'])) ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(APP_URL) ?>/pendaftaran/ticket.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-info" target="_blank" title="Cetak Tiket">
                                <i class="bi bi-printer"></i>
                            </a>
                            <a href="<?= e(APP_URL) ?>/pendaftaran/edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit Keluhan">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if ($row['status'] !== 'batal' && $row['status'] !== 'selesai'): ?>
                            <form method="post" action="<?= e(APP_URL) ?>/pendaftaran/cancel.php" class="d-inline"
                                  onsubmit="return confirm('Batalkan pendaftaran <?= e($row['nama_pasien']) ?>?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Batalkan"><i class="bi bi-x-circle"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
