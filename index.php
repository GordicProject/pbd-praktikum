<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'config/database.php';

// Hitung statistik (TANPA FUNCTION)
$totalBarang = $pdo->query("SELECT COUNT(*) FROM barang WHERE status=1")->fetchColumn();
$totalVendor = $pdo->query("SELECT COUNT(*) FROM vendor WHERE status='A'")->fetchColumn();
$totalPengadaan = $pdo->query("SELECT COUNT(*) FROM pengadaan")->fetchColumn();
$totalPenjualan = $pdo->query("SELECT COUNT(*) FROM penjualan")->fetchColumn();

// Data barang terbaru (TANPA VIEW, PAKAI QUERY LANGSUNG)
$barangTerbaru = $pdo->query("
    SELECT 
        b.idbarang,
        b.nama as nama_barang,
        b.jenis,
        s.nama_satuan,
        b.harga as harga_beli,
        COALESCE(
            (SELECT stock 
             FROM kartu_stok ks 
             WHERE ks.idbarang = b.idbarang 
             ORDER BY ks.idkartu_stok DESC 
             LIMIT 1), 0
        ) as stok_tersedia
    FROM barang b
    JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE b.status = 1
    ORDER BY b.idbarang DESC
    LIMIT 10
")->fetchAll();
?>  
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: calc(100vh - 56px);
            background: #f8f9fa;
        }
        .stat-card {
            position: relative;
            overflow: hidden;
        }
        .stat-icon {
            font-size: 3rem;
            opacity: 0.3;
            position: absolute;
            right: 20px;
            bottom: 10px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-box-seam"></i> Sistem Inventory
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text text-white me-3">
                    <i class="bi bi-person-circle"></i> <?= $_SESSION['username'] ?> (<?= $_SESSION['role'] ?>)
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-3">
                <div class="list-group">
                    <a href="index.php" class="list-group-item list-group-item-action active">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a href="pages/barang.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-box"></i> Data Barang
                    </a>
                    <a href="pages/satuan.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-rulers"></i> Data Satuan
                    </a>
                    <a href="pages/vendor.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-truck"></i> Data Vendor
                    </a>
                    <a href="pages/user.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-people"></i> Data User
                    </a>
                    <a href="pages/role.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-shield-check"></i> Data Role
                    </a>
                    <a href="pages/margin_penjualan.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-percent"></i> Margin Penjualan
                    </a>
                    <hr>
                    <a href="pages/pengadaan.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-cart-plus"></i> Pengadaan
                    </a>
                    <a href="pages/penerimaan.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-inbox"></i> Penerimaan
                    </a>
                    <a href="pages/penjualan.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-cash-coin"></i> Penjualan
                    </a>        
                    </a>
                    <hr>
                    <a href="pages/kartu_stok.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-journal-text"></i> Kartu Stok
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-4">Dashboard</h2>
                
                <!-- Statistik Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary stat-card">
                            <div class="card-body">
                                <h6 class="card-title">Total Barang</h6>
                                <h2 class="mb-0"><?= $totalBarang ?></h2>
                                <i class="bi bi-box stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success stat-card">
                            <div class="card-body">
                                <h6 class="card-title">Total Vendor</h6>
                                <h2 class="mb-0"><?= $totalVendor ?></h2>
                                <i class="bi bi-truck stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning stat-card">
                            <div class="card-body">
                                <h6 class="card-title">Total Pengadaan</h6>
                                <h2 class="mb-0"><?= $totalPengadaan ?></h2>
                                <i class="bi bi-cart-plus stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info stat-card">
                            <div class="card-body">
                                <h6 class="card-title">Total Penjualan</h6>
                                <h2 class="mb-0"><?= $totalPenjualan ?></h2>
                                <i class="bi bi-cash-coin stat-icon"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Barang Terbaru -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-box"></i> Barang Terbaru</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Barang</th>
                                        <th>Jenis</th>
                                        <th>Satuan</th>
                                        <th>Harga</th>
                                        <th>Stok</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($barangTerbaru as $brg): ?>
                                    <tr>
                                        <td><?= $brg['idbarang'] ?></td>
                                        <td><?= $brg['nama_barang'] ?></td>
                                        <td><?= htmlspecialchars($brg['jenis']) ?></td>
                                        <td><?= $brg['nama_satuan'] ?></td>
                                        <td>Rp <?= number_format($brg['harga_beli'], 0, ',', '.') ?></td>
                                        <td>
                                            <span class="badge <?= $brg['stok_tersedia'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                                <?= $brg['stok_tersedia'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">Aktif</span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>