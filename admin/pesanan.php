<?php
// Pastikan session dimulai di paling atas halaman
session_start();

// Periksa apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Panggil file koneksi Oracle
include '../koneksi.php';

// --- LOGIKA UPDATE STATUS OLEH ADMIN ---
if (isset($_POST['update_status_submit'])) {
    $order_id = intval($_POST['order_id']);
    $status_baru = $_POST['status_pesanan']; // Pending, Paid, Selesai, Cancel

    // Memperbarui kolom STATUS yang baru kita tambahkan di tabel orders_sah
    $q_update = "UPDATE orders_sah SET status = :status WHERE id = :id";
    $st_update = oci_parse($koneksi, $q_update);
    oci_bind_by_name($st_update, ":status", $status_baru);
    oci_bind_by_name($st_update, ":id", $order_id);
    
    if(oci_execute($st_update)) {
        // Melakukan commit agar update tersimpan permanen di Oracle
        $st_commit = oci_parse($koneksi, "COMMIT");
        oci_execute($st_commit);
        oci_free_statement($st_commit);
    }
    oci_free_statement($st_update);
    
    header("Location: pesanan.php?msg=success");
    exit;
}
// --- AKHIR LOGIKA UPDATE STATUS ---

// QUERY FIX: Menyelaraskan fetch data berdasarkan ID asli kepemilikan orders_sah
$query = "SELECT o.id, o.nama_penerima, o.telepon, o.metode_bayar, o.total, o.status, u.nama AS nama_user 
          FROM orders_sah o 
          LEFT JOIN users_sah u ON o.user_id = u.id 
          ORDER BY o.id DESC";

$stmt = oci_parse($koneksi, $query);

