<?php
require_once '../config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    kirimJson(["status" => "error", "message" => "Akses ditolak! Khusus Admin."], 403);
}

$action = $_GET['action'] ?? 'list';
$input = json_decode(file_get_contents("php://input"), true) ?? [];
$currentAdminId = $_SESSION['user']['id'];

if ($action === 'list') {
    $users = $pdo->query("SELECT id, username, nama_tampilan, role, created_at FROM users ORDER BY id ASC")->fetchAll();
    kirimJson(["status" => "success", "data" => $users]);
}
elseif ($action === 'create') {
    $nama = bersihkanInput($input['nama_tampilan'] ?? '');
    $username = bersihkanInput($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $role = bersihkanInput($input['role'] ?? 'siswa');

    if (!in_array($role, ['admin', 'siswa'])) {
        $role = 'siswa';
    }

    if (strlen($username) < 4 || strlen($password) < 5 || empty($nama)) {
        kirimJson(["status" => "error", "message" => "Nama wajib diisi, username min. 4 karakter, dan password min. 5 karakter."]);
    }

    $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $cek->execute([$username]);
    if ($cek->fetch()) {
        kirimJson(["status" => "error", "message" => "Username \"$username\" sudah terdaftar."]);
    }

    $stmt = $pdo->prepare("INSERT INTO users (username, nama_tampilan, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $nama, password_hash($password, PASSWORD_DEFAULT), $role]);

    kirimJson(["status" => "success", "message" => "Akun pengguna baru berhasil ditambahkan!"]);
}
elseif ($action === 'change_role') {
    $userId = (int)($input['user_id'] ?? 0);
    $newRole = bersihkanInput($input['role'] ?? '');

    if ($userId === (int)$currentAdminId) {
        kirimJson(["status" => "error", "message" => "Anda tidak dapat mengubah role akun Anda sendiri yang sedang aktif."]);
    }

    if (!in_array($newRole, ['admin', 'siswa'])) {
        kirimJson(["status" => "error", "message" => "Role tidak valid."]);
    }

    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$newRole, $userId]);
    $labelRole = $newRole === 'admin' ? 'Admin' : 'Siswa';
    kirimJson(["status" => "success", "message" => "Role pengguna berhasil diubah menjadi $labelRole."]);
}
elseif ($action === 'delete') {
    $userId = (int)($_GET['id'] ?? 0);

    if ($userId === (int)$currentAdminId) {
        kirimJson(["status" => "error", "message" => "Anda tidak dapat menghapus akun Anda sendiri yang sedang login."]);
    }

    // Cegah hilangnya catatan Pembukuan: relasi users->pesanan->pembukuan memakai
    // ON DELETE CASCADE, jadi tanpa pengecekan ini menghapus akun siswa akan ikut
    // menghapus permanen seluruh riwayat transaksi yang sudah di-ACC & tercatat
    // di Pembukuan milik siswa tersebut (data keuangan koperasi jadi hilang).
    $cekBuku = $pdo->prepare("SELECT COUNT(*) FROM pembukuan b JOIN pesanan p ON b.pesanan_id = p.id WHERE p.user_id = ?");
    $cekBuku->execute([$userId]);
    if ($cekBuku->fetchColumn() > 0) {
        kirimJson(["status" => "error", "message" => "Akun tidak dapat dihapus karena sudah memiliki riwayat transaksi yang tercatat di Pembukuan."]);
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        if ($stmt->rowCount() === 0) {
            kirimJson(["status" => "error", "message" => "Akun tidak ditemukan (mungkin sudah dihapus sebelumnya)."]);
        }
        kirimJson(["status" => "success", "message" => "Akun pengguna berhasil dihapus."]);
    } catch (PDOException $e) {
        kirimJson(["status" => "error", "message" => "Gagal menghapus user karena masih memiliki data terkait."]);
    }
}
?>