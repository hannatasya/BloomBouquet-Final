<?php
// 1. AKTIFKAN SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'koneksi.php';

// Pastikan file autoload.php ada di dalam folder vendor
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$alert = "";

// --- PROSES 1: PENDAFTARAN & KIRIM OTP ---
if(isset($_POST['register'])){
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $telepon = $_POST['telepon'];
    $password_raw = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi
    if(strlen($password_raw) < 8){
        $alert = '<div class="alert alert-danger text-center">Password minimal 8 karakter! ❌</div>';
    } else if($password_raw !== $confirm_password){
        $alert = '<div class="alert alert-danger text-center">Konfirmasi password tidak cocok! ❌</div>';
    } else {
        // Cek email duplikat
        $query_cek = "SELECT * FROM users_sah WHERE email = :email";
        $cek_email = oci_parse($koneksi, $query_cek);
        oci_bind_by_name($cek_email, ":email", $email);
        oci_execute($cek_email);

        if(oci_fetch_array($cek_email, OCI_ASSOC)){
            $alert = '<div class="alert alert-warning text-center">Email sudah terdaftar ❌</div>';
        } else {
            // Generate OTP
            $otp = rand(100000, 999999);
            
            // Simpan data di Session
            $_SESSION['temp_user'] = [
                'nama' => $nama,
                'email' => $email,
                'telepon' => $telepon,
                'password' => md5($password_raw),
                'otp' => $otp
            ];

            // Kirim Email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com'; 
                $mail->SMTPAuth = true;
                
                // --- PENTING: ISI EMAIL DAN APP PASSWORD ANDA DI BAWAH INI ---
                $mail->Username = 'hannabackup113@gmail.com'; 
                $mail->Password = 'znllezkzuyjkdzza'; 
                
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('bloom@bouquet.com', 'Bloom Bouquet');
                $mail->addAddress($email);
                $mail->Subject = 'Kode Verifikasi OTP Registrasi';
                $mail->Body    = 'Halo ' . $nama . ', kode OTP Anda adalah: ' . $otp;

                $mail->send();
                $_SESSION['verify_mode'] = true;
                $alert = '<div class="alert alert-success text-center">Kode OTP telah dikirim ke email Anda! ✅</div>';
            } catch (Exception $e) {
                $alert = '<div class="alert alert-danger text-center">Gagal kirim email: ' . $mail->ErrorInfo . '</div>';
            }
        }
        oci_free_statement($cek_email);
    }
}

// --- PROSES 2: VERIFIKASI OTP ---
if(isset($_POST['verify_otp'])){
    $input_otp = $_POST['otp_code'];
    
    // Pastikan session temp_user ada sebelum mengakses
    if(isset($_SESSION['temp_user']) && $input_otp == $_SESSION['temp_user']['otp']){
        $data = $_SESSION['temp_user'];
        $query_insert = "INSERT INTO users_sah (nama, email, telepon, password) VALUES (:nama, :email, :telepon, :password)";
        $stmt = oci_parse($koneksi, $query_insert);
        oci_bind_by_name($stmt, ":nama", $data['nama']);
        oci_bind_by_name($stmt, ":email", $data['email']);
        oci_bind_by_name($stmt, ":telepon", $data['telepon']);
        oci_bind_by_name($stmt, ":password", $data['password']);
        
        if(oci_execute($stmt)){
            oci_commit($koneksi);
            unset($_SESSION['temp_user']);
            unset($_SESSION['verify_mode']);
            $alert = '<div class="alert alert-success text-center">Registrasi Berhasil! Silakan Login.</div>';
            header("refresh:2;url=login.php");
        }
    } else {
        $alert = '<div class="alert alert-danger text-center">Kode OTP Salah! ❌</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Daftar - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body{ background: linear-gradient(135deg, #ffe4ef, #fff0f5); font-family: 'Poppins', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-register{ background:white; border-radius:20px; box-shadow:0 10px 25px rgba(0,0,0,0.05); padding:40px; width: 420px; }
        h2{ color:#ff4f8b; text-align:center; margin-bottom:25px; font-weight: 600; }
        .btn-register{ background:#ff4f8b; color:white; border-radius:30px; padding:10px 0; font-weight:600; border:none; transition: 0.3s; }
        .btn-register:hover{ background:#e8437c; }
        .form-control{ border-radius:15px; padding:10px; border: 1px solid #ffccd5; }
    </style>
</head>
<body>

<div class="card-register shadow-sm">
    <h2><?= isset($_SESSION['verify_mode']) ? 'Verifikasi OTP' : 'Daftar Akun' ?></h2>
    <?php if($alert != "") echo $alert; ?>

    <form method="POST">
        <?php if(!isset($_SESSION['verify_mode'])): ?>
            <div class="mb-3"><label>Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div>
            <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="mb-3"><label>No. Telepon</label><input type="text" name="telepon" class="form-control" required></div>
            
            <div class="mb-3">
                <label>Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password', 'eye1')">
                        <i class="bi bi-eye" id="eye1"></i>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label>Konfirmasi Password</label>
                <div class="input-group">
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password', 'eye2')">
                        <i class="bi bi-eye" id="eye2"></i>
                    </button>
                </div>
            </div>

            <button type="submit" name="register" class="btn btn-register w-100">Kirim Kode OTP</button>
            <p class="text-center mt-3 small">Sudah punya akun? <a href="login.php">Login</a></p>
        <?php else: ?>
            <p class="text-center">Masukkan 6 digit kode OTP yang dikirim ke email Anda.</p>
            <div class="mb-3"><input type="text" name="otp_code" class="form-control text-center fs-3" placeholder="000000" maxlength="6" required></div>
            <button type="submit" name="verify_otp" class="btn btn-register w-100">Verifikasi & Daftar</button>
            <p class="text-center mt-3 small text-muted">Belum menerima kode? <a href="register.php">Kirim ulang</a></p>
        <?php endif; ?>
    </form>
</div>

<script>
    function togglePassword(inputId, iconId) {
        var x = document.getElementById(inputId);
        var icon = document.getElementById(iconId);
        
        if (x.type === "password") {
            x.type = "text";
            icon.classList.remove("bi-eye");
            icon.classList.add("bi-eye-slash");
        } else {
            x.type = "password";
            icon.classList.remove("bi-eye-slash");
            icon.classList.add("bi-eye");
        }
    }
</script>

</body>
</html>