if (!oci_execute($stmt)) {
    $e = oci_error($stmt);
    echo "<div class='alert alert-danger m-3'>";
    echo "<h5>⚠️ Terjadi Kesalahan Struktur Database Oracle</h5>";
    echo "<p>Pesan Error: <strong>" . htmlspecialchars($e['message']) . "</strong></p>";
    echo "<p><em>Solusi: Pastikan kolom ID, STATUS, dan TOTAL tersedia pada tabel ORDERS_SAH di skema APEX kamu.</em></p>";
    echo "</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Toko - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #fcf8f5;
            margin: 0;
            display: flex;
        }

        .sidebar {
            width: 260px;
            height: 100vh;
            background: #fff;
            position: fixed;
            top: 0;
            left: 0;
            box-shadow: 4px 0 20px rgba(165, 120, 100, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 30px 20px;
            z-index: 100;
        }

        .sidebar-brand {
            font-size: 1.4rem;
            font-weight: 700;
            color: #bd6a42;
            text-align: center;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }

        .sidebar-menu li {
            margin-bottom: 12px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            color: #6e6259;
            text-decoration: none;
            font-weight: 500;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: #fff0eb;
            color: #ff6fa5;
        }

        .sidebar-menu a i {
            font-size: 1.1rem;
            width: 20px;
        }

        .btn-logout {
            background: #fff1f1;
            color: #dc3545;
            border: none;
            padding: 12px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.3s;
        }
        .btn-logout:hover {
            background: #fde2e2;
            color: #dc3545;
        }

        .main-content {
            margin-left: 260px;
            padding: 40px;
            width: calc(100% - 260px);
            min-height: 100vh;
        }

        .content-card {
            background: #fff;
            border: none;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(165, 120, 100, 0.04);
        }

        .content-title {
            font-weight: 700;
            color: #38322e;
        }

        .table-responsive {
            border-radius: 15px;
            overflow: hidden;
            margin-top: 20px;
        }

        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table thead {
            background-color: #2b2521;
            color: #fff;
        }

        .table th {
            font-weight: 600;
            padding: 15px;
            border: none;
        }

        .table td {
            padding: 15px;
            color: #554d46;
            border-bottom: 1px solid #f3ece7;
        }

        .badge-pay {
            background-color: #e6f4ff;
            color: #007bff;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-detail {
            background-color: #fff0eb;
            color: #ff6fa5;
            border: none;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .btn-detail:hover {
            background-color: #ff6fa5;
            color: white;
        }

        .select-status {
            border-radius: 8px;
            padding: 4px 8px;
            border: 1px solid #bd6a42;
            font-size: 0.85rem;
            background-color: #fff;
        }
        .btn-save-status {
            background-color: #2b2521;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .btn-save-status:hover {
            background-color: #ff6fa5;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div>
            <div class="sidebar-brand">
                <i class="fa-solid fa-seedling"></i>
                <span>Bloom Bouquet</span>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fa-solid fa-chart-pie"></i>Dashboard</a></li>
                <li><a href="dashboard.php"><i class="fa-solid fa-boxes-stacked"></i>Kelola Produk</a></li>
                <li><a href="pesanan.php" class="active"><i class="fa-solid fa-shopping-bag"></i>Pesanan Toko</a></li>
                <li><a href="users.php"><i class="fa-solid fa-users"></i>Daftar Pelanggan</a></li>
            </ul>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar Sistem
        </a>
    </div>

    <div class="main-content">
        <div class="content-card">
            <div>
                <h2 class="content-title m-0">Daftar Pesanan Masuk 📥</h2>
                <p class="text-muted m-0 small mt-1">Pantau dan kelola seluruh transaksi pembelian buket bunga pelanggan.</p>
            </div>

            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
                <div class="alert alert-success mt-3 rounded-3 py-2 small">Status transaksi berhasil diperbarui!</div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID Order</th>
                            <th>Nama Pelanggan</th>
                            <th>Penerima / Kontak</th>
                            <th>Metode Bayar</th>
                            <th>Total Pembayaran</th>
                            <th>Status Pesanan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $ada_pesanan = false;
                    
                    while ($row = oci_fetch_array($stmt, OCI_ASSOC + OCI_RETURN_NULLS)) { 
                        $ada_pesanan = true;
                        $status_sekarang = $row['STATUS'] ?? 'Pending';
                    ?>
                        <tr>
                            <td class="fw-bold text-secondary">#<?= $row['ID'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($row['NAMA_USER'] ?? 'Guest') ?></td>
                            <td>
                                <div class="fw-medium"><?= htmlspecialchars($row['NAMA_PENERIMA']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($row['TELEPON']) ?></div>
                            </td>
                            <td>
                                <span class="badge-pay"><?= htmlspecialchars($row['METODE_BAYAR']) ?></span>
                            </td>
                            <td class="fw-bold text-danger">Rp <?= number_format($row['TOTAL'], 0, ',', '.') ?></td>
                            
                            <td>
                                <form method="POST" action="" class="d-flex gap-1 align-items-center">
                                    <input type="hidden" name="order_id" value="<?= $row['ID'] ?>">
                                    <select name="status_pesanan" class="select-status">
                                        <option value="Pending" <?= $status_sekarang == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Paid" <?= $status_sekarang == 'Paid' ? 'selected' : '' ?>>Paid</option>
                                        <option value="Selesai" <?= $status_sekarang == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        <option value="Cancel" <?= $status_sekarang == 'Cancel' ? 'selected' : '' ?>>Cancel</option>
                                    </select>
                                    <button type="submit" name="update_status_submit" class="btn-save-status">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                    </button>
                                </form>
                            </td>

                            <td class="text-center">
                                <a href="detail_pesanan.php?id=<?= $row['ID'] ?>" class="btn btn-detail btn-sm">
                                    <i class="fa-solid fa-eye me-1"></i>Detail
                                </a>
                            </td>
                        </tr>
                    <?php 
                    } 

                    if (!$ada_pesanan) {
                        echo "<tr><td colspan='7' class='text-center py-5 text-muted'>
                                <i class='fa-solid fa-receipt d-block fs-2 mb-3 text-secondary'></i>
                                Belum ada riwayat pesanan dari pelanggan di database Oracle-mu.
                              </td></tr>";
                    }

                    oci_free_statement($stmt);
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>