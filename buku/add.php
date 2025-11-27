<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';

requireAuth();
requireRoleAccess(['admin']);

require_once '../config/database.php';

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

$postMax = phpSizeToBytes(ini_get('post_max_size') ?: '8M');
$uploadMax = phpSizeToBytes(ini_get('upload_max_filesize') ?: '2M');

// If the incoming Content-Length is larger than PHP's post_max_size, PHP may discard the POST body.
// We try to detect this early and show a friendly message.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_LENGTH'])) {
    $contentLen = (int)$_SERVER['CONTENT_LENGTH'];
    if ($contentLen > $postMax) {
        $error = "Ukuran upload melebihi batas server ({bytes}). Silakan unggah file yang lebih kecil atau tingkatkan pengaturan PHP.";
        $error = str_replace('{bytes}', ini_get('post_max_size'), $error);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request (CSRF token mismatch).';
    }
    $kode_buku    = (int)trim($_POST['kode_buku'] ?? 0);
    $judul_buku   = trim($_POST['judul_buku'] ?? '');
    $pengarang    = trim($_POST['pengarang'] ?? '');
    $penerbit     = trim($_POST['penerbit'] ?? '');
    $tahun_terbit = trim($_POST['tahun_terbit'] ?? '');
    $kategori     = trim($_POST['kategori'] ?? '');
    $status_buku  = $_POST['status_buku'] ?? 'Tersedia';

    if ($kode_buku <= 0 || empty($judul_buku)) {
        $error = "Kode Buku dan Judul wajib diisi dengan benar!";
    } else {
        // ensure file columns exist
        @mysqli_query($connection, "ALTER TABLE buku ADD COLUMN IF NOT EXISTS file_path VARCHAR(255) DEFAULT NULL");
        @mysqli_query($connection, "ALTER TABLE buku ADD COLUMN IF NOT EXISTS file_name VARCHAR(255) DEFAULT NULL");

        // handle file upload if provided
        $uploadedPath = null;
        $uploadedName = null;
        if (!empty($_FILES['file_buku']['name']) && empty($error)) {
            $allowed = ['pdf','doc','docx','zip','ppt','pptx'];
            $origName = basename($_FILES['file_buku']['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Tipe file tidak diizinkan. Gunakan: ' . implode(', ', $allowed);
            } else {
                // server-side size check
                if (!isset($_FILES['file_buku']['error']) || $_FILES['file_buku']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Terjadi masalah saat mengunggah file.';
                } elseif (isset($_FILES['file_buku']['size']) && $_FILES['file_buku']['size'] > $uploadMax) {
                    $error = 'Ukuran file melebihi batas server (' . ini_get('upload_max_filesize') . ').';
                } else {
                    // MIME type check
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
                            // In some environments mime may vary; allow extension fallback
                            if (!in_array($ext, array_keys($allowedMimes))) {
                                $error = 'Tipe file tidak diizinkan (MIME check).';
                            }
                        }
                    } else {
                        $error = 'File upload invalid.';
                    }
                }
                $destDir = __DIR__ . '/../uploads/buku';
                if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                $destName = uniqid('buku_') . '.' . $ext;
                $destPath = $destDir . '/' . $destName;
                if (empty($error) && move_uploaded_file($_FILES['file_buku']['tmp_name'], $destPath)) {
                    $uploadedPath = 'uploads/buku/' . $destName;
                    $uploadedName = $origName;
                } else {
                    $error = 'Gagal mengunggah file.';
                }
            }
        }
        $stmt = mysqli_prepare($connection,
            "INSERT INTO buku (kode_buku, judul_buku, pengarang, penerbit, tahun_terbit, kategori, status_buku, file_path, file_name) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $tahun_sql = $tahun_terbit ? $tahun_terbit : null;

        mysqli_stmt_bind_param($stmt, "issssssss",
            $kode_buku, $judul_buku, $pengarang, $penerbit, $tahun_sql, $kategori, $status_buku, $uploadedPath, $uploadedName
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = "Buku berhasil ditambahkan!";
            // Kosongkan form setelah sukses
            $_POST = [];
        } else {
            // Tangkap error duplicate dengan jelas
            if (mysqli_errno($connection) == 1062) { // 1062 = Duplicate entry
                $error = "Kode Buku <strong>$kode_buku</strong> sudah ada! Gunakan kode lain.";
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
            <h2>Tambah Buku</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
                <a href="index.php" class="btn btn-info">Lihat Daftar Buku</a>
                <hr>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label>Kode Buku <span class="text-danger">*</span></label>
                            <input type="number" name="kode_buku" class="form-control" min="1" required 
                                   value="<?= $_POST['kode_buku'] ?? '' ?>">
                        </div>
                        <div class="mb-3">
                            <label>Judul Buku <span class="text-danger">*</span></label>
                            <input type="text" name="judul_buku" class="form-control" required 
                                   value="<?= htmlspecialchars($_POST['judul_buku'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label>Pengarang</label>
                            <input type="text" name="pengarang" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['pengarang'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label>Penerbit</label>
                            <input type="text" name="penerbit" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['penerbit'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label>Tahun Terbit</label>
                            <input type="number" name="tahun_terbit" class="form-control" min="1900" max="<?= date('Y') ?>"
                                   value="<?= $_POST['tahun_terbit'] ?? '' ?>">
                        </div>
                        <div class="mb-3">
                            <label>Kategori</label>
                            <input type="text" name="kategori" class="form-control"
                                   value="<?= htmlspecialchars($_POST['kategori'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status_buku" class="form-select">
                                <option value="Tersedia" <?= ($_POST['status_buku'] ?? 'Tersedia') == 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="Dipinjam" <?= ($_POST['status_buku'] ?? '') == 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                                <option value="Hilang" <?= ($_POST['status_buku'] ?? '') == 'Hilang' ? 'selected' : '' ?>>Hilang</option>
                                <option value="Rusak" <?= ($_POST['status_buku'] ?? '') == 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                            </select>
                        </div>
                    </div>
                </div>
                        <div class="mb-3">
                            <label>File Buku (opsional)</label>
                            <input type="file" name="file_buku" id="file_buku" class="form-control" accept=".pdf,.doc,.docx,.zip,.ppt,.pptx">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
                            <div class="form-text">Batas upload server: <?= htmlspecialchars(ini_get('upload_max_filesize')) ?> (post_max_size: <?= htmlspecialchars(ini_get('post_max_size')) ?>)</div>
                        </div>
                <button type="submit" class="btn btn-primary">Simpan Buku</button>
                <a href="index.php" class="btn btn-secondary">Kembali</a>
            </form>
            <script>
                (function(){
                    const fileInput = document.getElementById('file_buku');
                    const maxBytes = <?= (int)$uploadMax ?>; // from PHP ini
                    const form = document.querySelector('form[enctype="multipart/form-data"]');
                    if (!form) return;
                    form.addEventListener('submit', function(e){
                        if (fileInput && fileInput.files && fileInput.files.length > 0) {
                            const f = fileInput.files[0];
                            if (f.size > maxBytes) {
                                e.preventDefault();
                                alert('File terlalu besar untuk diunggah. Maksimum: ' + (maxBytes/1024/1024) + ' MB.');
                                return false;
                            }
                        }
                    });
                })();
            </script>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>