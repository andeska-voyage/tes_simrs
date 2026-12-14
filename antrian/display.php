<?php
/**
 * Layar Antrian Penuh - ditampilkan di TV/monitor ruang tunggu.
 * Tanpa navbar, auto refresh 10 detik, dark theme.
 * Tidak butuh login (publik) untuk kemudahan display.
 */
require_once __DIR__ . '/../includes/functions.php';
// Khusus halaman ini tidak memakai require_login agar bisa ditampilkan
// di TV ruang tunggu tanpa login berulang. Halaman hanya menampilkan
// ringkasan, tidak ada operasi tulis.

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}

// Ambil per poliklinik: antrian sedang dipanggil + 4 berikutnya menunggu
$stmt = db()->prepare("
    SELECT pl.id, pl.kode, pl.nama, pl.lokasi
    FROM poliklinik pl
    ORDER BY pl.kode
");
$stmt->execute();
$poli_list = $stmt->fetchAll();

$data = [];
foreach ($poli_list as $p) {
    // Sedang dipanggil
    $s = db()->prepare("
        SELECT p.no_antrian, p.kode_antrian, ps.nama_lengkap AS pasien
        FROM pendaftaran p
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN jadwal j  ON j.id = p.jadwal_id
        WHERE j.poliklinik_id = :pid AND p.tanggal = :tgl AND p.status = 'dipanggil'
        ORDER BY p.no_antrian ASC LIMIT 1
    ");
    $s->bindValue(':pid', $p['id'], PDO::PARAM_INT);
    $s->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $s->execute();
    $dipanggil = $s->fetch();

    // 4 menunggu berikutnya
    $s = db()->prepare("
        SELECT p.no_antrian, ps.nama_lengkap AS pasien
        FROM pendaftaran p
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN jadwal j  ON j.id = p.jadwal_id
        WHERE j.poliklinik_id = :pid AND p.tanggal = :tgl AND p.status = 'menunggu'
        ORDER BY p.no_antrian ASC LIMIT 4
    ");
    $s->bindValue(':pid', $p['id'], PDO::PARAM_INT);
    $s->bindValue(':tgl', $tanggal, PDO::PARAM_STR);
    $s->execute();
    $menunggu = $s->fetchAll();

    if ($dipanggil || $menunggu) {
        $data[] = [
            'kode' => $p['kode'],
            'nama' => $p['nama'],
            'dipanggil' => $dipanggil,
            'menunggu'  => $menunggu,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Antrian - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #fff;
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
        }
        .top-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; }
        .hospital-name { font-size:1.6rem; font-weight:700; }
        .clock { font-size:1.6rem; font-weight:300; font-variant-numeric: tabular-nums; }
        .date-line { font-size:1rem; opacity:.85; }
        .poli-card {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 16px;
            padding: 18px 20px;
            margin-bottom: 14px;
        }
        .poli-card .poli-title {
            font-size: 1.4rem; font-weight:600;
            border-bottom: 2px solid rgba(255,255,255,0.25);
            padding-bottom: 8px; margin-bottom: 12px;
        }
        .poli-card .current {
            display:flex; align-items:center; gap:24px;
        }
        .poli-card .current-label {
            font-size:.85rem; opacity:.7; text-transform:uppercase;
            letter-spacing:.1em; width:120px;
        }
        .poli-card .current-num {
            font-size: 5rem; font-weight:800; line-height:1;
            color:#fbbf24; font-variant-numeric: tabular-nums;
        }
        .poli-card .current-pasien {
            font-size: 1.2rem; opacity:.95;
        }
        .poli-card .next-list {
            margin-top: 14px; padding-top:10px;
            border-top: 1px dashed rgba(255,255,255,0.2);
            font-size:.95rem;
        }
        .poli-card .next-num {
            display:inline-block; min-width:50px;
            background: rgba(255,255,255,0.15);
            padding: 4px 10px; border-radius:6px;
            margin-right:10px; font-weight:600;
        }
        .footer-note {
            text-align:center; opacity:.6; margin-top:18px; font-size:.85rem;
        }
    </style>
</head>
<body>
<div class="top-bar">
    <div>
        <div class="hospital-name"><i class="bi bi-hospital"></i> <?= e(APP_NAME) ?></div>
        <div class="date-line"><?= e(tanggal_id($tanggal)) ?> &middot; <?= e(hari_id($tanggal)) ?></div>
    </div>
    <div class="text-end">
        <div class="clock" id="clock">--:--:--</div>
        <div class="date-line">Antrian hari ini</div>
    </div>
</div>

<?php if (!$data): ?>
    <div class="text-center py-5">
        <i class="bi bi-calendar-x" style="font-size:3rem;opacity:.6"></i>
        <h3 class="mt-3 opacity-75">Belum ada antrian pada tanggal ini.</h3>
    </div>
<?php else: ?>
    <?php foreach ($data as $d): ?>
    <div class="poli-card">
        <div class="poli-title">
            <span class="badge bg-light text-dark"><?= e($d['kode']) ?></span>
            <?= e($d['nama']) ?>
        </div>
        <div class="current">
            <div class="current-label">Dipanggil</div>
            <div class="current-num"><?= $d['dipanggil'] ? (int)$d['dipanggil']['no_antrian'] : '-' ?></div>
            <div class="current-pasien">
                <?php if ($d['dipanggil']): ?>
                    <?= e($d['dipanggil']['pasien']) ?><br>
                    <small class="opacity-75">Silakan menuju ruang pemeriksaan</small>
                <?php else: ?>
                    <em class="opacity-50">Menunggu panggilan</em>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($d['menunggu']): ?>
        <div class="next-list">
            <strong>Berikutnya:</strong>
            <?php foreach ($d['menunggu'] as $m): ?>
                <span class="next-num"><?= (int)$m['no_antrian'] ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="footer-note">
    Layar ini otomatis refresh tiap 10 detik &middot;
    <a href="<?= e(APP_URL) ?>/antrian/index.php" class="text-light text-decoration-none">Mode Petugas</a>
</div>

<script>
function updateClock() {
    var d = new Date();
    var t = d.toLocaleTimeString('id-ID', {hour12:false});
    document.getElementById('clock').textContent = t;
}
updateClock();
setInterval(updateClock, 1000);
setTimeout(function(){ window.location.reload(); }, 10000);
</script>
</body>
</html>
