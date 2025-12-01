<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Filter tanggal
$tgl_dari   = isset($_GET['tgl_dari'])   && $_GET['tgl_dari']   !== '' ? $_GET['tgl_dari']   : date('Y-m-01');
$tgl_sampai = isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] !== '' ? $_GET['tgl_sampai'] : date('Y-m-d');

// Ambil semua barang aktif
$barangs = $pdo->query("
    SELECT idbarang, nama 
    FROM barang 
    WHERE status = 1 
    ORDER BY nama
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu Stok - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print { 
            .no-print { display:none!important; } 
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary no-print">
  <div class="container-fluid">
    <a class="navbar-brand" href="../index.php">Sistem Inventory</a>
    <div class="d-flex">
      <div class="navbar-text text-white me-3">
        <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)
      </div>
      <a class="btn btn-outline-light btn-sm" href="../logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Kartu Stok</h3>
        <a href="../index.php" class="btn btn-secondary">Kembali</a>
    </div>

    <!-- Filter Tanggal -->
    <div class="card mb-3 no-print">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-calendar"></i> Tanggal Dari</label>
                    <input type="date" name="tgl_dari" class="form-control" value="<?= htmlspecialchars($tgl_dari) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-calendar"></i> Tanggal Sampai</label>
                    <input type="date" name="tgl_sampai" class="form-control" value="<?= htmlspecialchars($tgl_sampai) ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Tampilkan
                    </button>
                </div>
            </form>
            <div class="mt-2">
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i> Menampilkan transaksi dari <strong><?= date('d/m/Y', strtotime($tgl_dari)) ?></strong> sampai <strong><?= date('d/m/Y', strtotime($tgl_sampai)) ?></strong>
                </small>
            </div>
        </div>
    </div>

    <?php if (empty($barangs)): ?>
        <div class="alert alert-warning">
            Tidak ada data barang aktif. Silakan tambah data barang terlebih dahulu.
        </div>
    <?php else: ?>

        <?php
        // LOOP SETIAP BARANG → TAMPILKAN KARTU STOK
        foreach ($barangs as $b):

            $idb          = $b['idbarang'];
            $nama_barang  = $b['nama'];

            // Hitung stok awal (stock terakhir sebelum tgl_dari)
            $stmt = $pdo->prepare("
                SELECT stock 
                FROM kartu_stok 
                WHERE idbarang = ? 
                  AND created_at < ?
                ORDER BY created_at DESC, idkartu_stok DESC 
                LIMIT 1
            ");
            $stmt->execute([$idb, $tgl_dari . ' 00:00:00']);
            $row       = $stmt->fetch();
            $stok_awal = $row ? (int)$row['stock'] : 0;

            // Ambil transaksi periode
            $stmt = $pdo->prepare("
                SELECT * 
                FROM kartu_stok 
                WHERE idbarang = ? 
                  AND created_at BETWEEN ? AND ?
                ORDER BY created_at ASC, idkartu_stok ASC
            ");
            $stmt->execute([$idb, $tgl_dari . ' 00:00:00', $tgl_sampai . ' 23:59:59']);
            $kartu_stok = $stmt->fetchAll();

            // Skip barang jika tidak ada transaksi
            if (empty($kartu_stok)) continue;
        ?>

        <!-- CARD UNTUK SATU BARANG -->
        <div class="card mb-4">
            <div class="card-header">
                <strong>Barang:</strong> <?= htmlspecialchars($nama_barang) ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-primary text-center">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Transaksi</th>
                                <th>Jumlah Masuk</th>
                                <th>Jumlah Keluar</th>
                                <th>Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($kartu_stok as $ks):
                                if ($ks['jenis_transaksi'] === 'I') {
                                    $badgeClass = 'success';
                                    $labelTrans = 'Masuk';
                                    $ketTrans   = 'Penerimaan #' . $ks['idtransaksi'];
                                } else {
                                    $badgeClass = 'danger';
                                    $labelTrans = 'Keluar';
                                    $ketTrans   = 'Penjualan #' . $ks['idtransaksi'];
                                }
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="text-center"><?= date('d/m/Y H:i', strtotime($ks['created_at'])) ?></td>
                                <td>
                                    <span class="badge bg-<?= $badgeClass ?>"><?= $labelTrans ?></span><br>
                                    <small class="text-muted"><?= htmlspecialchars($ketTrans) ?></small>
                                </td>
                                <td class="text-end">
                                    <?= $ks['masuk'] > 0 ? number_format($ks['masuk'], 0, ',', '.') : '-' ?>
                                </td>
                                <td class="text-end">
                                    <?= $ks['keluar'] > 0 ? number_format($ks['keluar'], 0, ',', '.') : '-' ?>
                                </td>
                                <td class="text-end">
                                    <strong><?= number_format($ks['stock'], 0, ',', '.') ?></strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php endforeach; // end foreach barang ?>
    <?php endif; // end jika ada barang ?>
</div>

</body>
</html>
