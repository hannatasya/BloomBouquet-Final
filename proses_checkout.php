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

    // Hitung total harga keseluruhan dengan toleransi huruf besar/kecil (NAMA/nama)
    $total_pembayaran = 0;
    foreach ($items_to_buy as $item) {
        $harga = isset($item['harga']) ? $item['harga'] : (isset($item['HARGA']) ? $item['HARGA'] : 0);
        $qty   = isset($item['qty']) ? $item['qty'] : (isset($item['QTY']) ? $item['QTY'] : 1);
        $total_pembayaran += ($harga * $qty);
    }

    // 2. SIMPAN DATA KE TABEL UTAMA PESANAN_SAH
    $query_pesanan = "INSERT INTO pesanan_sah (user_id, tanggal, total, status) 
                      VALUES (:user_id, TO_DATE(:tgl, 'YYYY-MM-DD'), :total, 'Pending')
                      RETURNING id INTO :inserted_id";
    
    $stmt_pesanan = oci_parse($koneksi, $query_pesanan);
    oci_bind_by_name($stmt_pesanan, ":user_id", $user_id);
    oci_bind_by_name($stmt_pesanan, ":tgl", $tanggal);
    oci_bind_by_name($stmt_pesanan, ":total", $total_pembayaran);
    
    $new_id = 0;
    oci_bind_by_name($stmt_pesanan, ":inserted_id", $new_id, -1, SQLT_INT);
    
    $execute = oci_execute($stmt_pesanan);

    if ($execute) {
        
        // --- INPUT DATA LENGKAP PENGIRIMAN KE TABEL ORDERS_SAH ---
        $nama_penerima   = $_POST['nama'] ?? '';
        $alamat          = $_POST['alamat'] ?? '';
        $keterangan      = $_POST['keterangan'] ?? ''; // <-- KODE BARU: MENANGKAP INPUT KETERANGAN
        $telepon         = $_POST['telepon'] ?? '';
        $lokasi_koor     = $_POST['lokasi_koordinat'] ?? '';
        $tgl_antar       = $_POST['tgl_antar'] ?? '';
        $jam_antar       = $_POST['jam_antar'] ?? '';
        
        // PERBAIKAN: Memasukkan kolom 'keterangan' ke dalam query insert
        $query_admin_order = "INSERT INTO orders_sah (pesanan_id, user_id, nama_penerima, alamat, keterangan, telepon, metode_bayar, total, lokasi_koordinat, tgl_antar, jam_antar, status) 
                              VALUES (:pes_id, :u_id, :nama, :alamat, :keterangan, :telp, :metode, :total, :koor, TO_DATE(:tgl_ant, 'YYYY-MM-DD'), :jam_ant, 'Pending')";
        
        $stmt_admin_order = oci_parse($koneksi, $query_admin_order);
        oci_bind_by_name($stmt_admin_order, ":pes_id", $new_id); // Diikat ke pesanan_id
        oci_bind_by_name($stmt_admin_order, ":u_id", $user_id);
        oci_bind_by_name($stmt_admin_order, ":nama", $nama_penerima);
        oci_bind_by_name($stmt_admin_order, ":alamat", $alamat);
        oci_bind_by_name($stmt_admin_order, ":keterangan", $keterangan); // <-- KODE BARU: MENGIKAT DATA KETERANGAN
        oci_bind_by_name($stmt_admin_order, ":telp", $telepon);
        oci_bind_by_name($stmt_admin_order, ":metode", $metode_bayar);
        oci_bind_by_name($stmt_admin_order, ":total", $total_pembayaran);
        oci_bind_by_name($stmt_admin_order, ":koor", $lokasi_koor);
        oci_bind_by_name($stmt_admin_order, ":tgl_ant", $tgl_antar);
        oci_bind_by_name($stmt_admin_order, ":jam_ant", $jam_antar);
        
        // JIKA EKSEKUSI ORDERS_SAH GAGAL, TAMPILKAN ERROR-NYA SEKARANG
        if (!oci_execute($stmt_admin_order)) {
            $err_order = oci_error($stmt_admin_order);
            die("<h3>⚠️ Gagal Menyimpan ke ORDERS_SAH</h3><p>Pesan Error Oracle: <b>" . htmlspecialchars($err_order['message']) . "</b></p><p>Periksa kembali nama kolom atau struktur tabel ORDERS_SAH di APEX kamu.</p>");
        }
        oci_free_statement($stmt_admin_order);

        // --- LOOPING ITEM UNTUK RINCIAN ---
        foreach ($items_to_buy as $p_id_loop => $item_loop) {
            $nama_p_loop  = isset($item_loop['nama']) ? $item_loop['nama'] : ($item_loop['NAMA'] ?? 'Buket Bunga');
            $harga_p_loop = isset($item_loop['harga']) ? $item_loop['harga'] : ($item_loop['HARGA'] ?? 0);
            $qty_p_loop   = isset($item_loop['qty']) ? $item_loop['qty'] : ($item_loop['QTY'] ?? 1);
            
            // Masukkan ke order_items_sah
            $query_items = "INSERT INTO order_items_sah (order_id, produk_id, nama_produk, harga, qty) 
                            VALUES (:ord_id, :prod_id, :nama_p, :harga_p, :qty_p)";
            $stmt_items = oci_parse($koneksi, $query_items);
            oci_bind_by_name($stmt_items, ":ord_id", $new_id);
            oci_bind_by_name($stmt_items, ":prod_id", $p_id_loop);
            oci_bind_by_name($stmt_items, ":nama_p", $nama_p_loop);
            oci_bind_by_name($stmt_items, ":harga_p", $harga_p_loop);
            oci_bind_by_name($stmt_items, ":qty_p", $qty_p_loop);
            oci_execute($stmt_items);
            oci_free_statement($stmt_items);
        }

        // Simpan semua data secara permanen di Oracle
        $stmt_commit = oci_parse($koneksi, "COMMIT");
        oci_execute($stmt_commit);
        oci_free_statement($stmt_commit);

        // Hapus isi keranjang belanja setelah checkout
        if ($_POST['is_direct_buy'] !== '1') {
            unset($_SESSION['cart']);
        }
        
        oci_free_statement($stmt_pesanan);
        
        if ($metode_bayar === 'QRIS') {
            header("Location: bayar_qris.php?invoice=" . $new_id . "&total=" . $total_pembayaran);
            exit;
        } else {
            echo "<script>alert('Pesanan COD Bloom Bouquet berhasil dibuat! Terimakasih 🌸'); window.location='index.php';</script>";
            exit;
        }
        
    } else {
        $e = oci_error($stmt_pesanan);
        echo "Gagal menyimpan ke database Oracle (pesanan_sah): " . htmlspecialchars($e['message']);
        oci_free_statement($stmt_pesanan);
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>