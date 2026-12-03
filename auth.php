<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/proses/koneksi.php';

// Proses Logout
if (isset($_GET['aksi']) && $_GET['aksi'] === 'logout') {
    $_SESSION = array();
    session_destroy();
    header('Location: auth.php');
    exit;
}

// Jika sudah login, langsung ke halaman utama
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$mode  = (isset($_GET['mode']) && $_GET['mode'] === 'register') ? 'register' : 'login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';

    if ($aksi === 'register') {
        $mode     = 'register';
        $nama     = isset($_POST['nama']) ? trim($_POST['nama']) : '';
        $username = isset($_POST['username']) ? strtolower(trim($_POST['username'])) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if ($nama === '' || $username === '' || $password === '') {
            $error = 'Semua kolom wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9_]{3,50}$/', $username)) {
            $error = 'Username 3-50 karakter, hanya huruf kecil, angka, dan underscore.';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter.';
        } else {
            // Cek apakah username sudah dipakai
            $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? LIMIT 1");
            mysqli_stmt_bind_param($cek, "s", $username);
            mysqli_stmt_execute($cek);
            $res_cek = mysqli_stmt_get_result($cek);
            $sudah_ada = mysqli_fetch_assoc($res_cek);
            mysqli_stmt_close($cek);

            if ($sudah_ada) {
                $error = 'Username sudah terdaftar. Gunakan username lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($koneksi, "INSERT INTO users (nama, username, password) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sss", $nama, $username, $hash);
                mysqli_stmt_execute($stmt);
                $user_id_baru = mysqli_insert_id($koneksi);
                mysqli_stmt_close($stmt);

                session_regenerate_id(true);
                $_SESSION['user_id']       = (int) $user_id_baru;
                $_SESSION['user_nama']     = $nama;
                $_SESSION['user_username'] = $username;

                header('Location: index.php');
                exit;
            }
        }
    } elseif ($aksi === 'login') {
        $mode     = 'login';
        $username = isset($_POST['username']) ? strtolower(trim($_POST['username'])) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = mysqli_prepare($koneksi, "SELECT id, nama, username, password FROM users WHERE username = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $res  = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']       = (int) $user['id'];
                $_SESSION['user_nama']     = $user['nama'];
                $_SESSION['user_username'] = $user['username'];

                header('Location: index.php');
                exit;
            } else {
                $error = 'Username atau password salah.';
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
    <title><?php echo $mode === 'register' ? 'Daftar Akun' : 'Masuk'; ?> - Todo App</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="card auth-card">
            <div class="brand" style="margin-bottom: 18px;">
                <span class="logo-box">✓</span>
                <h1>Todo App</h1>
            </div>

            <div class="auth-tabs">
                <a href="auth.php?mode=login" class="pill <?php echo $mode === 'login' ? 'active' : ''; ?>">Masuk</a>
                <a href="auth.php?mode=register" class="pill <?php echo $mode === 'register' ? 'active' : ''; ?>">Daftar</a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert-error"><?php echo ($error); ?></div>
            <?php endif; ?>

            <?php if ($mode === 'register'): ?>
                <form method="POST" action="auth.php?mode=register" class="auth-form">
                    <input type="hidden" name="aksi" value="register">

                    <div class="form-field">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" class="input-teks" placeholder="Contoh: Budi Santoso" value="<?php echo $_POST['nama'] ?? ''; ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="input-teks" placeholder="huruf kecil, angka, _" value="<?php echo $_POST['username'] ?? ''; ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="input-teks" placeholder="Minimal 6 karakter" required>
                    </div>

                    <button type="submit" class="btn-utama" style="width: 100%;">Buat Akun</button>
                </form>
            <?php else: ?>
                <form method="POST" action="auth.php?mode=login" class="auth-form">
                    <input type="hidden" name="aksi" value="login">

                    <div class="form-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="input-teks" placeholder="Masukkan username" value="<?php echo $_POST['username'] ?? ''; ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="input-teks" placeholder="Masukkan password" required>
                    </div>

                    <button type="submit" class="btn-utama" style="width: 100%;">Masuk</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
