<?php
session_start();
include 'koneksi.php'; 

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$items_to_buy = [];
$is_direct_buy = false;

// Tentukan data barang yang mau dibeli
if (isset($_POST['buy_now_submit']) || isset($_GET['direct_buy'])) {
    $is_direct_buy = true;
    $p_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : intval($_GET['product_id'] ?? 0);
    $p_qty = isset($_POST['qty']) ? intval($_POST['qty']) : intval($_GET['qty'] ?? 1);
    
    $q_prod = "SELECT id, nama, harga, gambar FROM produk_sah WHERE id = :id";
    $st_prod = oci_parse($koneksi, $q_prod);
    oci_bind_by_name($st_prod, ":id", $p_id);
    oci_execute($st_prod);
    $prod_data = oci_fetch_array($st_prod, OCI_ASSOC);
    
    if ($prod_data) {
        $items_to_buy[$p_id] = [
            'nama'  => $prod_data['NAMA'],
            'harga' => $prod_data['HARGA'],
            'qty'   => $p_qty,
            'gambar'=> $prod_data['GAMBAR']
        ];
    }
    oci_free_statement($st_prod);
} 
else if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
    $items_to_buy = $_SESSION['cart'];
} 
else {
    header("Location: keranjang.php");
    exit;
}

$user_query = "SELECT * FROM users_sah WHERE id = :user_id_prm"; 
$stmt_user = oci_parse($koneksi, $user_query);
oci_bind_by_name($stmt_user, ":user_id_prm", $user_id);
oci_execute($stmt_user);
$user = oci_fetch_array($stmt_user, OCI_ASSOC);
oci_free_statement($stmt_user);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff5f8; padding-bottom: 60px; }
        
        .navbar { background: #ff6fa5 !important; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .checkout-title { color: #ff4f8b; font-weight: 700; margin-top: 30px; margin-bottom: 25px; display: inline-block; }
        .checkout-card { background: white; border: none; border-radius: 18px; box-shadow: 0 10px 30px rgba(255, 111, 165, 0.06); padding: 28px; margin-bottom: 24px; }
        .card-section-title { font-size: 1.1rem; font-weight: 600; color: #ff4f8b; margin-bottom: 20px; border-left: 4px solid #ff4f8b; padding-left: 10px; }
        .product-item-row { padding: 12px 0; border-bottom: 1px dashed #ffe3ec; }
        .product-item-row:last-child { border-bottom: none; }
        .total-payment-box { background: #fff0f5; border-radius: 12px; padding: 16px 20px; margin-top: 15px; }
        .form-label { font-weight: 500; color: #5a5a5a; font-size: 0.92rem; }
        .form-control { border-radius: 12px; padding: 11px 15px; border: 1px solid #ffaec9; font-size: 0.95rem; }
        .payment-option-container { display: flex; gap: 16px; width: 100%; }
        .payment-radio-input { display: none; }
        .payment-card-label { flex: 1; background: #ffffff; border: 2px solid #ffe1eb; border-radius: 14px; padding: 16px; text-align: center; cursor: pointer; font-weight: 600; color: #6c757d; transition: all 0.2s ease; }
        .payment-radio-input:checked + .payment-card-label { border-color: #ff4f8b !important; background: #fff0f4 !important; color: #ff4f8b !important; box-shadow: 0 4px 12px rgba(255, 111, 165, 0.15); }
        .btn-submit-checkout { background: linear-gradient(135deg, #ff6fa5 0%, #ff4f8b 100%); color: white; border: none; border-radius: 30px; padding: 14px 30px; font-weight: 600; font-size: 1.05rem; width: 100%; box-shadow: 0 8px 20px rgba(255, 79, 139, 0.25); cursor: pointer; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<form method="POST" action="proses_checkout.php">
    <input type="hidden" name="is_direct_buy" value="<?= $is_direct_buy ? '1' : '0' ?>">
    <?php if($is_direct_buy): ?>
        <input type="hidden" name="product_id" value="<?= $p_id ?>">
        <input type="hidden" name="qty" value="<?= $p_qty ?>">
    <?php endif; ?>

    <div class="container" style="max-width: 850px;">
        <div class="text-center">
            <h2 class="checkout-title">Payment</h2>
        </div>

        <div class="checkout-card">
            <div class="card-section-title">Produk yang Dibeli</div>
            <div class="product-list-wrapper">
                <?php
                $total = 0;
                foreach($items_to_buy as $id => $item):
                    $subtotal = $item['harga'] * $item['qty'];
                    $total += $subtotal;
                ?>
                <div class="row product-item-row align-items-center">
                    <div class="col-2">
                        <img src="assets/img/<?= htmlspecialchars($item['gambar']) ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 10px;" onerror="this.src='https://via.placeholder.com/50'">
                    </div>
                    <div class="col-5">
                        <div class="fw-semibold text-dark fs-6"><?= htmlspecialchars($item['nama']) ?></div>
                        <small class="text-muted">Rp <?= number_format($item['harga'],0,',','.') ?> &times; <?= $item['qty'] ?></small>
                    </div>
                    <div class="col-5 text-end">
                        <span class="fw-bold text-dark">Rp <?= number_format($subtotal,0,',','.') ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="total-payment-box d-flex justify-content-between align-items-center">
                <span class="fw-bold text-secondary">Total Pembayaran:</span>
                <span class="fw-bold text-danger fs-4">Rp <?= number_format($total,0,',','.') ?></span>
            </div>
        </div>

        <div class="checkout-card">
            <div class="card-section-title">Informasi Pengiriman & Pembayaran</div>
            <div class="mb-3">
                <label class="form-label">Nama Penerima</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['NAMA'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">No. Telepon / WhatsApp</label>
                <input type="text" name="telepon" class="form-control" placeholder="Contoh: 08136208xxxx" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Alamat Lengkap Pengiriman</label>
                <textarea name="alamat" id="alamatLengkap" class="form-control" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan, dan kota..." required></textarea>
                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill mt-2" onclick="ambilLokasiOtomatis()">
                    <i class="bi bi-geo-alt-fill me-1"></i> Gunakan Lokasi Saya Saat Ini
                </button>
                <input type="hidden" name="lokasi_koordinat" id="lokasiKoordinat">
                <span id="statusGps" class="small text-muted d-block mt-1"></span>
            </div>
            <div class="mb-3">
                <label class="form-label">Keterangan Tambahan (Opsional)</label>
                <textarea name="keterangan" class="form-control" rows="2"></textarea>
            </div>
            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="form-label">Tanggal Pengambilan</label>
                    <input type="date" name="tgl_antar" class="form-control" min="<?= date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam Pengambilan (09:00 - 21:00)</label>
                    <select name="jam_antar" class="form-control" required>
                        <option value="" disabled selected>Pilih Jam</option>
                        <?php
                        for ($jam = 9; $jam <= 21; $jam++) {
                            $waktu = sprintf("%02d:00", $jam);
                            echo "<option value='$waktu'>$waktu</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label d-block mb-3">Metode Pembayaran</label>
                <div class="payment-option-container">
                    <div class="flex-fill">
                        <input type="radio" name="metode_bayar" value="QRIS" id="pay_qris" class="payment-radio-input" required>
                        <label for="pay_qris" class="payment-card-label d-block">QRIS</label>
                    </div>
                    <div class="flex-fill">
                        <input type="radio" name="metode_bayar" value="COD" id="pay_cod" class="payment-radio-input" required>
                        <label for="pay_cod" class="payment-card-label d-block">COD</label>
                    </div>
                </div>
            </div>
            <input type="submit" name="btn_checkout_submit" value="Konfirmasi & Proses Sekarang" class="btn-submit-checkout">
        </div>
    </div>
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/js/bootstrap.bundle.min.js"></script>
<script>
function ambilLokasiOtomatis() {
    const statusText = document.getElementById('statusGps');
    const koordinatInput = document.getElementById('lokasiKoordinat');
    const alamatTextarea = document.getElementById('alamatLengkap');
    if (!navigator.geolocation) {
        statusText.innerHTML = "Browser tidak mendukung GPS. ❌";
        return;
    }
    statusText.innerHTML = "Mencari lokasi... ⏳";
    navigator.geolocation.getCurrentPosition(
        function (position) {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            koordinatInput.value = lat + "," + lon;
            fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lon}`)
                .then(res => res.json())
                .then(data => {
                    alamatTextarea.value = data.display_name || "Lokasi ditemukan.";
                    statusText.innerHTML = "Lokasi berhasil dimuat! 📍";
                });
        }, 
        () => statusText.innerHTML = "Gagal mengambil lokasi. ❌"
    );
}
</script>
</body>
</html>