<?php
require_once '../db/session.php';
require_once '../db/config.php';
requireLogin('pelajar');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Kaedah tidak dibenarkan.']);
    exit;
}

// Semak CSRF
if (!verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Token tidak sah.']);
    exit;
}

$input    = json_decode(file_get_contents('php://input'), true);
$nota_id  = intval($input['nota_id'] ?? 0);
$sudah    = intval($input['sudah_baca'] ?? 0);
$pelajar  = $_SESSION['user_id'];

if ($nota_id <= 0) {
    echo json_encode(['error' => 'ID nota tidak sah.']);
    exit;
}

$db   = getDB();
$stmt = $db->prepare("
    INSERT INTO nota_status (pelajar_id, nota_id, sudah_baca, tarikh_baca)
    VALUES (?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE sudah_baca = ?, tarikh_baca = NOW()
");
$stmt->execute([$pelajar, $nota_id, $sudah, $sudah]);

echo json_encode(['success' => true]);
