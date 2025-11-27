<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';

requireAuth();
requireRoleAccess(['admin']);

require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

// Ambil data buku
$stmt = mysqli_prepare($connection, "SELECT * FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$book) redirect('index.php');

$error = $success = '';

// helper to convert php size like '40M' to bytes
function phpSizeToBytes($size) {
    $unit = strtoupper(substr($size, -1));
    $value = (int)$size;
    switch ($unit) {
        case 'K': return $value * 1024;
        case 'M': return $value * 1024 * 1024;
        case 'G': return $value * 1024 * 1024 * 1024;
        default: return (int)$size;
    }
}

$uploadMax = phpSizeToBytes(ini_get('upload_max_filesize') ?: '2M');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request (CSRF token mismatch).';
    }
    $kode_buku    = (int)trim($_POST['kode_buku'] ?? '');
    $judul_buku   = trim($_POST['judul_buku'] ?? '');
    $pengarang    = trim($_POST['pengarang'] ?? '');
    $penerbit     = trim($_POST['penerbit'] ?? '');
    $tahun_terbit = trim($_POST['tahun_terbit'] ?? '');
    $kategori     = trim($_POST['kategori'] ?? '');
    $status_buku  = $_POST['status_buku'] ?? 'Tersedia';

    if (empty($kode_buku) || empty($judul_buku)) {
        $error = "Kode dan Judul buku wajib diisi.";
    } else {
        $stmt = mysqli_prepare($connection,
            "UPDATE buku SET kode_buku = ?, judul_buku = ?, pengarang = ?, penerbit = ?, 
             tahun_terbit = ?, kategori = ?, status_buku = ? WHERE id = ?"
        );
        $tahun_sql = $tahun_terbit ? $tahun_terbit . '-01-01' : null;

        mysqli_stmt_bind_param($stmt, "issssssi",
            $kode_buku, $judul_buku, $pengarang, $penerbit, $tahun_sql, $kategori, $status_buku, $id
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = "Buku berhasil diperbarui.";
            // Optional: handle replacement file upload
            if (!empty($_FILES['file_buku']['name'])) {
                $allowed = ['pdf','doc','docx','zip','ppt','pptx'];
                $origName = basename($_FILES['file_buku']['name']);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = 'Tipe file tidak diizinkan.';
                } else {
                    if (!isset($_FILES['file_buku']['error']) || $_FILES['file_buku']['error'] !== UPLOAD_ERR_OK) {
                        $error = 'Terjadi masalah saat mengunggah file.';
                    } elseif (isset($_FILES['file_buku']['size']) && $_FILES['file_buku']['size'] > $uploadMax) {
                        $error = 'Ukuran file melebihi batas server (' . ini_get('upload_max_filesize') . ').';
                    } else {
                        if (is_uploaded_file($_FILES['file_buku']['tmp_name'])) {
                            $finfo = new finfo(FILEINFO_MIME_TYPE);
                            $mime = $finfo->file($_FILES['file_buku']['tmp_name']);
                            $allowedMimes = [
                                'pdf' => 'application/pdf',
                                'doc' => 'application/msword',
                                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'zip' => 'application/zip',
                                'ppt' => 'application/vnd.ms-powerpoint',
                                'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            ];
                            if (!in_array($mime, $allowedMimes)) {
                                if (!in_array($ext, array_keys($allowedMimes))) {
                                    $error = 'Tipe file tidak diizinkan (MIME check).';
                                }
                            }
                        } else {
                            $error = 'File upload invalid.';
                        }
                    }
                }
                if (empty($error)) {
                    $destDir = __DIR__ . '/../uploads/buku';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $destName = uniqid('buku_') . '.' . $ext;
                    $destPath = $destDir . '/' . $destName;
                    if (move_uploaded_file($_FILES['file_buku']['tmp_name'], $destPath)) {
                        $uploadedPath = 'uploads/buku/' . $destName;
                        $uploadedName = $origName;
                        $ust = mysqli_prepare($connection, "UPDATE buku SET file_path = ?, file_name = ? WHERE id = ?");
                        mysqli_stmt_bind_param($ust, 'ssi', $uploadedPath, $uploadedName, $id);
                        mysqli_stmt_execute($ust);
                        mysqli_stmt_close($ust);
                    } else {
                        $error = 'Gagal menyimpan file yang diunggah.';
                    }
                }
            }
            // Refresh data
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare($connection, "SELECT * FROM buku WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        } else {
            $error = "Gagal memperbarui: " . mysqli_error($connection);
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
            <h2>Edit Buku</h2>

            <?php if ($error): ?>
                <?= showAlert($error, 'danger') ?>
            <?php endif; ?>
            <?php if ($success): ?>
                <?= showAlert($success, 'success') ?>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
                <div class="mb-3">
                    <label class="form-label">Kode Buku *</label>
                    <input type="number" name="kode_buku" class="form-control" value="<?= htmlspecialchars($book['kode_buku']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Judul Buku *</label>
                    <input type="text" name="judul_buku" class="form-control" value="<?= htmlspecialchars($book['judul_buku']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Pengarang</label>
                    <input type="text" name="pengarang" class="form-control" value="<?= htmlspecialchars($book['pengarang'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Penerbit</label>
                    <input type="text" name="penerbit" class="form-control" value="<?= htmlspecialchars($book['penerbit'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Tahun Terbit</label>
                    <input type="number" name="tahun_terbit" class="form-control" 
                           value="<?= $book['tahun_terbit'] ? date('Y', strtotime($book['tahun_terbit'])) : '' ?>" 
                           min="1900" max="<?= date('Y') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="kategori" class="form-control" value="<?= htmlspecialchars($book['kategori'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status_buku" class="form-select">
                        <option value="Tersedia" <?= $book['status_buku'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="Dipinjam" <?= $book['status_buku'] === 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                        <option value="Hilang" <?= $book['status_buku'] === 'Hilang' ? 'selected' : '' ?>>Hilang</option>
                        <option value="Rusak" <?= $book['status_buku'] === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Perbarui</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </form>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>