<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['guru_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM kelas ORDER BY nama");
$kelas = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_siswa'])) {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $kelas_id = $_POST['kelas_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO siswa (nama, username, password, kelas_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama, $username, $password, $kelas_id]);
        header('Location: siswa.php');
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Username sudah digunakan!";
        } else {
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

if (isset($_GET['hapus_siswa'])) {
    $id = $_GET['hapus_siswa'];
    $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: siswa.php');
    exit;
}

$stmt = $pdo->query("
    SELECT s.*, k.nama as kelas_nama 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    ORDER BY k.nama, s.nama
");
$siswas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Siswa - Sistem LMS</title>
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
                <li><a href="absensi.php">Absensi Siswa</a></li>
                <li><a href="siswa.php" class="active">Kelola Siswa</a></li>
                <li><a href="kelas.php">Kelola Kelas</a></li>
                <li><a href="tugas.php">Kelola Tugas</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Kelola Data Siswa</h1>
                    <p class="card-subtitle">Tambah, edit, dan hapus data siswa</p>
                </div>
            </div>
            
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="card-title">Tambah Siswa Baru</h2>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" style="max-width: 500px;">
                        <div class="form-group">
                            <label for="nama" class="form-label">Nama Lengkap Siswa</label>
                            <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama lengkap siswa" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" class="form-control" placeholder="Buat username untuk login siswa" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Buat password untuk login siswa" required>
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
                        
                        <button type="submit" name="tambah_siswa" class="btn btn-primary">Tambah Siswa</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Daftar Siswa</h2>
                </div>
                <div class="card-body">
                    <?php if (count($siswas) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th style="width: 80px;">No</th>
                                    <th>Nama Siswa</th>
                                    <th>Username</th>
                                    <th>Kelas</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($siswas as $siswa): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo $siswa['nama']; ?></td>
                                    <td><?php echo $siswa['username']; ?></td>
                                    <td><?php echo $siswa['kelas_nama'] ?: '-'; ?></td>
                                    <td class="actions">
                                        <a href="?hapus_siswa=<?php echo $siswa['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus siswa ini?')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada data siswa</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>