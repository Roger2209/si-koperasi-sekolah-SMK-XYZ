CREATE DATABASE IF NOT EXISTS db_koperasi_simulasi;
USE db_koperasi_simulasi;

-- 1. Tabel Pengguna (2 Role: admin & siswa)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_tampilan VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'siswa') NOT NULL DEFAULT 'siswa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Kategori Produk
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE
);

-- 3. Tabel Produk
CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    kode_produk VARCHAR(20) NOT NULL UNIQUE,
    nama_produk VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255) DEFAULT '',
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT
);

-- 4. Tabel Pesanan & Bukti Transfer
CREATE TABLE IF NOT EXISTS pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    total_nominal INT NOT NULL,
    metode_pembayaran ENUM('Bayar Langsung', 'Transfer') NOT NULL,
    status_pembayaran ENUM('Belum Konfirmasi', 'Menunggu ACC Admin', 'Sudah Di-ACC', 'Ditolak') NOT NULL DEFAULT 'Belum Konfirmasi',
    catatan_konfirmasi VARCHAR(255) DEFAULT '',
    bukti_transfer VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Tabel Detail Pesanan
CREATE TABLE IF NOT EXISTS detail_pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    produk_id INT NOT NULL,
    qty INT NOT NULL,
    harga_satuan INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE RESTRICT
);

-- 6. Tabel Pembukuan Keuangan Koperasi
CREATE TABLE IF NOT EXISTS pembukuan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_catat DATETIME DEFAULT CURRENT_TIMESTAMP,
    pesanan_id INT NOT NULL UNIQUE,
    kode_pesanan VARCHAR(30) NOT NULL,
    nama_siswa VARCHAR(100) NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    metode_pembayaran VARCHAR(50) NOT NULL,
    nominal_masuk INT NOT NULL,
    admin_acc VARCHAR(100) NOT NULL,
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
);

-- Data Awal Kategori & Produk Simulasi
-- ID kategori ditulis tetap dan memakai INSERT IGNORE agar file ini aman dijalankan ulang tanpa menghapus data.
INSERT IGNORE INTO kategori (id, nama_kategori) VALUES
(1, 'Alat Tulis (ATK)'),
(2, 'Konsumsi');

INSERT IGNORE INTO produk (kategori_id, kode_produk, nama_produk, deskripsi, harga, stok, gambar) VALUES
(1, 'ATK-01', 'Buku Tulis 40 Lembar', 'Buku tulis bergaris standar untuk catatan harian siswa.', 4000, 50, 'assets/img/buku_tulis.jpg'),
(1, 'ATK-02', 'Paket Pulpen & Pensil', 'Set alat tulis lengkap untuk kebutuhan ujian dan kelas.', 6500, 40, 'assets/img/paket_pulpen_pensil.jpg'),
(2, 'KNS-01', 'Roti Cokelat', 'Roti kemasan higienis untuk sarapan siswa.', 5000, 35, 'assets/img/roti_coklat.jpg'),
(2, 'KNS-02', 'Air Mineral 330ml', 'Air mineral botol kemasan praktis.', 3000, 60, 'assets/img/air_mineral.jpg');