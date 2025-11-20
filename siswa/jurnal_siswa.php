<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['siswa_id'])) {
    header('Location: index.php');
    exit;
}

$filter = $_GET['filter'] ?? 'semua';

$sql = "
    SELECT j.*, k.nama as kelas_nama,
           (SELECT COUNT(*) FROM tugas_siswa ts WHERE ts.jurnal_id = j.id AND ts.siswa_id = ?) as sudah_kumpul
    FROM jurnal j 
    LEFT JOIN kelas k ON j.kelas_id = k.id 
    LEFT JOIN siswa s ON s.kelas_id = j.kelas_id 
    WHERE s.id = ? 
";

if ($filter === 'sudah') {
    $sql .= " AND EXISTS (SELECT 1 FROM tugas_siswa ts WHERE ts.jurnal_id = j.id AND ts.siswa_id = ?)";
} elseif ($filter === 'belum') {
    $sql .= " AND NOT EXISTS (SELECT 1 FROM tugas_siswa ts WHERE ts.jurnal_id = j.id AND ts.siswa_id = ?)";
}
$sql .= " ORDER BY j.pertemuan_ke DESC";

$stmt = $pdo->prepare($sql);

if ($filter === 'semua') {
    $stmt->execute([$_SESSION['siswa_id'], $_SESSION['siswa_id']]);
} else {
    $stmt->execute([$_SESSION['siswa_id'], $_SESSION['siswa_id'], $_SESSION['siswa_id']]);
}

$jurnals = $stmt->fetchAll();

$stmt_all = $pdo->prepare("
    SELECT COUNT(*) as total,
           SUM(CASE WHEN j.deskripsi_tugas IS NOT NULL AND j.deskripsi_tugas != '' THEN 1 ELSE 0 END) as ada_tugas,
           SUM(EXISTS (SELECT 1 FROM tugas_siswa ts WHERE ts.jurnal_id = j.id AND ts.siswa_id = ?)) as sudah,
           SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM tugas_siswa ts WHERE ts.jurnal_id = j.id AND ts.siswa_id = ?) THEN 1 ELSE 0 END) as belum
    FROM jurnal j 
    LEFT JOIN siswa s ON s.kelas_id = j.kelas_id 
    WHERE s.id = ?
