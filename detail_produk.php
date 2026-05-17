<?php
session_start();
include 'koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data produk dari Oracle
$query = "SELECT * FROM produk_sah WHERE id = :id";
$stmt = oci_parse($koneksi, $query);
oci_bind_by_name($stmt, ":id", $id);
oci_execute($stmt);

$p = oci_fetch_array($stmt, OCI_ASSOC);

if(!$p){
    echo "<div class='container mt-5'>
            <div class='alert alert-danger'>Produk tidak ditemukan.</div>
            <a href='index.php' class='btn btn-primary'>Kembali</a>
          </div>";
    exit;
}

$teks_deskripsi = 'Tidak ada deskripsi.';
if (isset($p['DESKRIPSI'])) {
    $teks_deskripsi = is_object($p['DESKRIPSI']) ? $p['DESKRIPSI']->load() : $p['DESKRIPSI'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($p['NAMA']) ?> - Detail Produk</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    background: linear-gradient(120deg, #fdf6f0, #fef0f5);
    font-family: 'Poppins', sans-serif;
}
.product-card {
    max-width: 900px;
    margin: 50px auto;
    padding: 30px;
    border-radius: 25px;
    background: #fff;
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
    transition: transform 0.3s;
}
.product-card:hover {
    transform: translateY(-5px);
}
.product-img {
    max-width: 100%;
    border-radius: 20px;
    object-fit: cover;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.product-name {
    font-size: 2rem;
    font-weight: 600;
    color: #ff6b81;
}
.price {
    font-size: 1.8rem;
    font-weight: 700;
    color: #070707;
    margin-bottom: 15px;
}
.btn-custom {
    border-radius: 50px;
    padding: 10px 30px;
    font-weight: 600;
    background: #ff6b81;
    color: #fff;
    transition: background 0.3s;
}
.btn-custom:hover {
    background: #ff4f70;
    color: #fff;
}
input[type=number] {
    max-width: 100px;
    border-radius: 10px;
    border: 1px solid #ffccd5;
    padding: 8px;
}
.description {
    color: #555;
    font-size: 1rem;
}
.btn-secondary {
    border-radius: 50px;
    padding: 8px 25px;
    background: #ffccd5;
    border: none;
    color: #ff4f70;
    font-weight: 600;
    transition: 0.3s;
}
.btn-secondary:hover {
    background: #ffb3c1;
    color: #fff;
}
</style>
</head>
<body>

<div class="product-card">
    <div class="row g-4 align-items-center">
        <div class="col-md-6 text-center">
            <img src="assets/img/<?= htmlspecialchars($p['GAMBAR']) ?>" alt="<?= htmlspecialchars($p['NAMA']) ?>" class="product-img" onerror="this.src='https://via.placeholder.com/300x230?text=No+Image'">
        </div>
        <div class="col-md-6">
            <h2 class="product-name"><?= htmlspecialchars($p['NAMA']) ?></h2>
            <p class="price">Rp <?= number_format($p['HARGA'],0,',','.') ?></p>
            
            <p class="description"><?= nl2br(htmlspecialchars($teks_deskripsi)) ?></p>

            <form method="POST" action="keranjang.php" class="d-flex align-items-center gap-3 mt-3 mb-3">
                <input type="hidden" name="id_produk" value="<?= $p['ID'] ?>">
                <input type="hidden" name="nama" value="<?= htmlspecialchars($p['NAMA']) ?>">
                <input type="hidden" name="harga" value="<?= $p['HARGA'] ?>">
                <input type="hidden" name="gambar" value="<?= htmlspecialchars($p['GAMBAR']) ?>">
                
                <input type="number" name="qty" value="1" min="1">
                <button type="submit" name="add_to_cart" class="btn btn-custom">Tambah ke Keranjang</button>
            </form>

            <a href="kategori.php?nama=<?= urlencode(strtolower($p['KATEGORI'])) ?>" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
</div>

<?php oci_free_statement($stmt); ?>
</body>
</html>