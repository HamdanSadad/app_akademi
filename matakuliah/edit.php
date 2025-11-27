<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';
requireAuth();
requireRoleAccess(['admin']);

require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$stmt = mysqli_prepare($connection, "SELECT * FROM matakuliah WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$matakuliah = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$matakuliah) {
    redirect('index.php');
}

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
        // ✅ Simpan casting ke variabel dulu (wajib untuk bind_param)
        $kodemk_int = (int) $kodemk;
        $sks_int = (int) $sks;
        $dosen_id = isset($_POST['dosen_id']) && is_numeric($_POST['dosen_id']) ? (int)$_POST['dosen_id'] : null;

        $stmt = mysqli_prepare($connection, "UPDATE matakuliah SET kodemk = ?, namamk = ?, sks = ?, dosen_id = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "isiii", $kodemk_int, $namamk, $sks_int, $dosen_id, $id);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Mata kuliah berhasil diperbarui.";
            // Refresh data
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare($connection, "SELECT * FROM matakuliah WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $matakuliah = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        } else {
            if (mysqli_errno($connection) == 1062) {
                $error = "Kode MK sudah digunakan.";
            } else {
                $error = "Gagal memperbarui: " . mysqli_error($connection);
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
            <h2>Edit Mata Kuliah</h2>
            <?php if ($error): ?>
                <?= showAlert($error, 'danger') ?>
            <?php endif; ?>
            <?php if ($success): ?>
                <?= showAlert($success, 'success') ?>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
                <div class="mb-3">
                    <label class="form-label">Kode MK*</label>
                    <input type="number" name="kodemk" class="form-control" value="<?= (int)$matakuliah['kodemk'] ?>" min="1" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Mata Kuliah*</label>
                    <input type="text" name="namamk" class="form-control" value="<?= htmlspecialchars($matakuliah['namamk']) ?>" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">SKS*</label>
                    <input type="number" name="sks" class="form-control" value="<?= (int)$matakuliah['sks'] ?>" min="1" max="10" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Dosen (opsional)</label>
                    <select name="dosen_id" class="form-select">
                        <option value="">-- Pilih Dosen --</option>
                        <?php $dosenRes = mysqli_query($connection, "SELECT id, username FROM users WHERE role = 'dosen' ORDER BY username"); while($d = mysqli_fetch_assoc($dosenRes)): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= ($matakuliah['dosen_id'] == $d['id']) ? 'selected' : '' ?>><?= htmlspecialchars($d['username']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Perbarui</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </form>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>