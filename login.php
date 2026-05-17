<?php
include 'koneksi.php'; // 1. Pindahkan koneksi ke baris paling atas agar session sinkron

// 2. Cek dan aktifkan session setelah file koneksi termuat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- PROSES AUTO-FILL DARI REGISTER ---
// Ambil nilai dari session register jika ada, jika tidak ada kosongkan ('')
$auto_email = isset($_SESSION['reg_email']) ? $_SESSION['reg_email'] : '';
$auto_password = isset($_SESSION['reg_password']) ? $_SESSION['reg_password'] : '';

// Langsung hapus session register setelah diambil agar data bersih saat di-refresh manual
unset($_SESSION['reg_email']);
unset($_SESSION['reg_password']);
// --------------------------------------

$alert = ""; // Inisialisasi alert supaya tidak error undefined variable

if(isset($_POST['login'])){

    $email = $_POST['email'];
    $password = md5($_POST['password']); // Hashing password md5 sesuai database

    // Menggunakan nama tabel yang benar sesuai database kamu: USERS_SAH
    $query = "SELECT * FROM users_sah WHERE email = :email AND password = :password";
    $cek = oci_parse($koneksi, $query);

    // Bind data input ke parameter query untuk keamanan
    oci_bind_by_name($cek, ":email", $email);
    oci_bind_by_name($cek, ":password", $password);
    
    oci_execute($cek);

    // Ambil data baris hasil query Oracle
    $user = oci_fetch_array($cek, OCI_ASSOC);

    if($user){
        // Di Oracle, hasil key array otomatis menjadi HURUF BESAR sesuai kolom tabelmu (ID, NAMA)
        $_SESSION['user_id'] = $user['ID'];
        $_SESSION['user_nama'] = $user['NAMA'];

        // Alert sukses dengan tema pink Bloom Bouquet
        $alert = '<div class="alert alert-success text-center" role="alert">
            Login berhasil! Selamat datang, '.$user['NAMA'].'
        </div>';

        // Redirect setelah 1.5 detik supaya alert terlihat dulu
        header("refresh:1.5;url=index.php");

    }else{
        // Alert gagal jika salah email/password
        $alert = '<div class="alert alert-danger text-center" role="alert">
            Email atau password salah ❌
        </div>';
    }
    
    oci_free_statement($cek);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        body{
            background: linear-gradient(135deg, #ffe4ef, #fff0f5);
            font-family: 'Poppins', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .card-login{
            background:white;
            border-radius:20px;
            box-shadow:0 10px 25px rgba(0,0,0,0.05);
            padding:40px;
            width: 400px;
        }

        h2{
            color:#ff4f8b;
            text-align:center;
            margin-bottom:30px;
            font-weight: 600;
        }

        .btn-login{
            background:#ff4f8b;
            color:white;
            border-radius:30px;
            padding:10px 0;
            font-weight:600;
            transition:0.3s;
            border:none;
        }

        .btn-login:hover{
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

        /* Styling khusus penyesuaian tombol mata di dalam input-group */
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

        label {
            font-weight: 500;
            color: #555;
            margin-bottom: 5px;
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

<div class="card-login shadow-sm">

    <h2>Bloom Bouquet</h2>

    <?php if($alert != "") echo $alert; ?>

    <form method="POST">

        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" placeholder="Masukkan email" autocomplete="off" value="<?= htmlspecialchars($auto_email); ?>" required>
        </div>

        <div class="mb-3">
            <label>Password</label>
            <div class="input-group">
                <input type="password" name="password" id="passwordField" class="form-control" placeholder="Masukkan password" autocomplete="new-password" value="<?= htmlspecialchars($auto_password); ?>" required>
                <button class="btn btn-toggle-password" type="button" id="togglePassword">
                    <i class="bi bi-eye-slash" id="eyeIcon"></i>
                </button>
            </div>
        </div>

        <button type="submit" name="login" class="btn btn-login w-100 mt-2 shadow-sm">Login</button>

        <p class="text-center mt-4 mb-0 small text-muted">
            Belum punya akun? <a href="register.php">Daftar Sekarang</a>
        </p>

    </form>
</div>

<script>
    const passwordField = document.getElementById('passwordField');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {
        // Cek tipe input saat ini
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        
        // Ubah bentuk ikon mata (buka / coret)
        if (type === 'text') {
            eyeIcon.classList.remove('bi-eye-slash');
            eyeIcon.classList.add('bi-eye');
        } else {
            eyeIcon.classList.remove('bi-eye');
            eyeIcon.classList.add('bi-eye-slash');
        }
    });
</script>

</body>
</html>