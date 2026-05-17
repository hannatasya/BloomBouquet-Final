<?php
session_start();
include '../koneksi.php';

// Periksa apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login_admin.php");
    exit;
}

// Proses ketika tombol "Simpan Produk" diklik
if (isset($_POST['simpan'])) {
    $nama     = $_POST['nama'];
    $harga    = $_POST['harga'];
    $kategori = $_POST['kategori'];
    $deskripsi = $_POST['deskripsi']; // <-- Ambil input deskripsi dari form
    
    // Proses Upload Gambar
    $gambar    = $_FILES['gambar']['name'];
    $tmp_name  = $_FILES['gambar']['tmp_name'];
    
    // Tentukan lokasi penyimpanan file gambar (masuk ke folder assets/img)
    $dir_tujuan = "../assets/img/" . $gambar;
    
    // PERBAIKAN: Menggunakan move_uploaded_file bawaan PHP yang benar
    if (move_uploaded_file($tmp_name, $dir_tujuan) || empty($gambar)) {
        // Jika tidak upload gambar, set default placeholder atau nama file lama
        if(empty($gambar)) { $gambar = "no-image.jpg"; }

        // PERBAIKAN UTAMA: Menghapus kolom 'id' dan 'produk_seq.NEXTVAL' agar tidak memicu ORA-32795
        $query = "INSERT INTO produk_sah (nama, harga, kategori, deskripsi, gambar) 
                  VALUES (:nama, :harga, :kategori, :deskripsi, :gambar)";
        
        $stmt = oci_parse($koneksi, $query);
        
        // Bind Parameter untuk keamanan database
        oci_bind_by_name($stmt, ":nama", $nama);
        oci_bind_by_name($stmt, ":harga", $harga);
        oci_bind_by_name($stmt, ":kategori", $kategori);
        oci_bind_by_name($stmt, ":deskripsi", $deskripsi); 
        oci_bind_by_name($stmt, ":gambar", $gambar); 
        
        $r = oci_execute($stmt);
        
        if ($r) {
            echo "<script>
                    alert('Produk Bouquet Berhasil Ditambahkan!');
                    window.location.href='dashboard.php';
                  </script>";
        } else {
            $e = oci_error($stmt);
            echo "<script>alert('Gagal Menambah Data: " . htmlentities($e['message']) . "');</script>";
        }
        oci_free_statement($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk Baru - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff7fb; }
        .card-custom { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .btn-pink { background: #ff4f8b; color: white; border-radius: 30px; padding: 10px 25px; font-weight: 600; }
        .btn-pink:hover { background: #e8437c; color: white; }
    </style>
</head>
<body class="py-5">

<div class="container" style="max-width: 600px;">
    <div class="card card-custom p-4 bg-white">
        <h3 class="fw-bold mb-1 text-center" style="color: #ff4f8b;">Tambah Produk Baru</h3>
        <p class="text-muted text-center small mb-4">Isi form di bawah untuk memasukkan produk langsung ke database.</p>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Nama Produk Bouquet</label>
                <input type="text" name="nama" class="form-control" placeholder="Contoh: Sweet Rose Bouquet" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Harga (IDR)</label>
                <input type="number" name="harga" class="form-control" placeholder="Contoh: 150000" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Kategori Buket</label>
                <select name="kategori" class="form-select" required>
                    <option value="" disabled selected>-- Pilih Kategori --</option>
                    <option value="graduation">Graduation 🎓</option>
                    <option value="luxury">Luxury 👑</option>
                    <option value="romantic">Romantic 💖</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Deskripsi Produk</label>
                <textarea name="deskripsi" class="form-control" rows="4" placeholder="Jelaskan detail karangan bunga, tipe bunga, atau ukuran buket di sini..." required></textarea>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-semibold text-secondary">Foto Produk</label>
                <input type="file" name="gambar" class="form-control">
            </div>
            
            <div class="d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Kembali ke Dashboard</a>
                <button type="submit" name="simpan" class="btn btn-pink">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>