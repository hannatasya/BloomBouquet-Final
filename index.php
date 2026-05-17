<?php
include 'koneksi.php';

// 1. Ambil data produk dari Oracle (Sesuaikan ke tabel produk_sah agar sinkron)
$query = "SELECT * FROM produk_sah";
$data = oci_parse($koneksi, $query);
oci_execute($data);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff7fb; }
        .navbar { background: #ff6fa5; }
        .hero { 
            height: 420px; 
            background: linear-gradient(rgba(0,0,0,0.2), rgba(0,0,0,0.2)), url('assets/img/flower-bg.jpg') center/cover; 
            display: flex; align-items: center; justify-content: center; color: white; text-align: center; 
        }
        .hero h1 { font-size: 55px; font-weight: 600; text-shadow: 2px 2px 8px rgba(0,0,0,0.4); }
        .section-title { font-weight: 600; margin-bottom: 40px; color: #ff4f8b; }
        
        /* FIX WARNA CARD PRODUK MATCHING DENGAN BLOOM BOUQUET */
        .product-card { border: none; border-radius: 20px; overflow: hidden; background: white; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.15); }
        .product-card img { height: 200px; object-fit: cover; width: 100%; border-radius: 20px 20px 0 0; }
        .price { color: #ff4f8b; font-weight: 700; font-size: 1.15rem; margin-bottom: 12px; }
        .product-title { font-size: 1.05rem; font-weight: 600; color: #333; margin-bottom: 4px; }
        
        /* CONTROLLER PLUS MINUS PINK MERONA */
        .qty-controller { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 15px; }
        .btn-qty { width: 28px; height: 28px; border-radius: 50%; border: 1px solid #ffccd5; background: white; font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #ff4f8b; transition: 0.2s; }
        .btn-qty:hover { background: #fff0f5; }
        .qty-input { width: 45px; text-align: center; border: none; background: transparent; font-weight: 600; font-size: 15px; color: #333; }
        
        /* ACTION BUTTON SEJAJAR VERSI PINK SWEET */
        .action-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .btn-cart { border: 1px solid #ff4f8b; background: transparent; color: #ff4f8b; border-radius: 30px; font-weight: 600; font-size: 13px; padding: 8px; transition: 0.2s; text-decoration: none; }
        .btn-cart:hover { background: #fff0f5; color: #e8437c; border-color: #e8437c; }
        .btn-buy { background: #ff4f8b; color: white; border: none; border-radius: 30px; font-weight: 600; font-size: 13px; padding: 8px; transition: 0.2s; text-decoration: none; display: flex; align-items: center; justify-content: center; }
        .btn-buy:hover { background: #e8437c; color: white; }
        
        footer { background: #ff6fa5; color: white; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="hero">
    <div>
        <h1>Beautiful Flower Bouquets</h1>
        <p>Perfect for every special moment</p>
    </div>
</section>

<?php if(isset($_GET['success'])): ?>
    <div class="container mt-3">
        <div class="alert alert-success text-center">
            Produk berhasil dimasukkan ke keranjang! 🌸
        </div>
    </div>
<?php endif; ?>

<section class="container py-5">
    <h2 class="text-center section-title">Best Seller 🌟</h2>
    <div class="row g-4">

    <?php 
    while($p = oci_fetch_array($data, OCI_ASSOC)){ 
    ?>
        <div class="col-md-3">
            <div class="card product-card h-100">
                <a href="detail_produk.php?id=<?= $p['ID'] ?>">
                    <img src="assets/img/<?= $p['GAMBAR'] ?>" class="card-img-top" onerror="this.src='https://via.placeholder.com/300x230?text=No+Image'">
                </a>
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="product-title"><?= htmlspecialchars($p['NAMA']) ?></h5>
                        <p class="price">Rp <?= number_format($p['HARGA'],0,',','.') ?></p>
                    </div>

                    <form method="POST" action="tambah_keranjang.php">
                        <input type="hidden" name="product_id" value="<?= $p['ID'] ?>">
                        <input type="hidden" name="nama_produk" value="<?= htmlspecialchars($p['NAMA']) ?>">
                        <input type="hidden" name="harga" value="<?= $p['HARGA'] ?>">
                        <input type="hidden" name="gambar_produk" value="<?= $p['GAMBAR'] ?>">

                        <div class="qty-controller">
                            <button type="button" class="btn-qty" onclick="changeQty(this, -1)">-</button>
                            <input type="number" name="qty" class="qty-input" value="1" min="1" readonly>
                            <button type="button" class="btn-qty" onclick="changeQty(this, 1)">+</button>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" name="add_to_cart" class="btn-cart">🛒 Keranjang</button>
                            
                            <a href="checkout.php?direct_buy=1&product_id=<?= $p['ID'] ?>&qty=1" 
                               class="btn-buy buy-now-link" 
                               data-id="<?= $p['ID'] ?>" 
                               onclick="prosesBeliSekarang(this, event)">
                               Beli Sekarang
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php } ?>

    </div>
</section>

<footer class="text-center p-4">
    <p>© 2026 Bloom Bouquet</p>
    <p>Fresh flowers for every occasion</p>
</footer>

<script>
function changeQty(button, change) {
    const form = button.closest('form');
    const input = form.querySelector('.qty-input');
    let currentVal = parseInt(input.value) || 1;
    
    currentVal += change;
    if (currentVal < 1) currentVal = 1;
    
    input.value = currentVal;
    
    // Sinkronkan nilai quantity ke link Beli Sekarang yang ada di sebelahnya
    const buyLink = form.querySelector('.buy-now-link');
    const prodId = buyLink.getAttribute('data-id');
    buyLink.setAttribute('href', 'checkout.php?direct_buy=1&product_id=' + prodId + '&qty=' + currentVal);
}

function prosesBeliSekarang(element, event) {
    // Fungsi ini memastikan link mengambil nilai quantity terbaru saat diklik
    const form = element.closest('form');
    const qty = form.querySelector('.qty-input').value;
    const prodId = element.getAttribute('data-id');
    element.setAttribute('href', 'checkout.php?direct_buy=1&product_id=' + prodId + '&qty=' + qty);
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>