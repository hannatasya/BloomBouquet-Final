<?php
session_start();
include '../koneksi.php';

// Periksa session admin
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// --- LOGIKA HAPUS USER ---
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    
    // Validasi ID agar tidak error
    if (is_numeric($id_hapus)) {
        $query_del = "DELETE FROM users_sah WHERE id = :id";
        $stmt_del = oci_parse($koneksi, $query_del);
        oci_bind_by_name($stmt_del, ":id", $id_hapus);
        
        if (oci_execute($stmt_del)) {
            oci_commit($koneksi);
            echo "<script>alert('Akun berhasil dihapus!'); window.location='users.php';</script>";
        } else {
            echo "<script>alert('Gagal menghapus akun.'); window.location='users.php';</script>";
        }
        oci_free_statement($stmt_del);
    }
}

// FIX QUERY: Menggunakan NAMA sesuai struktur tabel users_sah di Oracle kamu
$query = "SELECT id, nama, email FROM users_sah ORDER BY id DESC";
$stmt = oci_parse($koneksi, $query);
oci_execute($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan - Bloom Bouquet</title>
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

        /* Sidebar Styling */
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

        /* Main Content Styling */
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

        /* Table Styling Modern */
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

        .avatar-sub {
            width: 35px;
            height: 35px;
            background-color: #fff0eb;
            color: #ff6fa5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: 600;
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
                <li><a href="produk.php"><i class="fa-solid fa-boxes-stacked"></i>Kelola Produk</a></li>
                <li><a href="pesanan.php"><i class="fa-solid fa-shopping-bag"></i>Pesanan Toko</a></li>
                <li><a href="users.php" class="active"><i class="fa-solid fa-users"></i>Daftar Pelanggan</a></li>
            </ul>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar Sistem
        </a>
    </div>

    <div class="main-content">
        <div class="content-card">
            <div>
                <h2 class="content-title m-0">Daftar Pelanggan Terdaftar 👥</h2>
                <p class="text-muted m-0 small mt-1">Berikut adalah daftar akun pembeli yang terdaftar di sistem database web kamu.</p>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th style="width: 50px;"></th>
                            <th>Nama Pelanggan</th>
                            <th>Alamat Email</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $ada_user = false;
                    while ($row = oci_fetch_array($stmt, OCI_ASSOC + OCI_RETURN_NULLS)) { 
                        $ada_user = true;
                        // Menggunakan key 'NAMA' sesuai dengan database Oracle
                        $nama_user = !empty($row['NAMA']) ? $row['NAMA'] : 'Tanpa Nama';
                        $initial = strtoupper(substr($nama_user, 0, 1));
                    ?>
                        <tr>
                            <td class="text-muted fw-bold">#<?= $row['ID'] ?></td>
                            <td>
                                <div class="avatar-sub"><?= $initial ?></div>
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars($nama_user) ?></td>
                            <td class="text-secondary"><?= htmlspecialchars($row['EMAIL'] ?? '') ?></td>
                            <td>
                                <a href="users.php?hapus=<?= $row['ID'] ?>" 
                                   class="btn btn-outline-danger btn-sm" 
                                   onclick="return confirm('Yakin ingin menghapus akun ini?');">
                                   <i class="fa-solid fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php 
                    } 

                    if (!$ada_user) {
                        echo "<tr><td colspan='5' class='text-center py-5 text-muted'>
                                <i class='fa-solid fa-users-slash d-block fs-2 mb-3 text-secondary'></i>
                                Belum ada pelanggan yang melakukan registrasi akun.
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