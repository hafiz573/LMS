<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['siswa_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT ts.*, j.materi, j.pertemuan_ke, j.tanggal, j.deskripsi_tugas
    FROM tugas_siswa ts
    JOIN jurnal j ON ts.jurnal_id = j.id
    WHERE ts.siswa_id = ?
    ORDER BY j.pertemuan_ke DESC, ts.tanggal_upload DESC
");
$stmt->execute([$_SESSION['siswa_id']]);
$tugas_saya = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya - Sistem LMS</title>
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
                <li><a href="dashboard_siswa.php">Dashboard</a></li>
                <li><a href="jurnal_siswa.php">Jurnal Pembelajaran</a></li>
                <li><a href="tugas_siswa.php" class="active">Tugas Saya</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Tugas Saya</h1>
                    <p class="card-subtitle">Riwayat tugas yang sudah dikumpulkan</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if (count($tugas_saya) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Pertemuan</th>
                                    <th>Materi</th>
                                    <th>Deskripsi Tugas</th>
                                    <th>Tanggal Kumpul</th>
                                    <th>File Tugas</th>
                                    <th>Nilai</th>
                                    <th>Status</th>
                                    <th>Catatan Guru</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tugas_saya as $tugas): ?>
                                <tr>
                                    <td>Pert. <?php echo $tugas['pertemuan_ke']; ?></td>
                                    <td><?php echo $tugas['materi']; ?></td>
                                    <td><?php echo $tugas['deskripsi_tugas'] ?: '-'; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($tugas['tanggal_upload'])); ?></td>
                                    <td>
                                        <a href="<?php echo getFileUrl($tugas['file_tugas'], 'tugas'); ?>" download class="btn btn-primary btn-sm">Download</a>
                                    </td>
                                    <td>
                                        <?php if ($tugas['nilai']): ?>
                                            <strong style="font-size: 1.1rem;"><?php echo $tugas['nilai']; ?></strong>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $tugas['status'] == 'dinilai' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($tugas['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $tugas['catatan_guru'] ?: '-'; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada tugas yang dikumpulkan</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>