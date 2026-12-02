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

$topik_id = intval($_POST['topik_id'] ?? 0);
if ($topik_id <= 0) {
    echo json_encode(['error' => 'Sila pilih topik.']);
    exit;
}

if (!isset($_FILES['fail']) || $_FILES['fail']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'Tiada fail dipilih atau ralat semasa muat naik.']);
    exit;
}

$fail      = $_FILES['fail'];
$nama_asal = basename($fail['name']);
$saiz      = $fail['size'];
$jenis     = mime_content_type($fail['tmp_name']);

if ($jenis !== 'application/pdf') {
    echo json_encode(['error' => 'Hanya fail PDF dibenarkan.']);
    exit;
}

if ($saiz > 10 * 1024 * 1024) {
    echo json_encode(['error' => 'Saiz fail melebihi 10MB.']);
    exit;
}

$nama_baru   = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $nama_asal);
$folder      = __DIR__ . '/../uploads/';
$path_simpan = $folder . $nama_baru;

if (!is_dir($folder)) {
    mkdir($folder, 0755, true);
}

if (!move_uploaded_file($fail['tmp_name'], $path_simpan)) {
    echo json_encode(['error' => 'Gagal menyimpan fail. Semak permission folder /uploads/.']);
    exit;
}

$db   = getDB();
$stmt = $db->prepare("
    INSERT INTO nota (topik_id, nama_fail, path_fail, saiz_fail, uploaded_by)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$topik_id, $nama_asal, $nama_baru, $saiz, $_SESSION['user_id']]);

echo json_encode([
    'success'  => true,
    'nota_id'  => $db->lastInsertId(),
    'message'  => 'Nota "' . htmlspecialchars($nama_asal) . '" berjaya dimuat naik.',
    'nama_fail' => $nama_asal,
    'tarikh'   => date('d M Y, H:i'),
]);
