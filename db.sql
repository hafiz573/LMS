-- Buat database
CREATE DATABASE IF NOT EXISTS sistem_lms;
USE sistem_lms;

-- Tabel guru
CREATE TABLE guru (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Tabel kategori kelas
CREATE TABLE kategori_kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel kelas
CREATE TABLE kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT,
    nama VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_kelas(id)
);

-- Tabel siswa
CREATE TABLE siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    kelas_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id)
);

-- Tabel jurnal mengajar
CREATE TABLE jurnal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    pertemuan_ke INT NOT NULL,
    materi TEXT NOT NULL,
    metode TEXT,
    file_modul VARCHAR(255),
    deskripsi_tugas TEXT,
    guru_id INT,
    kelas_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES guru(id),
    FOREIGN KEY (kelas_id) REFERENCES kelas(id)
);

-- Tabel absensi
CREATE TABLE absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    pertemuan_ke INT NOT NULL,
    siswa_id INT,
    status ENUM('hadir', 'sakit', 'izin', 'alpa') NOT NULL,
    guru_id INT,
    kelas_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id),
    FOREIGN KEY (guru_id) REFERENCES guru(id),
    FOREIGN KEY (kelas_id) REFERENCES kelas(id)
);

-- Tabel untuk tugas siswa
CREATE TABLE tugas_siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jurnal_id INT,
    siswa_id INT,
    file_tugas VARCHAR(255),
    tanggal_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('dikumpulkan', 'dinilai') DEFAULT 'dikumpulkan',
    nilai DECIMAL(5,2),
    catatan_guru TEXT,
    FOREIGN KEY (jurnal_id) REFERENCES jurnal(id),
    FOREIGN KEY (siswa_id) REFERENCES siswa(id)
);

-- Guru Demo
INSERT INTO guru (nama, username, password) VALUES 
('Hafiz', 'hafiz', '$2y$10$ykDrv/b5UXm5TwPUHiwwJeL4a2g9CdbyQqMmXOHlpCWgLs04KdLNS'); -- password: hafiz

-- Buat index untuk performa
CREATE INDEX idx_jurnal_guru_id ON jurnal(guru_id);
CREATE INDEX idx_jurnal_kelas_id ON jurnal(kelas_id);
CREATE INDEX idx_absensi_siswa_id ON absensi(siswa_id);
CREATE INDEX idx_absensi_guru_id ON absensi(guru_id);
CREATE INDEX idx_absensi_kelas_id ON absensi(kelas_id);
CREATE INDEX idx_tugas_jurnal_id ON tugas_siswa(jurnal_id);
CREATE INDEX idx_tugas_siswa_id ON tugas_siswa(siswa_id);