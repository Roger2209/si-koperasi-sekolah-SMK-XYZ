<?php
require_once '../config/database.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents("php://input"), true) ?? [];

if ($action === 'login') {
    $username = bersihkanInput($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        kirimJson(["status" => "error", "message" => "Username dan password wajib diisi."]);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'nama_tampilan' => $user['nama_tampilan'],
            'role' => $user['role']
        ];
        kirimJson(["status" => "success", "message" => "Login berhasil!", "user" => $_SESSION['user']]);
    } else {
        kirimJson(["status" => "error", "message" => "Username atau password salah."]);
    }
} 
elseif ($action === 'register') {
    $nama = bersihkanInput($input['nama_tampilan'] ?? '');
    $username = bersihkanInput($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (strlen($username) < 4 || strlen($password) < 5 || empty($nama)) {
        kirimJson(["status" => "error", "message" => "Nama wajib diisi, username minimal 4 karakter, dan password minimal 5 karakter."]);
    }

    $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $cek->execute([$username]);
    if ($cek->fetch()) {
        kirimJson(["status" => "error", "message" => "Username sudah digunakan, silakan pilih username lain."]);
    }

    // Pendaftaran publik otomatis hanya sebagai 'siswa'
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, nama_tampilan, password, role) VALUES (?, ?, ?, 'siswa')");
    $stmt->execute([$username, $nama, $hash]);

    kirimJson(["status" => "success", "message" => "Pendaftaran berhasil! Silakan masuk menggunakan akun Siswa Anda."]);
}
elseif ($action === 'check') {
    kirimJson(["status" => "success", "user" => $_SESSION['user'] ?? null]);
} 
elseif ($action === 'logout') {
    session_destroy();
    kirimJson(["status" => "success", "message" => "Berhasil keluar."]);
}
?>