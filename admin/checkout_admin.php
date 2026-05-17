<?php
session_start();
// Memanggil koneksi Oracle kamu yang berada di folder utama (mundur 1 folder memakai ../)
include '../koneksi.php'; 

// Jika session admin belum ada, kembalikan ke halaman login
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// FIX QUERY: Menggunakan sintaks Oracle & menyesuaikan relasi tabel (Huruf Besar)
// Pastikan nama kolom seperti ID, USER_ID, NAMA, QTY, HARGA, STATUS, TANGGAL sesuai dengan nama kolom di database Oracle-mu
$query = "SELECT p.id as pesanan_id, u.nama as user_nama, pr.nama as produk, k.qty, pr.harga, p.status, p.tanggal
          FROM pesanan p
          JOIN keranjang k ON p.user_id = k.user_id
          JOIN users_sah u ON p.user_id = u.id
          JOIN produk pr ON k.produk_id = pr.id
          ORDER BY p.tanggal DESC";

$pesanan = oci_parse($koneksi, $query);
oci_execute($pesanan);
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
                // Menggunakan oci_fetch_array dengan OCI_ASSOC (Key otomatis menjadi HURUF BESAR di Oracle)
                while($row = oci_fetch_array($pesanan, OCI_ASSOC)): 
                    $ada_data = true;
                    // Antisipasi jika nama kolom di Oracle menjadi huruf besar semua
                    $p_id      = $row['PESANAN_ID'] ?? $row['id'] ?? '-';
                    $u_nama    = $row['USER_NAMA'] ?? $row['user'] ?? '-';
                    $p_nama    = $row['PRODUK'] ?? '-';
                    $qty       = $row['QTY'] ?? 0;
                    $harga     = $row['HARGA'] ?? 0;
                    $status    = $row['STATUS'] ?? 'Pending';
                    $tanggal   = $row['TANGGAL'] ?? '-';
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
                        <p class="mt-2 mb-0">Belum ada riwayat pesanan dari pelanggan di database Oracle-mu.</p>
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php oci_free_statement($pesanan); ?>
</body>
</html>