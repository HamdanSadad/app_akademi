<?php
// save_image.php — receive base64 image and return JSON
// capture accidental output and ensure we return only JSON
ob_start();
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/database.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) throw new Exception('Invalid JSON payload');
    $image = $input['image'] ?? '';
    $action = $input['action'] ?? '';
    $csrf = $input['csrf_token'] ?? '';
    $matakuliah_id = isset($input['matakuliah_id']) && is_numeric($input['matakuliah_id']) ? (int)$input['matakuliah_id'] : null;

    if (!validateCSRFToken($csrf)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit();
    }

    $user_id = (int)($_SESSION['user_id'] ?? 0);
    $role = $_SESSION['role'] ?? '';

    if ($user_id <= 0 || !in_array($role, ['admin','dosen','mahasiswa'])) {
        echo json_encode(['success' => false, 'message' => 'No access or not logged in']);
        exit();
    }

    if (!in_array($action, ['checkin','checkout'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }

    $now = new DateTime('now');
    $weekday = (int)$now->format('N'); //1-7
    if ($weekday === 7) {
        echo json_encode(['success' => false, 'message' => 'Absensi hanya tersedia Senin–Sabtu']);
        exit();
    }

    // ensure table exists (best-effort)
    $createSql = "CREATE TABLE IF NOT EXISTS absensi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        role VARCHAR(50) NOT NULL,
        date DATE NOT NULL,
        matakuliah_id INT DEFAULT NULL,
        check_in TIME DEFAULT NULL,
        check_in_image VARCHAR(255) DEFAULT NULL,
        check_out TIME DEFAULT NULL,
        check_out_image VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    mysqli_query($connection, $createSql);

    // try to add column if not exists (best-effort)
    $colCheck = mysqli_query($connection, "SHOW COLUMNS FROM absensi LIKE 'matakuliah_id'");
    if (!$colCheck || mysqli_num_rows($colCheck) === 0) {
        @mysqli_query($connection, "ALTER TABLE absensi ADD COLUMN matakuliah_id INT DEFAULT NULL");
    }

    $today = $now->format('Y-m-d');
    if ($role === 'mahasiswa' && empty($matakuliah_id)) {
        echo json_encode(['success' => false, 'message' => 'Mahasiswa harus memilih mata kuliah sebelum absen']);
        exit();
    }

    // Server-side validation: mahasiswa/dosen hanya bisa absen untuk matakuliah yang terhubung
    if (!empty($matakuliah_id)) {
        if ($role === 'mahasiswa') {
            $chkStmt = mysqli_prepare($connection, "SELECT e.id FROM enrollments e WHERE e.user_id = ? AND e.matakuliah_id = ? LIMIT 1");
            mysqli_stmt_bind_param($chkStmt, 'ii', $user_id, $matakuliah_id);
            mysqli_stmt_execute($chkStmt);
            $chkRes = mysqli_stmt_get_result($chkStmt);
            if (mysqli_num_rows($chkRes) === 0) {
                mysqli_stmt_close($chkStmt);
                echo json_encode(['success' => false, 'message' => 'Anda tidak terdaftar di mata kuliah ini']);
                exit();
            }
            mysqli_stmt_close($chkStmt);
        } elseif ($role === 'dosen') {
            $chkStmt = mysqli_prepare($connection, "SELECT m.id FROM matakuliah m LEFT JOIN jadwal j ON j.matakuliah_id = m.id WHERE m.id = ? AND (m.dosen_id = ? OR j.dosen_id = ?) LIMIT 1");
            mysqli_stmt_bind_param($chkStmt, 'iii', $matakuliah_id, $user_id, $user_id);
            mysqli_stmt_execute($chkStmt);
            $chkRes = mysqli_stmt_get_result($chkStmt);
            if (mysqli_num_rows($chkRes) === 0) {
                mysqli_stmt_close($chkStmt);
                echo json_encode(['success' => false, 'message' => 'Anda tidak mengajar mata kuliah ini']);
                exit();
            }
            mysqli_stmt_close($chkStmt);
        }
    }

    if ($matakuliah_id !== null) {
        $stmt = mysqli_prepare($connection, "SELECT * FROM absensi WHERE user_id = ? AND date = ? AND matakuliah_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'isi', $user_id, $today, $matakuliah_id);
    } else {
        $stmt = mysqli_prepare($connection, "SELECT * FROM absensi WHERE user_id = ? AND date = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'is', $user_id, $today);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $record = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!preg_match('/^data:image\/([a-zA-Z0-9]+);base64,/', $image, $m)) {
        echo json_encode(['success' => false, 'message' => 'Invalid image data']);
        exit();
    }
    $imgType = $m[1];
    $imgData = substr($image, strpos($image, ',') + 1);
    $imgBin = base64_decode($imgData);
    if ($imgBin === false) {
        echo json_encode(['success' => false, 'message' => 'Failed decode image']);
        exit();
    }

    $uploadDir = __DIR__ . '/../private_uploads/absensi';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $random = bin2hex(random_bytes(6));
    $ext = in_array(strtolower($imgType), ['jpeg','jpg','png']) ? ($imgType === 'jpeg' ? 'jpg' : $imgType) : 'jpg';
    $filename = sprintf('%d_%s_%s.%s', $user_id, $now->format('YmdHis'), $random, $ext);
    $filepath = $uploadDir . '/' . $filename;
    if (file_put_contents($filepath, $imgBin) === false) {
        echo json_encode(['success' => false, 'message' => 'Failed save image']);
        exit();
    }

    $storedFilename = basename($filepath);

    if ($record) {
        if ($action === 'checkin') {
            if (!empty($record['check_in'])) {
                echo json_encode(['success' => false, 'message' => 'Sudah check-in hari ini']);
                exit();
            }
            $timeNow = $now->format('H:i:s');
            if ($matakuliah_id === null) {
                $ust = mysqli_prepare($connection, "UPDATE absensi SET check_in = ?, check_in_image = ?, matakuliah_id = NULL WHERE id = ?");
                mysqli_stmt_bind_param($ust, 'ssi', $timeNow, $storedFilename, $record['id']);
            } else {
                $ust = mysqli_prepare($connection, "UPDATE absensi SET check_in = ?, check_in_image = ?, matakuliah_id = ? WHERE id = ?");
                mysqli_stmt_bind_param($ust, 'ssii', $timeNow, $storedFilename, $matakuliah_id, $record['id']);
            }
            mysqli_stmt_execute($ust);
            mysqli_stmt_close($ust);
            echo json_encode(['success' => true, 'message' => 'Check-in tercatat']);
            exit();
        } else {
            if (!empty($record['check_out'])) {
                echo json_encode(['success' => false, 'message' => 'Sudah check-out hari ini']);
                exit();
            }
            $timeNow = $now->format('H:i:s');
            if ($matakuliah_id === null) {
                $ust = mysqli_prepare($connection, "UPDATE absensi SET check_out = ?, check_out_image = ?, matakuliah_id = NULL WHERE id = ?");
                mysqli_stmt_bind_param($ust, 'ssi', $timeNow, $storedFilename, $record['id']);
            } else {
                $ust = mysqli_prepare($connection, "UPDATE absensi SET check_out = ?, check_out_image = ?, matakuliah_id = ? WHERE id = ?");
                mysqli_stmt_bind_param($ust, 'ssii', $timeNow, $storedFilename, $matakuliah_id, $record['id']);
            }
            mysqli_stmt_execute($ust);
            mysqli_stmt_close($ust);
            echo json_encode(['success' => true, 'message' => 'Check-out tercatat']);
            exit();
        }
    } else {
        if ($action === 'checkin') {
            $timeNow = $now->format('H:i:s');
            if ($matakuliah_id === null) {
                $ist = mysqli_prepare($connection, "INSERT INTO absensi (user_id, role, date, check_in, check_in_image) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ist, 'issss', $user_id, $role, $today, $timeNow, $storedFilename);
            } else {
                $ist = mysqli_prepare($connection, "INSERT INTO absensi (user_id, role, date, matakuliah_id, check_in, check_in_image) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ist, 'ississ', $user_id, $role, $today, $matakuliah_id, $timeNow, $storedFilename);
            }
            mysqli_stmt_execute($ist);
            mysqli_stmt_close($ist);
            echo json_encode(['success' => true, 'message' => 'Check-in tercatat']);
            exit();
        } else {
            $timeNow = $now->format('H:i:s');
            if ($matakuliah_id === null) {
                $ist = mysqli_prepare($connection, "INSERT INTO absensi (user_id, role, date, check_out, check_out_image) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ist, 'issss', $user_id, $role, $today, $timeNow, $storedFilename);
            } else {
                $ist = mysqli_prepare($connection, "INSERT INTO absensi (user_id, role, date, matakuliah_id, check_out, check_out_image) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ist, 'ississ', $user_id, $role, $today, $matakuliah_id, $timeNow, $storedFilename);
            }
            mysqli_stmt_execute($ist);
            mysqli_stmt_close($ist);
            echo json_encode(['success' => true, 'message' => 'Check-out tercatat']);
            exit();
        }
    }
} catch (Throwable $e) {
    // write to log for debugging
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    $msg = '['.date('Y-m-d H:i:s').'] save_image error: '. $e->getMessage() ."\n". $e->getTraceAsString() ."\n";
    @file_put_contents($logDir . '/absensi_errors.log', $msg, FILE_APPEND | LOCK_EX);
    // clear accidental output and return JSON only
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error, lihat log admin']);
    exit();
}

// ensure we flush any accidental buffered output (none) then exit
while (ob_get_level() > 0) ob_end_flush();

