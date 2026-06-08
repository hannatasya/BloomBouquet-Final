<?php
// Pengaturan Kredensial Database MySQL
$host     = "localhost";
$port     = "3306";          // Port default MySQL
$db_name  = "db_bouquet"; // Nama database MySQL kamu
$username = "root";          // Sesuaikan username MySQL kamu
$password = "";              // Sesuaikan password MySQL kamu (kosong jika XAMPP default)

// Melakukan koneksi menggunakan mysqli
$koneksi = new mysqli($host, $username, $password, $db_name, (int)$port);

// Cek apakah koneksi berhasil atau gagal
if ($koneksi->connect_error) {
    die("Koneksi ke Database MySQL Gagal: " . $koneksi->connect_error);
}

// Set charset UTF-8 agar karakter Indonesia tampil benar
$koneksi->set_charset("utf8");
?>