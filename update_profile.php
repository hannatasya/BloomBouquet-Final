<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['update_profile'])) {
    $user_id = $_SESSION['user_id'];
    $nama = htmlspecialchars($_POST['nama']);
    $telepon = htmlspecialchars($_POST['telepon']);
    $password = $_POST['password'];

    // --- LOGIKA PROSES UPLOAD FOTO PROFIL ---
    $nama_foto_baru = null;
    if (isset($_FILES['foto_profile']) && $_FILES['foto_profile']['error'] == 0) {
        $file_name = $_FILES['foto_profile']['name'];
        $file_size = $_FILES['foto_profile']['size'];
        $file_tmp = $_FILES['foto_profile']['tmp_name'];
        
        // Ambil ekstensi file gambar (.jpg, .png, dll)
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $ekstensi_diperbolehkan = array("jpg", "jpeg", "png");

        // Validasi Ekstensi Gambar
        if (in_array($file_ext, $ekstensi_diperbolehkan)) {
            // Validasi Ukuran File (Maksimal 2MB)
            if ($file_size <= 2097152) {
                // Buat nama file unik berdasarkan waktu agar tidak duplikat di folder
                $nama_foto_baru = "user_" . $user_id . "_" . time() . "." . $file_ext;
                
                // Jalur ke assets/img/ sesuai struktur folder proyekmu
                $folder_tujuan = "assets/img/" . $nama_foto_baru;

                // Pindahkan file asli ke folder assets/img/
                if (!move_uploaded_file($file_tmp, $folder_tujuan)) {
                    header("Location: profile.php?error=" . urlencode("Gagal mengunggah file gambar ke server."));
                    exit;
                }
            } else {
                header("Location: profile.php?error=" . urlencode("Ukuran file terlalu besar! Maksimal 2MB."));
                exit;
            }
        } else {
            header("Location: profile.php?error=" . urlencode("Format file salah! Gunakan format JPG, JPEG, atau PNG."));
            exit;
        }
    }

    // --- STRATEGI QUERY UPDATE AKUN (Oracle OCI8) ---
    // Mengubah semua nama bind variable menjadi awalan :v_ agar dijamin aman dari reserved keywords Oracle
    if (!empty($password)) {
        $password_hashed = md5($password);
        
        if ($nama_foto_baru) {
            $query = "UPDATE users_sah SET nama = :v_nama, telepon = :v_telepon, password = :v_password, foto = :v_foto WHERE id = :v_uid";
        } else {
            $query = "UPDATE users_sah SET nama = :v_nama, telepon = :v_telepon, password = :v_password WHERE id = :v_uid";
        }
    } else {
        if ($nama_foto_baru) {
            $query = "UPDATE users_sah SET nama = :v_nama, telepon = :v_telepon, foto = :v_foto WHERE id = :v_uid";
        } else {
            $query = "UPDATE users_sah SET nama = :v_nama, telepon = :v_telepon WHERE id = :v_uid";
        }
    }

    // Siapkan statement Oracle
    $stmt = oci_parse($koneksi, $query);
    
    // Bind variabel standar dengan nama baru
    oci_bind_by_name($stmt, ":v_nama", $nama);
    oci_bind_by_name($stmt, ":v_telepon", $telepon);
    oci_bind_by_name($stmt, ":v_uid", $user_id);
    
    // Bind tambahan jika password/foto diisi
    if (!empty($password)) {
        oci_bind_by_name($stmt, ":v_password", $password_hashed);
    }
    if ($nama_foto_baru) {
        oci_bind_by_name($stmt, ":v_foto", $nama_foto_baru);
    }

    // Eksekusi query ke Oracle
    $execute = oci_execute($stmt);

    if ($execute) {
        oci_commit($koneksi); // Simpan permanen perubahan di Oracle
        header("Location: profile.php?updated=1");
    } else {
        $e = oci_error($stmt);
        header("Location: profile.php?error=" . urlencode("Gagal menyimpan ke database: " . $e['message']));
    }

    oci_free_statement($stmt);
} else {
    header("Location: profile.php");
}
?>