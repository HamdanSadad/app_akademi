<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.use_strict_mode', 1);
session_start();
require_once 'lib/auth.php';
require_once 'lib/functions.php';

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request. CSRF token mismatch.');
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'mahasiswa';

    if (empty($username) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $passwordErrors = validatePassword($password, true);
        if (!empty($passwordErrors)) {
            $error = implode(' ', $passwordErrors);
        } else {
            // check username first to provide a friendly message
            if (function_exists('isUsernameTaken') && isUsernameTaken($username)) {
                $error = "Username sudah digunakan. Silakan pilih username lain.";
            } else {
                if (registerUser($username, $password, $role)) {
                    $success = "Registration successful! You can now log in.";
                } else {
                    $error = "Username already exists or registration failed.";
                }
            }
        }
    }
}

$csrfToken = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/pert7/assets/css/style.css">
    <style>.bg-auth{background:linear-gradient(180deg,#fff 0%, #fbfdff 100%);}</style>
</head>
<body class="bg-auth d-flex align-items-center" style="min-height:100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card login-card shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="logo-box me-3">PT7</div>
                        <div>
                            <h4 class="mb-0">SI Akademik - Daftar</h4>
                            <div class="small-muted">Buat akun baru Anda</div>
                        </div>
                    </div>
        <?php if ($error): ?>
            <?php showAlert($error); ?>
        <?php endif; ?>
        <?php if ($success): ?>
            <?php showAlert($success, 'success'); ?>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
                <div class="form-text">Must be 8+ chars, with uppercase, lowercase, and number.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="mahasiswa" selected>Mahasiswa</option>
                    <option value="dosen">Dosen</option>
                    <option value="admin">Admin</option>
                </select>
                <div class="form-text">Daftar sebagai role default (bisa diubah oleh admin nanti).</div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Daftar</button>
        </form>

        <div class="mt-3 text-center small-muted">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>