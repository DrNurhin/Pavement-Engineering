<?php
// ============================================
// Konfigurasi Database
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Tukar ke username MySQL anda
define('DB_PASS', '');           // Tukar ke password MySQL anda
define('DB_NAME', 'pavement_db');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            // Jangan dedahkan mesej ralat ke pengguna dalam produksi
            error_log('DB Error: ' . $e->getMessage());
            die(json_encode(['error' => 'Sambungan pangkalan data gagal.']));
        }
    }
    return $pdo;
}
