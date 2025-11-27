<?php
session_start();
require_once '../lib/functions.php';
require_once '../lib/auth.php';
requireAuth();
requireRoleAccess(['admin', 'dosen', 'mahasiswa']);

require_once '../config/database.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';

// Ensure absensi table exists and includes image columns
$createSql = "CREATE TABLE IF NOT EXISTS absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role VARCHAR(50) NOT NULL,
    date DATE NOT NULL,
    matakuliah_id INT DEFAULT NULL,
    check_in TIME DEFAULT NULL,
    check_in_image VARCHAR(255) DEFAULT NULL,
    check_out TIME DEFAULT NULL,
    check_out_image VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($connection, $createSql);

$today = date('Y-m-d');

// Load matakuliah list for mahasiswa selection
$matakuliahList = [];
if ($role === 'mahasiswa') {
    // ensure jadwal and enrollments exist (best-effort)
    mysqli_query($connection, "CREATE TABLE IF NOT EXISTS jadwal (id INT AUTO_INCREMENT PRIMARY KEY, matakuliah_id INT NOT NULL, dosen_id INT DEFAULT NULL, day_of_week TINYINT NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL)");
    mysqli_query($connection, "CREATE TABLE IF NOT EXISTS enrollments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, matakuliah_id INT NOT NULL)");

    // find enrolled matakuliah that have schedule today and are active (allow 15min tolerance)
    $todayDow = (int)date('N'); // 1-7
    $nowTime = date('H:i:s');
    $stmtMk = mysqli_prepare($connection, "SELECT DISTINCT m.id, m.namamk, m.sks, j.start_time, j.end_time
        FROM matakuliah m
        JOIN enrollments e ON e.matakuliah_id = m.id
        JOIN jadwal j ON j.matakuliah_id = m.id
        WHERE e.user_id = ? AND j.day_of_week = ?");
    mysqli_stmt_bind_param($stmtMk, 'ii', $user_id, $todayDow);
    mysqli_stmt_execute($stmtMk);
    $mkres = mysqli_stmt_get_result($stmtMk);
    $activeFound = false;
    while ($m = mysqli_fetch_assoc($mkres)) {
        // allow 15 minute window around class
        $startWindow = date('H:i:s', strtotime($m['start_time'] . ' -15 minutes'));
        $endWindow = date('H:i:s', strtotime($m['end_time'] . ' +15 minutes'));
        if ($nowTime >= $startWindow && $nowTime <= $endWindow) {
            $matakuliahList[] = $m;
            $activeFound = true;
        }
    }
    mysqli_stmt_close($stmtMk);

    // fallback: if no active schedule found today, list all enrolled matakuliah so debugging can continue
    if (!$activeFound) {
        $stmtAll = mysqli_prepare($connection, "SELECT m.id, m.namamk, m.sks FROM matakuliah m JOIN enrollments e ON e.matakuliah_id = m.id WHERE e.user_id = ? ORDER BY m.namamk");
        mysqli_stmt_bind_param($stmtAll, 'i', $user_id);
        mysqli_stmt_execute($stmtAll);
        $resAll = mysqli_stmt_get_result($stmtAll);
        while ($m = mysqli_fetch_assoc($resAll)) $matakuliahList[] = $m;
        mysqli_stmt_close($stmtAll);
    }
}

// For dosen: list matakuliah they teach (by matakuliah.dosen_id or jadwal.dosen_id)
if ($role === 'dosen') {
    $stmtD = mysqli_prepare($connection, "SELECT DISTINCT m.id, m.namamk, m.sks FROM matakuliah m LEFT JOIN jadwal j ON j.matakuliah_id = m.id WHERE m.dosen_id = ? OR j.dosen_id = ? ORDER BY m.namamk");
    $uid = $user_id;
    mysqli_stmt_bind_param($stmtD, 'ii', $uid, $uid);
    mysqli_stmt_execute($stmtD);
    $dres = mysqli_stmt_get_result($stmtD);
    while ($mm = mysqli_fetch_assoc($dres)) $matakuliahList[] = $mm;
    mysqli_stmt_close($stmtD);
}

$stmt = mysqli_prepare($connection, "SELECT * FROM absensi WHERE user_id = ? AND date = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$record = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$history = [];
// If the column `matakuliah_id` does not exist (older DB), avoid using JOIN that would fail.
$colRes = @mysqli_query($connection, "SHOW COLUMNS FROM absensi LIKE 'matakuliah_id'");
if ($colRes && mysqli_num_rows($colRes) > 0) {
    $hstmt = mysqli_prepare($connection, "SELECT a.*, m.namamk FROM absensi a LEFT JOIN matakuliah m ON m.id = a.matakuliah_id WHERE a.user_id = ? ORDER BY a.date DESC LIMIT 30");
    mysqli_stmt_bind_param($hstmt, "i", $user_id);
    mysqli_stmt_execute($hstmt);
    $hres = mysqli_stmt_get_result($hstmt);
    while ($r = mysqli_fetch_assoc($hres)) $history[] = $r;
    mysqli_stmt_close($hstmt);
} else {
    // Fallback: matakuliah_id not present; fetch absensi rows without join
    $hstmt = mysqli_prepare($connection, "SELECT * FROM absensi WHERE user_id = ? ORDER BY date DESC LIMIT 30");
    mysqli_stmt_bind_param($hstmt, "i", $user_id);
    mysqli_stmt_execute($hstmt);
    $hres = mysqli_stmt_get_result($hstmt);
    while ($r = mysqli_fetch_assoc($hres)) {
        $r['namamk'] = null;
        $history[] = $r;
    }
    mysqli_stmt_close($hstmt);
}

include '../views/header.php';
include '../views/topnav.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include '../views/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2>Absensi Harian</h2>

            <div id="message-area"></div>

            <div class="card mb-3">
                <div class="card-body">
                    <p>Hari ini: <strong><?= htmlspecialchars($today) ?></strong></p>
                    <p>Peran: <strong><?= htmlspecialchars(getRoleLabel($role)) ?></strong></p>
                    <p>Check-in: <strong><?= $record['check_in'] ?? '-' ?></strong>
                        <?php if (!empty($record['check_in_image'])): ?>
                            <br><small>Scan: <a href="serve_image.php?file=<?= urlencode($record['check_in_image']) ?>" target="_blank">Lihat</a></small>
                        <?php endif; ?>
                    </p>
                    <p>Check-out: <strong><?= $record['check_out'] ?? '-' ?></strong>
                        <?php if (!empty($record['check_out_image'])): ?>
                            <br><small>Scan: <a href="serve_image.php?file=<?= urlencode($record['check_out_image']) ?>" target="_blank">Lihat</a></small>
                        <?php endif; ?>
                    </p>

                    <?php if ($role === 'mahasiswa'): ?>
                    <div class="mb-3">
                        <label class="form-label">Pilih Mata Kuliah untuk Absensi</label>
                        <select id="matakuliah-select" class="form-select">
                            <option value="">-- Pilih Mata Kuliah --</option>
                            <?php foreach ($matakuliahList as $m): ?>
                                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['namamk']) ?> (<?= (int)$m['sks'] ?> SKS)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Absensi mahasiswa dicatat per mata kuliah.</div>
                    </div>
                    <?php endif; ?>

                    <div class="mb-2">
                        <small class="text-muted">Catatan: Untuk keperluan debugging, absensi dapat dilakukan kapan saja. Tampilan masih menunjukkan waktu rekomendasi: <strong>Check-in 07:30</strong> dan <strong>Check-out 16:00</strong>. Absensi tetap hanya tersedia Senin–Sabtu.</small>
                    </div>

                    <button id="btn-checkin" class="btn btn-success">Check-in (pagi ~07:30)</button>
                    <button id="btn-checkout" class="btn btn-warning ms-2">Check-out (sore ~16:00)</button>
                </div>
            </div>

            <h4>Riwayat (30 hari)</h4>
            <?php if ($history): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Mata Kuliah</th>
                                <th>Check-in</th>
                                <th>Check-in Scan</th>
                                <th>Check-out</th>
                                <th>Check-out Scan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['date']) ?></td>
                                    <td><?= htmlspecialchars($h['namamk'] ?? '-') ?></td>
                                    <td><?= $h['check_in'] ?? '-' ?></td>
                                    <td><?php if (!empty($h['check_in_image'])): ?><a href="serve_image.php?file=<?= urlencode($h['check_in_image']) ?>" target="_blank">View</a><?php else: ?>-<?php endif; ?></td>
                                    <td><?= $h['check_out'] ?? '-' ?></td>
                                    <td><?php if (!empty($h['check_out_image'])): ?><a href="serve_image.php?file=<?= urlencode($h['check_out_image']) ?>" target="_blank">View</a><?php else: ?>-<?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Belum ada riwayat absensi.</div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Camera modal / area -->
