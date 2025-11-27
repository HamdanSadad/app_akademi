<?php
/**
 * Test Data Seeder
 * Jalankan file ini sekali untuk membuat data test: users, matakuliah, enrollments, jadwal
 * URL: http://localhost/pert7/admin/seed_testdata.php
 * (Note: Perlu login sebagai admin terlebih dahulu)
 */
session_start();
require_once '../lib/auth.php';
require_once '../lib/functions.php';
require_once '../config/database.php';

// Hanya admin yang bisa akses
requireAuth();
requireRoleAccess(['admin']);

$result = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'seed') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request (CSRF token mismatch).';
    }
    // 1. Insert test users (if not exists)
    $testUsers = [
        ['username' => 'admin', 'password' => 'Admin@123', 'role' => 'admin'],
        ['username' => 'dosen1', 'password' => 'Dosen@123', 'role' => 'dosen'],
        ['username' => 'dosen2', 'password' => 'Dosen@123', 'role' => 'dosen'],
        ['username' => 'mhs1', 'password' => 'Mhs@123456', 'role' => 'mahasiswa'],
        ['username' => 'mhs2', 'password' => 'Mhs@123456', 'role' => 'mahasiswa'],
        ['username' => 'mhs3', 'password' => 'Mhs@123456', 'role' => 'mahasiswa'],
    ];

    foreach ($testUsers as $user) {
        $stmt = mysqli_prepare($connection, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $user['username']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($res) === 0) {
            // User doesn't exist, insert
            $hashed = hash('sha256', $user['password']);
            $istmt = mysqli_prepare($connection, "INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($istmt, "sss", $user['username'], $hashed, $user['role']);
            if (mysqli_stmt_execute($istmt)) {
                $result .= "✓ User '{$user['username']}' created.\n";
            } else {
                $errors[] = "Failed to create user '{$user['username']}': " . mysqli_error($connection);
            }
            mysqli_stmt_close($istmt);
        } else {
            $result .= "- User '{$user['username']}' already exists.\n";
        }
        mysqli_stmt_close($stmt);
    }

    // 2. Get dosen IDs
    $dosenIds = [];
    $q = mysqli_query($connection, "SELECT id FROM users WHERE role = 'dosen' ORDER BY id LIMIT 2");
    while ($d = mysqli_fetch_assoc($q)) $dosenIds[] = (int)$d['id'];

    // 3. Insert test matakuliah
    if (!empty($dosenIds)) {
        $testMk = [
            ['kodemk' => 101, 'namamk' => 'Pemrograman Web', 'sks' => 3, 'dosen_id' => $dosenIds[0]],
            ['kodemk' => 102, 'namamk' => 'Basis Data', 'sks' => 2, 'dosen_id' => $dosenIds[0]],
            ['kodemk' => 103, 'namamk' => 'Struktur Data', 'sks' => 3, 'dosen_id' => (isset($dosenIds[1]) ? $dosenIds[1] : $dosenIds[0])],
            ['kodemk' => 104, 'namamk' => 'Algoritma', 'sks' => 2, 'dosen_id' => (isset($dosenIds[1]) ? $dosenIds[1] : $dosenIds[0])],
        ];

        foreach ($testMk as $mk) {
            $stmt = mysqli_prepare($connection, "SELECT id FROM matakuliah WHERE kodemk = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $mk['kodemk']);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($res) === 0) {
                $istmt = mysqli_prepare($connection, "INSERT INTO matakuliah (kodemk, namamk, sks, dosen_id) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($istmt, "isii", $mk['kodemk'], $mk['namamk'], $mk['sks'], $mk['dosen_id']);
                if (mysqli_stmt_execute($istmt)) {
                    $result .= "✓ Matakuliah '{$mk['namamk']}' created.\n";
                } else {
                    $errors[] = "Failed to create matakuliah '{$mk['namamk']}': " . mysqli_error($connection);
                }
                mysqli_stmt_close($istmt);
            } else {
                $result .= "- Matakuliah '{$mk['namamk']}' already exists.\n";
            }
            mysqli_stmt_close($stmt);
        }
    }

    // 4. Get matakuliah IDs
    $mkIds = [];
    $q = mysqli_query($connection, "SELECT id FROM matakuliah ORDER BY id LIMIT 4");
    while ($m = mysqli_fetch_assoc($q)) $mkIds[] = (int)$m['id'];

    // 5. Get mahasiswa IDs
    $mhsIds = [];
    $q = mysqli_query($connection, "SELECT id FROM users WHERE role = 'mahasiswa' ORDER BY id LIMIT 3");
    while ($m = mysqli_fetch_assoc($q)) $mhsIds[] = (int)$m['id'];

    // 6. Create enrollments
    if (!empty($mkIds) && !empty($mhsIds)) {
        $enrollments = [
            [$mhsIds[0], $mkIds[0]], [$mhsIds[0], $mkIds[1]],
            [$mhsIds[1], $mkIds[1]], [$mhsIds[1], $mkIds[2]],
            [$mhsIds[2], $mkIds[0]], [$mhsIds[2], $mkIds[3]],
        ];
        $enrollCount = 0;
        foreach ($enrollments as $e) {
            $stmt = mysqli_prepare($connection, "SELECT id FROM enrollments WHERE user_id = ? AND matakuliah_id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ii", $e[0], $e[1]);
            mysqli_stmt_execute($stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0) {
                $istmt = mysqli_prepare($connection, "INSERT INTO enrollments (user_id, matakuliah_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($istmt, "ii", $e[0], $e[1]);
                if (mysqli_stmt_execute($istmt)) $enrollCount++;
                mysqli_stmt_close($istmt);
            }
            mysqli_stmt_close($stmt);
        }
        $result .= "✓ {$enrollCount} enrollment(s) created or already exist.\n";
    }

    // 7. Create schedules (jadwal)
    if (!empty($mkIds) && !empty($dosenIds)) {
        $jadwals = [
            [$mkIds[0], $dosenIds[0], 1, '08:00:00', '10:00:00'],
            [$mkIds[1], $dosenIds[0], 3, '13:00:00', '15:00:00'],
            [$mkIds[2], (isset($dosenIds[1]) ? $dosenIds[1] : $dosenIds[0]), 2, '09:00:00', '11:00:00'],
            [$mkIds[3], (isset($dosenIds[1]) ? $dosenIds[1] : $dosenIds[0]), 4, '14:00:00', '16:00:00'],
        ];
        $jadwalCount = 0;
        foreach ($jadwals as $j) {
            $stmt = mysqli_prepare($connection, "SELECT id FROM jadwal WHERE matakuliah_id = ? AND day_of_week = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ii", $j[0], $j[2]);
            mysqli_stmt_execute($stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0) {
                $istmt = mysqli_prepare($connection, "INSERT INTO jadwal (matakuliah_id, dosen_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($istmt, "iiiis", $j[0], $j[1], $j[2], $j[3], $j[4]);
                if (mysqli_stmt_execute($istmt)) $jadwalCount++;
                mysqli_stmt_close($istmt);
            }
            mysqli_stmt_close($stmt);
        }
        $result .= "✓ {$jadwalCount} schedule(s) created or already exist.\n";
    }

    $result .= "\n✅ Seeding selesai!\n";
}
?>

<?php include '../views/header.php'; ?>
<?php include '../views/topnav.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include '../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2>⚙️ Seed Test Data</h2>
            <p class="text-muted">Admin tool untuk membuat data test (users, matakuliah, enrollments, jadwal).</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong>Errors:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card card-modern p-4">
                <h5 class="mb-3">Test Data yang akan dibuat:</h5>
                <ul class="mb-3">
                    <li><strong>6 Test Users:</strong> admin, dosen1, dosen2, mhs1, mhs2, mhs3</li>
                    <li><strong>4 Matakuliah:</strong> Pemrograman Web, Basis Data, Struktur Data, Algoritma</li>
                    <li><strong>6 Enrollments:</strong> Mahasiswa terdaftar di berbagai matakuliah</li>
                    <li><strong>4 Jadwal:</strong> Kelas pada hari dan jam berbeda</li>
                </ul>
                <div class="alert alert-info">
                    <strong>Password untuk semua test users:</strong>
                    <code>Admin@123</code> (admin), <code>Dosen@123</code> (dosen), <code>Mhs@123456</code> (mahasiswa)
                </div>

                <?php if (!empty($result)): ?>
                    <div class="alert alert-success">
                        <strong>Result:</strong>
                        <pre><?= htmlspecialchars($result) ?></pre>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="seed">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES) ?>">
                    <button type="submit" class="btn btn-warning btn-lg" onclick="return confirm('Yakin ingin membuat test data? Data yang sudah ada tidak akan dihapus.')">
                        🚀 Jalankan Seeding
                    </button>
                </form>

                <hr class="my-4">
                <h5>Login Credentials untuk Testing</h5>
                <table class="table table-sm">
                    <thead><tr><th>Username</th><th>Password</th><th>Role</th></tr></thead>
                    <tbody>
                        <tr><td>admin</td><td>Admin@123</td><td>Admin</td></tr>
                        <tr><td>dosen1</td><td>Dosen@123</td><td>Dosen</td></tr>
                        <tr><td>dosen2</td><td>Dosen@123</td><td>Dosen</td></tr>
                        <tr><td>mhs1</td><td>Mhs@123456</td><td>Mahasiswa</td></tr>
                        <tr><td>mhs2</td><td>Mhs@123456</td><td>Mahasiswa</td></tr>
                        <tr><td>mhs3</td><td>Mhs@123456</td><td>Mahasiswa</td></tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include '../views/footer.php'; ?>
