<?php
require_once '../config/database.php';

$action = $_GET['action'] ?? '';

function wajibAdmin() {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        kirimJson(["status" => "error", "message" => "Akses ditolak! Khusus Admin Koperasi."], 403);
    }
}

function prosesUploadGambarProduk($fileKey, $kodePrefix) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$fileKey];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (!in_array($ext, $allowed)) {
        kirimJson(["status" => "error", "message" => "Format gambar produk harus JPG, PNG, atau WEBP."]);
    }

    $uploadDir = dirname(__DIR__) . '/uploads/produk/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $namaFile = 'prod_' . preg_replace('/[^a-zA-Z0-9]/', '', $kodePrefix) . '_' . time() . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $namaFile)) {
        return 'uploads/produk/' . $namaFile;
    }

    kirimJson(["status" => "error", "message" => "Gagal menyimpan file gambar produk ke folder uploads/produk."]);
    return null;
}

if ($action === 'read_all') {
    $produk = $pdo->query("SELECT p.*, COALESCE(k.nama_kategori, 'Tanpa Kategori') AS nama_kategori FROM produk p LEFT JOIN kategori k ON p.kategori_id = k.id ORDER BY p.id DESC")->fetchAll();
    $kategori = $pdo->query("SELECT * FROM kategori ORDER BY id ASC")->fetchAll();
    kirimJson(["status" => "success", "produk" => $produk, "kategori" => $kategori]);
}
elseif ($action === 'create_kategori') {
    wajibAdmin();
    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $nama = bersihkanInput($input['nama_kategori'] ?? '');
    if (empty($nama)) {
        kirimJson(["status" => "error", "message" => "Nama kategori tidak boleh kosong."]);
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
        $stmt->execute([$nama]);
        kirimJson(["status" => "success", "message" => "Kategori \"$nama\" berhasil ditambahkan!"]);
    } catch (PDOException $e) {
        kirimJson(["status" => "error", "message" => "Nama kategori sudah ada."]);
    }
}
elseif ($action === 'delete_kategori') {
    wajibAdmin();
    $id = (int)($_GET['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            kirimJson(["status" => "error", "message" => "Kategori tidak ditemukan (mungkin sudah dihapus sebelumnya)."]);
        }
        kirimJson(["status" => "success", "message" => "Kategori berhasil dihapus."]);
    } catch (PDOException $e) {
        kirimJson(["status" => "error", "message" => "Kategori tidak dapat dihapus karena masih digunakan oleh produk."]);
    }
}
elseif ($action === 'create_produk') {
    wajibAdmin();
    $kode = bersihkanInput($_POST['kode_produk'] ?? '');
    $nama = bersihkanInput($_POST['nama_produk'] ?? '');
    $katId = (int)($_POST['kategori_id'] ?? 0);
    $desk = bersihkanInput($_POST['deskripsi'] ?? '');
    $harga = (int)($_POST['harga'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    $gambarPath = bersihkanInput($_POST['gambar_url'] ?? '');

    if (empty($kode) || empty($nama) || $katId <= 0 || $harga <= 0 || $stok < 0) {
        kirimJson(["status" => "error", "message" => "Lengkapi kode, nama, kategori, harga, dan stok produk dengan benar."]);
    }

    $uploaded = prosesUploadGambarProduk('gambar_file', $kode);
    if ($uploaded !== null) {
        $gambarPath = $uploaded;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO produk (kategori_id, kode_produk, nama_produk, deskripsi, harga, stok, gambar) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$katId, $kode, $nama, $desk, $harga, $stok, $gambarPath]);
        kirimJson(["status" => "success", "message" => "Produk berhasil ditambahkan!"]);
    } catch (PDOException $e) {
        kirimJson(["status" => "error", "message" => "Kode produk \"$kode\" sudah terdaftar."]);
    }
}
elseif ($action === 'update_produk') {
    wajibAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $namaBaru = bersihkanInput($_POST['nama_produk'] ?? '');
    $deskBaru = bersihkanInput($_POST['deskripsi'] ?? '');
    $hargaBaru = (int)($_POST['harga'] ?? 0);
    $stokBaru = (int)($_POST['stok'] ?? -1);
    $gambarUrl = bersihkanInput($_POST['gambar_url'] ?? '');

    if ($id <= 0 || empty($namaBaru) || $stokBaru < 0 || $hargaBaru <= 0) {
        kirimJson(["status" => "error", "message" => "Nama produk tidak boleh kosong, dan nilai stok (minimal 0) serta harga (lebih dari 0) harus valid."]);
    }

    $stmtOld = $pdo->prepare("SELECT kode_produk, gambar FROM produk WHERE id = ?");
    $stmtOld->execute([$id]);
    $produkLama = $stmtOld->fetch();

    if (!$produkLama) {
        kirimJson(["status" => "error", "message" => "Produk tidak ditemukan."]);
    }

    $gambarFinal = $produkLama['gambar'];
    $uploaded = prosesUploadGambarProduk('gambar_file', $produkLama['kode_produk']);

    if ($uploaded !== null) {
        $gambarFinal = $uploaded;
    } elseif ($gambarUrl !== '') {
        $gambarFinal = $gambarUrl;
    }

    $stmt = $pdo->prepare("UPDATE produk SET nama_produk = ?, deskripsi = ?, stok = ?, harga = ?, gambar = ? WHERE id = ?");
    $stmt->execute([$namaBaru, $deskBaru, $stokBaru, $hargaBaru, $gambarFinal, $id]);
    kirimJson(["status" => "success", "message" => "Data produk berhasil diperbarui!"]);
}
elseif ($action === 'update_stok') {
    wajibAdmin();
    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $id = (int)($input['id'] ?? 0);
    $stokBaru = (int)($input['stok'] ?? -1);
    $hargaBaru = (int)($input['harga'] ?? 0);

    if ($id <= 0 || $stokBaru < 0 || $hargaBaru <= 0) {
        kirimJson(["status" => "error", "message" => "Nilai stok (minimal 0) dan harga (lebih dari 0) harus valid."]);
    }

    $stmt = $pdo->prepare("UPDATE produk SET stok = ?, harga = ? WHERE id = ?");
    $stmt->execute([$stokBaru, $hargaBaru, $id]);
    kirimJson(["status" => "success", "message" => "Stok dan harga produk berhasil diperbarui!"]);
}
elseif ($action === 'delete_produk') {
    wajibAdmin();
    $id = (int)($_GET['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM produk WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            kirimJson(["status" => "error", "message" => "Produk tidak ditemukan (mungkin sudah dihapus sebelumnya)."]);
        }
        kirimJson(["status" => "success", "message" => "Produk berhasil dihapus."]);
    } catch (PDOException $e) {
        kirimJson(["status" => "error", "message" => "Produk tidak bisa dihapus karena sudah tercatat di transaksi."]);
    }
}
elseif ($action === 'bulk_import') {
    wajibAdmin();

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        kirimJson(["status" => "error", "message" => "File CSV wajib diunggah."]);
    }

    // Kumpulkan semua gambar yang diunggah, diindeks berdasarkan nama file asli
    $gambarMap = [];
    if (isset($_FILES['gambar_files']) && is_array($_FILES['gambar_files']['name'])) {
        foreach ($_FILES['gambar_files']['name'] as $i => $namaAsli) {
            if ($_FILES['gambar_files']['error'][$i] === UPLOAD_ERR_OK) {
                $gambarMap[$namaAsli] = $_FILES['gambar_files']['tmp_name'][$i];
            }
        }
    }
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $uploadDir = dirname(__DIR__) . '/uploads/produk/';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

    $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
    if ($handle === false) {
        kirimJson(["status" => "error", "message" => "Gagal membaca file CSV."]);
    }

    // Lewati baris header
    $header = fgetcsv($handle);
    $baris = 1;
    $berhasil = 0;
    $gagal = [];

    // Cache kategori: nama (lowercase) => id, supaya tidak query berulang & tidak duplikat
    $kategoriCache = [];
    foreach ($pdo->query("SELECT id, nama_kategori FROM kategori")->fetchAll() as $k) {
        $kategoriCache[strtolower($k['nama_kategori'])] = $k['id'];
    }

    while (($row = fgetcsv($handle)) !== false) {
        $baris++;
        if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) continue; // baris kosong dilewati

        $kode = bersihkanInput($row[0] ?? '');
        $nama = bersihkanInput($row[1] ?? '');
        $namaKategori = bersihkanInput($row[2] ?? '');
        $harga = (int)($row[3] ?? 0);
        $stok = (int)($row[4] ?? 0);
        $desk = bersihkanInput($row[5] ?? '');
        $fileGambar = trim($row[6] ?? '');

        if (empty($kode) || empty($nama) || empty($namaKategori) || $harga <= 0 || $stok < 0) {
            $gagal[] = "Baris $baris: data kode/nama/kategori/harga/stok tidak lengkap atau tidak valid.";
            continue;
        }

        // Cari atau otomatis buat kategori baru
        $katKey = strtolower($namaKategori);
        if (isset($kategoriCache[$katKey])) {
            $katId = $kategoriCache[$katKey];
        } else {
            try {
                $stmtKat = $pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
                $stmtKat->execute([$namaKategori]);
                $katId = $pdo->lastInsertId();
                $kategoriCache[$katKey] = $katId;
            } catch (PDOException $e) {
                $gagal[] = "Baris $baris: gagal membuat kategori \"$namaKategori\".";
                continue;
            }
        }

        // Cocokkan & pindahkan file gambar jika namanya ada di antara file yang diunggah
        $gambarPath = '';
        if ($fileGambar !== '' && isset($gambarMap[$fileGambar])) {
            $ext = strtolower(pathinfo($fileGambar, PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExt)) {
                $namaFileBaru = 'prod_' . preg_replace('/[^a-zA-Z0-9]/', '', $kode) . '_' . time() . mt_rand(100, 999) . '.' . $ext;
                if (copy($gambarMap[$fileGambar], $uploadDir . $namaFileBaru)) {
                    $gambarPath = 'uploads/produk/' . $namaFileBaru;
                }
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO produk (kategori_id, kode_produk, nama_produk, deskripsi, harga, stok, gambar) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$katId, $kode, $nama, $desk, $harga, $stok, $gambarPath]);
            $berhasil++;
        } catch (PDOException $e) {
            $gagal[] = "Baris $baris: kode produk \"$kode\" sudah terdaftar, dilewati.";
        }
    }
    fclose($handle);

    kirimJson([
        "status" => "success",
        "message" => "$berhasil produk berhasil diimpor." . (count($gagal) > 0 ? " " . count($gagal) . " baris gagal." : ""),
        "berhasil" => $berhasil,
        "gagal" => $gagal
    ]);
}
?>