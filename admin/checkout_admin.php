<?php
session_start();
// Memanggil koneksi Oracle kamu yang berada di folder utama (mundur 1 folder memakai ../)
include '../koneksi.php'; 

// Jika session admin belum ada, kembalikan ke halaman login
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// FIX QUERY: Menggunakan sintaks MySQL
$query = "SELECT p.id as pesanan_id, u.nama as user_nama, pr.nama as produk, k.qty, pr.harga, p.status, p.tanggal
          FROM pesanan p
          JOIN keranjang k ON p.user_id = k.user_id
          JOIN users_sah u ON p.user_id = u.id
          JOIN produk pr ON k.produk_id = pr.id
          ORDER BY p.tanggal DESC";

$pesanan = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Detail Checkout - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body {
            background: #fff0f5; /* Menyesuaikan tema soft pink Bloom Bouquet */
            font-family: 'Poppins', sans-serif;
        }
        .card-table {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }
        h2 {
            color: #ff4f8b;
            font-weight: 600;
        }
        .table-thead {
            background-color: #ff4f8b;
            color: white;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="card-table">
        <h2 class="mb-4">🌸 Detail Pesanan Masuk Pelanggan</h2>
        
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle">
                <thead class="table-thead">
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Nama Pelanggan</th>
                        <th>Produk Bunga</th>
                        <th class="text-center">Qty</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                        <th class="text-center">Status</th>
                        <th>Tanggal Transaksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $ada_data = false;
                // Mengambil data dengan fetch_assoc dari MySQL
                while($row = $pesanan->fetch_assoc()): 
                    $ada_data = true;
                    $p_id      = $row['pesanan_id'] ?? $row['id'] ?? '-';
                    $u_nama    = $row['user_nama'] ?? $row['user'] ?? '-';
                    $p_nama    = $row['produk'] ?? '-';
                    $qty       = $row['qty'] ?? 0;
                    $harga     = $row['harga'] ?? 0;
                    $status    = $row['status'] ?? 'Pending';
                    $tanggal   = $row['tanggal'] ?? '-';
                    $subtotal  = $qty * $harga;
                ?>
                <tr>
                    <td><strong>#<?= $p_id ?></strong></td>
                    <td><?= htmlspecialchars($u_nama) ?></td>
                    <td>🌸 <?= htmlspecialchars($p_nama) ?></td>
                    <td class="text-center"><?= $qty ?>x</td>
                    <td>Rp <?= number_format($harga, 0, ',', '.') ?></td>
                    <td class="fw-bold text-success">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                    <td class="text-center">
                        <span class="badge <?= $status == 'Selesai' ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2 rounded-pill">
                            <?= htmlspecialchars($status) ?>
                        </span>
                    </td>
                    <td><small class="text-muted"><?= $tanggal ?></small></td>
                </tr>
                <?php endwhile; ?>

                <?php if (!$ada_data): ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-receipt" style="font-size: 2rem;"></i>
                        <p class="mt-2 mb-0">Belum ada riwayat pesanan dari pelanggan di database MySQL-mu.</p>
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


</body>
</html>