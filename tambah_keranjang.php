<?php
session_start();
include 'koneksi.php';

// Mengambil data produk dari database MySQL
if (isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $qty = intval($_POST['qty'] ?? 1);

    $query = "SELECT id, nama, harga, gambar FROM produk_sah WHERE id = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['qty'] += $qty;
        } else {
            $_SESSION['cart'][$product_id] = [
                'nama'   => $product['nama'],
                'harga'  => $product['harga'],
                'qty'    => $qty,
                'gambar' => $product['gambar']
            ];
        }
        
        // Kembalikan ke index.php dengan status sukses
        header("Location: index.php?success=1");
        exit;
    } else {
        echo "<script>alert('Produk tidak ditemukan!'); window.location='index.php';</script>";
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>