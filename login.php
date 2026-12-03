<?php
require_once __DIR__ . '/proses/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim(strtolower($_POST['username'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $pesan_error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama, password FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);
        $user  = mysqli_fetch_assoc($hasil);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['nama']    = $user['nama'];

            header('Location: index.php');
            exit;
        } else {
            $pesan_error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Todo App</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .auth-card { width: 100%; max-width: 400px; padding: 28px; }
        .auth-group { margin-bottom: 14px; }
        .auth-group label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        .auth-group input { width: 100%; padding: 10px 12px; border: 2px solid #0f172a; border-radius: 10px; font-size: 14px; }
        .alert-error { background-color: #ffe4e6; color: #be123c; border: 2px solid #be123c; padding: 10px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
        .alert-sukses { background-color: #ccfbf1; color: #0f766e; border: 2px solid #0f766e; padding: 10px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="card auth-card">
            <div class="brand" style="margin-bottom: 20px;">
                <span class="logo-box">T</span>
                <h1>Masuk Todo App</h1>
            </div>

            <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil'): ?>
                <div class="alert-sukses">Akun berhasil dibuat. Silakan masuk.</div>
            <?php endif; ?>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert-error"><?php echo ($pesan_error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="auth-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Masukkan username" required>
                </div>

                <div class="auth-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>

                <button type="submit" class="btn-utama" style="width: 100%; margin-top: 6px;">Masuk</button>
            </form>

            <p style="text-align: center; font-size: 13px; margin-top: 18px; color: #475569;">
                Belum punya akun? <a href="register.php" style="color: #0d9488; font-weight: 700;">Daftar di sini</a>
            </p>
        </div>
    </div>
</body>
</html>