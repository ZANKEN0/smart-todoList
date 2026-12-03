<?php
require_once __DIR__ . '/proses/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $username = isset($_POST['username']) ? trim(strtolower($_POST['username'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($nama === '' || $username === '' || $password === '') {
        $pesan_error = 'Semua kolom wajib diisi.';
    } else {
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, "s", $username);
        mysqli_stmt_execute($stmt_cek);
        mysqli_stmt_store_result($stmt_cek);

        if (mysqli_stmt_num_rows($stmt_cek) > 0) {
            $pesan_error = 'Username sudah terdaftar. Gunakan username lain.';
            mysqli_stmt_close($stmt_cek);
        } else {
            mysqli_stmt_close($stmt_cek);

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt_simpan   = mysqli_prepare($koneksi, "INSERT INTO users (nama, username, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt_simpan, "sss", $nama, $username, $password_hash);

            if (mysqli_stmt_execute($stmt_simpan)) {
                mysqli_stmt_close($stmt_simpan);
                header('Location: login.php?daftar=berhasil');
                exit;
            } else {
                $pesan_error = 'Gagal mendaftar. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Todo App</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .auth-card { width: 100%; max-width: 400px; padding: 28px; }
        .auth-group { margin-bottom: 14px; }
        .auth-group label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        .auth-group input { width: 100%; padding: 10px 12px; border: 2px solid #0f172a; border-radius: 10px; font-size: 14px; }
        .alert-error { background-color: #ffe4e6; color: #be123c; border: 2px solid #be123c; padding: 10px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="card auth-card">
            <div class="brand" style="margin-bottom: 20px;">
                <span class="logo-box">T</span>
                <h1>Daftar Akun</h1>
            </div>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert-error"><?php echo ($pesan_error); ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="auth-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="auth-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Buat username" required>
                </div>

                <div class="auth-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Buat password" required>
                </div>

                <button type="submit" class="btn-utama" style="width: 100%; margin-top: 6px;">Daftar Sekarang</button>
            </form>

            <p style="text-align: center; font-size: 13px; margin-top: 18px; color: #475569;">
                Sudah punya akun? <a href="login.php" style="color: #0d9488; font-weight: 700;">Masuk di sini</a>
            </p>
        </div>
    </div>
</body>
</html>