<?php
session_start();
include 'koneksi.php'; 

if (isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $qty = intval($_POST['qty'] ?? 1);

    // Mengambil data produk dari Oracle
    $query = "SELECT id, nama, harga, gambar FROM produk_sah WHERE id = :id";
    $stmt = oci_parse($koneksi, $query);
    oci_bind_by_name($stmt, ":id", $product_id);
    oci_execute($stmt);
    
    $product = oci_fetch_array($stmt, OCI_ASSOC);
    oci_free_statement($stmt);

    if ($product) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['qty'] += $qty;
        } else {
            $_SESSION['cart'][$product_id] = [
                'nama' => $product['NAMA'],
                'harga' => $product['HARGA'],
                'qty' => $qty,
                'gambar' => $product['GAMBAR']
            ];
        }
        
        // Kembalikan ke index.php dengan status sukses agar muncul alert hijau Bootstrap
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