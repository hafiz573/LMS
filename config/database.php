<?php
$host = 'localhost';
$dbname = 'sistem_lms';
$username = 'root';
$password = '';

// Konfigurasi upload
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/LMS/uploads/');
define('TUGAS_PATH', $_SERVER['DOCUMENT_ROOT'] . '/LMS/tugas/');
define('UPLOAD_URL', '/LMS/uploads/');
define('TUGAS_URL', '/LMS/tugas/');

// Buat folder uploads dan tugas jika belum ada
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}
if (!file_exists(TUGAS_PATH)) {
    mkdir(TUGAS_PATH, 0777, true);
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Fungsi helper untuk upload file
function uploadFile($file, $type = 'modul') {
    $allowed_types = [];
    $max_size = 0;
    
    if ($type === 'modul') {
        $allowed_types = ['pdf', 'mp4', 'mp3'];
        $max_size = 20 * 1024 * 1024; // 20MB
        $upload_path = UPLOAD_PATH; // Guru -> folder uploads
    } elseif ($type === 'tugas') {
        $allowed_types = ['pdf', 'mp4', 'mp3'];
        $max_size = 10 * 1024 * 1024; // 10MB
        $upload_path = TUGAS_PATH; // Siswa -> folder tugas
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error dalam upload file: ' . $file['error']);
    }
    
    if ($file['size'] > $max_size) {
        throw new Exception('File terlalu besar. Maksimal ' . ($max_size / 1024 / 1024) . 'MB');
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, $allowed_types)) {
        throw new Exception('Tipe file tidak diizinkan. Hanya: ' . implode(', ', $allowed_types));
    }
    
    $filename = $type . '_' . time() . '_' . uniqid() . '.' . $file_extension;
    $destination = $upload_path . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Gagal menyimpan file');
    }
    
    return $filename;
}

// Fungsi untuk mendapatkan URL file berdasarkan tipe
function getFileUrl($filename, $type = 'modul') {
    if ($type === 'modul') {
        return UPLOAD_URL . $filename;
    } elseif ($type === 'tugas') {
        return TUGAS_URL . $filename;
    }
    return '';
}
?>