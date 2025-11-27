<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function login($username, $password) {
    global $connection;
    $username = mysqli_real_escape_string($connection, sanitize($username));
    $sql = "SELECT id, username, password, role FROM users WHERE username = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        mysqli_stmt_close($stmt);
        return $user['role'];
    }
    mysqli_stmt_close($stmt);
    return false;
}

function registerUser($username, $password, $role) {
    global $connection;
    $menuConfig = loadMenuConfig();
    $allowedRoles = array_keys($menuConfig['roles'] ?? []);
    $role = in_array($role, $allowedRoles) ? $role : 'mahasiswa';

    // Best-effort: ensure `users` table exists so registration works even if schema not imported
    $createUsersSql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','dosen','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    @mysqli_query($connection, $createUsersSql);

    $username = mysqli_real_escape_string($connection, sanitize($username));
    $hashedPass = password_hash($password, PASSWORD_DEFAULT);

    // Check existing username to provide cleaner failure (avoid duplicate key SQL error)
    $chk = mysqli_prepare($connection, "SELECT id FROM users WHERE username = ? LIMIT 1");
    if ($chk) {
        mysqli_stmt_bind_param($chk, 's', $username);
        mysqli_stmt_execute($chk);
        $chkres = mysqli_stmt_get_result($chk);
        if ($chkres && mysqli_num_rows($chkres) > 0) {
            mysqli_stmt_close($chk);
            return false; // username already exists
        }
        mysqli_stmt_close($chk);
    }

    $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($connection, $sql);
    if (!$stmt) {
        $logDir = __DIR__ . '/../storage/logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
        @file_put_contents($logDir . '/register_errors.log', '['.date('Y-m-d H:i:s').'] prepare failed: '.mysqli_error($connection)."\n", FILE_APPEND | LOCK_EX);
        return false;
    }
    mysqli_stmt_bind_param($stmt, "sss", $username, $hashedPass, $role);
    $result = mysqli_stmt_execute($stmt);
    if (!$result) {
        $logDir = __DIR__ . '/../storage/logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
        $err = mysqli_error($connection);
        @file_put_contents($logDir . '/register_errors.log', '['.date('Y-m-d H:i:s').'] register failed: '. $err . " SQL: $sql username:$username role:$role\n", FILE_APPEND | LOCK_EX);
    }
    mysqli_stmt_close($stmt);
    return (bool)$result;
}

function isUsernameTaken($username) {
    global $connection;
    $username = mysqli_real_escape_string($connection, sanitize($username));
    $stmt = mysqli_prepare($connection, "SELECT id FROM users WHERE username = ? LIMIT 1");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $exists = $res && mysqli_num_rows($res) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}

function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function redirectBasedOnRole($role) {
    $menuConfig = loadMenuConfig();
    if (isset($menuConfig['roles'][$role]['dashboard'])) {
        header('Location: ' . $menuConfig['roles'][$role]['dashboard']);
        exit();
    }
    header('Location: login.php');
    exit();
}
?>