<?php
session_start();
include 'koneksi.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Cek apakah tombol submit dari checkout benar-benar diklik
if (isset($_POST['btn_checkout_submit'])) {
    $user_id      = $_SESSION['user_id'];
    $metode_bayar = $_POST['metode_bayar']; // Mengambil pilihan QRIS atau COD
    $tanggal      = date('Y-m-d'); // Mengambil tanggal hari ini

    // 1. Ambil list barang belanjaan
    $items_to_buy = [];
    if ($_POST['is_direct_buy'] === '1') {
        $p_id = intval($_POST['product_id']);
        $p_qty = intval($_POST['qty']);
        
        $q_prod = "SELECT id, nama, harga FROM produk_sah WHERE id = :id";
        $st_prod = oci_parse($koneksi, $q_prod);
        oci_bind_by_name($st_prod, ":id", $p_id);
        oci_execute($st_prod);
        $prod_data = oci_fetch_array($st_prod, OCI_ASSOC);
        
        if ($prod_data) {
            $items_to_buy[$p_id] = [
                'nama'  => $prod_data['NAMA'],
                'harga' => $prod_data['HARGA'],
                'qty'   => $p_qty
            ];
        }
        oci_free_statement($st_prod);
    } else if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
        $items_to_buy = $_SESSION['cart'];
    }

    if (count($items_to_buy) == 0) {
        echo "<script>alert('Gagal memproses, tidak ada produk dipilih!'); window.location='keranjang.php';</script>";
        exit;
    }

    // Hitung total harga keseluruhan
    $total_pembayaran = 0;
    foreach ($items_to_buy as $item) {
        $total_pembayaran += ($item['harga'] * $item['qty']);
    }

    // 2. SIMPAN DATA SESUAI STRUKTUR TABEL ORACLE KAMU
    // Kita tambahkan clause RETURNING id INTO :inserted_id untuk mengambil ID otomatis dari Oracle
    $query_pesanan = "INSERT INTO pesanan_sah (user_id, tanggal, total, status) 
                      VALUES (:user_id, TO_DATE(:tgl, 'YYYY-MM-DD'), :total, 'Pending')
                      RETURNING id INTO :inserted_id";
    
    $stmt_pesanan = oci_parse($koneksi, $query_pesanan);
    
    // Bind parameter utama
    oci_bind_by_name($stmt_pesanan, ":user_id", $user_id);
    oci_bind_by_name($stmt_pesanan, ":tgl", $tanggal);
    oci_bind_by_name($stmt_pesanan, ":total", $total_pembayaran);
    
    // Bind khusus untuk menangkap ID yang baru saja digenerate oleh Oracle
    $new_id = 0;
    oci_bind_by_name($stmt_pesanan, ":inserted_id", $new_id, -1, SQLT_INT);
    
    $execute = oci_execute($stmt_pesanan);

    if ($execute) {
        // Jika sukses dan bukan beli langsung, bersihkan session keranjang
        if ($_POST['is_direct_buy'] !== '1') {
            unset($_SESSION['cart']);
        }
        
        oci_free_statement($stmt_pesanan);
        
        // JIKA MEMILIH QRIS: Arahkan ke halaman pembayaran QRIS membawa ID dan Total
        if ($metode_bayar === 'QRIS') {
            header("Location: bayar_qris.php?invoice=" . $new_id . "&total=" . $total_pembayaran);
            exit;
        } else {
            // JIKA COD: Langsung sukses seperti biasa
            echo "<script>alert('Pesanan COD Bloom Bouquet berhasil dibuat! Terimakasih 🌸'); window.location='index.php';</script>";
            exit;
        }
        
    } else {
        $e = oci_error($stmt_pesanan);
        echo "Gagal menyimpan ke database Oracle: " . htmlspecialchars($e['message']);
        oci_free_statement($stmt_pesanan);
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>