<div id="camera-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:1050; align-items:center; justify-content:center;">
    <div style="background:#fff; padding:16px; max-width:720px; width:100%; border-radius:6px;">
        <h5>Ambil Foto Wajah</h5>
        <video id="video" autoplay playsinline style="width:100%; max-height:480px; background:#000"></video>
        <canvas id="canvas" style="display:none;"></canvas>
        <div class="mt-2">
            <button id="capture" class="btn btn-primary">Ambil Foto</button>
            <button id="cancel-camera" class="btn btn-secondary ms-2">Batal</button>
        </div>
    </div>
</div>

<?php include '../views/footer.php'; ?>

<script>
const csrfToken = '<?= generateCSRFToken() ?>';
const btnCheckin = document.getElementById('btn-checkin');
const btnCheckout = document.getElementById('btn-checkout');
const cameraModal = document.getElementById('camera-modal');
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const capture = document.getElementById('capture');
const cancelCamera = document.getElementById('cancel-camera');
let currentAction = '';
let stream = null;

function showMessage(msg, type='info'){
    document.getElementById('message-area').innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
}

async function startCamera(){
    try{
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        video.srcObject = stream;
        cameraModal.style.display = 'flex';
    }catch(e){
        showMessage('Tidak dapat mengakses kamera: ' + e.message, 'danger');
    }
}

