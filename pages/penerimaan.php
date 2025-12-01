<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Ambil data penerimaan dengan total nilai
$penerimaan = $pdo->query("
    SELECT 
        pn.*, 
        pg.idpengadaan, 
        v.nama_vendor, 
        u.username,
        (SELECT SUM(sub_total_terima) FROM detail_penerimaan WHERE idpenerimaan = pn.idpenerimaan) as total_nilai,
        (SELECT SUM(jumlah_terima) FROM detail_penerimaan WHERE idpenerimaan = pn.idpenerimaan) as total_barang
    FROM penerimaan pn
    JOIN pengadaan pg ON pn.idpengadaan = pg.idpengadaan
    JOIN vendor v ON pg.vendor_idvendor = v.idvendor
    JOIN user u ON pn.iduser = u.iduser
    ORDER BY pn.idpenerimaan DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penerimaan Barang - Sistem Inventory</title>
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
                <a href="../logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-inbox"></i> Data Penerimaan Barang</h2>
            <div>
                <a href="penerimaan_form.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Tambah Penerimaan
                </a>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-inbox-fill"></i> Daftar Penerimaan</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-success">
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>ID Pengadaan</th>
                                <th>Vendor</th>
                                <th>User Penerima</th>
                                <th>Total Barang</th>
                                <th>Total Nilai</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($penerimaan) > 0): ?>
                                <?php foreach($penerimaan as $pn): ?>
                                <tr>
                                    <td><strong>#<?= $pn['idpenerimaan'] ?></strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($pn['created_at'])) ?></td>
                                    <td>
                                        <a href="pengadaan_detail.php?id=<?= $pn['idpengadaan'] ?>" class="badge bg-primary">
                                            Pengadaan #<?= $pn['idpengadaan'] ?>
                                        </a>
                                    </td>
                                    <td><?= $pn['nama_vendor'] ?></td>
                                    <td><?= $pn['username'] ?></td>
                                    <td><span class="badge bg-secondary"><?= number_format($pn['total_barang'], 0, ',', '.') ?> pcs</span></td>
                                    <td><strong>Rp <?= number_format($pn['total_nilai'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        <?php
                                        $statusText = ['A'=>'Pending', 'B'=>'Proses', 'C'=>'Selesai'];
                                        $statusColor = ['A'=>'info', 'B'=>'warning', 'C'=>'success'];
                                        ?>
                                        <span class="badge bg-<?= $statusColor[$pn['status'] ?? 'A'] ?>">
                                            <?= $statusText[$pn['status'] ?? 'A'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="penerimaan_detail.php?id=<?= $pn['idpenerimaan'] ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted">Belum ada data penerimaan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>