<?php
session_start();
require_once 'db/config.php';
require_once 'db/session.php';

// Redirect jika dah login
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['timeout']);
$csrf    = generateCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Semak CSRF
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak sah. Sila cuba semula.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Sila isi semua maklumat.';
        } else {
            $db = getDB();

            // Semak sama ada akaun dikunci (brute-force)
            $lock = $db->prepare("SELECT locked_until FROM login_attempts WHERE email = ? LIMIT 1");
            $lock->execute([$email]);
            $row = $lock->fetch();

            if ($row && $row['locked_until'] && strtotime($row['locked_until']) > time()) {
                $baki = ceil((strtotime($row['locked_until']) - time()) / 60);
                $error = "Akaun dikunci sementara. Cuba lagi dalam {$baki} minit.";
            } else {
                // Sahkan pengguna
                $stmt = $db->prepare("SELECT id, nama, email, password_hash, role FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    // Login berjaya — padam rekod percubaan
                    $db->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]);

                    $_SESSION['user_id']     = $user['id'];
                    $_SESSION['nama']        = $user['nama'];
                    $_SESSION['role']        = $user['role'];
                    $_SESSION['last_active'] = time();

                    header('Location: home.php');
                    exit;
                } else {
                    // Login gagal — rekod percubaan
                    $exists = $db->prepare("SELECT id, attempt_count FROM login_attempts WHERE email = ?");
                    $exists->execute([$email]);
                    $attempt = $exists->fetch();

                    if ($attempt) {
                        $newCount = $attempt['attempt_count'] + 1;
                        if ($newCount >= 5) {
                            // Kunci selama 10 minit
                            $db->prepare("UPDATE login_attempts SET attempt_count=?, last_attempt=NOW(), locked_until=DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE email=?")
                               ->execute([$newCount, $email]);
                            $error = 'Terlalu banyak percubaan gagal. Akaun dikunci selama 10 minit.';
                        } else {
                            $db->prepare("UPDATE login_attempts SET attempt_count=?, last_attempt=NOW() WHERE email=?")
                               ->execute([$newCount, $email]);
                            $error = 'E-mel atau kata laluan tidak sah.';
                        }
                    } else {
                        $db->prepare("INSERT INTO login_attempts (email) VALUES (?)")->execute([$email]);
                        $error = 'E-mel atau kata laluan tidak sah.';
                    }
                }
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
    <title>Log Masuk — Pavement Engineering</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<div class="login-container">
    <div class="login-header">
        <div class="login-icon">🛣️</div>
        <h1>Pavement Engineering</h1>
        <p>Kursus Semester 2 — Politeknik</p>
    </div>

    <?php if ($timeout): ?>
        <div class="alert alert-info">Sesi anda telah tamat. Sila log masuk semula.</div>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">✅ Pendaftaran berjaya! Sila log masuk.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <div class="form-group">
            <label for="email">E-mel</label>
            <input type="email" id="email" name="email"
                   placeholder="emel@politeknik.edu.my"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Kata Laluan</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log Masuk</button>
    </form>

    <div class="login-footer">
        <p>Belum ada akaun? <a href="daftar.php">Daftar sebagai Pelajar</a></p>
    </div>
</div>

</body>
</html>
