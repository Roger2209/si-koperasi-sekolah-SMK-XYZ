<?php
require_once '../config/database.php';

$action = $_GET['action'] ?? '';

if (!isset($_SESSION['user'])) {
    kirimJson(["status" => "error", "message" => "Sesi login telah habis. Silakan login ulang."], 401);
}

// Catatan: pengecekan "akun sudah dihapus tapi sesi masih aktif" sudah
// ditangani langsung di config/database.php (berlaku untuk semua file api/),
// jadi tidak perlu diulang di sini.
$user = $_SESSION['user'];

if ($action === 'checkout') {
    if ($user['role'] !== 'siswa') {
        kirimJson(["status" => "error", "message" => "Hanya akun Siswa yang dapat melakukan pemesanan."]);
    }

    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $items = $input['items'] ?? [];
    $metode = bersihkanInput($input['metode_pembayaran'] ?? '');
    $metodeValid = ['Bayar Langsung', 'Transfer'];

    if (empty($items) || !in_array($metode, $metodeValid)) {
        kirimJson(["status" => "error", "message" => "Keranjang kosong atau metode pembayaran tidak valid."]);
    }

    try {
        $pdo->beginTransaction();
        $totalNominal = 0;
        $detailSiap = [];

        $stmtCek = $pdo->prepare("SELECT id, nama_produk, harga, stok FROM produk WHERE id = ? FOR UPDATE");
        foreach ($items as $item) {
            $prodId = (int)$item['id'];
            $qty = (int)$item['qty'];
            if ($qty <= 0) throw new Exception("Jumlah produk tidak valid.");

            $stmtCek->execute([$prodId]);
            $prodDb = $stmtCek->fetch();
            if (!$prodDb || $prodDb['stok'] < $qty) {
                throw new Exception("Stok tidak mencukupi untuk " . ($prodDb['nama_produk'] ?? 'produk'));
            }

            $subtotal = $prodDb['harga'] * $qty;
            $totalNominal += $subtotal;
            $detailSiap[] = [
                'produk_id' => $prodId,
                'qty' => $qty,
                'harga_satuan' => $prodDb['harga'],
                'subtotal' => $subtotal
            ];
        }

        $kodePesanan = "KOP-" . date("ymd") . "-" . rand(100, 999);
        $stmtOrder = $pdo->prepare("INSERT INTO pesanan (kode_pesanan, user_id, total_nominal, metode_pembayaran, status_pembayaran) VALUES (?, ?, ?, ?, 'Belum Konfirmasi')");
        $stmtOrder->execute([$kodePesanan, $user['id'], $totalNominal, $metode]);
        $pesananId = $pdo->lastInsertId();

        $stmtDet = $pdo->prepare("INSERT INTO detail_pesanan (pesanan_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmtStok = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");

        foreach ($detailSiap as $d) {
            $stmtDet->execute([$pesananId, $d['produk_id'], $d['qty'], $d['harga_satuan'], $d['subtotal']]);
            $stmtStok->execute([$d['qty'], $d['produk_id']]);
        }

        $pdo->commit();
        kirimJson([
            "status" => "success",
            "message" => "Checkout berhasil! Silakan lakukan pembayaran dan konfirmasi.",
            "pesanan" => [
                "id" => $pesananId,
                "kode_pesanan" => $kodePesanan,
                "total_nominal" => $totalNominal,
                "metode_pembayaran" => $metode,
                "status_pembayaran" => "Belum Konfirmasi"
            ]
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        kirimJson(["status" => "error", "message" => $e->getMessage()]);
    }
}
elseif ($action === 'konfirmasi_siswa') {
    $pesananId = (int)($_POST['pesanan_id'] ?? 0);
    $catatan = bersihkanInput($_POST['catatan'] ?? '');

    if ($pesananId <= 0) {
        kirimJson(["status" => "error", "message" => "ID Pesanan tidak ditemukan."]);
    }

    $stmt = $pdo->prepare("SELECT * FROM pesanan WHERE id = ? AND user_id = ?");
    $stmt->execute([$pesananId, $user['id']]);
    $order = $stmt->fetch();

    if (!$order) {
        kirimJson(["status" => "error", "message" => "Data pesanan tidak ditemukan."]);
    }

    $pathBukti = $order['bukti_transfer'];

    if ($order['metode_pembayaran'] === 'Transfer') {
        if (!isset($_FILES['bukti_transfer']) || $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_NO_FILE) {
            kirimJson(["status" => "error", "message" => "Untuk metode Transfer, wajib melampirkan screenshot bukti transfer!"]);
        }

        if ($_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK) {
            kirimJson(["status" => "error", "message" => "File gagal diunggah (Kode error PHP: " . $_FILES['bukti_transfer']['error'] . ")."]);
        }

        $file = $_FILES['bukti_transfer'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            kirimJson(["status" => "error", "message" => "Format gambar harus JPG, JPEG, PNG, atau WEBP."]);
        }

        $uploadDir = dirname(__DIR__) . '/uploads/bukti/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $namaFile = 'bukti_' . $order['kode_pesanan'] . '_' . time() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $namaFile)) {
            $pathBukti = 'uploads/bukti/' . $namaFile;
        } else {
            kirimJson(["status" => "error", "message" => "Gagal menyimpan gambar ke folder uploads/bukti."]);
        }
    }

    try {
        $upd = $pdo->prepare("UPDATE pesanan SET status_pembayaran = 'Menunggu ACC Admin', catatan_konfirmasi = ?, bukti_transfer = ? WHERE id = ?");
        $upd->execute([$catatan, $pathBukti, $pesananId]);
        kirimJson(["status" => "success", "message" => "Konfirmasi pembayaran berhasil dikirim! Menunggu ACC dari Admin."]);
    } catch (PDOException $e) {
        kirimJson(["status" => "error", "message" => "Gagal menyimpan konfirmasi pembayaran ke database: " . $e->getMessage()], 500);
    }
}
elseif ($action === 'batal_siswa') {
    if ($user['role'] !== 'siswa') {
        kirimJson(["status" => "error", "message" => "Akses ditolak! Khusus Siswa."], 403);
    }

    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $pesananId = (int)($input['pesanan_id'] ?? $_POST['pesanan_id'] ?? $_GET['id'] ?? 0);

    if ($pesananId <= 0) {
        kirimJson(["status" => "error", "message" => "ID pesanan tidak valid."]);
    }

    $pdo->beginTransaction();
    try {
        $stmtCek = $pdo->prepare("SELECT id, kode_pesanan, status_pembayaran FROM pesanan WHERE id = ? AND user_id = ? FOR UPDATE");
        $stmtCek->execute([$pesananId, $user['id']]);
        $pesanan = $stmtCek->fetch();

        if (!$pesanan) {
            throw new Exception("Pesanan tidak ditemukan.");
        }
        if ($pesanan['status_pembayaran'] !== 'Belum Konfirmasi') {
            throw new Exception("Pesanan yang sudah dikonfirmasi tidak dapat dibatalkan.");
        }

        // Kembalikan stok produk dari tabel detail_pesanan
        $stmtItems = $pdo->prepare("SELECT produk_id, qty FROM detail_pesanan WHERE pesanan_id = ?");
        $stmtItems->execute([$pesananId]);
        $items = $stmtItems->fetchAll();

        $stmtRestoreStok = $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?");
        foreach ($items as $it) {
            $stmtRestoreStok->execute([(int)$it['qty'], (int)$it['produk_id']]);
        }

        // Hapus rincian barang & data pesanan
        $pdo->prepare("DELETE FROM detail_pesanan WHERE pesanan_id = ?")->execute([$pesananId]);
        $pdo->prepare("DELETE FROM pesanan WHERE id = ?")->execute([$pesananId]);

        $pdo->commit();
        kirimJson(["status" => "success", "message" => "Pesanan {$pesanan['kode_pesanan']} berhasil dibatalkan dan stok produk telah dikembalikan."]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        kirimJson(["status" => "error", "message" => $e->getMessage()]);
    }
}

elseif ($action === 'acc_admin') {
    if ($user['role'] !== 'admin') {
        kirimJson(["status" => "error", "message" => "Khusus Admin."], 403);
    }

    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $pesananId = (int)($input['pesanan_id'] ?? 0);
    $keputusan = bersihkanInput($input['keputusan'] ?? '');

    if (!in_array($keputusan, ['Sudah Di-ACC', 'Ditolak'])) {
        kirimJson(["status" => "error", "message" => "Keputusan tidak valid."]);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT p.*, u.nama_tampilan FROM pesanan p JOIN users u ON p.user_id = u.id WHERE p.id = ? FOR UPDATE");
        $stmt->execute([$pesananId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new Exception("Pesanan tidak ditemukan.");
        }

        if ($keputusan === 'Sudah Di-ACC' && $order['status_pembayaran'] !== 'Menunggu ACC Admin') {
            throw new Exception("Tidak dapat di-ACC! Siswa belum mengirim konfirmasi pembayaran.");
        }
        if ($keputusan === 'Ditolak' && $order['status_pembayaran'] !== 'Menunggu ACC Admin') {
            throw new Exception("Pesanan ini sudah diproses sebelumnya (status saat ini: {$order['status_pembayaran']}), tidak dapat ditolak ulang.");
        }

        $stmtItems = $pdo->prepare("SELECT dp.produk_id, dp.qty, pr.nama_produk FROM detail_pesanan dp JOIN produk pr ON dp.produk_id = pr.id WHERE dp.pesanan_id = ?");
        $stmtItems->execute([$pesananId]);
        $itemList = $stmtItems->fetchAll();

        if ($keputusan === 'Sudah Di-ACC') {
            $ringkasanBarang = implode(', ', array_map(fn($i) => $i['nama_produk'] . ' (' . $i['qty'] . 'x)', $itemList));

            $stmtBuku = $pdo->prepare("INSERT INTO pembukuan (pesanan_id, kode_pesanan, nama_siswa, keterangan, metode_pembayaran, nominal_masuk, admin_acc) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtBuku->execute([
                $order['id'],
                $order['kode_pesanan'],
                $order['nama_tampilan'],
                $ringkasanBarang,
                $order['metode_pembayaran'],
                $order['total_nominal'],
                $user['nama_tampilan']
            ]);
        } elseif ($keputusan === 'Ditolak') {
            $updStok = $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?");
            foreach ($itemList as $it) {
                $updStok->execute([$it['qty'], $it['produk_id']]);
            }
        }

        $upd = $pdo->prepare("UPDATE pesanan SET status_pembayaran = ? WHERE id = ?");
        $upd->execute([$keputusan, $pesananId]);
        $pdo->commit();

        $msgExtra = $keputusan === 'Sudah Di-ACC' ? ' dan tercatat di Pembukuan!' : '.';
        kirimJson(["status" => "success", "message" => "Status pembayaran diubah menjadi: $keputusan$msgExtra"]);
    } catch (Exception $e) {
        $pdo->rollBack();
        kirimJson(["status" => "error", "message" => $e->getMessage()]);
    }
}
elseif ($action === 'list') {
    if ($user['role'] === 'admin') {
        $stmt = $pdo->query("SELECT p.*, u.nama_tampilan FROM pesanan p JOIN users u ON p.user_id = u.id ORDER BY p.id DESC");
        $orders = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT p.*, u.nama_tampilan FROM pesanan p JOIN users u ON p.user_id = u.id WHERE p.user_id = ? ORDER BY p.id DESC");
        $stmt->execute([$user['id']]);
        $orders = $stmt->fetchAll();
    }

    $stmtDet = $pdo->prepare("SELECT dp.*, pr.nama_produk FROM detail_pesanan dp JOIN produk pr ON dp.produk_id = pr.id WHERE dp.pesanan_id = ?");
    foreach ($orders as &$ord) {
        $stmtDet->execute([$ord['id']]);
        $ord['items'] = $stmtDet->fetchAll();
    }

    kirimJson(["status" => "success", "data" => $orders]);
}
?>