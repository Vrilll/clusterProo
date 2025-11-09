-- Database: db_clusterPro
-- Created for ClusterPro - Sistem Klasterisasi Produk PT Adi Bakti

-- Create database
CREATE DATABASE IF NOT EXISTS db_clusterPro;
USE db_clusterPro;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: data_penjualan
CREATE TABLE IF NOT EXISTS data_penjualan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tanggal DATE NOT NULL,
    produk VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    total DECIMAL(12,2) GENERATED ALWAYS AS (quantity * harga) STORED,
    cluster_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tanggal (tanggal),
    INDEX idx_produk (produk),
    INDEX idx_cluster (cluster_id)
);

-- Table: hasil_clustering
CREATE TABLE IF NOT EXISTS hasil_clustering (
    id INT PRIMARY KEY AUTO_INCREMENT,
    jumlah_cluster INT NOT NULL,
    nilai_dbi DECIMAL(10,4) NOT NULL,
    tanggal_proses TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT,
    INDEX idx_tanggal (tanggal_proses)
);

-- Insert default user (admin:admin123)
INSERT INTO users (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE password = password;

-- Insert sample data
INSERT INTO data_penjualan (tanggal, produk, quantity, harga) VALUES 
('2024-01-15', 'Fine Sand', 500, 50000),
('2024-01-15', 'Coarse Sand', 300, 55000),
('2024-01-16', 'Fine Split', 400, 65000),
('2024-01-16', 'Coarse Split', 250, 70000),
('2024-01-17', 'Fine Sand', 600, 52000),
('2024-01-17', 'Coarse Sand', 350, 56000),
('2024-01-18', 'Fine Split', 450, 66000),
('2024-01-18', 'Coarse Split', 280, 71000),
('2024-01-19', 'Fine Sand', 550, 51000),
('2024-01-19', 'Coarse Sand', 320, 54000),
('2024-01-20', 'Fine Split', 380, 64000),
('2024-01-20', 'Coarse Split', 300, 69000),
('2024-01-21', 'Fine Sand', 650, 53000),
('2024-01-21', 'Coarse Sand', 400, 57000),
('2024-01-22', 'Fine Split', 420, 67000),
('2024-01-22', 'Coarse Split', 260, 68000),
('2024-01-23', 'Fine Sand', 580, 51500),
('2024-01-23', 'Coarse Sand', 330, 54500),
('2024-01-24', 'Fine Split', 460, 68000),
('2024-01-24', 'Coarse Split', 290, 72000);