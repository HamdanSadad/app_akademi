<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';
requireAuth();
requireRoleAccess(['admin']);

require_once '../config/database.php';

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request (CSRF token mismatch).';
    }
    $kodemk = trim($_POST['kodemk'] ?? '');
    $namamk = trim($_POST['namamk'] ?? '');
    $sks = trim($_POST['sks'] ?? '');

    if (empty($kodemk) || empty($namamk) || empty($sks)) {
        $error = "Semua field wajib diisi.";
    } elseif (!is_numeric($kodemk) || $kodemk <= 0) {
        $error = "Kode MK harus berupa angka positif.";
    } elseif (!is_numeric($sks) || $sks <= 0 || $sks > 10) {
        $error = "SKS harus antara 1–10.";
    } else {
        // ✅ Simpan ke variabel terlebih dahulu (wajib untuk bind_param)
        $kodemk_int = (int) $kodemk;
        $sks_int = (int) $sks;

        $stmt = mysqli_prepare($connection, "INSERT INTO matakuliah(kodemk, namamk, sks) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isi", $kodemk_int, $namamk, $sks_int);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Mata kuliah berhasil ditambahkan.";
        } else {
            if (mysqli_errno($connection) == 1062) {
                $error = "Kode MK sudah digunakan.";
            } else {
                $error = "Gagal menyimpan: " . mysqli_error($connection);
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<?php include '../views/header.php'; ?>
<?php include '../views/topnav.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include '../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2>Tambah Mata Kuliah</h2>
            <?php if ($error): ?>
                <?= showAlert($error, 'danger') ?>
            <?php endif; ?>
            <?php if ($success): ?>
                <?= showAlert($success, 'success') ?>
                <a href="index.php" class="btn btn-secondary">Kembali ke Daftar</a>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
                    <div class="mb-3">
                        <label class="form-label">Kode MK*</label>
                        <input type="number" name="kodemk" class="form-control" min="1" required>
                        <div class="form-text">Harus unik dan berupa angka.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Mata Kuliah*</label>
                        <input type="text" name="namamk" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">SKS*</label>
                        <input type="number" name="sks" class="form-control" min="1" max="10" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </form>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>