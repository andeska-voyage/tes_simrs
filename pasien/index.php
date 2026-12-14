<?php
/**
 * Daftar Pasien dengan pencarian NIK / nama / no RM.
 */
require_once __DIR__ . '/../includes/functions.php';

$keyword = trim($_GET['q'] ?? '');

// Query dasar - PREPARED STATEMENT untuk filter keyword
$sql = "SELECT id, no_rm, nik, nama_lengkap, jenis_kelamin, tanggal_lahir, no_telepon
        FROM pasien
        WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (no_rm LIKE :kw OR nik LIKE :kw2 OR nama_lengkap LIKE :kw3)";
    $kw = '%' . $keyword . '%';
    $params[':kw']  = $kw;
    $params[':kw2'] = $kw;
    $params[':kw3'] = $kw;
}
$sql .= " ORDER BY created_at DESC, id DESC LIMIT 200";

$stmt = db()->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->execute();
$pasien_list = $stmt->fetchAll();

$page_title  = 'Data Pasien';
$active_menu = 'pasien';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 fw-bold"><i class="bi bi-people"></i> Data Pasien</h4>
    <a href="<?= e(APP_URL) ?>/pasien/create.php" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Tambah Pasien
    </a>
</div>

<div class="card">
    <div class="card-header bg-white">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="q" class="form-control" placeholder="Cari no RM, NIK, atau nama pasien..."
                   value="<?= e($keyword) ?>">
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
            <?php if ($keyword): ?>
                <a href="<?= e(APP_URL) ?>/pasien/index.php" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No RM</th>
                        <th>NIK</th>
                        <th>Nama Pasien</th>
                        <th>L/P</th>
                        <th>Tgl Lahir</th>
                        <th>Usia</th>
                        <th>Telepon</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pasien_list): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size:1.6rem"></i><br>
                        Belum ada data pasien.
                    </td></tr>
                <?php else: foreach ($pasien_list as $p): ?>
                    <tr>
                        <td><span class="fw-semibold"><?= e($p['no_rm']) ?></span></td>
                        <td><?= e($p['nik'] ?: '-') ?></td>
                        <td><?= e($p['nama_lengkap']) ?></td>
                        <td><span class="badge <?= $p['jenis_kelamin']==='L'?'bg-info':'bg-danger' ?> bg-opacity-75"><?= e($p['jenis_kelamin']) ?></span></td>
                        <td><?= $p['tanggal_lahir'] ? e(tanggal_id($p['tanggal_lahir'])) : '-' ?></td>
                        <td><?= e(hitung_usia($p['tanggal_lahir'])) ?></td>
                        <td><?= e($p['no_telepon'] ?: '-') ?></td>
                        <td class="text-end">
                            <a href="<?= e(APP_URL) ?>/pasien/edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="<?= e(APP_URL) ?>/pasien/delete.php" class="d-inline"
                                  onsubmit="return confirm('Hapus pasien <?= e($p['nama_lengkap']) ?>? Tindakan ini tidak bisa dibatalkan.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