");
$stmt_all->execute([$_SESSION['siswa_id'], $_SESSION['siswa_id'], $_SESSION['siswa_id']]);
$statistik = $stmt_all->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_tugas'])) {
    $jurnal_id = $_POST['jurnal_id'];
    try {
        if (!isset($_FILES['file_tugas']) || $_FILES['file_tugas']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Silakan pilih file tugas');
        }
        $file_tugas = uploadFile($_FILES['file_tugas'], 'tugas'); 
        
        $stmt = $pdo->prepare("SELECT id FROM tugas_siswa WHERE jurnal_id = ? AND siswa_id = ?");
        $stmt->execute([$jurnal_id, $_SESSION['siswa_id']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $stmt = $pdo->prepare("UPDATE tugas_siswa SET file_tugas = ?, tanggal_upload = CURRENT_TIMESTAMP, status = 'dikumpulkan' WHERE id = ?");
            $stmt->execute([$file_tugas, $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO tugas_siswa (jurnal_id, siswa_id, file_tugas) VALUES (?, ?, ?)");
            $stmt->execute([$jurnal_id, $_SESSION['siswa_id'], $file_tugas]);
        }
        header('Location: jurnal_siswa.php?filter=' . $filter);
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Pembelajaran - Sistem LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .filter-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .sdh {
            --primary: #10b981;
        }
        .blm {
            --primary: #ef4444;
        }
        .filter-btn {
            padding: 8px 16px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #64748b;
        }
        .filter-btn:hover {
            background-color: #f1f5f9;
        }
        .filter-btn.active {
            background-color: var(--primary, #3b82f6);
            color: white;
            border-color: var(--primary, #3b82f6);
        }
        .badge-count {
            background: rgba(255,255,255,0.2);
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 0.75rem;
            margin-left: 5px;
        }
        .filter-btn:not(.active) .badge-count {
            background: #e2e8f0;
            color: #64748b;
        }
    </style>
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
                <li><a href="jurnal_siswa.php" class="active">Jurnal Pembelajaran</a></li>
                <li><a href="tugas_siswa.php">Tugas Saya</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Jurnal Pembelajaran</h1>
                    <p class="card-subtitle">Catatan pembelajaran kelas <?php echo $_SESSION['siswa_kelas']; ?></p>
                </div>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-error mb-6"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="filter-container">
                <a href="?filter=semua" class="filter-btn <?php echo $filter == 'semua' ? 'active' : ''; ?>">
                    Semua Jurnal <span class="badge-count"><?php echo $statistik['total']; ?></span>
                </a>
                <a href="?filter=belum" class="filter-btn blm <?php echo $filter == 'belum' ? 'active' : ''; ?>">
                    Belum Mengumpulkan <span class="badge-count"><?php echo $statistik['belum']; ?></span>
                </a>
                <a href="?filter=sudah" class="filter-btn sdh <?php echo $filter == 'sudah' ? 'active' : ''; ?>">
                    Sudah Mengumpulkan <span class="badge-count"><?php echo $statistik['sudah']; ?></span>
                </a>
            </div>
            <?php if (count($jurnals) > 0): ?>
                <?php foreach ($jurnals as $jurnal): ?>
                <div class="jurnal-container">
                    <div class="jurnal-content">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border);">
                            <div>
                                <h2 style="color: var(--primary); margin-bottom: 0.25rem;">Pertemuan <?php echo $jurnal['pertemuan_ke']; ?></h2>
                                <div style="display: flex; gap: 1rem; font-size: 0.875rem; color: var(--secondary);">
                                    <span><strong>Tanggal:</strong> <?php echo date('d F Y', strtotime($jurnal['tanggal'])); ?></span>
                                    <span><strong>Kelas:</strong> <?php echo $jurnal['kelas_nama']; ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <h3 style="color: var(--dark); margin-bottom: 0.5rem;">Materi Pembelajaran</h3>
                            <p style="color: var(--dark); line-height: 1.6; background: #f8fafc; padding: 1rem; border-radius: 0.375rem;">
                                <?php echo $jurnal['materi']; ?>
                            </p>
                        </div>
                        
                        <?php if ($jurnal['metode']): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <h3 style="color: var(--dark); margin-bottom: 0.5rem;">Metode Pembelajaran</h3>
                            <p style="color: var(--secondary); background: #f8fafc; padding: 1rem; border-radius: 0.375rem;">
                                <?php echo $jurnal['metode']; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($jurnal['file_modul']): ?>
                        <div>
                            <h3 style="color: var(--dark); margin-bottom: 0.5rem;">Modul Pembelajaran</h3>
                            <a href="<?php echo getFileUrl($jurnal['file_modul'], 'modul'); ?>" download class="btn btn-primary">
                                Download Modul
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="upload-section">
                        <div class="upload-header">
                            <h3 style="margin: 0; color: var(--primary);">Upload Tugas</h3>
                        </div>
                        
                        <?php if ($jurnal['deskripsi_tugas']): ?>
                            <div class="tugas-description">
                                <h4 style="margin: 0 0 0.5rem 0; color: var(--primary); font-size: 0.875rem;">Deskripsi Tugas:</h4>
                                <p style="margin: 0; font-size: 0.875rem; color: var(--dark);"><?php echo $jurnal['deskripsi_tugas']; ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div style="margin-bottom: 1rem;">
                            <?php if ($jurnal['sudah_kumpul'] > 0): ?>
                                <div class="status-badge status-success">
                                    <span>Tugas Sudah Dikumpulkan</span>
                                </div>
                            <?php else: ?>
                                <div class="status-badge status-warning">
                                    <span>Belum Mengumpulkan</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="jurnal_id" value="<?php echo $jurnal['id']; ?>">
                            
                            <div class="file-input-wrapper">
                                <input type="file" name="file_tugas" accept=".pdf,.mp4,.mp3" required>
                            </div>
                            
                            <div class="file-info">
                                <div>Format yang didukung: PDF, MP4, MP3</div>
                                <div>Maksimal ukuran: 10MB</div>
                            </div>
                            
                            <div style="margin-top: 1rem;">
                                <?php if ($jurnal['sudah_kumpul'] > 0): ?>
                                    <button type="submit" name="upload_tugas" class="btn btn-primary w-full">
                                        Update Tugas
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="upload_tugas" class="btn btn-primary w-full">
                                        Kumpulkan Tugas
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <p class="text-center" style="color: var(--secondary);">
                            <?php 
                                if($filter == 'belum') echo "Hebat! Tidak ada tunggakan tugas.";
                                elseif($filter == 'sudah') echo "Belum ada tugas yang dikumpulkan.";
                                else echo "Belum ada data jurnal pembelajaran";
                            ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fileInputs = document.querySelectorAll('input[type="file"]');
            
            fileInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const fileName = this.files[0] ? this.files[0].name : 'Tidak ada file dipilih';
                    const fileInfo = this.parentElement.nextElementSibling;
                    
                    if (fileInfo) {
                        const originalContent = fileInfo.innerHTML;
                        const baseContent = originalContent.includes('File terpilih:') ? 
                                          originalContent.substring(originalContent.indexOf('<div>Format')) : 
                                          originalContent;
                                          
                        fileInfo.innerHTML = `<div>File terpilih: <strong>${fileName}</strong></div>` + baseContent;
                    }
                });
            });
        });
    </script>
</body>
</html>