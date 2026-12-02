<?php
require_once '../db/session.php';
require_once '../db/config.php';
requireLogin('pensyarah');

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

$input   = json_decode(file_get_contents('php://input'), true);
$nota_id = intval($input['nota_id'] ?? 0);

if ($nota_id <= 0) {
    echo json_encode(['error' => 'ID nota tidak sah.']);
    exit;
}

$db = getDB();

// Semak nota wujud dan belum dipadam
$stmt = $db->prepare("SELECT id FROM nota WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$nota_id]);
if (!$stmt->fetch()) {
    echo json_encode(['error' => 'Nota tidak dijumpai.']);
    exit;
}

// Soft-delete
$db->prepare("UPDATE nota SET deleted_at = NOW() WHERE id = ?")->execute([$nota_id]);

echo json_encode(['success' => true]);
