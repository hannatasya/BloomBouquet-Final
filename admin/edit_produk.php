<?php
session_start();
include '../koneksi.php';

// Pastikan session admin ada
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// --- PROSES AMBIL DATA PRODUK (MySQL) ---
$query = "SELECT * FROM produk_sah WHERE id = ?";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$p){
    echo "<div class='container mt-5'>
            <div class='alert alert-danger'>Produk tidak ditemukan di database MySQL.</div>
            <a href='produk.php' class='btn btn-primary'>Kembali</a>
          </div>";
    exit;
}

// Di MySQL, kolom deskripsi langsung berupa string biasa (tidak perlu load() seperti CLOB Oracle)
$teks_deskripsi = $p['deskripsi'] ?? '';

// --- PROSES SIMPAN EDIT PRODUK (MySQL) ---
if(isset($_POST['submit'])){
    $nama = htmlspecialchars($_POST['nama']);
    $harga = intval($_POST['harga']);
    $deskripsi = htmlspecialchars($_POST['deskripsi']);
    $gambar = $_FILES['gambar']['name'];
    
    // Menangkap status checkbox
    $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;

    if($gambar){
        $tmp = $_FILES['gambar']['tmp_name'];
        move_uploaded_file($tmp, "../assets/img/".$gambar);
        
        $query_update = "UPDATE produk_sah SET nama = ?, harga = ?, deskripsi = ?, gambar = ?, is_best_seller = ? WHERE id = ?";
        $stmt_update = $koneksi->prepare($query_update);
        $stmt_update->bind_param("sdsiii", $nama, $harga, $deskripsi, $gambar, $is_best_seller, $id);
    } else {
        $query_update = "UPDATE produk_sah SET nama = ?, harga = ?, deskripsi = ?, is_best_seller = ? WHERE id = ?";
        $stmt_update = $koneksi->prepare($query_update);
        $stmt_update->bind_param("sdsii", $nama, $harga, $deskripsi, $is_best_seller, $id);
    }

    if($stmt_update->execute()){
        header("Location: produk.php");
        exit;
    } else {
        echo "Gagal mengupdate data: " . $koneksi->error;
    }
    $stmt_update->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Produk - Bloom Bouquet</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
    body {
        background: #FFF8F0;
        font-family: 'Poppins', sans-serif;
    }
    .card-edit {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        padding: 30px;
    }
</style>
</head>
<body>
<div class="container mt-5" style="max-width: 700px;">
    <div class="card-edit">
        <h2 class="mb-4 text-center" style="color: #ff6b81; font-weight: 600;">Edit Produk</h2>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label fw-medium">Nama Produk</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($p['nama']) ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-medium">Harga (Rp)</label>
                <input type="number" name="harga" class="form-control" value="<?= $p['harga'] ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-medium">Deskripsi</label>
                <textarea name="deskripsi" class="form-control" rows="4"><?= htmlspecialchars($teks_deskripsi) ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-medium">Gambar Produk</label>
                <input type="file" name="gambar" class="form-control" accept="image/*">
                <div class="form-text text-muted mb-2">Kosongkan jika tidak ingin mengubah gambar.</div>
                <img src="../assets/img/<?= htmlspecialchars($p['gambar']) ?>" height="100" class="rounded shadow-sm" onerror="this.src='https://via.placeholder.com/100?text=No+Image'">
            </div>

            <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" name="is_best_seller" value="1" id="bestSellerCheck" <?= (isset($p['is_best_seller']) && $p['is_best_seller'] == 1) ? 'checked' : '' ?>>
                <label class="form-check-label" for="bestSellerCheck">Jadikan Produk Ini Best Seller</label>
            </div>
            
            <div class="d-flex gap-2 mt-4">
                <button type="submit" name="submit" class="btn w-50 text-white" style="background: #ff6b81; border-radius: 50px; font-weight: 600;">Simpan Perubahan</button>
                <a href="produk.php" class="btn btn-light w-50" style="border-radius: 50px; font-weight: 600;">Batal</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>