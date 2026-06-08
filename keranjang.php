<?php
session_start();
include 'koneksi.php';

// Cek login
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// 1. LOGIKA MENANGKAP DATA DARI DETAIL_PRODUK.PHP (POST)
if (isset($_POST['add_to_cart']) && isset($_POST['id_produk'])) {
    $product_id = $_POST['id_produk'];
    $nama = $_POST['nama'];
    $harga = $_POST['harga'];
    $qty = (int)$_POST['qty'];
    $gambar = $_POST['gambar'];

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$product_id] = [
            'nama' => $nama,
            'harga' => $harga,
            'qty' => $qty,
            'gambar' => $gambar
        ];
    }
    
    // Refresh ke halaman yang sama secara bersih (Mencegah resubmit form saat page di-refresh)
    header("Location: keranjang.php");
    exit;
}

// 2. LOGIKA PROSES TOMBOL + - DAN HAPUS LINK (GET)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_produk = $_GET['id'];
    $aksi = $_GET['action'];

    if (isset($_SESSION['cart'][$id_produk])) {
        if ($aksi == 'tambah') {
            $_SESSION['cart'][$id_produk]['qty'] += 1;
        } 
        elseif ($aksi == 'kurang') {
            $_SESSION['cart'][$id_produk]['qty'] -= 1;
            if ($_SESSION['cart'][$id_produk]['qty'] <= 0) {
                unset($_SESSION['cart'][$id_produk]);
            }
        } 
        elseif ($aksi == 'hapus') {
            unset($_SESSION['cart'][$id_produk]);
        }
        
        header("Location: keranjang.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fff5f8;
            color: #4a4a4a;
        }
        /* Kode baru untuk menonaktifkan sticky navbar */
        .navbar {
            position: static !important;
        }
        
        .main-title {
            color: #ff4f8b;
            font-weight: 700;
            margin-top: 40px;
            margin-bottom: 30px;
            font-size: 1.8rem;
            letter-spacing: 0.5px;
        }
        .cart-card {
            background: white;
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(255, 111, 165, 0.05);
            padding: 30px;
            margin-bottom: 30px;
        }
        .table-custom thead th {
            font-weight: 600;
            color: #ff6fa5;
            border-bottom: 2px solid #ffe3ec;
            padding-bottom: 15px;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 1px;
        }
        .table-custom tbody td {
            padding: 20px 0;
            vertical-align: middle;
            border-bottom: 1px solid #fff0f4;
        }
        .cart-prod-img {
            width: 85px;
            height: 85px;
            object-fit: cover;
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .cart-prod-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.05rem;
            margin-bottom: 2px;
        }
        .qty-input-group {
            max-width: 110px;
            background: #fff0f4;
            border-radius: 25px;
            padding: 3px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .qty-btn {
            background: white;
            border: none;
            width: 28px;
            height: 28px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ff4f8b;
            font-weight: bold;
            transition: 0.2s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .qty-btn:hover {
            background: #ff4f8b;
            color: white;
        }
        .qty-count {
            border: none;
            background: transparent;
            width: 35px;
            text-align: center;
            font-weight: 600;
            color: #4a4a4a;
            font-size: 0.95rem;
        }
        .qty-count:focus {
            outline: none;
        }
        .btn-delete {
            background: #fff0f4;
            color: #ff4f8b;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }
        .btn-delete:hover {
            background: #dc3545;
            color: white;
            transform: scale(1.05);
        }
        .total-box {
            border-top: 2px dashed #ffe3ec;
            padding-top: 25px;
            margin-top: 10px;
        }
        .total-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: #ff4f8b;
        }
        .btn-checkout {
            background: linear-gradient(135deg, #ff6fa5 0%, #ff4f8b 100%);
            color: white;
            border: none;
            border-radius: 30px;
            padding: 14px 40px;
            font-weight: 600;
            font-size: 1.05rem;
            box-shadow: 0 8px 20px rgba(255, 79, 139, 0.2);
            transition: all 0.3s ease;
            width: 100%;
        }
        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(255, 79, 139, 0.3);
            background: linear-gradient(135deg, #ff4f8b 0%, #e83e74 100%);
            color: white;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container" style="max-width: 900px;">
    <h2 class="main-title text-center">Keranjang Anda</h2>

    <div class="cart-card">
        <div class="table-responsive">
            <table class="table table-custom table-borderless m-0">
                <thead>
                    <tr>
                        <th style="width: 45%;">Produk</th>
                        <th class="text-center" style="width: 15%;">Harga</th>
                        <th class="text-center" style="width: 20%;">Jumlah</th>
                        <th class="text-end" style="width: 15%;">Subtotal</th>
                        <th class="text-center" style="width: 5%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total = 0;
                    if(isset($_SESSION['cart']) && !empty($_SESSION['cart'])):
                        foreach($_SESSION['cart'] as $id => $item): 
                            $nama_produk = $item['nama'] ?? 'Produk';
                            $harga_produk = $item['harga'] ?? 0;
                            $qty_produk = $item['qty'] ?? 1;
                            $gambar_produk = $item['gambar'] ?? '';

                            $subtotal = $harga_produk * $qty_produk;
                            $total += $subtotal;
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="assets/img/<?= htmlspecialchars($gambar_produk) ?>" alt="Produk" class="cart-prod-img" onerror="this.src='https://placehold.co/100x100?text=Bouquet';">
                                <div>
                                    <div class="cart-prod-name"><?= htmlspecialchars($nama_produk) ?></div>
                                    <small class="text-muted">Kategori Bouquet</small>
                                </div>
                            </div>
                        </td>
                        <td class="text-center fw-medium text-secondary">
                            Rp <?= number_format($harga_produk, 0, ',', '.') ?>
                        </td>
                        <td class="text-center">
                            <div class="qty-input-group mx-auto">
                                <a href="keranjang.php?action=kurang&id=<?= $id ?>" class="qty-btn text-decoration-none">-</a>
                                <input type="text" class="qty-count" value="<?= $qty_produk ?>" readonly>
                                <a href="keranjang.php?action=tambah&id=<?= $id ?>" class="qty-btn text-decoration-none">+</a>
                            </div>
                        </td>
                        <td class="text-end fw-bold text-dark">
                            Rp <?= number_format($subtotal, 0, ',', '.') ?>
                        </td>
                        <td class="text-center">
                            <a href="keranjang.php?action=hapus&id=<?= $id ?>" class="btn-delete" title="Hapus Item">
                                <i class="bi bi-trash3-fill"></i>
                            </a>
                        </td>
                    </tr>
                    <?php 
                        endforeach; 
                    else:
                    ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-cart-x d-block mb-2" style="font-size: 2.5rem; color: #ffb6d0;"></i>
                            Keranjang belanja Anda masih kosong.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total > 0): ?>
        <div class="total-box d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div>
                <span class="text-secondary fw-medium">Total Terhitung:</span>
                <div class="total-price">Rp <?= number_format($total, 0, ',', '.') ?></div>
            </div>
            <div style="min-width: 250px;">
                <a href="checkout.php" class="btn btn-checkout">
                    Lanjutkan ke Checkout <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>