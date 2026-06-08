<?php
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include '../koneksi.php';

// Ambil ID pesanan dari URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    echo "<script>alert('ID Pesanan tidak valid!'); window.location='pesanan.php';</script>";
    exit;
}

// 1. QUERY AMBIL DATA INDUK PENGIRIMAN (orders_sah) - MySQL
$q_order = "SELECT o.*, u.nama AS nama_user 
            FROM orders_sah o 
            LEFT JOIN users_sah u ON o.user_id = u.id 
            WHERE o.id = ?";

$st_order = $koneksi->prepare($q_order);
$st_order->bind_param("i", $order_id);
$st_order->execute();
$order = $st_order->get_result()->fetch_assoc();
$st_order->close();

if (!$order) {
    echo "<script>alert('Data pesanan tidak ditemukan di database!'); window.location='pesanan.php';</script>";
    exit;
}

// 2. QUERY AMBIL RINCIAN BARANG YANG DIBELI (order_items_sah) - MySQL
$pesanan_id_relasi = $order['pesanan_id'] ?? $order['id'];

$q_items = "SELECT * FROM order_items_sah WHERE order_id = ?";
$st_items = $koneksi->prepare($q_items);
$st_items->bind_param("i", $pesanan_id_relasi);
$st_items->execute();
$result_items = $st_items->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= $order['id'] ?> - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #fcf8f5;
            padding: 40px 20px;
        }
        .detail-card {
            background: #fff;
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(165, 120, 100, 0.04);
            padding: 30px;
            max-width: 900px;
            margin: 0 auto;
        }
        .title-brand {
            color: #bd6a42;
            font-weight: 700;
        }
        .table-items thead {
            background-color: #2b2521;
            color: #fff;
        }
        .btn-back {
            background-color: #f3ece7;
            color: #6e6259;
            font-weight: 600;
            border-radius: 10px;
            border: none;
            transition: all 0.2s;
        }
        .btn-back:hover {
            background-color: #fff0eb;
            color: #ff6fa5;
        }
        .info-label {
            color: #8c8179;
            font-size: 0.9rem;
            margin-bottom: 2px;
        }
        .info-value {
            color: #2b2521;
            font-weight: 600;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="detail-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="pesanan.php" class="btn btn-back btn-sm mb-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </a>
                <h3 class="fw-bold m-0 text-dark">Rincian Nota Transaksi Pembelian</h3>
            </div>
            <div class="text-end">
                <span class="fs-4 title-brand"><i class="fa-solid fa-seedling"></i> Bloom Bouquet</span>
                <div class="fw-bold text-secondary mt-1">ID ORDER: #<?= $order['id'] ?></div>
            </div>
        </div>

        <hr style="border-top: 2px dashed #e3dad4;">

        <div class="row mt-4">
            <div class="col-md-6">
                <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-user me-2"></i>Data Pemesan & Penerima</h5>
                
                <div class="info-label">Akun Pelanggan:</div>
                <div class="info-value"><?= htmlspecialchars($order['nama_user'] ?? 'Guest / Akun Terhapus') ?></div>

                <div class="info-label">Nama Penerima Paket:</div>
                <div class="info-value"><?= htmlspecialchars($order['nama_penerima'] ?? '-') ?></div>

                <div class="info-label">No. Telepon / WhatsApp:</div>
                <div class="info-value"><?= htmlspecialchars($order['telepon'] ?? '-') ?></div>
            </div>
            
            <div class="col-md-6">
                <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-truck me-2"></i>Logistik & Pembayaran</h5>
                
                <div class="info-label">Metode Pembayaran Pilihan:</div>
                <div class="info-value"><span class="badge bg-info px-2 py-1 text-dark"><?= htmlspecialchars($order['metode_bayar'] ?? '-') ?></span></div>

                <div class="info-label">Jadwal Rencana Antar:</div>
                <div class="info-value">
                    <i class="fa-regular fa-calendar me-1"></i> <?= htmlspecialchars($order['tgl_antar'] ?? '-') ?> 
                    <i class="fa-regular fa-clock ms-2 me-1"></i> <?= htmlspecialchars($order['jam_antar'] ?? '-') ?>
                </div>

                <div class="info-label">Titik Koordinat Lokasi:</div>
                <div class="info-value"><?= htmlspecialchars($order['lokasi_koordinat'] ?? 'Tidak dilampirkan') ?></div>
            </div>

            <div class="col-md-6 mt-2">
                <div class="info-label">Alamat Lengkap Tujuan:</div>
                <div class="info-value p-3 bg-light rounded-3 fw-medium" style="border-left: 4px solid #bd6a42; min-height: 80px;">
                    <?php 
                    // Di MySQL, kolom alamat langsung berupa string biasa (tidak ada CLOB seperti Oracle)
                    echo nl2br(htmlspecialchars($order['alamat'] ?? '-')); 
                    ?>
                </div>
            </div>

            <div class="col-md-6 mt-2">
                <div class="info-label">Keterangan / Catatan Tambahan:</div>
                <div class="info-value p-3 bg-light rounded-3 fw-medium" style="border-left: 4px solid #ff6fa5; min-height: 80px; color: #554d46;">
                    <?= (!empty($order['keterangan'])) ? nl2br(htmlspecialchars($order['keterangan'])) : '<i>Tidak ada catatan tambahan dari pembeli.</i>'; ?>
                </div>
            </div>
        </div>

        <h5 class="fw-bold text-secondary mt-4 mb-3"><i class="fa-solid fa-basket-shopping me-2"></i>Daftar Buket Produk</h5>
        <div class="table-responsive rounded-3 overflow-hidden">
            <table class="table table-striped table-hover table-items align-middle">
                <thead>
                    <tr>
                        <th class="ps-3">Nama Produk Buket</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-center">Jumlah (Qty)</th>
                        <th class="text-end pe-3">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $total_hitung = 0;
                $ada_item = false;
                while ($item = $result_items->fetch_assoc()) {
                    $ada_item = true;
                    $harga = $item['harga'] ?? 0;
                    $qty = $item['qty'] ?? 0;
                    $subtotal = $harga * $qty;
                    $total_hitung += $subtotal;
                ?>
                    <tr>
                        <td class="fw-semibold ps-3"><?= htmlspecialchars($item['nama_produk'] ?? 'Buket Bunga') ?></td>
                        <td class="text-end">Rp <?= number_format($harga, 0, ',', '.') ?></td>
                        <td class="text-center fw-bold"><?= $qty ?>x</td>
                        <td class="text-end fw-bold text-dark pe-3">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                    </tr>
                <?php 
                } 
                $st_items->close();

                if (!$ada_item) {
                    echo "<tr><td colspan='4' class='text-center py-4 text-muted small'>Rincian item produk tidak tercatat / langsung checkout manual.</td></tr>";
                    $total_hitung = $order['total'];
                }
                ?>
                <tr class="table-light fs-5">
                    <td colspan="3" class="text-end fw-bold py-3">Total Akhir Pembayaran:</td>
                    <td class="text-end fw-bold text-danger py-3 pe-3">Rp <?= number_format($order['total'] ?? $total_hitung, 0, ',', '.') ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>