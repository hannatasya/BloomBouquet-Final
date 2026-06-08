<?php
if(session_status() == PHP_SESSION_NONE) session_start();
include 'koneksi.php';

// Ambil data foto terbaru dari database jika user sudah login
$foto_profile = '';
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $query_nav = "SELECT foto FROM users_sah WHERE id = ?";
    $stmt_nav = $koneksi->prepare($query_nav);
    $stmt_nav->bind_param("i", $user_id);
    $stmt_nav->execute();
    $result_nav = $stmt_nav->get_result();
    $row_nav = $result_nav->fetch_assoc();
    
    if ($row_nav && !empty($row_nav['foto'])) {
        $foto_profile = $row_nav['foto'];
    }
    $stmt_nav->close();
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
.navbar-avatar-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 2px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.85rem;
    color: #ff6fa5;
    background: white;
    overflow: hidden;
    transition: transform 0.2s;
}
.navbar-avatar-circle:hover {
    transform: scale(1.05);
}
.navbar-avatar-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
/* Style tambahan agar ukuran icon keranjang proporsional */
.nav-icon-cart {
    font-size: 1.25rem;
    transition: color 0.2s;
}
</style>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background:#ff6fa5;">
    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">꩜ Bloom Bouquet</a>

        <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menu">

            <ul class="navbar-nav ms-auto align-items-center">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-medium" href="#" id="navbarDropdownMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Categories
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow" aria-labelledby="navbarDropdownMenu" style="background-color: #ffffff;">
                        <li><a class="dropdown-item py-2 text-dark" href="kategori.php?nama=graduation">🎓 Graduation</a></li>
                        <li><a class="dropdown-item py-2 text-dark" href="kategori.php?nama=luxury">👑 Luxury</a></li>
                        <li><a class="dropdown-item py-2 text-dark" href="kategori.php?nama=romantic">💖 Romantic</a></li>
                    </ul>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link" href="keranjang.php" title="Keranjang Belanja">
                        <i class="bi bi-cart3 nav-icon-cart"></i>
                    </a>
                </li>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item ms-2">
                        <a class="nav-link p-0" href="profile.php" title="Profil Saya">
                            <div class="navbar-avatar-circle">
                                <?php if(!empty($foto_profile) && file_exists('assets/img/' . $foto_profile)): ?>
                                    <img src="assets/img/<?= htmlspecialchars($foto_profile) ?>" alt="Profile">
                                <?php else: ?>
                                    <?= strtoupper(substr(htmlspecialchars($_SESSION['user_nama'] ?? 'U'), 0, 1)); ?>
                                <?php endif; ?>
                            </div>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login/Register</a>
                    </li>
                <?php endif; ?>

            </ul>

        </div>
    </div>
</nav>