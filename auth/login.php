<?php
/**
 * Halaman Login SIMRS.
 * Menggunakan PDO prepared statement untuk query user
 * dan password_verify() untuk validasi hash bcrypt.
 */
require_once __DIR__ . '/../includes/functions.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    redirect(APP_URL . '/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = clean_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input kosong
    if ($username === '') {
        $errors['username'] = 'Username wajib diisi.';
    }
    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    }

    if (!$errors) {
        // ---- PREPARED STATEMENT: cegah SQL injection ----
        // Username dipasang sebagai parameter, BUKAN digabung string.
        $stmt = db()->prepare('SELECT id, username, password_hash, nama_lengkap, role FROM users WHERE username = :u LIMIT 1');
        $stmt->bindValue(':u', $username, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch();

        // Verifikasi password dengan password_verify (timing-safe)
        if ($user && password_verify($password, $user['password_hash'])) {
            // Regenerasi session ID untuk mencegah session fixation
            session_regenerate_id(true);

            $_SESSION['user_id']   = (int)$user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role']      = $user['role'];

            flash_set('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
            redirect(APP_URL . '/index.php');
        } else {
            // Pesan generik agar tidak membocorkan apakah username ada/tidak
            $errors['auth'] = 'Username atau password salah.';
        }
    }

    errors_set($errors);
}

$page_title = 'Login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &middot; <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/assets/css/app.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a8a 0%, #0d6efd 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.25);
        }
        .login-brand {
            font-size: 2rem;
            color: #0d6efd;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-hospital login-brand"></i>
                        <h3 class="mt-2 mb-0 fw-bold"><?= e(APP_NAME) ?></h3>
                        <p class="text-muted small mb-0">Sistem Informasi Manajemen Rumah Sakit</p>
                    </div>

                    <?php if (isset($_SESSION['errors']['auth'])): ?>
                    <div class="alert alert-danger py-2">
                        <i class="bi bi-exclamation-triangle"></i> <?= e($_SESSION['errors']['auth']) ?>
                    </div>
                    <?php unset($_SESSION['errors']['auth']); endif; ?>

                    <form method="post" action="">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" class="form-control"
                                       value="<?= e($_POST['username'] ?? '') ?>"
                                       autofocus required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password"
                                       class="form-control" required>
                                <button class="btn btn-outline-secondary" type="button"
                                        onclick="togglePw()">
                                    <i class="bi bi-eye" id="pwIcon"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk
                        </button>
                    </form>

                    <hr class="my-4">
                    <div class="text-center small text-muted">
                        <i class="bi bi-info-circle"></i>
                        Akun default: <code>admin</code> / <code>admin123</code><br>
                        Ganti password setelah login pertama.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePw() {
    var p = document.getElementById('password');
    var i = document.getElementById('pwIcon');
    if (p.type === 'password') { p.type = 'text'; i.classList.replace('bi-eye','bi-eye-slash'); }
    else                       { p.type = 'password'; i.classList.replace('bi-eye-slash','bi-eye'); }
}
</script>
</body>
</html>
