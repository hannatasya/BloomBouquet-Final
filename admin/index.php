<?php
// 1. Atur pengaman session cookie agar wajib hangus saat browser/tab ditutup
ini_set('session.cookie_lifetime', 0);
ini_set('session.cookie_path', '/');
ini_set('session.use_strict_mode', 1);

session_start();

// 2. PROTEKSI ANTI-CACHE AGRESIF: Memaksa browser mengecek ulang status login (tidak pakai memori cache)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Tanggal lampau agar cache langsung kedaluwarsa

// 3. Periksa session 'admin'
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// 4. Panggil file koneksi Oracle
include '../koneksi.php';

// --- PROSES HITUNG TOTAL DATA MENGGUNAKAN ORACLE (Tabel Berakhiran _sah) ---
$q_produk = oci_parse($koneksi, "SELECT COUNT(*) AS TOTAL FROM produk_sah");
oci_execute($q_produk);
$row_produk = oci_fetch_array($q_produk, OCI_ASSOC);
$total_produk = $row_produk['TOTAL'];
oci_free_statement($q_produk);

$q_pesanan = oci_parse($koneksi, "SELECT COUNT(*) AS TOTAL FROM pesanan_sah");
oci_execute($q_pesanan);
$row_pesanan = oci_fetch_array($q_pesanan, OCI_ASSOC);
$total_pesanan = $row_pesanan['TOTAL'];
oci_free_statement($q_pesanan);

$q_user = oci_parse($koneksi, "SELECT COUNT(*) AS TOTAL FROM users_sah");
oci_execute($q_user);
$row_user = oci_fetch_array($q_user, OCI_ASSOC);
$total_user = $row_user['TOTAL'];
oci_free_statement($q_user);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bloom Bouquet</title>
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

        .sidebar-brand i {
            color: #ff6fa5;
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

        .welcome-heading {
            font-weight: 700;
            color: #38322e;
            margin-bottom: 5px;
        }
        .welcome-sub {
            color: #8c7e74;
            font-size: 0.95rem;
            margin-bottom: 40px;
        }

        /* Premium Stat Cards */
        .stat-card {
            border: none;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(165, 120, 100, 0.04);
            position: relative;
            overflow: hidden;
            background: #fff;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(165, 120, 100, 0.08);
        }

        .stat-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: #a89a90;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2b2521;
            line-height: 1;
        }

        .stat-icon-box {
            position: absolute;
            right: 25px;
            bottom: 25px;
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        /* Palette Colors */
        .bg-icon-produk { background: #e8f9ed; color: #28a745; }
        .bg-icon-pesanan { background: #e6f4ff; color: #007bff; }
        .bg-icon-user { background: #fff0eb; color: #ff6fa5; }

        .btn-action {
            margin-top: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #ff6fa5;
            text-decoration: none;
            transition: color 0.2s;
        }
        .btn-action:hover {
            color: #bd6a42;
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
                <li><a href="index.php" class="active"><i class="fa-solid fa-chart-pie"></i>Dashboard</a></li>
                <li><a href="dashboard.php"><i class="fa-solid fa-boxes-stacked"></i>Kelola Produk</a></li>
                <li><a href="pesanan.php"><i class="fa-solid fa-shopping-bag"></i>Pesanan Toko</a></li>
                <li><a href="users.php"><i class="fa-solid fa-users"></i>Daftar Pelanggan</a></li>
            </ul>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar Sistem
        </a>
    </div>

    <div class="main-content">
        <div>
            <h1 class="welcome-heading">Selamat Datang di Pusat Pengelola 🌸</h1>
            <p class="welcome-sub">Berikut adalah ringkasan perkembangan tokomu hari ini.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-title">Total Produk Bunga</div>
                    <div class="stat-value"><?= $total_produk ?></div>
                    <div class="stat-icon-box bg-icon-produk">
                        <i class="fa-solid fa-spa"></i>
                    </div>
                    <a href="dashboard.php" class="btn-action">Kelola Katalog <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-title">Pesanan Masuk</div>
                    <div class="stat-value"><?= $total_pesanan ?></div>
                    <div class="stat-icon-box bg-icon-pesanan">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <a href="pesanan.php" class="btn-action">Lihat Invoice <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-title">Pelanggan Terdaftar</div>
                    <div class="stat-value"><?= $total_user ?></div>
                    <div class="stat-icon-box bg-icon-user">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <a href="users.php" class="btn-action">Detail Akun <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>