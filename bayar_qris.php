<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Tangkap data invoice dan total dari URL
$id_pesanan = isset($_GET['invoice']) ? htmlspecialchars($_GET['invoice']) : '00000';
$total_bayar = isset($_GET['total']) ? intval($_GET['total']) : 0;

// Format No. Invoice kustom biar mirip BB-00001 (Bloom Bouquet)
$no_invoice = "BB-" . str_pad($id_pesanan, 5, "0", STR_PAD_LEFT);

// Pengaturan nomor WhatsApp toko kamu
$nomor_wa_toko = "6281362086020"; 

// 🌸 TEMPLATE KATA-KATA WA BARU (Lebih Menarik & Profesional)
$pesan_wa = "Halo Admin Bloom Bouquet!\n\n"
          . "Saya telah melakukan pembayaran untuk pemesanan buket. Berikut adalah detail transaksi saya:\n\n"
          . "*No. Invoice :* " . $no_invoice . "\n"
          . "*Total Transfer :* Rp " . number_format($total_bayar, 0, ',', '.') . "\n\n"
          . "Terlampir bukti transfernya ya, Kak. Mohon untuk segera diproses dan dikonfirmasi. Terima kasih banyak! <3 ";

// Encode teks agar aman dibaca oleh URL browser
$link_wa = "https://wa.me/" . $nomor_wa_toko . "?text=" . urlencode($pesan_wa);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran QRIS - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff5f8; padding-top: 40px; padding-bottom: 60px; }
        .qris-card { background: white; border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(255, 111, 165, 0.1); padding: 35px; max-width: 500px; margin: 0 auto; text-align: center; }
        .invoice-title { color: #ff4f8b; font-weight: 700; margin-bottom: 5px; }
        .barcode-box { background: #f8f9fa; border: 2px dashed #ffaec9; border-radius: 15px; padding: 15px; margin: 25px auto; max-width: 280px; }
        .barcode-img { width: 100%; height: auto; border-radius: 8px; }
        .btn-wa { background: #25D366; color: white; border: none; border-radius: 30px; padding: 12px 25px; font-weight: 600; font-size: 1rem; width: 100%; box-shadow: 0 6px 15px rgba(37, 211, 102, 0.3); transition: all 0.2s; text-decoration: none; display: inline-block; }
        .btn-wa:hover { background: #20ba59; color: white; transform: translateY(-2px); }
        .btn-home { color: #6c757d; font-size: 0.9rem; text-decoration: none; display: inline-block; margin-top: 15px; }
    </style>
</head>
<body>

<div class="container">
    <div class="qris-card">
        <h3 class="invoice-title">Pembayaran QRIS</h3>
        <p class="text-muted small">Silakan scan kode QRIS di bawah ini untuk menyelesaikan pesanan</p>
        
        <hr style="border-top: 1px dashed #ffaec9;">
        
        <div class="text-start mb-3 bg-light p-3 rounded-3 fs-6">
            <div class="d-flex justify-content-between mb-1">
                <span class="text-secondary">No. Invoice:</span>
                <span class="fw-bold text-dark"><?= $no_invoice ?></span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-secondary">Total Tagihan:</span>
                <span class="fw-bold text-danger fs-5">Rp <?= number_format($total_bayar,0,',','.') ?></span>
            </div>
        </div>

        <div class="barcode-box">
            <img src="assets/img/qris_ku2.jpeg" class="barcode-img" alt="QRIS Bloom Bouquet">
            <div class="mt-2 fw-bold text-secondary text-center" style="font-size: 0.8rem; letter-spacing: 2px;">BARCODE QRIS</div>
        </div>

        <p class="text-muted small mb-4">Setelah berhasil transfer, klik tombol di bawah untuk kirim bukti ke admin via WhatsApp.</p>

        <a href="<?= $link_wa ?>" target="_blank" class="btn-wa">
            Konfirmasi Pembayaran via WhatsApp
        </a>

        <br>
        <a href="index.php" class="btn-home">Nanti Saja, Kembali ke Beranda</a>
    </div>
</div>

</body>
</html>