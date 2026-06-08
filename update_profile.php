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
        
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $ekstensi_diperbolehkan = array("jpg", "jpeg", "png");

        if (in_array($file_ext, $ekstensi_diperbolehkan)) {
            if ($file_size <= 2097152) {
                $nama_foto_baru = "user_" . $user_id . "_" . time() . "." . $file_ext;
                $folder_tujuan = "assets/img/" . $nama_foto_baru;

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

    // --- STRATEGI QUERY UPDATE AKUN (MySQL) ---
    if (!empty($password)) {
        $password_hashed = md5($password);
        
        if ($nama_foto_baru) {
            $query = "UPDATE users_sah SET nama = ?, telepon = ?, password = ?, foto = ? WHERE id = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("ssssi", $nama, $telepon, $password_hashed, $nama_foto_baru, $user_id);
        } else {
            $query = "UPDATE users_sah SET nama = ?, telepon = ?, password = ? WHERE id = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("sssi", $nama, $telepon, $password_hashed, $user_id);
        }
    } else {
        if ($nama_foto_baru) {
            $query = "UPDATE users_sah SET nama = ?, telepon = ?, foto = ? WHERE id = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("sssi", $nama, $telepon, $nama_foto_baru, $user_id);
        } else {
            $query = "UPDATE users_sah SET nama = ?, telepon = ? WHERE id = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("ssi", $nama, $telepon, $user_id);
        }
    }

    // Eksekusi query MySQL
    if ($stmt->execute()) {
        header("Location: profile.php?updated=1");
    } else {
        header("Location: profile.php?error=" . urlencode("Gagal menyimpan ke database: " . $koneksi->error));
    }

    $stmt->close();
} else {
    header("Location: profile.php");
}
?>