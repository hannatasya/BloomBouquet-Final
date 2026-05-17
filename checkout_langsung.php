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
    // Cek apakah produknya beneran ada di database Oracle
    $query = "SELECT id FROM produk_sah WHERE id = :id";
    $stmt = oci_parse($koneksi, $query);
    oci_bind_by_name($stmt, ":id", $id_produk);
    oci_execute($stmt);
    
    $produk = oci_fetch_array($stmt, OCI_ASSOC);
    
    if ($produk) {
        // Jika produk valid, masukkan langsung ke dalam session keranjang belanja
        // Jika produk sudah ada di keranjang, jumlahnya (qty) ditambah 1
        if (isset($_SESSION['keranjang'][$id_produk])) {
            $_SESSION['keranjang'][$id_produk] += 1;
        } else {
            // Jika belum ada, set kuantitas awalnya = 1
            $_SESSION['keranjang'][$id_produk] = 1;
        }
        
        // Bersihkan statement Oracle
        oci_free_statement($stmt);
        
        // LANGSUNG REDIRECT: Loncat langsung ke halaman checkout.php tanpa mampir keranjang lama
        header("Location: checkout.php");
        exit;
    } else {
        oci_free_statement($stmt);
        echo "<script>alert('Produk tidak ditemukan!'); window.location='index.php';</script>";
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>