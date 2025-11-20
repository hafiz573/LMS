<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['guru_id'])) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM kelas ORDER BY nama");
$kelas = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_jurnal'])) {
    $tanggal = $_POST['tanggal'];
    $pertemuan_ke = $_POST['pertemuan_ke'];
    $materi = $_POST['materi'];
    $metode = $_POST['metode'];
    $kelas_id = $_POST['kelas_id'];
    $deskripsi_tugas = $_POST['deskripsi_tugas'];
    
    $file_modul = null;
    
    try {
        if (isset($_FILES['file_modul']) && $_FILES['file_modul']['error'] === UPLOAD_ERR_OK) {
            $file_modul = uploadFile($_FILES['file_modul'], 'modul');
        }
        
        $stmt = $pdo->prepare("INSERT INTO jurnal (tanggal, pertemuan_ke, materi, metode, guru_id, kelas_id, file_modul, deskripsi_tugas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tanggal, $pertemuan_ke, $materi, $metode, $_SESSION['guru_id'], $kelas_id, $file_modul, $deskripsi_tugas]);
        header('Location: jurnal.php');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['hapus_jurnal'])) {
    $id = $_GET['hapus_jurnal'];
    
    $stmt = $pdo->prepare("SELECT file_modul FROM jurnal WHERE id = ?");
    $stmt->execute([$id]);
    $jurnal = $stmt->fetch();
    
    if ($jurnal && $jurnal['file_modul']) {
        $file_path = UPLOAD_PATH . $jurnal['file_modul'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM jurnal WHERE id = ? AND guru_id = ?");
    $stmt->execute([$id, $_SESSION['guru_id']]);
    header('Location: jurnal.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT j.*, k.nama as kelas_nama 
    FROM jurnal j 
    LEFT JOIN kelas k ON j.kelas_id = k.id 
    WHERE j.guru_id = ? 
    ORDER BY j.pertemuan_ke DESC
");
$stmt->execute([$_SESSION['guru_id']]);
$jurnals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Mengajar - Sistem LMS</title>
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
                <li><a href="jurnal.php" class="active">Jurnal Mengajar</a></li>
                <li><a href="absensi.php">Absensi Siswa</a></li>
                <li><a href="siswa.php">Kelola Siswa</a></li>
                <li><a href="kelas.php">Kelola Kelas</a></li>
                <li><a href="tugas.php">Kelola Tugas</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Jurnal Mengajar</h1>
                    <p class="card-subtitle">Catat kegiatan pembelajaran harian dan upload modul</p>
                </div>
            </div>
            
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="card-title">Tambah Jurnal Baru</h2>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div class="form-group">
                                <label for="tanggal" class="form-label">Tanggal</label>
                                <input type="date" id="tanggal" name="tanggal" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="pertemuan_ke" class="form-label">Pertemuan Ke</label>
                                <input type="number" id="pertemuan_ke" name="pertemuan_ke" class="form-control" min="1" required>
                            </div>
                            <div class="form-group">
                                <label for="kelas_id" class="form-label">Kelas</label>
                                <select id="kelas_id" name="kelas_id" class="form-control" required>
                                    <option value="">Pilih Kelas</option>
                                    <?php foreach ($kelas as $kelas_item): ?>
                                        <option value="<?php echo $kelas_item['id']; ?>"><?php echo $kelas_item['nama']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="materi" class="form-label">Materi Pembelajaran</label>
                            <textarea id="materi" name="materi" class="form-control" rows="3" placeholder="Deskripsikan materi yang diajarkan..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="metode" class="form-label">Metode Pembelajaran</label>
                            <input type="text" id="metode" name="metode" class="form-control" placeholder="Metode yang digunakan dalam pembelajaran">
                        </div>
                        
                        <div class="form-group">
                            <label for="file_modul" class="form-label">Upload Modul (PDF, MP4, MP3)</label>
                            <input type="file" id="file_modul" name="file_modul" class="form-control" accept=".pdf,.mp4,.mp3">
                            <small style="color: var(--secondary);">Maksimal 20MB, format PDF, MP4, MP3</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="deskripsi_tugas" class="form-label">Deskripsi Tugas (Opsional)</label>
                            <textarea id="deskripsi_tugas" name="deskripsi_tugas" class="form-control" rows="2" placeholder="Berikan deskripsi tugas untuk siswa..."></textarea>
                        </div>
                        
                        <button type="submit" name="tambah_jurnal" class="btn btn-primary">Simpan Jurnal</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Daftar Jurnal</h2>
                </div>
                <div class="card-body">
                    <?php if (count($jurnals) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Pertemuan</th>
                                    <th>Kelas</th>
                                    <th>Materi</th>
                                    <th>Modul</th>
                                    <th>Tugas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jurnals as $jurnal): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($jurnal['tanggal'])); ?></td>
                                    <td>Pertemuan <?php echo $jurnal['pertemuan_ke']; ?></td>
                                    <td><?php echo $jurnal['kelas_nama']; ?></td>
                                    <td><?php echo $jurnal['materi']; ?></td>
                                    <td>
                                        <?php if ($jurnal['file_modul']): ?>
                                            <a href="<?php echo getFileUrl($jurnal['file_modul'], 'modul'); ?>" download class="btn btn-primary btn-sm">Download</a>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($jurnal['deskripsi_tugas']): ?>
                                            <span class="badge badge-success">Ada</span>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <a href="?hapus_jurnal=<?php echo $jurnal['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus jurnal ini?')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada data jurnal</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>