<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Jaring pengaman terakhir: jika terjadi fatal error/exception yang tidak
// tertangkap di mana pun (mis. deadlock database, bentrokan akses bersamaan
// antara Admin & Siswa, dsb.), tanpa ini browser hanya menerima respons
// KOSONG (karena display_errors dimatikan), yang oleh app.js dibaca sebagai
// "Respons server tidak valid: ". Dengan jaring ini, kesalahan apa pun tetap
// dibalas sebagai JSON yang valid dan pesannya ikut ditampilkan agar mudah
// didiagnosis, bukan sekadar error kosong/membingungkan di sisi pengguna.
register_shutdown_function(function () {
    $err = error_get_last();
    $tipeFatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
    if ($err && in_array($err['type'], $tipeFatal, true)) {
        if (ob_get_length()) {
            ob_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            "status" => "error",
            "message" => "Terjadi kesalahan tak terduga di server: " . $err['message'] . " (file " . basename($err['file']) . " baris " . $err['line'] . ")"
        ]);
    }
});

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$dbname = "db_koperasi_simulasi";
$username = "root";
$password = "";

try {
    // Percobaan ulang koneksi: saat Laragon baru pertama kali diaktifkan, Apache
    // kadang sudah siap lebih dulu daripada MySQL selesai booting. Tanpa ini,
    // akses pertama ke halaman bisa gagal konek database padahal beberapa saat
    // kemudian (misal setelah menambah kategori) MySQL sudah siap dan berhasil.
    $percobaanMaks = 5;
    $pdo = null;
    for ($percobaan = 1; $percobaan <= $percobaanMaks; $percobaan++) {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
            break;
        } catch (PDOException $e) {
            if ($percobaan === $percobaanMaks) {
                throw $e;
            }
            usleep(400000); // tunggu 0.4 detik lalu coba lagi
        }
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $cekUser = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($cekUser == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (username, nama_tampilan, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', 'Admin Koperasi', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
        $stmt->execute(['siswa', 'Siswa Simulasi', password_hash('siswa123', PASSWORD_DEFAULT), 'siswa']);
    }

    // Jika tabel kategori kosong (produk bisa saja masih ada), isi ulang kategori dengan id yang sama seperti data awal.
    $cekKategori = $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();
    if ($cekKategori == 0) {
        $pdo->exec("INSERT IGNORE INTO kategori (id, nama_kategori) VALUES (1, 'Alat Tulis (ATK)'), (2, 'Konsumsi')");
    }

    // Jaga-jaga akun "hantu": kalau akun yang sedang login di suatu sesi ternyata
    // sudah dihapus oleh admin lain (lewat sesi/perangkat berbeda), sesi lama itu
    // seharusnya tidak lagi bisa dipakai. Dicek sekali di sini (dipakai bersama
    // oleh seluruh file di folder api/) supaya tidak perlu ditulis ulang di
    // setiap file, dan otomatis berlaku untuk admin maupun siswa.
    if (isset($_SESSION['user'])) {
        $cekSesiMasihAda = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ?");
        $cekSesiMasihAda->execute([$_SESSION['user']['id']]);
        if ($cekSesiMasihAda->fetchColumn() == 0) {
            session_destroy();
            kirimJson(["status" => "error", "message" => "Akun Anda sudah tidak terdaftar di sistem. Silakan login ulang."], 401);
        }
    }
} catch (PDOException $e) {
    kirimJson(["status" => "error", "message" => "Koneksi database gagal: " . $e->getMessage()], 500);
}

function bersihkanInput($data) {
    return htmlspecialchars(strip_tags(trim((string)$data)), ENT_QUOTES, 'UTF-8');
}

function kirimJson($data, $statusCode = 200) {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
?>