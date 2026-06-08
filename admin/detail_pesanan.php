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

// 1. QUERY AMBIL DATA INDUK PENGIRIMAN (ORDERS_SAH) - Termasuk kolom KETERANGAN yang baru dibuat
$q_order = "SELECT o.*, u.nama AS nama_user 
            FROM orders_sah o 
            LEFT JOIN users_sah u ON o.user_id = u.id 
            WHERE o.id = :id";

$st_order = oci_parse($koneksi, $q_order);
oci_bind_by_name($st_order, ":id", $order_id);
oci_execute($st_order);
$order = oci_fetch_array($st_order, OCI_ASSOC);

if (!$order) {
    echo "<script>alert('Data pesanan tidak ditemukan di database!'); window.location='pesanan.php';</script>";
    exit;
}
oci_free_statement($st_order);

// 2. QUERY AMBIL RINCIAN BARANG YANG DIBELI (ORDER_ITEMS_SAH)
$pesanan_id_relasi = $order['PESANAN_ID'] ?? $order['ID'];

$q_items = "SELECT * FROM order_items_sah WHERE order_id = :ord_id";
$st_items = oci_parse($koneksi, $q_items);
oci_bind_by_name($st_items, ":ord_id", $pesanan_id_relasi);
oci_execute($st_items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= $order['ID'] ?> - Bloom Bouquet</title>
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
                <div class="fw-bold text-secondary mt-1">ID ORDER: #<?= $order['ID'] ?></div>
            </div>
        </div>

        <hr style="border-top: 2px dashed #e3dad4;">

        <div class="row mt-4">
            <div class="col-md-6">
                <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-user me-2"></i>Data Pemesan & Penerima</h5>
                
                <div class="info-label">Akun Pelanggan:</div>
                <div class="info-value"><?= htmlspecialchars($order['NAMA_USER'] ?? 'Guest / Akun Terhapus') ?></div>

                <div class="info-label">Nama Penerima Paket:</div>
                <div class="info-value"><?= htmlspecialchars($order['NAMA_PENERIMA'] ?? '-') ?></div>

                <div class="info-label">No. Telepon / WhatsApp:</div>
                <div class="info-value"><?= htmlspecialchars($order['TELEPON'] ?? '-') ?></div>
            </div>
            
            <div class="col-md-6">
                <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-truck me-2"></i>Logistik & Pembayaran</h5>
                
                <div class="info-label">Metode Pembayaran Pilihan:</div>
                <div class="info-value"><span class="badge bg-info px-2 py-1 text-dark"><?= htmlspecialchars($order['METODE_BAYAR'] ?? '-') ?></span></div>

                <div class="info-label">Jadwal Rencana Antar:</div>
                <div class="info-value">
                    <i class="fa-regular fa-calendar me-1"></i> <?= htmlspecialchars($order['TGL_ANTAR'] ?? '-') ?> 
                    <i class="fa-regular fa-clock ms-2 me-1"></i> <?= htmlspecialchars($order['JAM_ANTAR'] ?? '-') ?>
                </div>

                <div class="info-label">Titik Koordinat Lokasi:</div>
                <div class="info-value"><?= htmlspecialchars($order['LOKASI_KOORDINAT'] ?? 'Tidak dilampirkan') ?></div>
            </div>

            <div class="col-md-6 mt-2">
                <div class="info-label">Alamat Lengkap Tujuan:</div>
                <div class="info-value p-3 bg-light rounded-3 fw-medium" style="border-left: 4px solid #bd6a42; min-height: 80px;">
                    <?php 
                    $alamat_teks = '';
                    if (is_object($order['ALAMAT'])) {
                        $alamat_teks = $order['ALAMAT']->read($order['ALAMAT']->size());
                    } else {
                        $alamat_teks = $order['ALAMAT'];
                    }
                    echo nl2br(htmlspecialchars($alamat_teks ?? '-')); 
                    ?>
                </div>
            </div>

            <div class="col-md-6 mt-2">
                <div class="info-label">Keterangan / Catatan Tambahan:</div>
                <div class="info-value p-3 bg-light rounded-3 fw-medium" style="border-left: 4px solid #ff6fa5; min-height: 80px; color: #554d46;">
                    <?= (!empty($order['KETERANGAN'])) ? nl2br(htmlspecialchars($order['KETERANGAN'])) : '<i>Tidak ada catatan tambahan dari pembeli.</i>'; ?>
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
                while ($item = oci_fetch_array($st_items, OCI_ASSOC)) {
                    $ada_item = true;
                    $harga = $item['HARGA'] ?? 0;
                    $qty = $item['QTY'] ?? 0;
                    $subtotal = $harga * $qty;
                    $total_hitung += $subtotal;
                ?>
                    <tr>
                        <td class="fw-semibold ps-3"><?= htmlspecialchars($item['NAMA_PRODUK'] ?? 'Buket Bunga') ?></td>
                        <td class="text-end">Rp <?= number_format($harga, 0, ',', '.') ?></td>
                        <td class="text-center fw-bold"><?= $qty ?>x</td>
                        <td class="text-end fw-bold text-dark pe-3">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                    </tr>
                <?php 
                } 
                oci_free_statement($st_items);

                if (!$ada_item) {
                    echo "<tr><td colspan='4' class='text-center py-4 text-muted small'>Rincian item produk tidak tercatat / langsung checkout manual.</td></tr>";
                    $total_hitung = $order['TOTAL'];
                }
                ?>
                <tr class="table-light fs-5">
                    <td colspan="3" class="text-end fw-bold py-3">Total Akhir Pembayaran:</td>
                    <td class="text-end fw-bold text-danger py-3 pe-3">Rp <?= number_format($order['TOTAL'] ?? $total_hitung, 0, ',', '.') ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>