<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['guru_id'])) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) as total_siswa FROM siswa");
$stmt->execute();
$total_siswa = $stmt->fetch()['total_siswa'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_jurnal FROM jurnal WHERE guru_id = ?");
$stmt->execute([$_SESSION['guru_id']]);
$total_jurnal = $stmt->fetch()['total_jurnal'];

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT kelas_id) as total_kelas_aktif FROM absensi WHERE guru_id = ?");
$stmt->execute([$_SESSION['guru_id']]);
$result_kelas_aktif = $stmt->fetch();
$total_kelas_aktif = $result_kelas_aktif ? $result_kelas_aktif['total_kelas_aktif'] : 0;

$stmt = $pdo->query("SELECT COUNT(*) as total_kelas FROM kelas");
$result_total_kelas = $stmt->fetch();
$total_kelas = $result_total_kelas ? $result_total_kelas['total_kelas'] : 0;

$stmt = $pdo->prepare("
    SELECT s.nama, a.status, a.tanggal, a.pertemuan_ke, k.nama as kelas_nama
    FROM absensi a 
    JOIN siswa s ON a.siswa_id = s.id 
    JOIN kelas k ON a.kelas_id = k.id
    WHERE a.guru_id = ? 
    ORDER BY a.tanggal DESC, a.id DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['guru_id']]);
$absensi_terbaru = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT j.*, k.nama as kelas_nama 
    FROM jurnal j 
    LEFT JOIN kelas k ON j.kelas_id = k.id 
    WHERE j.guru_id = ? 
    ORDER BY j.pertemuan_ke DESC
    LIMIT 3
");
$stmt->execute([$_SESSION['guru_id']]);
$jurnal_terbaru = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_absensi,
        COUNT(CASE WHEN status = 'hadir' THEN 1 END) as total_hadir,
        COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
        COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
        COUNT(CASE WHEN status = 'alpa' THEN 1 END) as total_alpa
    FROM absensi 
    WHERE guru_id = ?
");
$stmt->execute([$_SESSION['guru_id']]);
$stat_absensi = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem LMS</title>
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
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="jurnal.php">Jurnal Mengajar</a></li>
                <li><a href="absensi.php">Absensi Siswa</a></li>
                <li><a href="siswa.php">Kelola Siswa</a></li>
                <li><a href="kelas.php">Kelola Kelas</a></li>
                <li><a href="tugas.php">Kelola Tugas</a></li>
            </ul>
        </div>
        
        <div class="content">
            <!-- Welcome Card -->
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Selamat datang, <?php echo $_SESSION['guru_nama']; ?>!</h1>
                    <p class="card-subtitle">Dashboard sistem manajemen kelas LMS</p>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid mb-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_siswa; ?></div>
                    <div class="stat-label">Total Siswa</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_jurnal; ?></div>
                    <div class="stat-label">Jurnal Mengajar</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_kelas; ?></div>
                    <div class="stat-label">Total Kelas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stat_absensi ? $stat_absensi['total_absensi'] : '0'; ?></div>
                    <div class="stat-label">Total Absensi</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <!-- Aktivitas Terbaru -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Aktivitas Terbaru</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($absensi_terbaru) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Siswa</th>
                                        <th>Kelas</th>
                                        <th>Status</th>
                                        <th>Pertemuan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($absensi_terbaru as $absensi): ?>
                                    <tr>
                                        <td><?php echo $absensi['nama']; ?></td>
                                        <td><?php echo $absensi['kelas_nama']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $absensi['status'] == 'hadir' ? 'success' : 
                                                     ($absensi['status'] == 'sakit' ? 'warning' : 
                                                     ($absensi['status'] == 'izin' ? 'secondary' : 'danger')); 
                                            ?>">
                                                <?php echo ucfirst($absensi['status']); ?>
                                            </span>
                                        </td>
                                        <td>Pert. <?php echo $absensi['pertemuan_ke']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada data absensi</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Jurnal Terbaru -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Jurnal Terbaru</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($jurnal_terbaru) > 0): ?>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php foreach ($jurnal_terbaru as $jurnal): ?>
                                <div style="padding: 1rem; background: #f8fafc; border-radius: 0.375rem;">
                                    <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 0.5rem;">
                                        <div>
                                            <strong style="color: var(--primary);">Pertemuan <?php echo $jurnal['pertemuan_ke']; ?></strong>
                                            <div style="font-size: 0.75rem; color: var(--secondary);"><?php echo $jurnal['kelas_nama']; ?></div>
                                        </div>
                                        <small style="color: var(--secondary);"><?php echo date('d/m/Y', strtotime($jurnal['tanggal'])); ?></small>
                                    </div>
                                    <p style="margin: 0; font-size: 0.875rem; color: var(--dark);">
                                        <?php echo strlen($jurnal['materi']) > 80 ? substr($jurnal['materi'], 0, 80) . '...' : $jurnal['materi']; ?>
                                    </p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada data jurnal</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Statistik Absensi -->
            <div class="card mt-4">
                <div class="card-header">
                    <h2 class="card-title">Statistik Absensi</h2>
                </div>
                <div class="card-body">
                    <?php if ($stat_absensi && $stat_absensi['total_absensi'] > 0): ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                            <div style="text-align: center; padding: 1rem; background: #d1fae5; border-radius: 0.375rem;">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #065f46;"><?php echo $stat_absensi['total_hadir']; ?></div>
                                <div style="color: #065f46; font-size: 0.875rem;">Hadir</div>
                            </div>
                            <div style="text-align: center; padding: 1rem; background: #fef3c7; border-radius: 0.375rem;">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #92400e;"><?php echo $stat_absensi['total_sakit']; ?></div>
                                <div style="color: #92400e; font-size: 0.875rem;">Sakit</div>
                            </div>
                            <div style="text-align: center; padding: 1rem; background: #dbeafe; border-radius: 0.375rem;">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #1e40af;"><?php echo $stat_absensi['total_izin']; ?></div>
                                <div style="color: #1e40af; font-size: 0.875rem;">Izin</div>
                            </div>
                            <div style="text-align: center; padding: 1rem; background: #fee2e2; border-radius: 0.375rem;">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #991b1b;"><?php echo $stat_absensi['total_alpa']; ?></div>
                                <div style="color: #991b1b; font-size: 0.875rem;">Alpa</div>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada data statistik absensi</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>