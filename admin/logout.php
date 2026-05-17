<?php
session_start();

// Menghapus semua data session yang tersimpan
session_unset();
session_destroy();

// Tendang balik ke halaman login admin
header("Location: login.php");
exit;
?>