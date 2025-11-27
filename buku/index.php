<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';

requireAuth();
requireRoleAccess(['admin', 'dosen', 'mahasiswa']);

require_once '../config/database.php';

$result = mysqli_query($connection, "SELECT * FROM buku ORDER BY id DESC");
?>

<?php include '../views/header.php'; ?>
<?php include '../views/topnav.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include '../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>Daftar Buku</h2>
                <?php if (userCanAccess(['admin'])): ?>
                    <a href="add.php" class="btn btn-primary">+ Tambah Buku</a>
                <?php endif; ?>
            </div>

            <?php if (mysqli_num_rows($result) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Kode</th>
                                <th>Judul</th>
                                <th>Pengarang</th>
                                <th>Penerbit</th>
                                <th>Tahun</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>File</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?= $row['id'] ?></td>
                                    <td><?= htmlspecialchars($row['kode_buku']) ?></td>
                                    <td><?= htmlspecialchars($row['judul_buku']) ?></td>
                                    <td><?= htmlspecialchars($row['pengarang']) ?></td>
                                    <td><?= htmlspecialchars($row['penerbit']) ?></td>
                                    <td><?= $row['tahun_terbit'] ? date('Y', strtotime($row['tahun_terbit'])) : '-' ?></td>
                                    <td><?= htmlspecialchars($row['kategori']) ?></td>
                                    <td><?= htmlspecialchars($row['status_buku']) ?></td>
                                    <td>
                                        <?php if (!empty($row['file_path'])): ?>
                                            <a href="<?= htmlspecialchars($row['file_path']) ?>" class="btn btn-sm btn-info" target="_blank">Download</a>
                                        <?php else: ?>-
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (userCanAccess(['admin'])): ?>
                                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Yakin hapus buku ini?')">Hapus</a>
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
                <div class="alert alert-info">Belum ada data buku.</div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>