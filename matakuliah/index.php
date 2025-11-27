<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';
requireAuth();
// Allow admin, dosen and mahasiswa to view mata kuliah
requireRoleAccess(['admin', 'dosen', 'mahasiswa']);

require_once '../config/database.php';

// Build query with optional search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search) {
    $search = '%' . $connection->real_escape_string($search) . '%';
    $result = mysqli_query($connection, "SELECT m.*, u.username AS dosen_nama FROM matakuliah m LEFT JOIN users u ON u.id = m.dosen_id WHERE m.namamk LIKE '$search' OR m.kodemk LIKE '$search' ORDER BY m.id DESC");
} else {
    $result = mysqli_query($connection, "SELECT m.*, u.username AS dosen_nama FROM matakuliah m LEFT JOIN users u ON u.id = m.dosen_id ORDER BY m.id DESC");
}
?>

<?php include '../views/header.php'; ?>
<?php include '../views/topnav.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include '../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>Daftar Mata Kuliah</h2>
                <?php if (userCanAccess(['admin'])): ?>
                    <a href="add.php" class="btn btn-primary">+ Tambah Mata Kuliah</a>
                <?php endif; ?>
            </div>

            <!-- Search Filter -->
            <div class="card card-modern p-3 mb-3">
                <form method="GET" class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary">Cari</button>
                    </div>
                    <div class="col-md-2">
                        <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                                    <?php
                                        $role = getUserRole();
                                        $colLabelMin = ($role === 'dosen') ? 'Jam Mengajar (menit)' : 'Jam Belajar (menit)';
                                        $colLabelHour = ($role === 'dosen') ? 'Jam Mengajar (jam)' : 'Jam Belajar (jam)';
                                    ?>
                                    <tr>
                                            <th>ID</th>
                                            <th>Kode MK</th>
                                            <th>Nama Mata Kuliah</th>
                                            <th>SKS</th>
                                            <th>Dosen</th>
                                            <th><?= htmlspecialchars($colLabelMin) ?></th>
                                            <th><?= htmlspecialchars($colLabelHour) ?></th>
                                            <th>Aksi</th>
                                        </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?= (int)$row['id'] ?></td>
                                    <td><?= (int)$row['kodemk'] ?></td>
                                    <td><?= htmlspecialchars($row['namamk']) ?></td>
                                    <td><?= (int)$row['sks'] ?></td>
                                    <td><?= htmlspecialchars($row['dosen_nama'] ?? '-') ?></td>
                                    <?php
                                        // 1 SKS = 50 menit (sesuai mapping: 2 SKS = 100 menit, 3 SKS = 150 menit)
                                        $minutes = ((int)$row['sks']) * 50;
                                        $hours = round($minutes / 60, 2);
                                    ?>
                                    <td><?= (int)$minutes ?></td>
                                    <td><?= $hours ?></td>
                                    <td>
                                        <?php if (userCanAccess(['admin'])): ?>
                                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <a href="delete.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus mata kuliah ini?')">Hapus</a>
                                        <?php else: ?>
                                            <a href="#" class="btn btn-sm btn-secondary disabled">--</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Belum ada data mata kuliah.</div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>