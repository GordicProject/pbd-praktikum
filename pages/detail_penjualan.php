<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

// Ambil data header penjualan
$stmt = $pdo->prepare("
    SELECT p.*, u.username, m.persen as margin_persen
    FROM penjualan p
    LEFT JOIN user u ON p.iduser = u.iduser
    LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
    WHERE p.idpenjualan = ?
");
$stmt->execute([$id]);
$penjualan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$penjualan) {
    header('Location: penjualan.php');
    exit;
}

// Ambil detail barang
$stmt = $pdo->prepare("
    SELECT dp.*, b.nama as nama_barang, b.jenis, s.nama_satuan
    FROM detail_penjualan dp
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.penjualan_idpenjualan = ?
    ORDER BY dp.iddetail_penjualan
");
$stmt->execute([$id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan - PBD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-4">


        <!-- Info Header -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Transaksi</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th width="150">Tanggal:</th>
                                <td><?= date('d/m/Y H:i', strtotime($penjualan['created_at'])) ?></td>
                            </tr>
                            <tr>
                                <th>User:</th>
                                <td><?= htmlspecialchars($penjualan['username']) ?></td>
                            </tr>
                            <tr>
                                <th>Margin:</th>
                                <td><?= number_format($penjualan['margin_persen'], 2) ?>%</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th width="150">Subtotal:</th>
                                <td class="text-end">Rp <?= number_format($penjualan['subtotal_nilai'], 0, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <th>PPN (11%):</th>
                                <td class="text-end">Rp <?= number_format($penjualan['ppn'], 0, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <th><strong>Total:</strong></th>
                                <td class="text-end"><strong class="text-primary">Rp <?= number_format($penjualan['total_nilai'], 0, ',', '.') ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Barang -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-box-seam"></i> Detail Barang</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th width="50">No</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Satuan</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($details as $d): 
                                $jenis_label = $d['jenis'] == 'A' ? 'Barang Jadi' : 'Barang Baku';
                                $jenis_badge = $d['jenis'] == 'A' ? 'primary' : 'warning';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($d['nama_barang']) ?></td>
                                <td><span class="badge bg-<?= $jenis_badge ?>"><?= $jenis_label ?></span></td>
                                <td><?= htmlspecialchars($d['nama_satuan']) ?></td>
                                <td class="text-end">Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
                                <td class="text-center"><?= $d['jumlah'] ?></td>
                                <td class="text-end">Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr>
                                <th colspan="6" class="text-end">Subtotal:</th>
                                <th class="text-end">Rp <?= number_format($penjualan['subtotal_nilai'], 0, ',', '.') ?></th>
                            </tr>
                            <tr>
                                <th colspan="6" class="text-end">PPN (11%):</th>
                                <th class="text-end">Rp <?= number_format($penjualan['ppn'], 0, ',', '.') ?></th>
                            </tr>
                            <tr class="table-primary">
                                <th colspan="6" class="text-end">TOTAL:</th>
                                <th class="text-end">Rp <?= number_format($penjualan['total_nilai'], 0, ',', '.') ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tombol Cetak -->
        <div class="text-center mt-4 mb-5">
            <button onclick="window.print()" class="btn btn-lg btn-info">
                <i class="bi bi-printer"></i> Cetak
            </button>
            <a href="penjualan.php" class="btn btn-lg btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        @media print {
            .btn, .card-header { 
                display: none !important; 
            }
            body {
                padding: 20px;
            }
        }
    </style>
</body>
</html>
