<?php
// 1. AKTIFKAN SESSION DI PALING ATAS SEBELUM INCLUDE KONEKSI
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'koneksi.php'; // Membawa variabel $koneksi dari oci_connect

$alert = "";

if(isset($_POST['register'])){
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $telepon = $_POST['telepon'];
    $password_raw = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Validasi minimal panjang password 8 karakter
    if(strlen($password_raw) < 8){
        $alert = '<div class="alert alert-danger text-center" role="alert">
            Password minimal harus 8 karakter! ❌
        </div>';
    } 
    // 2. Validasi kesesuaian konfirmasi password
    else if($password_raw !== $confirm_password){
        $alert = '<div class="alert alert-danger text-center" role="alert">
            Konfirmasi password tidak cocok! ❌
        </div>';
    } 
    else {
        $password = md5($password_raw); // Hashing password md5 sesuai spesifikasi database

        // 3. Cek apakah email sudah terdaftar di tabel USERS_SAH
        $query_cek = "SELECT * FROM users_sah WHERE email = :email";
        $cek_email = oci_parse($koneksi, $query_cek);
        oci_bind_by_name($cek_email, ":email", $email);
        oci_execute($cek_email);

        // Jika data ditemukan, berarti email sudah dipakai
        if(oci_fetch_array($cek_email, OCI_ASSOC)){
            $alert = '<div class="alert alert-warning text-center" role="alert">
                Email sudah terdaftar ❌
            </div>';
            oci_free_statement($cek_email);
        } else {
            oci_free_statement($cek_email);

            // 4. Proses Insert data baru ke tabel USERS_SAH
            $query_insert = "INSERT INTO users_sah (nama, email, telepon, password) 
                             VALUES (:nama, :email, :telepon, :password)";
            
            $insert_stmt = oci_parse($koneksi, $query_insert);
            
            oci_bind_by_name($insert_stmt, ":nama", $nama);
            oci_bind_by_name($insert_stmt, ":email", $email);
            oci_bind_by_name($insert_stmt, ":telepon", $telepon);
            oci_bind_by_name($insert_stmt, ":password", $password);
            
            $r = oci_execute($insert_stmt);

            if($r){
                oci_commit($koneksi); // Pastikan tersimpan permanen di Oracle

                // --- PERBAIKAN: SIMPAN DATA KE SESSION UNTUK AUTO-FILL ---
                $_SESSION['reg_email'] = $email;
                $_SESSION['reg_password'] = $password_raw; // Simpan password asli sebelum di-hash

                $alert = '<div class="alert alert-success text-center" role="alert">
                    Registrasi berhasil! Mengalihkan ke halaman login... 🌸
                </div>';

                // --- PERBAIKAN: REDIRECT OTOMATIS KE LOGIN.PHP ---
                header("refresh:1.5;url=login.php");
            } else {
                $alert = '<div class="alert alert-danger text-center" role="alert">
                    Gagal melakukan registrasi, coba lagi nanti. ❌
                </div>';
            }
            oci_free_statement($insert_stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Daftar - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        body{
            background: linear-gradient(135deg, #ffe4ef, #fff0f5);
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 40px 0;
        }

        .card-register{
            background:white;
            border-radius:20px;
            box-shadow:0 10px 25px rgba(0,0,0,0.05);
            padding:40px;
            width: 420px;
        }

        h2{
            color:#ff4f8b;
            text-align:center;
            margin-bottom:25px;
            font-weight: 600;
        }

        .btn-register{
            background:#ff4f8b;
            color:white;
            border-radius:30px;
            padding:10px 0;
            font-weight:600;
            transition:0.3s;
            border:none;
        }

        .btn-register:hover{
            background:#e8437c;
        }

        .form-control{
            border-radius:15px;
            padding:10px;
            border: 1px solid #ffccd5;
        }

        .form-control:focus {
            border-color: #ff4f8b;
            box-shadow: 0 0 0 0.25rem rgba(255, 79, 139, 0.25);
        }

        .input-group .form-control {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        .btn-toggle-password {
            border: 1px solid #ffccd5;
            border-left: none;
            background: transparent;
            color: #ff4f8b;
            border-top-right-radius: 15px;
            border-bottom-right-radius: 15px;
            padding: 0 15px;
            transition: 0.3s;
        }
        .btn-toggle-password:hover {
            background-color: #fff0f5;
            color: #e8437c;
        }

        label{
            font-weight: 500;
            color: #555;
            margin-bottom: 4px;
        }

        a{
            color:#ff4f8b;
            text-decoration:none;
            font-weight: 500;
        }

        a:hover{
            text-decoration:underline;
        }
    </style>
</head>
<body>

<div class="card-register shadow-sm">

    <h2>Daftar Akun</h2>

    <?php if($alert != "") echo $alert; ?>

    <form method="POST">

        <div class="mb-3">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" autocomplete="off" required>
        </div>

        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" placeholder="Masukkan email aktif" autocomplete="off" required>
        </div>

        <div class="mb-3">
            <label>No. Telepon / WhatsApp</label>
            <input type="text" name="telepon" class="form-control" placeholder="Contoh: 081234567xx" autocomplete="off" required>
        </div>

        <div class="mb-3">
            <label>Password</label>
            <div class="input-group">
                <input type="password" name="password" id="passwordField" class="form-control" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required>
                <button class="btn btn-toggle-password" type="button" id="togglePassword">
                    <i class="bi bi-eye-slash" id="eyeIcon"></i>
                </button>
            </div>
        </div>

        <div class="mb-4">
            <label>Konfirmasi Password</label>
            <div class="input-group">
                <input type="password" name="confirm_password" id="confirmPasswordField" class="form-control" placeholder="Ulangi password" minlength="8" autocomplete="new-password" required>
                <button class="btn btn-toggle-password" type="button" id="toggleConfirmPassword">
                    <i class="bi bi-eye-slash" id="confirmEyeIcon"></i>
                </button>
            </div>
        </div>

        <button type="submit" name="register" class="btn btn-register w-100 shadow-sm">Daftar Sekarang</button>

        <p class="text-center mt-4 mb-0 small text-muted">
            Sudah punya akun? <a href="login.php">Login</a>
        </p>

    </form>

</div>

<script>
    function setupPasswordToggle(fieldId, buttonId, iconId) {
        const field = document.getElementById(fieldId);
        const button = document.getElementById(buttonId);
        const icon = document.getElementById(iconId);

        button.addEventListener('click', function () {
            const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
            field.setAttribute('type', type);
            
            if (type === 'text') {
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            } else {
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        });
    }

    setupPasswordToggle('passwordField', 'togglePassword', 'eyeIcon');
    setupPasswordToggle('confirmPasswordField', 'toggleConfirmPassword', 'confirmEyeIcon');
</script>

</body>
</html>