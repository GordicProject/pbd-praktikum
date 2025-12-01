<?php
// penerimaan_detail.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// --- Ambil & validasi parameter ---
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: penerimaan.php');
    exit;
}

// --- Helper untuk escape output ---
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// --- Ambil data penerimaan (header) ---
$stmt = $pdo->prepare("
    SELECT 
        pn.*, 
        pg.idpengadaan,
        pg.subtotal_nilai    AS pgd_subtotal,
        pg.ppn               AS pgd_ppn,
        pg.total_nilai       AS pgd_total,
        v.nama_vendor, 
        u.username
    FROM penerimaan pn
    JOIN pengadaan pg ON pn.idpengadaan = pg.idpengadaan
    JOIN vendor v ON pg.vendor_idvendor = v.idvendor
    JOIN user u ON pn.iduser = u.iduser
    WHERE pn.idpenerimaan = ?
");
$stmt->execute([$id]);
$penerimaan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$penerimaan) {
    header('Location: penerimaan.php');
    exit;
}

// --- Ambil detail penerimaan (baris barang) ---
$stmt = $pdo->prepare("
    SELECT 
        dpn.*, 
        b.nama         AS nama_barang, 
        s.nama_satuan
    FROM detail_penerimaan dpn
    JOIN barang b ON dpn.barang_idbarang = b.idbarang
    JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dpn.idpenerimaan = ?
    ORDER BY dpn.iddetail_penerimaan ASC
");
$stmt->execute([$id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Hitung total penerimaan ---
$total_penerimaan = 0;
foreach ($details as $d) {
    $total_penerimaan += (float)$d['sub_total_terima'];
}

// --- Map status ---
$statusText  = ['A' => 'Diterima', 'B' => 'Selesai'];
$statusColor = ['A' => 'info',     'B' => 'success'];
$stKey       = $penerimaan['status'] ?? 'A';
$badgeText   = $statusText[$stKey] ?? 'Diterima';
$badgeColor  = $statusColor[$stKey] ?? 'info';

// --- Tanggal tampil ---
$tanggalTerima = !empty($penerimaan['created_at'])
    ? date('d/m/Y H:i', strtotime($penerimaan['created_at']))
    : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penerimaan #<?= e($penerimaan['idpenerimaan']) ?> - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        @media print {.no-print { display: none; }}
        body { background-color: #f8f9fa; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary no-print">
    <div class="container-fluid">
        <a class="navbar-brand" href="../index.php">
            <i class="bi bi-box-seam"></i> Sistem Inventory
        </a>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text text-white me-3">
                <i class="bi bi-person-circle"></i> <?= e($_SESSION['username'] ?? 'User') ?>
            </span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h2 class="mb-0"><i class="bi bi-file-text"></i> Detail Penerimaan #<?= e($penerimaan['idpenerimaan']) ?></h2>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-info">
                <i class="bi bi-printer"></i> Cetak
            </button>
            <a href="penerimaan.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Info Penerimaan -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Informasi Penerimaan</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td width="45%"><strong>ID Penerimaan</strong></td>
                            <td>: <?= e($penerimaan['idpenerimaan']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Terima</strong></td>
                            <td>: <?= e($tanggalTerima) ?></td>
                        </tr>
                        <tr>
                            <td><strong>ID Pengadaan</strong></td>
                            <td>:
                                <a href="pengadaan_detail.php?id=<?= e($penerimaan['idpengadaan']) ?>"
                                   class="badge bg-primary text-decoration-none">#<?= e($penerimaan['idpengadaan']) ?></a>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Vendor</strong></td>
                            <td>: <?= e($penerimaan['nama_vendor']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>User Penerima</strong></td>
                            <td>: <?= e($penerimaan['username']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Status</strong></td>
                            <td>:
                                <span class="badge bg-<?= e($badgeColor) ?>"><?= e($badgeText) ?></span>
                            </td>
                        </tr>
                        <?php // Opsional: tampilkan ringkasan nilai pengadaan ?>
                        <tr>
                            <td><strong>Ringkasan Pengadaan</strong></td>
                            <td>:
                                Subtotal Rp <?= number_format((float)$penerimaan['pgd_subtotal'], 0, ',', '.') ?>,
                                PPN Rp <?= number_format((float)$penerimaan['pgd_ppn'], 0, ',', '.') ?>,
                                Total Rp <strong><?= number_format((float)$penerimaan['pgd_total'], 0, ',', '.') ?></strong>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Total Nilai Penerimaan -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Total Nilai Penerimaan</h5>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <h2 class="text-success mb-1">Rp <?= number_format($total_penerimaan, 0, ',', '.') ?></h2>
                        <small class="text-muted">Total nilai barang yang diterima</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Barang -->
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-box-seam"></i> Detail Barang yang Diterima</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-success">
                    <tr>
                        <th style="width:60px">No</th>
                        <th>Nama Barang</th>
                        <th style="width:160px">Satuan</th>
                        <th style="width:160px" class="text-center">Jumlah Terima</th>
                        <th style="width:180px" class="text-end">Harga Satuan</th>
                        <th style="width:200px" class="text-end">Subtotal</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($details)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada detail penerimaan.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($details as $d): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= e($d['nama_barang']) ?></strong></td>
                                <td><?= e($d['nama_satuan']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-success">
                                        <?= number_format((float)$d['jumlah_terima'], 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td class="text-end">Rp <?= number_format((float)$d['harga_satuan_terima'], 0, ',', '.') ?></td>
                                <td class="text-end"><strong>Rp <?= number_format((float)$d['sub_total_terima'], 0, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                    <tfoot>
                    <tr class="table-light">
                        <td colspan="5" class="text-end"><strong>TOTAL NILAI PENERIMAAN</strong></td>
                        <td class="text-end">
                            <strong class="text-success fs-5">Rp <?= number_format($total_penerimaan, 0, ',', '.') ?></strong>
                        </td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Lihat Kartu Stok -->
    <div class="mt-3 mb-5 no-print">
        <a href="kartu_stok.php" class="btn btn-outline-primary">
            <i class="bi bi-journal-text"></i> Lihat Kartu Stok untuk Cek Perubahan Stok
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
