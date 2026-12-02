<?php
require_once '../db/session.php';
require_once '../db/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Kaedah tidak dibenarkan.']);
    exit;
}

if (!verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Token tidak sah.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Ambil dan sanitize semua input
$fields = ['gmm','gmb','gsb','pb','stability','flow','va','vma','vfa'];
foreach ($fields as $f) {
    if (!isset($input[$f]) || !is_numeric($input[$f])) {
        echo json_encode(['error' => 'Data tidak lengkap.']);
        exit;
    }
}

$keputusan = ($input['keputusan'] === 'LULUS') ? 'LULUS' : 'GAGAL';

$db   = getDB();
$stmt = $db->prepare("
    INSERT INTO marshall_log
        (pelajar_id, gmm, gmb, gsb, pb, stability, flow, va, vma, vfa, keputusan)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $_SESSION['user_id'],
    round($input['gmm'], 4),
    round($input['gmb'], 4),
    round($input['gsb'], 4),
    round($input['pb'], 2),
    round($input['stability'], 2),
    round($input['flow'], 2),
    round($input['va'], 3),
    round($input['vma'], 3),
    round($input['vfa'], 3),
    $keputusan,
]);

echo json_encode(['success' => true, 'log_id' => $db->lastInsertId()]);
