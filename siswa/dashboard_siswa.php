<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['siswa_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_absensi,
        COUNT(CASE WHEN status = 'hadir' THEN 1 END) as total_hadir,
        COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
        COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
        COUNT(CASE WHEN status = 'alpa' THEN 1 END) as total_alpa
    FROM absensi 
    WHERE siswa_id = ?
");
$stmt->execute([$_SESSION['siswa_id']]);
$stat_absensi = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT a.*, k.nama as kelas_nama 
    FROM absensi a 
    LEFT JOIN kelas k ON a.kelas_id = k.id 
    WHERE a.siswa_id = ? 
    ORDER BY a.tanggal DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['siswa_id']]);
$riwayat_absensi = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT j.*, k.nama as kelas_nama 
    FROM jurnal j 
    LEFT JOIN kelas k ON j.kelas_id = k.id 
    LEFT JOIN siswa s ON s.kelas_id = j.kelas_id 
    WHERE s.id = ? 
    ORDER BY j.pertemuan_ke DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['siswa_id']]);
$jurnals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - Sistem LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">LMS</div>
                <div class="user-info">
                    <span>Siswa: <?php echo $_SESSION['siswa_nama']; ?> (<?php echo $_SESSION['siswa_kelas']; ?>)</span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="main-container">
        <div class="sidebar">
            <ul class="sidebar-nav">
                <li><a href="dashboard_siswa.php" class="active">Dashboard</a></li>
                <li><a href="jurnal_siswa.php">Jurnal Pembelajaran</a></li>
                <li><a href="tugas_siswa.php">Tugas Saya</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Selamat datang, <?php echo $_SESSION['siswa_nama']; ?>!</h1>
                    <p class="card-subtitle">Dashboard siswa - <?php echo $_SESSION['siswa_kelas']; ?></p>
                </div>
            </div>
            <div class="stats-grid mb-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stat_absensi['total_absensi'] ?: '0'; ?></div>
                    <div class="stat-label">Total Kehadiran</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stat_absensi['total_hadir'] ?: '0'; ?></div>
                    <div class="stat-label">Hadir</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stat_absensi['total_sakit'] ?: '0'; ?></div>
                    <div class="stat-label">Sakit</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stat_absensi['total_izin'] ?: '0'; ?></div>
                    <div class="stat-label">Izin</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Riwayat Kehadiran Terbaru</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($riwayat_absensi) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pertemuan</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayat_absensi as $absensi): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($absensi['tanggal'])); ?></td>
                                        <td>Pert. <?php echo $absensi['pertemuan_ke']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $absensi['status'] == 'hadir' ? 'success' : 
                                                     ($absensi['status'] == 'sakit' ? 'warning' : 
                                                     ($absensi['status'] == 'izin' ? 'secondary' : 'danger')); 
                                            ?>">
                                                <?php echo ucfirst($absensi['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada data kehadiran</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Jurnal Pembelajaran Terbaru</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($jurnals) > 0): ?>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php foreach ($jurnals as $jurnal): ?>
                                <div style="padding: 1rem; background: #f8fafc; border-radius: 0.375rem;">
                                    <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 0.5rem;">
                                        <strong style="color: var(--primary);">Pertemuan <?php echo $jurnal['pertemuan_ke']; ?></strong>
                                        <small style="color: var(--secondary);"><?php echo date('d/m/Y', strtotime($jurnal['tanggal'])); ?></small>
                                    </div>
                                    <p style="margin: 0; font-size: 0.875rem; color: var(--dark);">
                                        <?php echo strlen($jurnal['materi']) > 80 ? substr($jurnal['materi'], 0, 80) . '...' : $jurnal['materi']; ?>
                                    </p>
                                    <?php if ($jurnal['metode']): ?>
                                        <div style="margin-top: 0.5rem;">
                                            <small style="color: var(--secondary);"><strong>Metode:</strong> <?php echo $jurnal['metode']; ?></small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada data jurnal</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h2 class="card-title">Statistik Kehadiran Detail</h2>
                </div>
                <div class="card-body">
                    <?php if ($stat_absensi['total_absensi'] > 0): ?>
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
                        
                        <div style="margin-top: 1.5rem; padding: 1rem; background: #f8fafc; border-radius: 0.375rem;">
                            <h3 style="margin-bottom: 0.5rem; color: var(--dark);">Persentase Kehadiran</h3>
                            <?php 
                            $total = $stat_absensi['total_absensi'];
                            $hadir = $stat_absensi['total_hadir'];
                            $persentase = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;
                            ?>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div style="flex: 1; background: #e2e8f0; border-radius: 0.375rem; height: 1rem; overflow: hidden;">
                                    <div style="background: var(--success); height: 100%; width: <?php echo $persentase; ?>%; border-radius: 0.375rem;"></div>
                                </div>
                                <span style="font-weight: bold; color: var(--dark);"><?php echo $persentase; ?>%</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada data kehadiran</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>