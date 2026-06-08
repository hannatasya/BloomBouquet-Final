<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Tangkap id invoice dari parameter URL (contoh dari image_699843.png: invoice=41)
$invoice_id = isset($_GET['invoice']) ? intval($_GET['invoice']) : 0;
$total_bayar = isset($_GET['total']) ? intval($_GET['total']) : 0;

if ($invoice_id === 0) {
    header("Location: index.php");
    exit;
}

// --- KODE BARU: AMBIL STATUS TERBARU PESANAN DARI TABEL ORDERS_SAH ---
$query_status = "SELECT status FROM orders_sah WHERE id = ?";
$stmt_status = $koneksi->prepare($query_status);
$stmt_status->bind_param("i", $invoice_id);
$stmt_status->execute();
$result_status = $stmt_status->get_result();
$order_data = $result_status->fetch_assoc();
$stmt_status->close();

$status_sekarang = $order_data['status'] ?? 'Pending';
// --- AKHIR KODE BARU ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Diterima - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff5f8; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .success-card { background: white; border: none; border-radius: 24px; box-shadow: 0 10px 40px rgba(255, 111, 165, 0.1); padding: 40px; text-align: center; max-width: 500px; width: 100%; }
        .success-icon { font-size: 4.5rem; color: #2ec4b6; margin-bottom: 20px; display: inline-block; animation: bounce In 0.5s ease; }
        .invoice-badge { background: #fff0f5; color: #ff4f8b; font-weight: 600; padding: 6px 16px; border-radius: 30px; display: inline-block; margin-bottom: 20px; }
        .btn-download { background: linear-gradient(135deg, #ff6fa5 0%, #ff4f8b 100%); color: white; border: none; border-radius: 30px; padding: 12px 25px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 6px 15px rgba(255, 79, 139, 0.3); transition: all 0.2s; text-decoration: none; }
        .btn-download:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255, 79, 139, 0.4); }
        
        /* KODE BARU: Style untuk tombol download yang terkunci */
        .btn-download.disabled-lock { background: #ced4da !important; color: #6c757d !important; cursor: not-allowed; box-shadow: none; pointer-events: none; }
        
        .btn-home { background: transparent; color: #6c757d; border: 2px solid #e9ecef; border-radius: 30px; padding: 10px 25px; font-weight: 500; text-decoration: none; display: inline-block; margin-top: 10px; width: 100%; transition: all 0.2s; }
        .btn-home:hover { background: #f8f9fa; color: #495057; }
    </style>
</head>
<body>

<div class="success-card m-3">
    <div class="success-icon">
        <i class="bi bi-check-circle-fill"></i>
    </div>
    <h3 class="fw-bold text-dark mb-2">Pesanan Diterima!</h3>
    <p class="text-muted small mb-3">Terima kasih telah berbelanja di Bloom Bouquet. Pesanan Anda sedang kami proses.</p>
    
    <div class="invoice-badge fs-6">
        No. Invoice: BB-<?= str_pad($invoice_id, 5, '0', STR_PAD_LEFT) ?>
    </div>
    
    <div class="border-top border-bottom py-3 my-3 text-start">
        <div class="d-flex justify-content-between mb-2">
            <span class="text-secondary small">Status Pembayaran</span>
            <?php if(strtoupper($status_sekarang) == 'PAID' || strtoupper($status_sekarang) == 'SELESAI'): ?>
                <span class="badge bg-success rounded-pill px-2 py-1">Sukses (<?= $status_sekarang ?>)</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark rounded-pill px-2 py-1"><?= $status_sekarang ?></span>
            <?php endif; ?>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-secondary small">Total Transaksi</span>
            <span class="fw-bold text-danger">Rp <?= number_format($total_bayar, 0, ',', '.') ?></span>
        </div>
    </div>

    <!-- PENGGANTIAN LINK DI SINI: Diselaraskan menuju download_struk.php dengan parameter ?id= -->
    <?php if (strtoupper($status_sekarang) == 'PAID' || strtoupper($status_sekarang) == 'SELESAI'): ?>
        <a href="download_struk.php?id=<?= $invoice_id ?>" class="btn-download w-100 justify-content-center mb-2" target="_blank">
            <i class="bi bi-file-earmark-arrow-down-fill"></i> Unduh Struk Pembelian
        </a>
    <?php else: ?>
        <a href="#" class="btn-download disabled-lock w-100 justify-content-center mb-2">
            <i class="bi bi-lock-fill"></i> Struk Belum Tersedia (Menunggu Konfirmasi Admin)
        </a>
        <small class="text-muted d-block mb-3" style="font-size: 0.8rem;">
            *Struk belanja otomatis terbuka jika admin toko telah mengonfirmasi pembayaran Anda menjadi <strong>Paid</strong>.
        </small>
    <?php endif; ?>
    
    <a href="index.php" class="btn-home">Kembali ke Beranda</a>
</div>

<?php if (strtoupper($status_sekarang) == 'PAID' || strtoupper($status_sekarang) == 'SELESAI'): ?>
    <a href="download_struk.php?id=<?= $invoice_id ?>" class="btn-download w-100 justify-content-center mb-2" target="_blank">
        <i class="bi bi-file-earmark-arrow-down-fill"></i> Unduh Struk Pembelian
    </a>
<?php else: ?>
    <a href="#" class="btn-download disabled-lock w-100 justify-content-center mb-2">
        <i class="bi bi-lock-fill"></i> Struk Belum Tersedia
    </a>
    <small class="text-muted d-block mb-3" style="font-size: 0.8rem;">
        *Struk belanja otomatis terbuka jika pembayaran Anda telah dikonfirmasi oleh kurir/admin menjadi <strong>Paid</strong>.
    </small>
<?php endif; ?>

</body>
</html>