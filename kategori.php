<?php
// KODE BARU: Memastikan session dimulai paling atas agar tidak error
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'koneksi.php';

// Menangkap nama kategori dari URL (contoh: graduation, luxury, romantic)
$kat = isset($_GET['nama']) ? $_GET['nama'] : '';

// Query MySQL dengan UPPER untuk case-insensitive
$query = "SELECT * FROM produk_sah WHERE UPPER(kategori) = UPPER(?)";
$data_stmt = $koneksi->prepare($query);
$data_stmt->bind_param("s", $kat);
$data_stmt->execute();
$data = $data_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori: <?= ucfirst(htmlspecialchars($kat)) ?> - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff7fb; }
        
        /* Navbar Sticky Cantik */
        .navbar { 
            background: rgba(255, 111, 165, 0.95) !important; 
            backdrop-filter: blur(10px);
            position: sticky; 
            top: 0; 
            z-index: 1000; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .section-title { font-weight: 600; margin-top: 40px; margin-bottom: 10px; color: #ff4f8b; text-transform: capitalize; }
        
        /* Card Produk Premium */
        .product-card { border: none; border-radius: 20px; overflow: hidden; background: white; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.15); }
        .product-card img { height: 200px; object-fit: cover; width: 100%; border-radius: 20px 20px 0 0; }
        .price { color: #ff4f8b; font-weight: 700; font-size: 1.15rem; margin-bottom: 12px; }
        .product-title { font-size: 1.05rem; font-weight: 600; color: #333; margin-bottom: 4px; }
        
        /* Controller Cantik */
        .qty-controller { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 15px; }
        .btn-qty { width: 30px; height: 30px; border-radius: 50%; border: 1px solid #ffccd5; background: white; font-weight: 600; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #ff4f8b; transition: 0.2s; }
        .btn-qty:hover { background: #fff0f5; }
        .qty-input { width: 40px; text-align: center; border: none; font-weight: 600; }
        
        /* Button Aksi */
        .action-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .btn-cart { border: 1px solid #ff4f8b; background: transparent; color: #ff4f8b; border-radius: 30px; font-weight: 600; font-size: 12px; padding: 8px; transition: 0.2s; }
        .btn-cart:hover { background: #fff0f5; color: #e8437c; }
        .btn-buy { background: #ff4f8b; color: white; border: none; border-radius: 30px; font-weight: 600; font-size: 12px; padding: 8px; transition: 0.2s; }
        .btn-buy:hover { background: #e8437c; color: white; }
        
        footer { background: #ff6fa5; color: white; margin-top: 100px; padding: 20px; text-align: center; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="container py-5" style="min-height: 60vh;">
    <h2 class="text-center section-title">Kategori: <?= htmlspecialchars($kat) ?> </h2>
    <p class="text-center text-muted mb-5">Menampilkan koleksi pilihan terbaik.</p>
    
    <div class="row g-4">
    <?php 
    $ada_data = false;
    while($p = $data->fetch_assoc()){ 
        $ada_data = true;
        $teks_deskripsi = isset($p['deskripsi']) ? $p['deskripsi'] : 'Tidak ada deskripsi.';
    ?>
        <div class="col-md-3">
            <div class="card product-card h-100">
                <a href="detail_produk.php?id=<?= $p['id'] ?>">
                    <img src="assets/img/<?= $p['gambar'] ?>" class="card-img-top" onerror="this.src='https://via.placeholder.com/300x230'">
                </a>
                <div class="card-body text-center d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="product-title"><?= htmlspecialchars($p['nama']) ?></h5>
                        <p class="text-muted small mb-2"><?= htmlspecialchars(substr($teks_deskripsi, 0, 50)) ?>...</p>
                        <p class="price">Rp <?= number_format($p['harga'],0,',','.') ?></p>
                    </div>

                    <form method="POST" action="tambah_keranjang.php">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="nama_produk" value="<?= $p['nama'] ?>">
                        <input type="hidden" name="harga" value="<?= $p['harga'] ?>">
                        <input type="hidden" name="gambar_produk" value="<?= $p['gambar'] ?>">

                        <div class="qty-controller">
                            <button type="button" class="btn-qty" onclick="changeQty(this, -1)">-</button>
                            <input type="number" name="qty" class="qty-input" value="1" min="1" readonly>
                            <button type="button" class="btn-qty" onclick="changeQty(this, 1)">+</button>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" name="add_to_cart" class="btn-cart">🛒 Keranjang</button>
                            <button type="submit" name="buy_now" class="btn-buy" onclick="this.form.action='checkout.php?direct_buy=1';">Beli Sekarang</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php } 

    if(!$ada_data){
        echo "<div class='col-12 text-center py-5'><p class='text-muted'>Belum ada produk untuk kategori ini.</p></div>";
    }
    $data_stmt->close();
    ?>
    </div>
</section>

<footer>
    <p>© 2026 Bloom Bouquet - Fresh flowers for every occasion</p>
</footer>

<script>
function changeQty(btn, val) {
    const input = btn.parentElement.querySelector('.qty-input');
    let v = parseInt(input.value) + val;
    if (v < 1) v = 1;
    input.value = v;
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>