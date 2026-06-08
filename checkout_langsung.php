<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login sebelum checkout
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu untuk membeli produk!'); window.location='login.php';</script>";
    exit;
}

// Ambil ID produk dari URL
$id_produk = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_produk > 0) {
    // Cek apakah produknya beneran ada di database MySQL
    $query = "SELECT id FROM produk_sah WHERE id = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $id_produk);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $produk = $result->fetch_assoc();
    
    if ($produk) {
        // Jika produk valid, masukkan langsung ke dalam session keranjang belanja
        // Jika produk sudah ada di keranjang, jumlahnya (qty) ditambah 1
        if (isset($_SESSION['keranjang'][$id_produk])) {
            $_SESSION['keranjang'][$id_produk] += 1;
        } else {
            // Jika belum ada, set kuantitas awalnya = 1
            $_SESSION['keranjang'][$id_produk] = 1;
        }
        
        // Bersihkan statement MySQL
        $stmt->close();
        
        // LANGSUNG REDIRECT: Loncat langsung ke halaman checkout.php tanpa mampir keranjang lama
        header("Location: checkout.php");
        exit;
    } else {
        $stmt->close();
        echo "<script>alert('Produk tidak ditemukan!'); window.location='index.php';</script>";
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>