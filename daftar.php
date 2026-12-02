<?php
session_start();
require_once 'db/config.php';
require_once 'db/session.php';

// Redirect jika dah login
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

$error  = '';
$csrf   = generateCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak sah. Sila cuba semula.';
    } else {
        $nama     = trim($_POST['nama'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        // Validasi
        if (!$nama || !$email || !$password || !$confirm) {
            $error = 'Sila isi semua maklumat.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format e-mel tidak sah.';
        } elseif (strlen($password) < 8) {
            $error = 'Kata laluan mestilah sekurang-kurangnya 8 aksara.';
        } elseif ($password !== $confirm) {
            $error = 'Pengesahan kata laluan tidak sepadan.';
        } else {
            $db = getDB();

            // Semak e-mel duplikasi
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'E-mel ini telah didaftarkan. Sila gunakan e-mel lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $db->prepare("INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, 'pelajar')")
                   ->execute([$nama, $email, $hash]);

                header('Location: index.php?registered=1');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akaun — Pavement Engineering</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<div class="login-container">
    <div class="login-header">
        <div class="login-icon">🛣️</div>
        <h1>Daftar Akaun Pelajar</h1>
        <p>Pavement Engineering — Semester 2</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <div class="form-group">
            <label for="nama">Nama Penuh</label>
            <input type="text" id="nama" name="nama"
                   placeholder="cth: Ahmad bin Ali"
                   value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="email">E-mel</label>
            <input type="email" id="email" name="email"
                   placeholder="emel@politeknik.edu.my"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Kata Laluan <small class="text-muted">(min. 8 aksara)</small></label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">Sahkan Kata Laluan</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
    </form>

    <div class="login-footer">
        <p>Sudah ada akaun? <a href="index.php">Log Masuk</a></p>
    </div>
</div>

</body>
</html>
