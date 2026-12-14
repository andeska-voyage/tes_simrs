<?php
/**
 * Daftar Jadwal Praktek Dokter.
 * Bisa difilter berdasarkan poliklinik, dokter, dan hari.
 */
require_once __DIR__ . '/../includes/functions.php';

$filter_poli   = input_int($_GET['poli'] ?? 0);
$filter_dokter = input_int($_GET['dokter'] ?? 0);
$filter_hari   = $_GET['hari'] ?? '';
if (!in_array($filter_hari, ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu',''], true)) {
    $filter_hari = '';
}

// Ambil master untuk dropdown
$poli_list   = db()->query("SELECT id, kode, nama FROM poliklinik ORDER BY kode")->fetchAll();
$dokter_list = db()->query("SELECT id, nama_lengkap FROM dokter ORDER BY nama_lengkap")->fetchAll();

// Query jadwal - PREPARED STATEMENT untuk filter dinamis
$sql = "
    SELECT j.*, d.nama_lengkap AS dokter, d.nip, p.nama AS poliklinik, p.kode AS poli_kode
    FROM jadwal j
    JOIN dokter d     ON d.id = j.dokter_id
    JOIN poliklinik p ON p.id = j.poliklinik_id
    WHERE 1=1
";
$params = [];
if ($filter_poli > 0)   { $sql .= " AND j.poliklinik_id = :poli";   $params[':poli']   = $filter_poli; }
if ($filter_dokter > 0) { $sql .= " AND j.dokter_id = :dokter";    $params[':dokter'] = $filter_dokter; }
if ($filter_hari !== ''){ $sql .= " AND j.hari = :hari";            $params[':hari']   = $filter_hari; }
$sql .= " ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), j.jam_mulai";

$stmt = db()->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$jadwal_list = $stmt->fetchAll();

$page_title  = 'Jadwal Praktek';
$active_menu = 'jadwal';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 fw-bold"><i class="bi bi-calendar3"></i> Jadwal Praktek Dokter</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalJadwal">
        <i class="bi bi-plus-lg"></i> Tambah Jadwal
    </button>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Poliklinik</label>
                <select name="poli" class="form-select form-select-sm">
                    <option value="0">Semua</option>
                    <?php foreach ($poli_list as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= $filter_poli===$p['id']?'selected':'' ?>><?= e($p['kode'].' - '.$p['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Dokter</label>
                <select name="dokter" class="form-select form-select-sm">
                    <option value="0">Semua</option>
                    <?php foreach ($dokter_list as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $filter_dokter===$d['id']?'selected':'' ?>><?= e($d['nama_lengkap']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Hari</label>
                <select name="hari" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h): ?>
                    <option value="<?= $h ?>" <?= $filter_hari===$h?'selected':'' ?>><?= $h ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Hari</th><th>Jam</th><th>Dokter</th><th>Poliklinik</th><th>Kuota</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php if (!$jadwal_list): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada jadwal yang cocok dengan filter.</td></tr>
                <?php else: foreach ($jadwal_list as $j): ?>
                    <tr>
                        <td><span class="badge bg-primary"><?= e($j['hari']) ?></span></td>
                        <td><?= e(substr($j['jam_mulai'],0,5)) ?> - <?= e(substr($j['jam_selesai'],0,5)) ?></td>
                        <td><?= e($j['dokter']) ?><br><small class="text-muted"><?= e($j['nip']) ?></small></td>
                        <td><?= e($j['poliklinik']) ?></td>
                        <td><span class="badge bg-secondary"><?= (int)$j['kuota'] ?></span></td>
                        <td><?php if ($j['aktif']): ?><span class="badge bg-success">Aktif</span><?php else: ?><span class="badge bg-secondary">Nonaktif</span><?php endif; ?></td>
                        <td class="text-end">
                            <a href="<?= e(APP_URL) ?>/jadwal/toggle.php?id=<?= (int)$j['id'] ?>&aktif=<?= $j['aktif']?0:1 ?>&_csrf=<?= e(csrf_token()) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Aktif/Nonaktif">
                                <i class="bi <?= $j['aktif']?'bi-toggle-on':'bi-toggle-off' ?>"></i>
                            </a>
                            <button class="btn btn-sm btn-outline-warning"
                                    data-bs-toggle="modal" data-bs-target="#modalEdit"
                                    data-id="<?= (int)$j['id'] ?>"
                                    data-dokter="<?= (int)$j['dokter_id'] ?>"
                                    data-poli="<?= (int)$j['poliklinik_id'] ?>"
                                    data-hari="<?= e($j['hari']) ?>"
                                    data-mulai="<?= e(substr($j['jam_mulai'],0,5)) ?>"
                                    data-selesai="<?= e(substr($j['jam_selesai'],0,5)) ?>"
                                    data-kuota="<?= (int)$j['kuota'] ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="post" action="<?= e(APP_URL) ?>/jadwal/delete.php" class="d-inline"
                                  onsubmit="return confirm('Hapus jadwal ini? Semua pendaftaran terkait juga akan terhapus.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalJadwal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(APP_URL) ?>/jadwal/store.php" class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-calendar-plus"></i> Tambah Jadwal</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label">Dokter <span class="text-danger">*</span></label>
                    <select name="dokter_id" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($dokter_list as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"><?= e($d['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Poliklinik <span class="text-danger">*</span></label>
                    <select name="poliklinik_id" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($poli_list as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= e($p['kode'].' - '.$p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Hari <span class="text-danger">*</span></label>
                    <select name="hari" class="form-select" required>
                        <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h): ?>
                        <option value="<?= $h ?>"><?= $h ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_mulai" class="form-control" required></div>
                    <div class="col-6 mb-3"><label class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_selesai" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Kuota Pasien</label>
                    <input type="number" name="kuota" class="form-control" value="20" min="1" max="100" required></div>
            </div>
            <div class="modal-footer"><button class="btn btn-link" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(APP_URL) ?>/jadwal/update.php" class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Jadwal</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_id">
                <div class="mb-3"><label class="form-label">Dokter</label>
                    <select name="dokter_id" id="edit_dokter" class="form-select" required>
                        <?php foreach ($dokter_list as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"><?= e($d['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Poliklinik</label>
                    <select name="poliklinik_id" id="edit_poli" class="form-select" required>
                        <?php foreach ($poli_list as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= e($p['kode'].' - '.$p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Hari</label>
                    <select name="hari" id="edit_hari" class="form-select" required>
                        <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h): ?>
                        <option value="<?= $h ?>"><?= $h ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Jam Mulai</label>
                        <input type="time" name="jam_mulai" id="edit_mulai" class="form-control" required></div>
                    <div class="col-6 mb-3"><label class="form-label">Jam Selesai</label>
                        <input type="time" name="jam_selesai" id="edit_selesai" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Kuota</label>
                    <input type="number" name="kuota" id="edit_kuota" class="form-control" min="1" max="100" required></div>
            </div>
            <div class="modal-footer"><button class="btn btn-link" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button></div>
        </form>
    </div>
</div>

<script>
document.getElementById('modalEdit').addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    document.getElementById('edit_id').value      = b.dataset.id;
    document.getElementById('edit_dokter').value  = b.dataset.dokter;
    document.getElementById('edit_poli').value    = b.dataset.poli;
    document.getElementById('edit_hari').value    = b.dataset.hari;
    document.getElementById('edit_mulai').value   = b.dataset.mulai;
    document.getElementById('edit_selesai').value = b.dataset.selesai;
    document.getElementById('edit_kuota').value   = b.dataset.kuota;
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
