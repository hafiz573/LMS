<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['guru_id'])) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM kelas ORDER BY nama");
$kelas = $stmt->fetchAll();

$selected_kelas = $_GET['kelas'] ?? '';

if ($selected_kelas) {
    $stmt = $pdo->prepare("
        SELECT ts.*, s.nama as siswa_nama, j.materi, j.pertemuan_ke, j.tanggal
        FROM tugas_siswa ts
        JOIN siswa s ON ts.siswa_id = s.id
        JOIN jurnal j ON ts.jurnal_id = j.id
        WHERE s.kelas_id = ? AND j.guru_id = ?
        ORDER BY j.pertemuan_ke DESC, ts.tanggal_upload DESC
    ");
    $stmt->execute([$selected_kelas, $_SESSION['guru_id']]);
    $tugas_siswa = $stmt->fetchAll();
} else {
    $tugas_siswa = [];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_nilai'])) {
    $tugas_id = $_POST['tugas_id'];
    $nilai = $_POST['nilai'];
    $catatan_guru = $_POST['catatan_guru'];
    
    $stmt = $pdo->prepare("UPDATE tugas_siswa SET nilai = ?, catatan_guru = ?, status = 'dinilai' WHERE id = ?");
    $stmt->execute([$nilai, $catatan_guru, $tugas_id]);
    header('Location: tugas.php?kelas=' . $selected_kelas);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tugas - Sistem LMS</title>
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
                <li><a href="kelas.php">Kelola Kelas</a></li>
                <li><a href="tugas.php" class="active">Kelola Tugas</a></li>
                
            </ul>
        </div>
        
        <div class="content">
            <div class="card mb-6">
                <div class="card-header">
                    <h1 class="card-title">Kelola Tugas Siswa</h1>
                    <p class="card-subtitle">Lihat dan beri nilai tugas yang dikumpulkan siswa</p>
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
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Daftar Tugas Dikumpulkan</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($tugas_siswa) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Siswa</th>
                                        <th>Pertemuan</th>
                                        <th>Tanggal Kumpul</th>
                                        <th>File Tugas</th>
                                        <th>Nilai</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tugas_siswa as $tugas): ?>
                                    <tr>
                                        <td><?php echo $tugas['siswa_nama']; ?></td>
                                        <td>Pert. <?php echo $tugas['pertemuan_ke']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($tugas['tanggal_upload'])); ?></td>
                                        <td>
                                            <a href="<?php echo getFileUrl($tugas['file_tugas'], 'tugas'); ?>" download class="btn btn-primary btn-sm">Download</a>
                                        </td>
                                        <td>
                                            <?php if ($tugas['nilai']): ?>
                                                <strong><?php echo $tugas['nilai']; ?></strong>
                                            <?php else: ?>
                                                <span style="color: var(--secondary);">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $tugas['status'] == 'dinilai' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($tugas['status']); ?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <button onclick="openModal(<?php echo $tugas['id']; ?>, <?php echo $tugas['nilai'] ?: 'null'; ?>, '<?php echo $tugas['catatan_guru'] ?: ''; ?>')" class="btn btn-primary btn-sm">Beri Nilai</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--secondary);">Belum ada tugas yang dikumpulkan untuk kelas ini</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <p class="text-center" style="color: var(--secondary);">Silakan pilih kelas terlebih dahulu</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="modalNilai" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: white; padding: 2rem; border-radius: 0.5rem; width: 400px;">
            <h3 style="margin-bottom: 1rem;">Beri Nilai Tugas</h3>
            <form method="POST" id="formNilai">
                <input type="hidden" name="tugas_id" id="modalTugasId">
                <div class="form-group">
                    <label for="modalNilaiInput" class="form-label">Nilai (0-100)</label>
                    <input type="number" id="modalNilaiInput" name="nilai" class="form-control" min="0" max="100" step="0.1" required>
                </div>
                <div class="form-group">
                    <label for="modalCatatan" class="form-label">Catatan Guru</label>
                    <textarea id="modalCatatan" name="catatan_guru" class="form-control" rows="3" placeholder="Berikan catatan untuk siswa..."></textarea>
                </div>
                <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                    <button type="button" onclick="closeModal()" class="btn btn-outline">Batal</button>
                    <button type="submit" name="update_nilai" class="btn btn-primary">Simpan Nilai</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(tugasId, nilai, catatan) {
            document.getElementById('modalTugasId').value = tugasId;
            document.getElementById('modalNilaiInput').value = nilai || '';
            document.getElementById('modalCatatan').value = catatan || '';
            document.getElementById('modalNilai').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('modalNilai').style.display = 'none';
        }

        document.getElementById('modalNilai').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>