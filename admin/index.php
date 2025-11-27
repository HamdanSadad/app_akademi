<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.use_strict_mode', 1);
session_start();

require_once '../lib/auth.php';
require_once '../lib/functions.php';

requireAuth();
if (getUserRole() !== 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

// Get statistics
$userCount = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as cnt FROM users"))['cnt'];
$dosenCount = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as cnt FROM users WHERE role = 'dosen'"))['cnt'];
$mahasiswaCount = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as cnt FROM users WHERE role = 'mahasiswa'"))['cnt'];
$matakuliahCount = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as cnt FROM matakuliah"))['cnt'];
$absensiCount = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as cnt FROM absensi"))['cnt'];
$enrollmentCount = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as cnt FROM enrollments"))['cnt'];
?>

<?php include '../views/header.php'; ?>
<?php include '../views/topnav.php'; ?>
<div class="container-fluid">
        <div class="row">
                <?php include '../views/sidebar.php'; ?>
                <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                        <div class="card-hero mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-0">Dashboard Admin</h3>
                                    <div class="small-muted">Selamat datang, <?= htmlspecialchars($_SESSION['username']); ?></div>
                                </div>
                                <div>
                                    <a href="../logout.php" class="btn btn-danger">Logout</a>
                                </div>
                            </div>
                            <div class="mt-3 accent-bar"></div>
                        </div>

                        <!-- Statistics Cards -->
                        <div class="row g-3 mb-4">
                          <div class="col-md-3">
                            <div class="card card-modern">
                              <div class="card-body">
                                <div class="small-muted">Total Users</div>
                                <h3 class="mb-0 text-brand"><?= (int)$userCount ?></h3>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-3">
                            <div class="card card-modern">
                              <div class="card-body">
                                <div class="small-muted">Dosen</div>
                                <h3 class="mb-0 text-brand"><?= (int)$dosenCount ?></h3>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-3">
                            <div class="card card-modern">
                              <div class="card-body">
                                <div class="small-muted">Mahasiswa</div>
                                <h3 class="mb-0 text-brand"><?= (int)$mahasiswaCount ?></h3>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-3">
                            <div class="card card-modern">
                              <div class="card-body">
                                <div class="small-muted">Matakuliah</div>
                                <h3 class="mb-0 text-brand"><?= (int)$matakuliahCount ?></h3>
                              </div>
                            </div>
                          </div>
                        </div>

                        <div class="row g-3">
                          <div class="col-md-6">
                            <div class="card card-modern">
                              <div class="card-body">
                                <h5 class="mb-3">Absensi</h5>
                                <p class="mb-1">Total records: <strong><?= (int)$absensiCount ?></strong></p>
                                <a href="../absensi/admin.php" class="btn btn-sm btn-primary mt-2">Lihat Galeri</a>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="card card-modern">
                              <div class="card-body">
                                <h5 class="mb-3">Enrollments</h5>
                                <p class="mb-1">Total registrations: <strong><?= (int)$enrollmentCount ?></strong></p>
                                <a href="/pert7/admin/enrollments.php" class="btn btn-sm btn-primary mt-2">Kelola</a>
                              </div>
                            </div>
                          </div>
                        </div>

                        <div class="card card-modern mt-4">
                          <div class="card-body">
                            <h5 class="mb-3">Admin Tools</h5>
                            <div class="row g-2">
                              <div class="col-md-3">
                                <a href="/pert7/admin/seed_testdata.php" class="btn btn-outline-secondary w-100">🚀 Seed Test Data</a>
                              </div>
                              <div class="col-md-3">
                                <a href="/pert7/admin/jadwal.php" class="btn btn-outline-secondary w-100">📅 Jadwal</a>
                              </div>
                              <div class="col-md-3">
                                <a href="/pert7/matakuliah/index.php" class="btn btn-outline-secondary w-100">📚 Matakuliah</a>
                              </div>
                              <div class="col-md-3">
                                <a href="/pert7/absensi/index.php" class="btn btn-outline-secondary w-100">✓ Absensi</a>
                              </div>
                            </div>
                          </div>
                        </div>
                </main>
        </div>
</div>
<?php include '../views/footer.php'; ?>