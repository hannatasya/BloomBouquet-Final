<?php
// Letakkan session_start() di baris paling atas untuk menghindari error "headers already sent"
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'koneksi.php';

// Query memfilter produk Best Seller
$query = "SELECT * FROM produk_sah WHERE is_best_seller = 1";
$data = oci_parse($koneksi, $query);

if (!oci_execute($data)) {
    $e = oci_error($data);
    echo "Error: " . $e['message'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bloom Bouquet - Toko Bunga Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff7fb; }
        
        /* Navbar Sticky - Ditingkatkan z-index agar selalu di atas */
        .navbar { 
            background: #ff6fa5 !important; 
            position: sticky; 
            top: 0; 
            z-index: 9999 !important; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
        }
        
        /* Memastikan dropdown menu muncul di atas hero banner */
        .dropdown-menu {
            z-index: 10000 !important;
        }
        
        /* Hero Banner - Dengan efek Blur */
        .hero { 
            height: 550px; 
            position: relative;
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: white; 
            text-align: center; 
            padding: 20px;
            overflow: hidden; /* Mencegah blur keluar dari area */
        }
        
        /* Layer untuk background blur */
        .hero::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('assets/img/flower.jpeg') center/cover no-repeat;
            filter: blur(4px); /* Mengatur tingkat blur */
            transform: scale(1.05); /* Memperbesar sedikit agar pinggiran tidak putih saat blur */
            z-index: 0;
        }

        .hero-content { 
            position: relative; 
            z-index: 1; 
            animation: fadeInUp 1.2s ease-out; 
        }

        .hero h1 { font-size: 3.8rem; font-weight: 700; text-shadow: 2px 2px 15px rgba(0,0,0,0.3); margin-bottom: 20px; }
        .hero p { font-size: 1.3rem; font-weight: 300; margin-bottom: 30px; letter-spacing: 1px; }
        
        .btn-hero { 
            background-color: #ff4f8b; color: white; padding: 15px 40px; 
            border-radius: 50px; font-weight: 600; text-decoration: none; 
            transition: 0.3s; border: none; box-shadow: 0 5px 15px rgba(255, 79, 139, 0.4);
            display: inline-block;
        }
        .btn-hero:hover { background-color: #d6336c; color: white; transform: translateY(-3px); }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .section-title { font-weight: 600; margin-bottom: 40px; color: #ff4f8b; }
        
        /* Card Produk */
        .product-card { border: none; border-radius: 20px; overflow: hidden; background: white; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.15); }
        .product-card img { height: 200px; object-fit: cover; width: 100%; border-radius: 20px 20px 0 0; }
        .price { color: #ff4f8b; font-weight: 700; font-size: 1.15rem; margin-bottom: 12px; }
        .product-title { font-size: 1.05rem; font-weight: 600; color: #333; margin-bottom: 4px; }
        
        /* Controller */
        .qty-controller { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 15px; }
        .btn-qty { width: 28px; height: 28px; border-radius: 50%; border: 1px solid #ffccd5; background: white; color: #ff4f8b; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .qty-input { width: 45px; text-align: center; border: none; background: transparent; font-weight: 600; }
        
        /* Buttons */
        .action-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .btn-cart { border: 1px solid #ff4f8b; background: transparent; color: #ff4f8b; border-radius: 30px; font-weight: 600; font-size: 13px; padding: 8px; transition: 0.2s; }
        .btn-cart:hover { background: #fff0f5; }
        .btn-buy { background: #ff4f8b; color: white; border: none; border-radius: 30px; font-weight: 600; font-size: 13px; padding: 8px; transition: 0.2s; display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .btn-buy:hover { background: #e8437c; color: white; }
        
        footer { background: #ff6fa5; color: white; margin-top: 50px; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="hero">
    <div class="container hero-content">
        <h1>Bloom Bouquet</h1>
        <p>Sentuhan indah untuk setiap momen istimewa Anda.</p>
        <a href="#produk" class="btn-hero">Lihat Produk Best Seller</a>
    </div>
</section>

<?php if(isset($_GET['success'])): ?>
    <div class="container mt-3">
        <div class="alert alert-success text-center">Produk berhasil dimasukkan ke keranjang!</div>
    </div>
<?php endif; ?>

<section id="produk" class="container py-5">
    <h2 class="text-center section-title">Best Seller 🌟</h2>
    <div class="row g-4 justify-content-center">
    <?php while($p = oci_fetch_array($data, OCI_ASSOC)): ?>
        <div class="col-md-3">
            <div class="card product-card h-100">
                <a href="detail_produk.php?id=<?= $p['ID'] ?>">
                    <img src="assets/img/<?= $p['GAMBAR'] ?>" class="card-img-top" onerror="this.src='https://via.placeholder.com/300x230'">
                </a>
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="product-title"><?= htmlspecialchars($p['NAMA']) ?></h5>
                        <p class="price">Rp <?= number_format($p['HARGA'],0,',','.') ?></p>
                    </div>
                    <form method="POST" action="tambah_keranjang.php">
                        <input type="hidden" name="product_id" value="<?= $p['ID'] ?>">
                        <div class="qty-controller">
                            <button type="button" class="btn-qty" onclick="changeQty(this, -1)">-</button>
                            <input type="number" name="qty" class="qty-input" value="1" readonly>
                            <button type="button" class="btn-qty" onclick="changeQty(this, 1)">+</button>
                        </div>
                        <div class="action-buttons">
                            <button type="submit" name="add_to_cart" class="btn-cart">🛒 Keranjang</button>
                            <a href="checkout.php?direct_buy=1&product_id=<?= $p['ID'] ?>&qty=1" class="btn-buy buy-now-link" data-id="<?= $p['ID'] ?>" onclick="prosesBeliSekarang(this, event)">Beli Sekarang</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
    </div>
</section>

<footer class="text-center p-4">
    <p>© 2026 Bloom Bouquet - Fresh flowers for every occasion</p>
</footer>

<script>
function changeQty(btn, val) {
    const input = btn.parentElement.querySelector('.qty-input');
    let v = parseInt(input.value) + val;
    if (v < 1) v = 1;
    input.value = v;
}
function prosesBeliSekarang(el, e) {
    const qty = el.closest('form').querySelector('.qty-input').value;
    el.href = el.href.replace(/qty=\d+/, 'qty=' + qty);
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>