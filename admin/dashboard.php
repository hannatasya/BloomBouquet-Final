<?php
// Pastikan session dimulai di paling atas halaman
session_start();

// Periksa apakah admin sudah login, jika belum silakan tendang kembali ke halaman login
if (!isset($_SESSION['admin'])) {
    header("Location: login_admin.php");
    exit;
}

// Panggil file koneksi Oracle
include '../koneksi.php';

// 1. Tulis query SQL untuk mengambil data dari tabel produk_sah
$query = "SELECT * FROM produk_sah ORDER BY id DESC";
$stmt = oci_parse($koneksi, $query);
oci_execute($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Bloom Bouquet</title>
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

        /* Sidebar Styling (Sama dengan index.php) */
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
            background: #width;
            border: none;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(165, 120, 100, 0.04);
            background: #fff;
        }

        .content-title {
            font-weight: 700;
            color: #38322e;
        }

        /* Table Styling Modern */
        .table-responsive {
            border-radius: 15px;
            overflow: hidden;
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

        /* Button Styling Custom */
        .btn-add {
            background-color: #ff6fa5;
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 12px;
            transition: background 0.3s;
        }
        .btn-add:hover {
            background-color: #e65c94;
            color: white;
        }

        .btn-edit {
            background-color: #fff6eb;
            color: #ff9f43;
            border: none;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
        }
        .btn-edit:hover {
            background-color: #ffe8cc;
            color: #ff9f43;
        }

        .btn-delete {
            background-color: #fff1f1;
            color: #ea5455;
            border: none;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
        }
        .btn-delete:hover {
            background-color: #fde2e2;
            color: #ea5455;
        }

        /* Badge Kategori */
        .badge-kategori {
            background-color: #f0f4f8;
            color: #4a5568;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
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
                <li><a href="dashboard.php" class="active"><i class="fa-solid fa-boxes-stacked"></i>Kelola Produk</a></li>
                <li><a href="pesanan.php"><i class="fa-solid fa-shopping-bag"></i>Pesanan Toko</a></li>
                <li><a href="users.php"><i class="fa-solid fa-users"></i>Daftar Pelanggan</a></li>
            </ul>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar Sistem
        </a>
    </div>

    <div class="main-content">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="content-title m-0">Katalog Produk Bunga 💐</h2>
                    <p class="text-muted m-0 small mt-1">Kelola daftar buket dan bunga yang dijual di website-mu.</p>
                </div>
                <a href="tambah_produk.php" class="btn btn-add">
                    <i class="fa-solid fa-plus me-2"></i>Tambah Produk Baru
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nama Produk</th>
                            <th>Harga Satuan</th>
                            <th>Kategori</th>
                            <th class="text-center">Aksi Pilihan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $ada_data = false;
                    // 2. Looping data menggunakan fungsi Oracle oci_fetch_array
                    while ($p = oci_fetch_array($stmt, OCI_ASSOC + OCI_RETURN_NULLS)) { 
                        $ada_data = true;
                    ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($p['NAMA']) ?></td>
                            <td class="text-success fw-medium">Rp <?= number_format($p['HARGA'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge-kategori"><?= htmlspecialchars($p['KATEGORI'] ?? 'Umum') ?></span>
                            </td>
                            <td class="text-center">
                                <a href="edit_produk.php?id=<?= $p['ID'] ?>" class="btn btn-edit btn-sm me-1">
                                    <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                                </a>
                                <a href="hapus_produk.php?id=<?= $p['ID'] ?>" class="btn btn-delete btn-sm" onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                    <i class="fa-solid fa-trash me-1"></i>Hapus
                                </a>
                            </td>
                        </tr>
                    <?php 
                    } 
                    
                    // Tampilkan pesan kosong jika database memang belum diisi produk
                    if (!$ada_data) {
                        echo "<tr><td colspan='4' class='text-center py-5 text-muted'>
                                <i class='fa-solid fa-folder-open d-block fs-2 mb-3 text-secondary'></i>
                                Belum ada data produk di tabel Oracle-mu. Silakan klik tombol Tambah Produk Baru di atas!
                              </td></tr>";
                    }

                    // 3. Bebaskan statement setelah selesai digunakan
                    oci_free_statement($stmt);
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>