<?php
// admin/db_structure.php — small admin-only debug page to inspect table columns
session_start();
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../views/header.php';
require_once __DIR__ . '/../views/topnav.php';

requireRoleAccess(['admin']);

$tables = ['users','absensi','matakuliah','jadwal','enrollments'];

function getColumns($conn, $table) {
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `" . mysqli_real_escape_string($conn, $table) . "`");
    if (!$res) return null;
    $cols = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $cols[] = $row;
    }
    return $cols;
}

?>
<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2>DB Structure — Debug</h2>
            <p class="text-muted">Halaman ini hanya untuk admin. Menampilkan kolom untuk tabel penting.</p>

            <?php foreach ($tables as $t): ?>
                <div class="card mb-3">
                    <div class="card-header"><strong><?= htmlspecialchars($t) ?></strong></div>
                    <div class="card-body">
                        <?php $cols = getColumns($connection, $t); ?>
                        <?php if ($cols === null): ?>
                            <div class="alert alert-warning">Tabel <code><?= htmlspecialchars($t) ?></code> tidak ditemukan atau terjadi error.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Field</th>
                                            <th>Type</th>
                                            <th>Null</th>
                                            <th>Key</th>
                                            <th>Default</th>
                                            <th>Extra</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cols as $c): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($c['Field']) ?></td>
                                                <td><?= htmlspecialchars($c['Type']) ?></td>
                                                <td><?= htmlspecialchars($c['Null']) ?></td>
                                                <td><?= htmlspecialchars($c['Key']) ?></td>
                                                <td><?= htmlspecialchars($c['Default']) ?></td>
                                                <td><?= htmlspecialchars($c['Extra']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../views/footer.php';
