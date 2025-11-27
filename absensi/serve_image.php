<?php
session_start();
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo 'Not authenticated';
    exit();
}

$file = basename($_GET['file'] ?? '');
if (!$file) {
    http_response_code(400);
    echo 'File required';
    exit();
}

$path = __DIR__ . '/../private_uploads/absensi/' . $file;
if (!file_exists($path)) {
    http_response_code(404);
    echo 'Not found';
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Admin can access all. Others only if the file belongs to them (check in DB)
if ($role !== 'admin') {
    $stmt = mysqli_prepare($connection, "SELECT id FROM absensi WHERE (check_in_image = ? OR check_out_image = ?) AND user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ssi', $file, $file, $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    if (!$row) {
        http_response_code(403);
        echo 'Forbidden';
        exit();
    }
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = 'image/jpeg';
if ($ext === 'png') $mime = 'image/png';
if ($ext === 'gif') $mime = 'image/gif';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
readfile($path);
exit();
?>