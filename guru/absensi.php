<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['guru_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM kelas ORDER BY nama");
$kelas = $stmt->fetchAll();

$selected_kelas = $_GET['kelas'] ?? '';

if ($selected_kelas) {
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE kelas_id = ? ORDER BY nama");
    $stmt->execute([$selected_kelas]);
    $siswas = $stmt->fetchAll();
} else {
    $siswas = [];
}

if ($selected_kelas) {
    $stmt = $pdo->prepare("SELECT * FROM jurnal WHERE guru_id = ? AND kelas_id = ? ORDER BY tanggal DESC");
    $stmt->execute([$_SESSION['guru_id'], $selected_kelas]);
    $jurnals = $stmt->fetchAll();
} else {
    $jurnals = [];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['input_absensi'])) {
    $tanggal = $_POST['tanggal'];
    $pertemuan_ke = $_POST['pertemuan_ke'];
    $kelas_id = $_POST['kelas_id'];
    
    foreach ($_POST['status'] as $siswa_id => $status) {
        $stmt = $pdo->prepare("SELECT id FROM absensi WHERE siswa_id = ? AND pertemuan_ke = ? AND guru_id = ? AND kelas_id = ?");
        $stmt->execute([$siswa_id, $pertemuan_ke, $_SESSION['guru_id'], $kelas_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $stmt = $pdo->prepare("UPDATE absensi SET status = ?, tanggal = ? WHERE id = ?");
            $stmt->execute([$status, $tanggal, $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO absensi (tanggal, pertemuan_ke, siswa_id, status, guru_id, kelas_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$tanggal, $pertemuan_ke, $siswa_id, $status, $_SESSION['guru_id'], $kelas_id]);
        }
    }
    
    header('Location: absensi.php?kelas=' . $kelas_id);
    exit;
}

if ($selected_kelas) {
    $stmt = $pdo->prepare("
        SELECT a.tanggal, a.pertemuan_ke, 
               COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
               COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
               COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
               COUNT(CASE WHEN a.status = 'alpa' THEN 1 END) as alpa
        FROM absensi a 
        WHERE a.guru_id = ? AND a.kelas_id = ?
        GROUP BY a.tanggal, a.pertemuan_ke 
        ORDER BY a.tanggal DESC
    ");
    $stmt->execute([$_SESSION['guru_id'], $selected_kelas]);
    $riwayat_absensi = $stmt->fetchAll();
} else {
    $riwayat_absensi = [];
}

if ($selected_kelas) {
    $stmt = $pdo->prepare("
        SELECT 
            s.nama,
            (SELECT status FROM absensi WHERE siswa_id = s.id AND guru_id = ? AND kelas_id = ? ORDER BY tanggal DESC LIMIT 1) as status_terakhir,
            COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as total_hadir,
            COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as total_sakit,
            COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as total_izin,
            COUNT(CASE WHEN a.status = 'alpa' THEN 1 END) as total_alpa
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id AND a.guru_id = ? AND a.kelas_id = ?
        WHERE s.kelas_id = ?
        GROUP BY s.id
        ORDER BY s.nama
    ");
    $stmt->execute([$_SESSION['guru_id'], $selected_kelas, $_SESSION['guru_id'], $selected_kelas, $selected_kelas]);
    $dashboard_absensi = $stmt->fetchAll();
} else {
    $dashboard_absensi = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Siswa - Sistem LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">LMS</div>
                <div class="user-info">
                    <span>Guru: <?php echo $_SESSION['guru_nama']; ?></span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="main-container">
        <div class="sidebar">
            <ul class="sidebar-nav">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="jurnal.php">Jurnal Mengajar</a></li>
                <li><a href="absensi.php" class="active">Absensi Siswa</a></li>
                <li><a href="siswa.php">Kelola Siswa</a></li>
                <li><a href="kelas.php">Kelola Kelas</a></li>
                <li><a href="tugas.php">Kelola Tugas</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Dashboard Absensi Siswa</h1>
                    <p class="card-subtitle">Transparansi kehadiran siswa untuk semua</p>
                </div>
            </div>

            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="card-title">Pilih Kelas</h2>
                </div>
                <div class="card-body">
                    <form method="GET" style="max-width: 300px;">
                        <div class="form-group">
                            <label for="kelas" class="form-label">Pilih Kelas</label>
                            <select id="kelas" name="kelas" class="form-control" onchange="this.form.submit()">
                                <option value="">Pilih Kelas</option>
                                <?php foreach ($kelas as $kelas_item): ?>
                                    <option value="<?php echo $kelas_item['id']; ?>" <?php echo $selected_kelas == $kelas_item['id'] ? 'selected' : ''; ?>>
                                        <?php echo $kelas_item['nama']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($selected_kelas): ?>
                <div class="card mb-6">
                    <div class="card-header">
                        <h2 class="card-title">Rekap Absensi Siswa</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($dashboard_absensi) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Siswa</th>
                                        <th>Status Terakhir</th>
                                        <th>Hadir</th>
                                        <th>Sakit</th>
                                        <th>Izin</th>
                                        <th>Alpa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php foreach ($dashboard_absensi as $absensi): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo $absensi['nama']; ?></td>
                                        <td>
                                            <?php if ($absensi['status_terakhir']): ?>
                                                <span class="badge badge-<?php 
                                                    echo $absensi['status_terakhir'] == 'hadir' ? 'success' : 
                                                         ($absensi['status_terakhir'] == 'sakit' ? 'warning' : 
                                                         ($absensi['status_terakhir'] == 'izin' ? 'secondary' : 'danger')); 
                                                ?>">
                                                    <?php echo ucfirst($absensi['status_terakhir']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Belum ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="status-hadir"><?php echo $absensi['total_hadir'] ?: '0'; ?></td>
                                        <td class="status-sakit"><?php echo $absensi['total_sakit'] ?: '0'; ?></td>
                                        <td class="status-izin"><?php echo $absensi['total_izin'] ?: '0'; ?></td>
                                        <td class="status-alpa"><?php echo $absensi['total_alpa'] ?: '0'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada data absensi untuk kelas ini</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mb-6">
                    <div class="card-header">
                        <h2 class="card-title">Input Absensi Harian</h2>
                        <p class="card-subtitle">Catat kehadiran siswa setiap pertemuan</p>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="kelas_id" value="<?php echo $selected_kelas; ?>">
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                                <div class="form-group">
                                    <label for="tanggal" class="form-label">Tanggal</label>
                                    <input type="date" id="tanggal" name="tanggal" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="pertemuan_ke" class="form-label">Pertemuan Ke</label>
                                    <select id="pertemuan_ke" name="pertemuan_ke" class="form-control" required>
                                        <option value="">Pilih Pertemuan</option>
                                        <?php foreach ($jurnals as $jurnal): ?>
                                        <option value="<?php echo $jurnal['pertemuan_ke']; ?>">
                                            Pertemuan <?php echo $jurnal['pertemuan_ke']; ?> (<?php echo date('d/m/Y', strtotime($jurnal['tanggal'])); ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <h3 style="margin-bottom: 1rem; color: var(--dark);">Daftar Siswa</h3>
                            <div style="max-height: 400px; overflow-y: auto;">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Nama Siswa</th>
                                            <th style="width: 200px;">Status Kehadiran</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($siswas as $siswa): ?>
                                        <tr>
                                            <td><?php echo $siswa['nama']; ?></td>
                                            <td>
                                                <select name="status[<?php echo $siswa['id']; ?>]" class="form-control" required>
                                                    <option value="hadir">Hadir</option>
                                                    <option value="sakit">Sakit</option>
                                                    <option value="izin">Izin</option>
                                                    <option value="alpa">Alpa</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div style="margin-top: 1.5rem;">
                                <button type="submit" name="input_absensi" class="btn btn-primary">Simpan Absensi</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Riwayat Absensi</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($riwayat_absensi) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pertemuan</th>
                                        <th>Hadir</th>
                                        <th>Sakit</th>
                                        <th>Izin</th>
                                        <th>Alpa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayat_absensi as $absensi): ?>
                                    <tr>
                                        <td><?php echo date('d F Y', strtotime($absensi['tanggal'])); ?></td>
                                        <td>Pertemuan <?php echo $absensi['pertemuan_ke']; ?></td>
                                        <td class="status-hadir"><?php echo $absensi['hadir']; ?></td>
                                        <td class="status-sakit"><?php echo $absensi['sakit']; ?></td>
                                        <td class="status-izin"><?php echo $absensi['izin']; ?></td>
                                        <td class="status-alpa"><?php echo $absensi['alpa']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada riwayat absensi untuk kelas ini</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <p class="text-center" style="color: var(--secondary);">Silakan pilih kelas terlebih dahulu untuk melihat data absensi</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const pertemuanSelect = document.getElementById('pertemuan_ke');
            const jurnals = <?php echo json_encode($jurnals); ?>;
            
            if (jurnals.length > 0) {
                const latestPertemuan = Math.max(...jurnals.map(j => j.pertemuan_ke));
                pertemuanSelect.value = latestPertemuan;
            }
        });
    </script>
</body>
</html>