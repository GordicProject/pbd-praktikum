<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Validasi & ambil id
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: pengadaan.php");
    exit;
}

// Ambil header pengadaan
$stmt = $pdo->prepare("
    SELECT p.*, v.nama_vendor, u.username
    FROM pengadaan p
    JOIN vendor v ON p.vendor_idvendor = v.idvendor
    JOIN user u   ON p.user_iduser = u.iduser
    WHERE p.idpengadaan = ?
");
$stmt->execute([$id]);
$peng = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$peng) {
    header("Location: pengadaan.php");
    exit;
}

// ==================== FUNCTION MySQL ====================
// Memanggil: fn_hitung_sub_total(jumlah, harga)
// Fungsi: Hitung subtotal = jumlah × harga
// =========================================================
// Ambil detail item
$stmt = $pdo->prepare("
    SELECT 
        dp.iddetail_pengadaan, 
        dp.harga_satuan, 
        dp.jumlah, 
        fn_hitung_sub_total(dp.jumlah, dp.harga_satuan) AS sub_total,
        b.nama AS nama_barang, 
        s.nama_satuan
    FROM detail_pengadaan dp
    JOIN barang b ON b.idbarang = dp.idbarang
    JOIN satuan s ON s.idsatuan = b.idsatuan
    WHERE dp.idpengadaan = ?
    ORDER BY dp.iddetail_pengadaan ASC
");
$stmt->execute([$id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function rupiah($n){ return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Pengadaan #<?= htmlspecialchars($peng['idpengadaan']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="../index.php"><i class="bi bi-box-seam"></i> Sistem Inventory</a>
    <div class="navbar-nav ms-auto">
      <span class="navbar-text text-white me-3"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
      <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container-fluid mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-file-text"></i> Detail Pengadaan #<?= htmlspecialchars($peng['idpengadaan']) ?></h2>
    <div>
      <a href="pengadaan.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
  </div>

  <!-- Header Pengadaan -->
  <div class="row g-3 mb-4">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header bg-primary text-white"><strong>Informasi Pengadaan</strong></div>
        <div class="card-body">
          <table class="table table-borderless mb-0">
            <tr><td width="35%">ID</td><td>: <?= htmlspecialchars($peng['idpengadaan']) ?></td></tr>
            <tr><td>Tanggal</td><td>: <?= $peng['timestamp'] ? date('d/m/Y H:i', strtotime($peng['timestamp'])) : '-' ?></td></tr>
            <tr><td>Vendor</td><td>: <?= htmlspecialchars($peng['nama_vendor']) ?></td></tr>
            <tr><td>User</td><td>: <?= htmlspecialchars($peng['username']) ?></td></tr>
            <tr><td>Status</td>
              <td>:
                <?php
                  $statusText  = ['A'=>'Pending','B'=>'Diproses','C'=>'Selesai'];
                  $statusColor = ['A'=>'warning','B'=>'info','C'=>'success'];
                  $st = $peng['status'] ?? 'A';
                ?>
                <span class="badge bg-<?= $statusColor[$st] ?? 'secondary' ?>"><?= $statusText[$st] ?? $st ?></span>
              </td>
            </tr>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-success text-white"><strong>Ringkasan Pembayaran</strong></div>
        <div class="card-body">
          <table class="table mb-0">
            <tr><th width="35%">Subtotal</th><td class="text-end"><?= rupiah($peng['subtotal_nilai'] ?? 0) ?></td></tr>
            <tr><th>PPN (11%)</th><td class="text-end"><?= rupiah($peng['ppn'] ?? 0) ?></td></tr>
            <tr class="table-success"><th>Total</th><td class="text-end"><strong><?= rupiah($peng['total_nilai'] ?? 0) ?></strong></td></tr>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Detail Item -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <strong>Detail Barang</strong>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Nama Barang</th>
              <th class="text-center">Satuan</th>
              <th class="text-end">Harga Satuan</th>
              <th class="text-center">Jumlah</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$items): ?>
            <tr><td colspan="6" class="text-center text-muted">Belum ada detail.</td></tr>
          <?php else: ?>
            <?php foreach ($items as $i => $row): ?>
              <tr>
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                <td class="text-center"><?= htmlspecialchars($row['nama_satuan']) ?></td>
                <td class="text-end"><?= rupiah($row['harga_satuan']) ?></td>
                <td class="text-center"><?= (int)$row['jumlah'] ?></td>
                <td class="text-end"><strong><?= rupiah($row['sub_total']) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="my-4 d-print-none">
    <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