function stopCamera(){
    if(stream){
        stream.getTracks().forEach(t => t.stop());
        stream = null;
    }
    video.srcObject = null;
    cameraModal.style.display = 'none';
}

btnCheckin.addEventListener('click', ()=>{ currentAction = 'checkin'; startCamera(); });
btnCheckout.addEventListener('click', ()=>{ currentAction = 'checkout'; startCamera(); });
cancelCamera.addEventListener('click', ()=>{ stopCamera(); });

capture.addEventListener('click', ()=>{
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
    stopCamera();
    // send to server
    const matkulSelect = document.getElementById('matakuliah-select');
    const matkulId = matkulSelect ? matkulSelect.value : '';
    fetch('save_image.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ image: dataUrl, action: currentAction, csrf_token: csrfToken, matakuliah_id: matkulId })
    }).then(async (r) => {
        const ct = r.headers.get('content-type') || '';
        let j = null;
        if (ct.includes('application/json')) j = await r.json();
        else {
            const text = await r.text();
            // if server returned HTML, log it to console for debugging
            console.error('save_image non-json response:', text);
            showMessage('Server returned invalid response. Periksa log.', 'danger');
            return;
        }
        if (j.success) {
            showMessage(j.message, 'success');
            setTimeout(()=> location.reload(), 900);
        } else {
            showMessage(j.message || 'Terjadi kesalahan', 'danger');
        }
    }).catch(err=>{
        console.error(err);
        showMessage('Gagal kirim gambar: ' + err.message, 'danger');
    });
});
</script>

