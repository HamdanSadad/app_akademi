<?php
session_start();
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/auth.php';
requireAuth();
requireRoleAccess(['admin']);
require_once __DIR__ . '/../config/database.php';

$error = $success = '';
// handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
  if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid request (CSRF token mismatch).';
  }
    $matakuliah_id = (int)($_POST['matakuliah_id'] ?? 0);
    $dosen_id = (int)($_POST['dosen_id'] ?? 0);
    $day = (int)($_POST['day_of_week'] ?? 1);
    $start = $_POST['start_time'] ?? '07:30';
    $end = $_POST['end_time'] ?? '09:00';
    if ($matakuliah_id <= 0) $error = 'Pilih mata kuliah.';
    else {
        $stmt = mysqli_prepare($connection, "INSERT INTO jadwal (matakuliah_id, dosen_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iiiss', $matakuliah_id, $dosen_id, $day, $start, $end);
        if (mysqli_stmt_execute($stmt)) $success = 'Jadwal ditambahkan.'; else $error = mysqli_error($connection);
        mysqli_stmt_close($stmt);
    }
}

// handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($connection, "DELETE FROM jadwal WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $success = 'Jadwal dihapus.';
}

$jadwals = mysqli_query($connection, "SELECT j.*, m.namamk, u.username as dosen_name FROM jadwal j LEFT JOIN matakuliah m ON m.id = j.matakuliah_id LEFT JOIN users u ON u.id = j.dosen_id ORDER BY j.day_of_week, j.start_time");
$mks = mysqli_query($connection, "SELECT id, namamk FROM matakuliah ORDER BY namamk");
$dosens = mysqli_query($connection, "SELECT id, username FROM users WHERE role = 'dosen'");

include __DIR__ . '/../views/header.php';
include __DIR__ . '/../views/topnav.php';
?>
<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/../views/sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
      <h2>Kelola Jadwal</h2>
      <?php if ($error): ?><?= showAlert($error) ?><?php endif; ?>
      <?php if ($success): ?><?= showAlert($success,'success') ?><?php endif; ?>

      <div class="card card-modern mb-3 p-3">
        <form method="POST" class="row g-2">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
          <div class="col-md-4">
            <label class="form-label">Mata Kuliah</label>
            <select name="matakuliah_id" class="form-select">
              <option value="">-- Pilih --</option>
              <?php while ($m = mysqli_fetch_assoc($mks)): ?>
                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['namamk']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label>Dosen</label>
            <select name="dosen_id" class="form-select"><option value="0">-- (tidak) --</option><?php while ($d = mysqli_fetch_assoc($dosens)): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['username']) ?></option><?php endwhile; ?></select>
          </div>
          <div class="col-md-2"><label>Hari</label><select name="day_of_week" class="form-select"><?php for($i=1;$i<=6;$i++){ $names=['1'=>'Senin','2'=>'Selasa','3'=>'Rabu','4'=>'Kamis','5'=>'Jumat','6'=>'Sabtu']; echo "<option value=\"$i\">{$names[$i]}</option>";} ?></select></div>
          <div class="col-md-1"><label>Mulai</label><input type="time" name="start_time" class="form-control" value="07:30"></div>
          <div class="col-md-1"><label>Selesai</label><input type="time" name="end_time" class="form-control" value="09:00"></div>
          <div class="col-12 mt-2"><button class="btn btn-primary">Tambah Jadwal</button></div>
        </form>
      </div>

      <div class="card card-modern p-3">
        <h4>Daftar Jadwal</h4>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Hari</th><th>Mata Kuliah</th><th>Dosen</th><th>Waktu</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php while($j = mysqli_fetch_assoc($jadwals)): ?>
                <tr>
                  <td><?= ['1'=>'Senin','2'=>'Selasa','3'=>'Rabu','4'=>'Kamis','5'=>'Jumat','6'=>'Sabtu'][$j['day_of_week']] ?? $j['day_of_week'] ?></td>
                  <td><?= htmlspecialchars($j['namamk'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($j['dosen_name'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($j['start_time']) ?> - <?= htmlspecialchars($j['end_time']) ?></td>
                  <td><a href="?delete=<?= (int)$j['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus jadwal?')">Hapus</a></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<?php include __DIR__ . '/../views/footer.php'; ?>
