<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['guru_id'])) {
    header('Location: guru/dashboard.php');
    exit;
}

if (isset($_SESSION['siswa_id'])) {
    header('Location: siswa/dashboard_siswa.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $user_type = $_POST['user_type'];
    
    if ($user_type == 'guru') {
        // Login sebagai guru
        $stmt = $pdo->prepare("SELECT * FROM guru WHERE username = ?");
        $stmt->execute([$username]);
        $guru = $stmt->fetch();
        
        if ($guru && password_verify($password, $guru['password'])) {
            $_SESSION['guru_id'] = $guru['id'];
            $_SESSION['guru_nama'] = $guru['nama'];
            $_SESSION['user_type'] = 'guru';
            header('Location: guru/dashboard.php');
            exit;
        } else {
            $error = "Username atau password guru salah!";
        }
    } else {
        // Login sebagai siswa
        $stmt = $pdo->prepare("SELECT s.*, k.nama as kelas_nama FROM siswa s LEFT JOIN kelas k ON s.kelas_id = k.id WHERE s.username = ?");
        $stmt->execute([$username]);
        $siswa = $stmt->fetch();
        
        if ($siswa && password_verify($password, $siswa['password'])) {
            $_SESSION['siswa_id'] = $siswa['id'];
            $_SESSION['siswa_nama'] = $siswa['nama'];
            $_SESSION['siswa_kelas'] = $siswa['kelas_nama'];
            $_SESSION['user_type'] = 'siswa';
            header('Location: siswa/dashboard_siswa.php');
            exit;
        } else {
            $error = "Username atau password siswa salah!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem LMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container" style="max-width: 400px; margin-top: 10vh;">
        <div class="card">
            <div class="card-header text-center">
                <h1 class="card-title">Sistem LMS</h1>
                <p class="card-subtitle">Login untuk melanjutkan</p>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="user_type" class="form-label">Login Sebagai</label>
                        <select id="user_type" name="user_type" class="form-control" required>
                            <option value="guru">Guru</option>
                            <option value="siswa">Siswa</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full">Login</button>
                </form>
                
                <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border);">
                    <p style="text-align: center; color: var(--secondary); font-size: 0.875rem;">
                        Demo Login:<br>
                        <strong>Guru:</strong> hafiz / hafiz<br>
                        <strong>Siswa:</strong> hafiz2 / hafiz <strong>(Create First In Page Guru)</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>