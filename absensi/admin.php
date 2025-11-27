<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';
requireAuth();
requireRoleAccess(['admin']);

require_once '../config/database.php';

$q = mysqli_query($connection, "SELECT a.*, u.username, m.namamk FROM absensi a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN matakuliah m ON m.id = a.matakuliah_id ORDER BY a.date DESC, a.id DESC LIMIT 200");

include '../views/header.php';
include '../views/topnav.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include '../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2>Absensi - Admin View</h2>
            <p>Hanya admin dapat melihat foto scan absensi.</p>
            <?php if (mysqli_num_rows($q) > 0): ?>
                <div class="row g-3">
                    <?php while ($r = mysqli_fetch_assoc($q)): ?>
                        <div class="col-md-3">
                            <div class="card card-modern">
                                <div class="card-body text-center">
                                    <div class="small-muted mb-1"><?= htmlspecialchars($r['date']) ?></div>
                                    <div class="fw-bold"><?= htmlspecialchars($r['username'] ?? ('ID:' . $r['user_id'])) ?></div>
                                    <div class="small-muted"><?= htmlspecialchars($r['role']) ?> - <?= htmlspecialchars($r['namamk'] ?? '-') ?></div>
                                    <div class="mt-2">
                                        <?php if (!empty($r['check_in_image'])): ?>
                                            <a href="serve_image.php?file=<?= urlencode($r['check_in_image']) ?>" target="_blank"><img src="serve_image.php?file=<?= urlencode($r['check_in_image']) ?>" class="thumb-sm"></a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-2">
                                        <?php if (!empty($r['check_out_image'])): ?>
                                            <a href="serve_image.php?file=<?= urlencode($r['check_out_image']) ?>" target="_blank"><img src="serve_image.php?file=<?= urlencode($r['check_out_image']) ?>" class="thumb-sm"></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Belum ada data absensi.</div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>
