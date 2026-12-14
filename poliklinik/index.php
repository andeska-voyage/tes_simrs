<?php
/**
 * Daftar Poliklinik.
 */
require_once __DIR__ . '/../includes/functions.php';

$list = db()->query("SELECT * FROM poliklinik ORDER BY kode")->fetchAll();

$page_title  = 'Poliklinik';
$active_menu = 'poliklinik';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 fw-bold"><i class="bi bi-building"></i> Poliklinik</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPoli">
        <i class="bi bi-plus-lg"></i> Tambah Poliklinik
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Nama Poliklinik</th><th>Lokasi</th><th>Jadwal Aktif</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                <?php if (!$list): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data poliklinik.</td></tr>
                <?php else: foreach ($list as $p):
                    // Hitung jadwal aktif
                    $stmt = db()->prepare("SELECT COUNT(*) FROM jadwal WHERE poliklinik_id = :id AND aktif = 1");
                    $stmt->bindValue(':id', $p['id'], PDO::PARAM_INT);
                    $stmt->execute();
                    $jml_jadwal = (int)$stmt->fetchColumn();
                ?>
                    <tr>
                        <td><span class="badge bg-primary"><?= e($p['kode']) ?></span></td>
                        <td><?= e($p['nama']) ?></td>
                        <td><?= e($p['lokasi'] ?: '-') ?></td>
                        <td><span class="badge bg-secondary"><?= $jml_jadwal ?> jadwal</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-warning"
                                    data-bs-toggle="modal" data-bs-target="#modalEdit"
                                    data-id="<?= (int)$p['id'] ?>"
                                    data-kode="<?= e($p['kode']) ?>"
                                    data-nama="<?= e($p['nama']) ?>"
                                    data-lokasi="<?= e($p['lokasi'] ?? '') ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="post" action="<?= e(APP_URL) ?>/poliklinik/delete.php" class="d-inline"
                                  onsubmit="return confirm('Hapus poliklinik <?= e($p['nama']) ?>? Semua jadwal & pendaftaran terkait juga akan terhapus.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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
<div class="modal fade" id="modalPoli" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(APP_URL) ?>/poliklinik/store.php" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-building-add"></i> Tambah Poliklinik</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Kode <span class="text-danger">*</span></label>
                    <input type="text" name="kode" class="form-control" maxlength="10" required placeholder="PL.X">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Poliklinik <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" maxlength="120">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-link" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(APP_URL) ?>/poliklinik/update.php" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Poliklinik</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_id">
                <div class="mb-3">
                    <label class="form-label">Kode</label>
                    <input type="text" name="kode" id="edit_kode" class="form-control" maxlength="10" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Poliklinik</label>
                    <input type="text" name="nama" id="edit_nama" class="form-control" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" id="edit_lokasi" class="form-control" maxlength="120">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-link" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('modalEdit').addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    document.getElementById('edit_id').value      = b.dataset.id;
    document.getElementById('edit_kode').value    = b.dataset.kode;
    document.getElementById('edit_nama').value    = b.dataset.nama;
    document.getElementById('edit_lokasi').value  = b.dataset.lokasi;
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
