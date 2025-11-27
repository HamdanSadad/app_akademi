<?php
session_start();
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/auth.php';
requireAuth();
requireRoleAccess(['admin']);
require_once __DIR__ . '/../config/database.php';

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'enroll') {
  if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid request (CSRF token mismatch).';
  }
    $user_id = (int)($_POST['user_id'] ?? 0);
    $matakuliah_id = (int)($_POST['matakuliah_id'] ?? 0);
    if ($user_id <= 0 || $matakuliah_id <= 0) $error = 'Pilih user dan mata kuliah.';
    else {
        $stmt = mysqli_prepare($connection, "INSERT INTO enrollments (user_id, matakuliah_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, 'ii', $user_id, $matakuliah_id);
        if (mysqli_stmt_execute($stmt)) $success = 'Mahasiswa berhasil di-enroll.'; else $error = mysqli_error($connection);
        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['unenroll'])) {
    $id = (int)$_GET['unenroll'];
    $stmt = mysqli_prepare($connection, "DELETE FROM enrollments WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $success = 'Enrollment dihapus.';
}

$students = mysqli_query($connection, "SELECT id, username FROM users WHERE role = 'mahasiswa'");
$mks = mysqli_query($connection, "SELECT id, namamk FROM matakuliah ORDER BY namamk");
$list = mysqli_query($connection, "SELECT e.id, e.user_id, e.matakuliah_id, u.username, m.namamk FROM enrollments e JOIN users u ON u.id = e.user_id JOIN matakuliah m ON m.id = e.matakuliah_id ORDER BY u.username");

include __DIR__ . '/../views/header.php';
include __DIR__ . '/../views/topnav.php';
?>
<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/../views/sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
      <h2>Enrollments</h2>
      <?php if ($error): ?><?= showAlert($error) ?><?php endif; ?>
      <?php if ($success): ?><?= showAlert($success,'success') ?><?php endif; ?>

      <div class="card card-modern p-3 mb-3">
        <form method="POST" class="row g-2">
          <input type="hidden" name="action" value="enroll">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
          <div class="col-md-5"><label>User (Mahasiswa)</label>
            <select name="user_id" class="form-select"><?php while($s=mysqli_fetch_assoc($students)): ?><option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['username']) ?></option><?php endwhile; ?></select>
          </div>
          <div class="col-md-5"><label>Mata Kuliah</label>
            <select name="matakuliah_id" class="form-select"><?php while($m=mysqli_fetch_assoc($mks)): ?><option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['namamk']) ?></option><?php endwhile; ?></select>
          </div>
          <div class="col-md-2 align-self-end"><button class="btn btn-primary">Enroll</button></div>
        </form>
      </div>

      <div class="card card-modern p-3">
        <h4>Daftar Enrollments</h4>
        <table class="table"><thead><tr><th>User</th><th>Matakuliah</th><th>Aksi</th></tr></thead><tbody>
          <?php while($r=mysqli_fetch_assoc($list)): ?>
            <tr>
              <td><?= htmlspecialchars($r['username']) ?></td>
              <td><?= htmlspecialchars($r['namamk']) ?></td>
              <td><a href="?unenroll=<?= (int)$r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Unenroll?')">Unenroll</a></td>
            </tr>
          <?php endwhile; ?>
        </tbody></table>
      </div>

    </main>
  </div>
</div>

<?php include __DIR__ . '/../views/footer.php'; ?>
