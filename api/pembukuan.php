<?php
require_once '../config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    kirimJson(["status" => "error", "message" => "Akses ditolak! Khusus Admin."], 403);
}

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $catatan = $pdo->query("SELECT * FROM pembukuan ORDER BY tanggal_catat DESC")->fetchAll();

    $totalPemasukan = 0;
    $totalTunaiTU = 0;
    $totalTransfer = 0;

    foreach ($catatan as $c) {
        $nominal = (int)$c['nominal_masuk'];
        $totalPemasukan += $nominal;
        if ($c['metode_pembayaran'] === 'Bayar Langsung') {
            $totalTunaiTU += $nominal;
        } else {
            $totalTransfer += $nominal;
        }
    }

    kirimJson([
        "status" => "success",
        "ringkasan" => [
            "total_transaksi" => count($catatan),
            "total_pemasukan" => $totalPemasukan,
            "total_tunai_tu" => $totalTunaiTU,
            "total_transfer" => $totalTransfer
        ],
        "data" => $catatan
    ]);
}
?>