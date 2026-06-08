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
    $metode_bayar = $_POST['metode_bayar'];
    $tanggal      = date('Y-m-d');

    // 1. Ambil list barang belanjaan
    $items_to_buy = [];
    if ($_POST['is_direct_buy'] === '1') {
        $p_id = intval($_POST['product_id']);
        $p_qty = intval($_POST['qty']);
        
        $q_prod = "SELECT id, nama, harga FROM produk_sah WHERE id = ?";
        $st_prod = $koneksi->prepare($q_prod);
        $st_prod->bind_param("i", $p_id);
        $st_prod->execute();
        $prod_data = $st_prod->get_result()->fetch_assoc();
        $st_prod->close();
        
        if ($prod_data) {
            $items_to_buy[$p_id] = [
                'nama'  => $prod_data['nama'],
                'harga' => $prod_data['harga'],
                'qty'   => $p_qty
            ];
        }
    } else if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
        $items_to_buy = $_SESSION['cart'];
    }

    if (count($items_to_buy) == 0) {
        echo "<script>alert('Gagal memproses, tidak ada produk dipilih!'); window.location='keranjang.php';</script>";
        exit;
    }

    // Hitung total harga
    $total_pembayaran = 0;
    foreach ($items_to_buy as $item) {
        $harga = isset($item['harga']) ? $item['harga'] : (isset($item['HARGA']) ? $item['HARGA'] : 0);
        $qty   = isset($item['qty']) ? $item['qty'] : (isset($item['QTY']) ? $item['QTY'] : 1);
        $total_pembayaran += ($harga * $qty);
    }

    // 2. SIMPAN DATA KE TABEL UTAMA PESANAN_SAH (MySQL)
    $query_pesanan = "INSERT INTO pesanan_sah (user_id, tanggal, total, status) VALUES (?, ?, ?, 'Pending')";
    $stmt_pesanan = $koneksi->prepare($query_pesanan);
    $stmt_pesanan->bind_param("isd", $user_id, $tanggal, $total_pembayaran);
    
    if ($stmt_pesanan->execute()) {
        $new_id = $koneksi->insert_id; // Mendapatkan ID terakhir yang di-insert di MySQL
        $stmt_pesanan->close();

        // --- INPUT DATA LENGKAP PENGIRIMAN KE TABEL ORDERS_SAH ---
        $nama_penerima   = $_POST['nama'] ?? '';
        $alamat          = $_POST['alamat'] ?? '';
        $keterangan      = $_POST['keterangan'] ?? '';
        $telepon         = $_POST['telepon'] ?? '';
        $lokasi_koor     = $_POST['lokasi_koordinat'] ?? '';
        $tgl_antar       = $_POST['tgl_antar'] ?? '';
        $jam_antar       = $_POST['jam_antar'] ?? '';
        
        $query_admin_order = "INSERT INTO orders_sah (pesanan_id, user_id, nama_penerima, alamat, keterangan, telepon, metode_bayar, total, lokasi_koordinat, tgl_antar, jam_antar, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";
        
        $stmt_admin_order = $koneksi->prepare($query_admin_order);
        $stmt_admin_order->bind_param("iisssssdsss", $new_id, $user_id, $nama_penerima, $alamat, $keterangan, $telepon, $metode_bayar, $total_pembayaran, $lokasi_koor, $tgl_antar, $jam_antar);
        
        if (!$stmt_admin_order->execute()) {
            die("<h3>⚠️ Gagal Menyimpan ke ORDERS_SAH</h3><p>Pesan Error MySQL: <b>" . htmlspecialchars($koneksi->error) . "</b></p>");
        }
        $stmt_admin_order->close();

        // --- LOOPING ITEM UNTUK RINCIAN ---
        foreach ($items_to_buy as $p_id_loop => $item_loop) {
            $nama_p_loop  = isset($item_loop['nama']) ? $item_loop['nama'] : ($item_loop['NAMA'] ?? 'Buket Bunga');
            $harga_p_loop = isset($item_loop['harga']) ? $item_loop['harga'] : ($item_loop['HARGA'] ?? 0);
            $qty_p_loop   = isset($item_loop['qty']) ? $item_loop['qty'] : ($item_loop['QTY'] ?? 1);
            
            $query_items = "INSERT INTO order_items_sah (order_id, produk_id, nama_produk, harga, qty) VALUES (?, ?, ?, ?, ?)";
            $stmt_items = $koneksi->prepare($query_items);
            $stmt_items->bind_param("iisdi", $new_id, $p_id_loop, $nama_p_loop, $harga_p_loop, $qty_p_loop);
            $stmt_items->execute();
            $stmt_items->close();
        }

        // Hapus isi keranjang belanja setelah checkout
        if ($_POST['is_direct_buy'] !== '1') {
            unset($_SESSION['cart']);
        }
        
        if ($metode_bayar === 'QRIS') {
            header("Location: bayar_qris.php?invoice=" . $new_id . "&total=" . $total_pembayaran);
            exit;
        } else {
            echo "<script>alert('Pesanan COD Bloom Bouquet berhasil dibuat! Terimakasih 🌸'); window.location='index.php';</script>";
            exit;
        }
        
    } else {
        echo "Gagal menyimpan ke database MySQL (pesanan_sah): " . htmlspecialchars($koneksi->error);
        $stmt_pesanan->close();
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>