<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['guru_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kategori'])) {
    $nama = $_POST['nama'];
    
    $stmt = $pdo->prepare("INSERT INTO kategori_kelas (nama) VALUES (?)");
    $stmt->execute([$nama]);
    header('Location: kelas.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kelas'])) {
    $kategori_id = $_POST['kategori_id'];
    $nama = $_POST['nama'];
    
    $stmt = $pdo->prepare("INSERT INTO kelas (kategori_id, nama) VALUES (?, ?)");
    $stmt->execute([$kategori_id, $nama]);
    header('Location: kelas.php');
    exit;
}

if (isset($_GET['hapus_kategori'])) {
    $id = $_GET['hapus_kategori'];
    $stmt = $pdo->prepare("DELETE FROM kategori_kelas WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: kelas.php');
    exit;
}

if (isset($_GET['hapus_kelas'])) {
    $id = $_GET['hapus_kelas'];
    $stmt = $pdo->prepare("DELETE FROM kelas WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: kelas.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM kategori_kelas ORDER BY nama");
$kategories = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT k.*, kk.nama as kategori_nama 
    FROM kelas k 
    LEFT JOIN kategori_kelas kk ON k.kategori_id = kk.id 
    ORDER BY kk.nama, k.nama
");
$kelas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kelas - Sistem LMS</title>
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
                <li><a href="siswa.php">Kelola Siswa</a></li>
                <li><a href="kelas.php" class="active">Kelola Kelas</a></li>
                <li><a href="tugas.php">Kelola Tugas</a></li>
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Kelola Kelas</h1>
                    <p class="card-subtitle">Tambah dan kelola kategori serta kelas</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Tambah Kategori</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="nama_kategori" class="form-label">Nama Kategori</label>
                                <input type="text" id="nama_kategori" name="nama" class="form-control" placeholder="Contoh: RPL, TKJ, dll" required>
                            </div>
                            <button type="submit" name="tambah_kategori" class="btn btn-primary">Tambah Kategori</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Tambah Kelas</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="kategori_id" class="form-label">Kategori</label>
                                <select id="kategori_id" name="kategori_id" class="form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($kategories as $kategori): ?>
                                        <option value="<?php echo $kategori['id']; ?>"><?php echo $kategori['nama']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="nama_kelas" class="form-label">Nama Kelas</label>
                                <input type="text" id="nama_kelas" name="nama" class="form-control" placeholder="Contoh: X RPL, XI TKJ, dll" required>
                            </div>
                            <button type="submit" name="tambah_kelas" class="btn btn-primary">Tambah Kelas</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="card-title">Daftar Kategori</h2>
                </div>
                <div class="card-body">
                    <?php if (count($kategories) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kategori</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($kategories as $kategori): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo $kategori['nama']; ?></td>
                                    <td class="actions">
                                        <a href="?hapus_kategori=<?php echo $kategori['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus kategori ini? Semua kelas dalam kategori ini juga akan dihapus.')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada data kategori</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Daftar Kelas</h2>
                </div>
                <div class="card-body">
                    <?php if (count($kelas) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kategori</th>
                                    <th>Nama Kelas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($kelas as $kelas_item): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo $kelas_item['kategori_nama']; ?></td>
                                    <td><?php echo $kelas_item['nama']; ?></td>
                                    <td class="actions">
                                        <a href="?hapus_kelas=<?php echo $kelas_item['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus kelas ini? Semua siswa dalam kelas ini juga akan dihapus.')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--secondary);">Belum ada data kelas</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>