<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Filter status
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Ambil data pengadaan dengan filter
$query = "SELECT p.*, v.nama_vendor, u.username,
          (SELECT SUM(jumlah) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan) as total_barang
          FROM pengadaan p 
          JOIN vendor v ON p.vendor_idvendor = v.idvendor
          JOIN user u ON p.user_iduser = u.iduser";

// Tambahkan WHERE jika ada filter
if ($filter_status !== 'all') {
    $query .= " WHERE p.status = :status";
}

$query .= " ORDER BY p.idpengadaan DESC";

$stmt = $pdo->prepare($query);
if ($filter_status !== 'all') {
    $stmt->bindParam(':status', $filter_status);
}
$stmt->execute();
$pengadaan = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengadaan - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-box-seam"></i> Sistem Inventory
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text text-white me-3">
                    <i class="bi bi-person-circle"></i> <?= $_SESSION['username'] ?> (<?= $_SESSION['role'] ?>)
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-cart-plus"></i> Data Pengadaan</h2>
            <div>
                <a href="pengadaan_form.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Tambah Pengadaan
                </a>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Vendor</th>
                                <th>User</th>
                                <th>Total Barang</th>
                                <th>Subtotal</th>
                                <th>PPN (11%)</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pengadaan as $p): ?>
                            <tr>
                                <td><?= $p['idpengadaan'] ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($p['timestamp'])) ?></td>
                                <td><?= $p['nama_vendor'] ?></td>
                                <td><?= $p['username'] ?></td>
                                <td><span class="badge bg-secondary"><?= number_format($p['total_barang'], 0, ',', '.') ?> pcs</span></td>
                                <td>Rp <?= number_format($p['subtotal_nilai'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($p['ppn'], 0, ',', '.') ?></td>
                                <td><strong>Rp <?= number_format($p['total_nilai'], 0, ',', '.') ?></strong></td>
                                <td>
                                    <?php
                                    $statusText = ['A'=>'Pending', 'B'=>'Proses', 'C'=>'Selesai'];
                                    $statusColor = ['A'=>'danger', 'B'=>'info', 'C'=>'success'];
                                    ?>
                                    <span class="badge bg-<?= $statusColor[$p['status']] ?>">
                                        <?= $statusText[$p['status']] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="pengadaan_detail.php?id=<?= $p['idpengadaan'] ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>