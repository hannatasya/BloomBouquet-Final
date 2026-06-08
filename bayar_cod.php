<?php
// Ambil status terbaru dari database Oracle untuk halaman COD
$invoice_id = isset($_GET['invoice']) ? intval($_GET['invoice']) : 0;

if ($invoice_id > 0) {
    $query_status = "SELECT status FROM orders_sah WHERE id = :id";
    $stmt_status = oci_parse($koneksi, $query_status);
    oci_bind_by_name($stmt_status, ":id", $invoice_id);
    oci_execute($stmt_status);
    $order_data = oci_fetch_array($stmt_status, OCI_ASSOC);
    oci_free_statement($stmt_status);

    $status_sekarang = strtoupper($order_data['STATUS'] ?? 'PENDING');
} else {
    $status_sekarang = 'PENDING';
}
?>
<div class="d-grid gap-2 col-11 col-md-8 mx-auto my-4">
    <?php if ($status_sekarang == 'PAID' || $status_sekarang == 'SELESAI'): ?>
        
        <a href="download_struk.php?id=<?= $invoice_id ?>" class="btn btn-success rounded-pill py-3 fw-bold shadow" target="_blank" style="background: linear-gradient(135deg, #2ec4b6 0%, #0cbaba 100%); border: none;">
            <i class="bi bi-file-earmark-arrow-down-fill me-2"></i> Pesanan Selesai! Unduh Struk Resmi
        </a>
        <div class="text-center">
            <span class="badge bg-success rounded-pill px-3 py-2 mt-2">Status: PAID (Lunas via COD)</span>
        </div>

    <?php else: ?>
        
        <div class="alert alert-warning text-center rounded-pill py-3 small">
            <i class="bi bi-truck me-2"></i> Pesanan COD Sedang Diproses. Struk akan tersedia setelah kurir menerima pembayaran dan admin memperbarui status menjadi <strong>Paid</strong>.
        </div>
        <a href="index.php" class="btn btn-secondary rounded-pill py-2">Kembali ke Beranda</a>

    <?php endif; ?>
</div>