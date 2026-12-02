<?php
require_once '../db/session.php';
require_once '../db/config.php';
requireLogin();

$nota_id = intval($_GET['id'] ?? 0);
$mod     = $_GET['mod'] ?? 'attachment'; // 'inline' atau 'attachment'

if ($nota_id <= 0) {
    http_response_code(400);
    exit('ID tidak sah.');
}

$db   = getDB();
$stmt = $db->prepare("SELECT nama_fail, path_fail FROM nota WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$nota_id]);
$nota = $stmt->fetch();

if (!$nota) {
    http_response_code(404);
    exit('Nota tidak dijumpai.');
}

$path = __DIR__ . '/../uploads/' . $nota['path_fail'];

if (!file_exists($path)) {
    http_response_code(404);
    exit('Fail tidak dijumpai di pelayan.');
}

$disposition = ($mod === 'inline') ? 'inline' : 'attachment';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($nota['nama_fail']) . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($path);
exit;
