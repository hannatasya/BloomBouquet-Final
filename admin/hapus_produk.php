<?php
session_start();
include '../koneksi.php';

// Pastikan session admin ada
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Ambil ID produk yang akan dihapus dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // 1. AMBIL NAMA FILE GAMBAR TERLEBIH DAHULU
    $query_gambar = "SELECT gambar FROM produk_sah WHERE id = ?";
    $stmt_gambar = $koneksi->prepare($query_gambar);
    $stmt_gambar->bind_param("i", $id);
    $stmt_gambar->execute();
    $p = $stmt_gambar->get_result()->fetch_assoc();
    $stmt_gambar->close();
    
    if ($p) {
        $nama_gambar = $p['gambar'];
        $path_gambar = "../assets/img/" . $nama_gambar;
        
        // Hapus file gambar dari folder lokal jika file tersebut ada
        if (!empty($nama_gambar) && file_exists($path_gambar)) {
            unlink($path_gambar);
        }
    }

    // 2. PROSES HAPUS DATA PRODUK DARI DATABASE MYSQL
    $query_hapus = "DELETE FROM produk_sah WHERE id = ?";
    $stmt_hapus = $koneksi->prepare($query_hapus);
    $stmt_hapus->bind_param("i", $id);
    
    if ($stmt_hapus->execute()) {
        // Jika berhasil dihapus, redirect kembali ke halaman list produk admin
        echo "<script>alert('Produk berhasil dihapus!'); window.location='produk.php';</script>";
        exit;
    } else {
        // Jika gagal, tampilkan error MySQL
        echo "<script>alert('Gagal menghapus produk: " . addslashes($koneksi->error) . "'); window.location='produk.php';</script>";
        exit;
    }
    $stmt_hapus->close();
} else {
    // Jika ID tidak valid
    header("Location: produk.php");
    exit;
}
?>