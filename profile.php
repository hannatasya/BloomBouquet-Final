<?php
session_start();
include 'koneksi.php';

// Pastikan session menggunakan ID yang benar
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- 1. Ambil data user terbaru (Oracle Style) ---
$query_user = "SELECT * FROM users_sah WHERE id = :user_id_prm";
$stmt_user = oci_parse($koneksi, $query_user);
oci_bind_by_name($stmt_user, ":user_id_prm", $user_id);
oci_execute($stmt_user);
$user = oci_fetch_array($stmt_user, OCI_ASSOC);

// --- 2. Ambil riwayat keranjang dari Session ---
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

// --- 3. Ambil riwayat pesanan (Oracle Style) ---
$query_order = "SELECT ID, TO_CHAR(TGL_ORDER, 'DD-MM-YYYY HH24:MI') AS TGL_FORMAT, TOTAL, STATUS FROM orders_sah WHERE user_id = :user_id_prm ORDER BY id DESC";
$stmt_order = oci_parse($koneksi, $query_order);
oci_bind_by_name($stmt_order, ":user_id_prm", $user_id);
oci_execute($stmt_order);

$orders = [];
while($row = oci_fetch_array($stmt_order, OCI_ASSOC)){
    $orders[] = $row;
}

$updated = isset($_GET['updated']);
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Bloom Bouquet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #fff5f8; padding-bottom: 60px; color: #4a4a4a; }
        
        /* KODE BARU: Navbar Sticky agar tidak ikut scroll */
        .navbar { 
            background: #ff6fa5 !important; 
            position: sticky; 
            top: 0; 
            z-index: 1000; 
        }

        .profile-header { background: linear-gradient(135deg, #ff75a0 0%, #ff4f8b 100%); color: white; padding: 40px 30px; border-radius: 24px; box-shadow: 0 10px 25px rgba(255, 79, 139, 0.25); margin-bottom: 35px; margin-top: 30px; }
        
        .avatar-container { width: 90px; height: 90px; position: relative; }
        .avatar-circle { width: 100%; height: 100%; border: 3px solid white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; font-weight: 700; color: white; overflow: hidden; background: rgba(255, 255, 255, 0.2); }
        .avatar-circle img { width: 100%; height: 100%; object-fit: cover; }
        
        .card-custom { background: white; border: none; border-radius: 20px; box-shadow: 0 8px 20px rgba(255, 111, 165, 0.06); transition: transform 0.2s; margin-bottom: 30px; padding: 25px; }
        .section-title { color: #ff4f8b; font-weight: 700; font-size: 1.2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .section-title i { background: #fff0f5; color: #ff4f8b; padding: 8px; border-radius: 10px; font-size: 1.1rem; }
        .info-label { font-size: 0.85rem; color: #a0a0a0; margin-bottom: 2px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 1rem; color: #2d2d2d; font-weight: 600; margin-bottom: 15px; }
        .table-custom { border-collapse: separate; border-spacing: 0 10px; margin-top: -10px; }
        .table-custom thead th { border: none; color: #9c9c9c; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; padding: 12px; }
        .table-custom tbody tr { background: #fff9fb; border-radius: 12px; box-shadow: 0 2px 5px rgba(0,0,0,0.01); transition: all 0.2s; }
        .table-custom tbody tr:hover { background: #fff0f5; transform: scale(1.005); }
        .table-custom tbody td { border: none; padding: 16px 12px; }
        .table-custom tbody tr td:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        .table-custom tbody tr td:last-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }
        .btn-primary-custom { background: #ff4f8b; color: white; border: none; border-radius: 12px; padding: 12px 20px; font-weight: 600; font-size: 0.95rem; box-shadow: 0 5px 15px rgba(255, 79, 139, 0.2); transition: all 0.2s; }
        .btn-primary-custom:hover { background: #e03e74; color: white; transform: translateY(-1px); box-shadow: 0 7px 18px rgba(255, 79, 139, 0.3); }
        .btn-toggle-password { border: 1px solid #dee2e6; border-left: none; background: transparent; color: #ff4f8b; transition: 0.2s; }
        .btn-toggle-password:hover { background-color: #fff0f5; color: #e03e74; }
        .input-custom { border-radius: 12px; padding: 11px 15px; border: 1px solid #e2e8f0; font-size: 0.95rem; }
        .input-custom:focus { border-color: #ff75a0; box-shadow: 0 0 0 3px rgba(255, 117, 160, 0.15); }
        .status-badge { font-weight: 600; font-size: 0.8rem; padding: 6px 14px; border-radius: 20px; text-transform: capitalize; }
        
        .tr-cancelled { background-color: #f8f9fa !important; opacity: 0.6; }
        .tr-cancelled td { color: #6c757d !important; text-decoration: line-through; }
        .tr-cancelled .status-badge { text-decoration: none !important; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container" style="max-width: 1050px;">
    <div class="profile-header d-flex flex-column flex-sm-row align-items-center gap-4 text-center text-sm-start">
        <div class="avatar-container">
            <div class="avatar-circle">
                <?php if(!empty($user['FOTO']) && file_exists('assets/img/' . $user['FOTO']) && $user['FOTO'] !== 'default_avatar.png'): ?>
                    <img src="assets/img/<?= htmlspecialchars($user['FOTO']) ?>" alt="Foto Profil">
                <?php else: ?>
                    <?= strtoupper(substr(htmlspecialchars($user['NAMA'] ?? 'B'), 0, 1)) ?>
                <?php endif; ?>
            </div>
        </div>
        <div>
            <span class="badge bg-white text-dark mb-1 px-3 py-1 fw-bold rounded-pill" style="opacity: 0.9; font-size: 0.75rem;">PELANGGAN SETIA</span>
            <h2 class="fw-bold m-0 mt-1">Halo, <?= htmlspecialchars($user['NAMA'] ?? 'Pelanggan') ?>!</h2>
            <p class="m-0 text-white-50 small mt-1">Selamat datang kembali di dashboard akun Bloom Bouquet Anda.</p>
        </div>
    </div>

    <?php if($updated): ?>
        <div class="alert alert-success border-0 text-center rounded-4 shadow-sm mb-4 py-3 fw-medium">
            <i class="bi bi-check-circle-fill me-2"></i> Profil & Foto Anda sukses diperbarui!
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger border-0 text-center rounded-4 shadow-sm mb-4 py-3 fw-medium">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-5">
            <div class="card-custom">
                <h4 class="section-title"><i class="bi bi-person-bounding-box"></i> Ringkasan Akun</h4>
                <div class="mt-3">
                    <div class="info-label">Nama Lengkap</div>
                    <div class="info-value"><?= htmlspecialchars($user['NAMA'] ?? '-') ?></div>
                    
                    <div class="info-label">Alamat Email</div>
                    <div class="info-value"><?= htmlspecialchars($user['EMAIL'] ?? '-') ?></div>
                    
                    <div class="info-label">Nomor Telepon</div>
                    <div class="info-value"><?= htmlspecialchars($user['TELEPON'] ?? '-') ?></div>
                </div>
            </div>

            <div class="card-custom">
                <h4 class="section-title"><i class="bi bi-gear-fill"></i> Pengaturan Profil</h4>
                <form method="POST" action="update_profile.php" enctype="multipart/form-data" class="mt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Foto Profil Baru</label>
                        <input type="file" name="foto_profile" class="form-control input-custom" accept="image/*">
                        <div class="form-text text-muted" style="font-size: 0.75rem;">Format wajib: JPG, JPEG, atau PNG (Max. 2MB).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control input-custom" value="<?= htmlspecialchars($user['NAMA'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">No. Telepon</label>
                        <input type="text" name="telepon" class="form-control input-custom" value="<?= htmlspecialchars($user['TELEPON'] ?? '') ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary">Password Baru</label>
                        <div class="input-group">
                            <input type="password" name="password" id="passwordField" class="form-control input-custom" placeholder="Kosongkan jika tidak diganti" style="border-top-right-radius:0; border-bottom-right-radius:0;">
                            <button class="btn btn-toggle-password" type="button" id="togglePassword" style="border-top-right-radius:12px; border-bottom-right-radius:12px;">
                                <i class="bi bi-eye-slash" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary-custom w-100">Simpan Perubahan</button>
                </form>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card-custom">
                <h4 class="section-title"><i class="bi bi-cart3"></i> Keranjang Saat Ini</h4>
                <?php if(count($cart) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom align-middle m-0">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = 0;
                                foreach($cart as $id => $item): 
                                    $subtotal = $item['harga'] * $item['qty'];
                                    $total += $subtotal;
                                ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($item['nama']) ?></td>
                                    <td class="text-center text-secondary fw-medium"><?= $item['qty'] ?>x</td>
                                    <td class="text-end fw-bold text-dark">Rp <?= number_format($subtotal,0,',','.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr style="background: transparent; box-shadow: none;">
                                    <td colspan="2" class="text-end fw-bold text-secondary pt-4">Total Belanja:</td>
                                    <td class="text-end fw-bold pt-4 fs-5" style="color: #ff4f8b;">Rp <?= number_format($total,0,',','.') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-basket3 text-black-50 fs-2 d-block mb-2"></i>
                        <span class="small">Keranjang Anda masih kosong nih.</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-custom">
                <h4 class="section-title"><i class="bi bi-clock-history"></i> Riwayat Pemesanan</h4>
                <?php if(count($orders) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom align-middle m-0">
                            <thead>
                                <tr>
                                    <th>No. Invoice</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($orders as $o): 
                                    $no_invoice = "BB-" . str_pad($o['ID'], 5, "0", STR_PAD_LEFT);
                                    $status = isset($o['STATUS']) ? strtolower($o['STATUS']) : 'pending';
                                    $badge_color = "bg-warning text-dark"; 
                                    $row_class = ""; 
                                    
                                    if($status == 'paid' || $status == 'sukses' || $status == 'lunas' || $status == 'selesai') {
                                        $badge_color = "bg-success text-white";
                                    } elseif($status == 'batal' || $status == 'cancel' || $status == 'ditolak') {
                                        $badge_color = "bg-secondary text-white";
                                        $row_class = "tr-cancelled"; 
                                    }
                                ?>
                                <tr class="<?= $row_class ?>">
                                    <td class="fw-bold"><?= $no_invoice ?></td>
                                    <td class="small"><?= $o['TGL_FORMAT'] ?></td>
                                    <td class="fw-bold <?= $status != 'cancel' && $status != 'batal' ? 'text-danger' : '' ?>">Rp <?= number_format($o['TOTAL'],0,',','.') ?></td>
                                    <td>
                                        <span class="badge status-badge <?= $badge_color ?>"><?= htmlspecialchars($o['STATUS'] ?? 'Pending') ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php if($status == 'paid' || $status == 'sukses' || $status == 'lunas' || $status == 'selesai'): ?>
                                            <a href="download_struk.php?id=<?= $o['ID'] ?>" class="btn btn-sm btn-success rounded-pill px-3 py-1" target="_blank" style="font-size: 0.8rem; font-weight: 500;">
                                                <i class="bi bi-file-earmark-arrow-down-fill"></i> Struk
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light text-muted rounded-pill px-3 py-1" disabled style="font-size: 0.8rem; cursor: not-allowed;">
                                                <i class="bi bi-lock-fill"></i> Proses
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-receipt text-black-50 fs-2 d-block mb-2"></i>
                        <span class="small">Belum ada transaksi pemesanan yang tercatat.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="text-center mt-3">
        <a href="logout.php" class="btn btn-link text-danger text-decoration-none fw-semibold small">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar Dari Akun (Logout)
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const passwordField = document.getElementById('passwordField');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        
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