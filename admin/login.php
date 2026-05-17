<?php
// Pengaturan pengaman agar session otomatis hancur/terhapus saat browser ditutup
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 3600); // Batas maksimal idle 1 jam jika browser tetap terbuka

session_start();
// Gunakan path absolut supaya tidak ada alasan file tidak ketemu
include_once __DIR__ . '/../koneksi.php';

$error = "";

if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Cek apakah variabel $koneksi benar ada dari file sebelah
    if (!isset($koneksi) || !$koneksi) {
        $error = "Gagal menyambung ke database. Cek file koneksi.php!";
    } else {
        // Query disesuaikan ke nama tabel baru kamu: admin_sah
        $query = "SELECT * FROM admin_sah WHERE email = :email";
        $stmt = oci_parse($koneksi, $query);
        
        oci_bind_by_name($stmt, ":email", $email);
        oci_execute($stmt);

        // Ambil hasil
        $admin = oci_fetch_array($stmt, OCI_ASSOC);

        if($admin){
            // 1. Enkripsi password inputan admin ke MD5 agar cocok dengan STANDARD_HASH di Oracle
            $password_md5 = md5(trim($password));
            
            // 2. Oracle mengembalikan nama kolom dalam HURUF KAPITAL SEMUA
            // Kita cocokkan password inputan (MD5) dengan yang ada di database (MD5)
            if($password_md5 == trim($admin['PASSWORD'])){
                $_SESSION['admin'] = $admin['ID'];
                header("Location: index.php");
                exit;
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Email tidak ditemukan! Sudah ketik COMMIT di Oracle?";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#FFF8F0; height:100vh; display:flex; align-items:center; justify-content:center;">

<div class="card p-4" style="width: 350px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h3 class="text-center mb-4">Admin Login</h3>
    
    <?php if($error != ""): ?>
        <div class="alert alert-danger" style="font-size: 13px;"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" name="login" class="btn btn-primary w-100" style="background:#ff6fa5; border:none;">Login</button>
    </form>
</div>

</body>
</html>