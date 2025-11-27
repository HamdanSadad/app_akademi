<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.use_strict_mode', 1);
session_start();

require_once '../lib/auth.php';
require_once '../lib/functions.php';

requireAuth();
if (getUserRole() !== 'dosen') {
    redirect('../login.php');
}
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
                                    <h3 class="mb-0">Halo Dosen, <?= htmlspecialchars($_SESSION['username']); ?></h3>
                                    <div class="small-muted">Lihat mata kuliah dan absensi Anda</div>
                                </div>
                                <div>
                                    <a href="../logout.php" class="btn btn-danger">Logout</a>
                                </div>
                            </div>
                            <div class="mt-3 accent-bar"></div>
                            <div class="row mt-3">
                                <div class="col-md-6"><div class="card card-modern p-3"><h6>Daftar Matakuliah</h6><p class="mb-0 small-muted">Lihat dan kelola jadwal</p></div></div>
                                <div class="col-md-6"><div class="card card-modern p-3"><h6>Absensi</h6><p class="mb-0 small-muted">Ambil dan monitor absensi</p></div></div>
                            </div>
                        </div>
                </main>
        </div>
</div>
<?php include '../views/footer.php'; ?>