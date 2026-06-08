<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Ambil ID pesanan dari URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    echo "<script>alert('ID Transaksi tidak valid!'); window.location='index.php';</script>";
    exit;
}

// 1. QUERY DATA PESANAN UTAMA
$q_order = "SELECT o.*, u.nama AS nama_user 
            FROM orders_sah o 
            LEFT JOIN users_sah u ON o.user_id = u.id 
            WHERE o.id = :id AND o.user_id = :u_id";

$st_order = oci_parse($koneksi, $q_order);
oci_bind_by_name($st_order, ":id", $order_id);
oci_bind_by_name($st_order, ":u_id", $_SESSION['user_id']);
oci_execute($st_order);
$order = oci_fetch_array($st_order, OCI_ASSOC);

if (!$order) {
    echo "<script>alert('Struk tidak ditemukan atau status belum tervalidasi!'); window.location='index.php';</script>";
    exit;
}
oci_free_statement($st_order);

// Keamanan Tambahan: Struk hanya bisa didownload jika admin sudah mengubah status ke 'Paid' atau 'Selesai'
$status_sekarang = strtoupper($order['STATUS'] ?? 'PENDING');
if ($status_sekarang !== 'PAID' && $status_sekarang !== 'SELESAI') {
    echo "<script>alert('Struk belum tersedia. Tunggu konfirmasi pembayaran (Paid) dari Admin.'); window.history.back();</script>";
    exit;
}

// 2. QUERY DAFTAR PRODUK YANG DIBELI
$pesanan_id_relasi = $order['PESANAN_ID'] ?? $order['ID'];
$q_items = "SELECT * FROM order_items_sah WHERE order_id = :ord_id";
$st_items = oci_parse($koneksi, $q_items);
oci_bind_by_name($st_items, ":ord_id", $pesanan_id_relasi);
oci_execute($st_items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Pembayaran #<?= $order['ID'] ?> - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .struk-box {
            max-width: 600px;
            margin: 30px auto;
            background: #fff;
            padding: 40px;
            border-radius: 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            position: relative;
            border: 2px solid #ff6fa5;
        }
        .nota-font {
            font-family: 'Courier Prime', monospace;
        }
        .brand-title {
            color: #ff4f8b;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .badge-lunas {
            border: 3px solid #198754;
            color: #198754;
            text-transform: uppercase;
            font-weight: 800;
            padding: 5px 15px;
            display: inline-block;
            transform: rotate(-5deg);
            font-size: 1.2rem;
            border-radius: 5px;
        }
        @media print {
            body { background-color: #fff; }
            .struk-box { box-shadow: none; margin: 0; max-width: 100%; border: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="container text-center my-4 no-print">
    <button onclick="window.print()" class="btn btn-danger rounded-pill px-4 shadow-sm">
        <i class="bi bi-printer"></i> Cetak / Simpan PDF Struk
    </button>
    <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Kembali ke Beranda</a>
</div>

<div class="struk-box">
    <div class="text-center mb-4">
        <h2 class="brand-title m-0">🌸 BLOOM BOUQUET 🌸</h2>
        <p class="text-muted small m-0">Toko Buket Bunga Cantik & Premium</p>
        <p class="text-muted small">Sumatera Utara, Indonesia</p>
        <hr style="border-top: 2px dashed #ff6fa5;">
    </div>

    <div class="position-absolute" style="top: 35px; right: 40px;">
        <div class="badge-lunas">LUNAS</div>
    </div>

    <div class="row small mb-4 nota-font">
        <div class="col-6">
            <div class="text-muted">ID ORDER :</div>
            <div class="fw-bold text-dark">#<?= $order['ID'] ?></div>
            <div class="text-muted mt-2">PELANGGAN :</div>
            <div class="fw-bold"><?= htmlspecialchars($order['NAMA_USER']) ?></div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted">METODE BAYAR :</div>
            <div class="fw-bold text-danger"><?= htmlspecialchars($order['METODE_BAYAR']) ?></div>
            <div class="text-muted mt-2">TGL AMBIL :</div>
            <div class="fw-bold"><?= htmlspecialchars($order['TGL_ANTAR']) ?> (<?= htmlspecialchars($order['JAM_ANTAR']) ?>)</div>
        </div>
    </div>

    <hr style="border-top: 1px dashed #ccc;">

    <div class="mb-4 small">
        <div class="text-muted fw-semibold mb-1">Detail Penerima paket:</div>
        <div class="fw-bold text-dark"><?= htmlspecialchars($order['NAMA_PENERIMA']) ?> (<?= htmlspecialchars($order['TELEPON']) ?>)</div>
        <div class="text-secondary bg-light p-2 mt-1 rounded" style="font-size: 0.85rem;">
        <?php 
        // Mengonversi data CLOB Oracle menjadi string biasa agar tidak memicu error
        $alamat_toko = is_object($order['ALAMAT']) ? $order['ALAMAT']->load() : $order['ALAMAT'];
        echo nl2br(htmlspecialchars($alamat_toko)); 
        ?>
    </div>
        <?php if(!empty($order['KETERANGAN'])): ?>
            <div class="text-muted fw-semibold mt-2 mb-1">Catatan Tambahan:</div>
            <div class="text-dark bg-light p-2 rounded small" style="border-left: 3px solid #ff6fa5;">
                "<?= htmlspecialchars($order['KETERANGAN']) ?>"
            </div>
        <?php endif; ?>
    </div>

    <hr style="border-top: 2px dashed #ff6fa5;">

    <h6 class="fw-bold text-secondary mb-3">Rincian Item Produk:</h6>
    <div class="table-responsive nota-font small">
        <table class="table table-borderless table-sm align-middle">
            <thead>
                <tr class="border-bottom text-muted">
                    <th>Nama Buket</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Harga</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php 
            $total_hitung = 0;
            $ada_item = false;
            while ($item = oci_fetch_array($st_items, OCI_ASSOC)) {
                $ada_item = true;
                $harga = $item['HARGA'] ?? 0;
                $qty = $item['QTY'] ?? 0;
                $subtotal = $harga * $qty;
                $total_hitung += $subtotal;
            ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($item['NAMA_PRODUK']) ?></td>
                    <td class="text-center"><?= $qty ?></td>
                    <td class="text-end">Rp<?= number_format($harga, 0, ',', '.') ?></td>
                    <td class="text-end fw-bold">Rp<?= number_format($subtotal, 0, ',', '.') ?></td>
                </tr>
            <?php 
            } 
            oci_free_statement($st_items);
            ?>
                <tr class="border-top fs-6">
                    <td colspan="3" class="text-end fw-bold pt-3 text-secondary">Total Bayar:</td>
                    <td class="text-end fw-bold pt-3 text-danger fs-5">Rp<?= number_format($order['TOTAL'], 0, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <hr style="border-top: 2px dashed #ff6fa5;" class="mt-4">
    
    <div class="text-center mt-3 text-muted small">
        <p class="m-0 fw-semibold">Terima kasih telah berbelanja di Bloom Bouquet!</p>
        <p class="m-0" style="font-size: 0.75rem;">Simpan struk ini sebagai bukti pembayaran sah.</p>
    </div>
</div>

<script>
    window.onload = function() {
        window.print();
    }
</script>

</body>
</html>