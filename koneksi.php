<?php
// 1. Pengaturan Kredensial Database Oracle Anda
$username = "system";       // Sesuaikan dengan username Oracle Anda (misal: system, hr, atau user buatanmu)
$password = "HANNA123";     // Ubah dengan password database Oracle Anda
$host     = "localhost";    
$port     = "1521";         // Port default Oracle
$sid      = "FREE";         // UNTUK ORACLE 23ai/26ai, SID defaultnya biasanya 'FREE' (atau 'xe' jika pakai versi Express lama)

// 2. Membuat connection string (Easy Connect syntax)
$db_connection_string = "//" . $host . ":" . $port . "/" . $sid;

// 3. Melakukan koneksi menggunakan oci_connect
$koneksi = oci_connect($username, $password, $db_connection_string);

// 4. Cek apakah koneksi berhasil atau gagal
if (!$koneksi) {
    // Jika gagal, ambil pesan error langsung dari Oracle
    $error = oci_error();
    die("Koneksi ke Database Oracle Gagal: " . $error['message']);
} else {
    // Bagian ini dimatikan agar tidak membocorkan teks ke layar sebelum proses redirect/pindah halaman di file login selesai
    // echo "Koneksi ke Database Oracle Berhasil! Siap digunakan.";
}
?>