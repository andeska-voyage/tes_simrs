<?php
/**
 * Daftar Dokter.
 */
require_once __DIR__ . '/../includes/functions.php';

$list = db()->query("SELECT * FROM dokter ORDER BY nama_lengkap")->fetchAll();

$page_title  = 'Dokter';
$active_menu = 'dokter';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 fw-bold"><i class="bi bi-person-vcard"></i> Dokter</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalDokter">
        <i class="bi bi-plus-lg"></i> Tambah Dokter
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>NIP</th><th>Nama</th><th>Spesialisasi</th><th>Telepon</th><th>Jadwal</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php if (!$list): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data dokter.</td></tr>
                <?php else: foreach ($list as $d):
                    $stmt = db()->prepare("SELECT COUNT(*) FROM jadwal WHERE dokter_id = :id AND aktif = 1");
                    $stmt->bindValue(':id', $d['id'], PDO::PARAM_INT);
                    $stmt->execute();
                    $jml = (int)$stmt->fetchColumn();
                ?>
                    <tr>
                        <td><span class="badge bg-info"><?= e($d['nip']) ?></span></td>
                        <td><?= e($d['nama_lengkap']) ?></td>
                        <td><?= e($d['spesialisasi'] ?: '-') ?></td>
                        <td><?= e($d['no_telepon'] ?: '-') ?></td>
                        <td><span class="badge bg-secondary"><?= $jml ?> jadwal</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-warning"
                                    data-bs-toggle="modal" data-bs-target="#modalEdit"
                                    data-id="<?= (int)$d['id'] ?>"
                                    data-nip="<?= e($d['nip']) ?>"
                                    data-nama="<?= e($d['nama_lengkap']) ?>"
                                    data-spesialisasi="<?= e($d['spesialisasi'] ?? '') ?>"
                                    data-telepon="<?= e($d['no_telepon'] ?? '') ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="post" action="<?= e(APP_URL) ?>/dokter/delete.php" class="d-inline"
                                  onsubmit="return confirm('Hapus dokter <?= e($d['nama_lengkap']) ?>? Semua jadwal & pendaftaran terkait juga akan terhapus.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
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
<div class="modal fade" id="modalDokter" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(APP_URL) ?>/dokter/store.php" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Tambah Dokter</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label">NIP <span class="text-danger">*</span></label>
                    <input type="text" name="nip" class="form-control" maxlength="20" required></div>
                <div class="mb-3"><label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control" maxlength="120" required></div>
                <div class="mb-3"><label class="form-label">Spesialisasi</label>
                    <input type="text" name="spesialisasi" class="form-control" maxlength="80"></div>
                <div class="mb-3"><label class="form-label">No Telepon</label>
                    <input type="text" name="no_telepon" class="form-control" maxlength="20"></div>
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
        <form method="post" action="<?= e(APP_URL) ?>/dokter/update.php" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Dokter</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_id">
                <div class="mb-3"><label class="form-label">NIP</label>
                    <input type="text" name="nip" id="edit_nip" class="form-control" maxlength="20" required></div>
                <div class="mb-3"><label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" maxlength="120" required></div>
                <div class="mb-3"><label class="form-label">Spesialisasi</label>
                    <input type="text" name="spesialisasi" id="edit_spesialisasi" class="form-control" maxlength="80"></div>
                <div class="mb-3"><label class="form-label">No Telepon</label>
                    <input type="text" name="no_telepon" id="edit_telepon" class="form-control" maxlength="20"></div>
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
    document.getElementById('edit_id').value            = b.dataset.id;
    document.getElementById('edit_nip').value            = b.dataset.nip;
    document.getElementById('edit_nama').value           = b.dataset.nama;
    document.getElementById('edit_spesialisasi').value   = b.dataset.spesialisasi;
    document.getElementById('edit_telepon').value        = b.dataset.telepon;
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
