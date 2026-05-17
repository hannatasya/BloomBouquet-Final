<?php
session_start();
include '../koneksi.php';

// Pastikan session admin ada (sesuaikan dengan nama session login adminmu)
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Ambil ID produk yang akan dihapus dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // 1. AMBIL NAMA FILE GAMBAR TERLEBIH DAHULU (Agar bisa dihapus dari folder assets/img/)
    $query_gambar = "SELECT gambar FROM produk_sah WHERE id = :id";
    $stmt_gambar = oci_parse($koneksi, $query_gambar);
    oci_bind_by_name($stmt_gambar, ":id", $id);
    oci_execute($stmt_gambar);
    
    $p = oci_fetch_array($stmt_gambar, OCI_ASSOC);
    
    if ($p) {
        $nama_gambar = $p['GAMBAR'];
        $path_gambar = "../assets/img/" . $nama_gambar;
        
        // Hapus file gambar dari folder lokal jika file tersebut ada
        if (!empty($nama_gambar) && file_exists($path_gambar)) {
            unlink($path_gambar);
        }
    }
    oci_free_statement($stmt_gambar);

    // 2. PROSES HAPUS DATA PRODUK DARI DATABASE ORACLE
    $query_hapus = "DELETE FROM produk_sah WHERE id = :id";
    $stmt_hapus = oci_parse($koneksi, $query_hapus);
    oci_bind_by_name($stmt_hapus, ":id", $id);
    
    $execute = oci_execute($stmt_hapus);

    if ($execute) {
        // Jika berhasil dihapus, redirect kembali ke halaman list produk admin
        echo "<script>alert('Produk berhasil dihapus!'); window.location='produk.php';</script>";
        exit;
    } else {
        // Jika gagal, tampilkan error Oracle
        $e = oci_error($stmt_hapus);
        echo "<script>alert('Gagal menghapus produk: " . addslashes($e['message']) . "'); window.location='produk.php';</script>";
        exit;
    }
} else {
    // Jika ID tidak valid
    header("Location: produk.php");
    exit;
}
?>