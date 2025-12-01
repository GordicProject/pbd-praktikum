<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Ambil pengadaan yang statusnya 'A' (Pending) atau 'B' (Proses)
$pengadaans = $pdo->query("
    SELECT pg.*, v.nama_vendor 
    FROM pengadaan pg 
    JOIN vendor v ON pg.vendor_idvendor = v.idvendor 
    WHERE pg.status IN ('A', 'B')
    ORDER BY pg.idpengadaan DESC
")->fetchAll();

// Jika ada GET idpengadaan, ambil detail barangnya
$detail_pengadaan = [];
$pengadaan_info = null;
if(isset($_GET['idpengadaan'])) {
    // Info pengadaan
    $stmt = $pdo->prepare("SELECT pg.*, v.nama_vendor 
                           FROM pengadaan pg 
                           JOIN vendor v ON pg.vendor_idvendor = v.idvendor 
                           WHERE pg.idpengadaan = ?");
    $stmt->execute([$_GET['idpengadaan']]);
    $pengadaan_info = $stmt->fetch();
    
    // Detail barang pengadaan
    $stmt = $pdo->prepare("
        SELECT 
            dp.*, 
            b.nama as nama_barang, 
            s.nama_satuan,
            COALESCE((
                SELECT SUM(dpn.jumlah_terima) 
                FROM detail_penerimaan dpn
                JOIN penerimaan pn ON dpn.idpenerimaan = pn.idpenerimaan
                WHERE pn.idpengadaan = dp.idpengadaan AND dpn.barang_idbarang = dp.idbarang
            ), 0) as sudah_diterima,
            (dp.jumlah - COALESCE((
                SELECT SUM(dpn.jumlah_terima) 
                FROM detail_penerimaan dpn
                JOIN penerimaan pn ON dpn.idpenerimaan = pn.idpenerimaan
                WHERE pn.idpengadaan = dp.idpengadaan AND dpn.barang_idbarang = dp.idbarang
            ), 0)) as sisa_belum_diterima
        FROM detail_pengadaan dp
        JOIN barang b ON dp.idbarang = b.idbarang
        JOIN satuan s ON b.idsatuan = s.idsatuan
        WHERE dp.idpengadaan = ?
    ");
    $stmt->execute([$_GET['idpengadaan']]);
    $detail_pengadaan = $stmt->fetchAll();
}

// Proses simpan penerimaan
// Proses simpan penerimaan (pakai Stored Procedure)
// PROSES SIMPAN PENERIMAAN (FINAL VERSION)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    try {
        $pdo->beginTransaction();
        
        $idpengadaan = $_POST['idpengadaan'];
        $iduser      = $_SESSION['user_id'];

        // STATUS awal
        $statusPn = 'A';  // penerimaan masih proses
        $statusPg = 'B';  // pengadaan menjadi aktif/proses

        $idbarangs = $_POST['idbarang'];
        $jumlahs   = $_POST['jumlah_terima'];
        $hargas    = $_POST['harga_satuan'];

        // Minimal ada 1 barang yang diterima
        $ada_barang = false;
        for ($i = 0; $i < count($idbarangs); $i++) {
            if (!empty($idbarangs[$i]) && $jumlahs[$i] > 0) {
                $ada_barang = true;
                break;
            }
        }

        if (!$ada_barang) {
            throw new Exception("Minimal harus ada 1 barang yang diterima!");
        }

        // Reset INOUT
        $pdo->exec("SET @p_idpenerimaan = 0;");

        // ==================== STORED PROCEDURE ====================
        // Panggil SP: sp_simpan_penerimaan_dan_detail
        // Fungsi: Insert penerimaan & detail_penerimaan
        // ==========================================================
        $stmt = $pdo->prepare("
            CALL sp_simpan_penerimaan_dan_detail(
                ?, ?, ?, ?, ?, ?, ?, @p_idpenerimaan
            )
        ");

        // Loop per barang
        for ($i = 0; $i < count($idbarangs); $i++) {
            if (!empty($idbarangs[$i]) && $jumlahs[$i] > 0) {
                $stmt->execute([
                    $idpengadaan,     // p_idpengadaan
                    $iduser,          // p_iduser
                    $statusPn,        // p_status_penerimaan
                    $statusPg,        // p_status_pengadaan
                    $idbarangs[$i],   // p_idbarang
                    $jumlahs[$i],     // p_jumlah_terima
                    $hargas[$i]       // p_harga_satuan
                ]);
            }
        }

        $pdo->commit();

        $_SESSION['success'] = "Penerimaan berhasil disimpan!";
        header("Location: penerimaan.php");
        exit;

    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "Gagal menyimpan: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Penerimaan Barang - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #0dcaf0;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-box-seam"></i> Sistem Inventory
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text text-white me-3">
                    <i class="bi bi-person-circle"></i> <?= $_SESSION['username'] ?>
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-inbox"></i> Form Penerimaan Barang</h2>
            <a href="penerimaan.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Pilih Pengadaan -->
        <div class="card mb-3">
            <div class="card-header bg-gradient-primary text-white">
                <h5 class="mb-0"><i class="bi bi-search"></i> Pilih Pengadaan</h5>
            </div>
            <div class="card-body">
                <form method="GET">
                    <div class="row">
                        <div class="col-md-10">
                            <select name="idpengadaan" class="form-select" required>
                                <option value="">-- Pilih Pengadaan yang Belum/Sedang Diproses --</option>
                                <?php foreach($pengadaans as $pg): ?>
                                    <option value="<?= $pg['idpengadaan'] ?>" 
                                            <?= isset($_GET['idpengadaan']) && $_GET['idpengadaan']==$pg['idpengadaan'] ? 'selected' : '' ?>>
                                        ID: <?= $pg['idpengadaan'] ?> | 
                                        Vendor: <?= $pg['nama_vendor'] ?> | 
                                        Total: Rp <?= number_format($pg['total_nilai'], 0, ',', '.') ?> |
                                        Status: <?= $pg['status']=='A' ? 'Pending' : 'Proses' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <?php if(count($detail_pengadaan) > 0 && $pengadaan_info): ?>
        
        <!-- Info Pengadaan -->
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <strong>Informasi Pengadaan</strong>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td width="40%"><strong>ID Pengadaan</strong></td>
                                <td>: <?= $pengadaan_info['idpengadaan'] ?></td>
                            </tr>
                            <tr>
                                <td><strong>Vendor</strong></td>
                                <td>: <?= $pengadaan_info['nama_vendor'] ?></td>
                            </tr>
                            <tr>
                                <td><strong>Total Nilai</strong></td>
                                <td>: Rp <?= number_format($pengadaan_info['total_nilai'], 0, ',', '.') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="idpengadaan" value="<?= $_GET['idpengadaan'] ?>">
            
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-box-seam"></i> Detail Barang yang Diterima</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="25%">Nama Barang</th>
                                    <th width="10%">Satuan</th>
                                    <th width="12%">Jumlah Pesan</th>
                                    <th width="12%">Sudah Diterima</th>
                                    <th width="12%">Sisa Belum Terima</th>
                                    <th width="12%">Harga Satuan</th>
                                    <th width="12%">Terima Sekarang</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                foreach($detail_pengadaan as $dp): 
                                ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><strong><?= $dp['nama_barang'] ?></strong></td>
                                    <td class="text-center"><?= $dp['nama_satuan'] ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?= $dp['jumlah'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success"><?= $dp['sudah_diterima'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning text-dark"><?= $dp['sisa_belum_diterima'] ?></span>
                                    </td>
                                    <td class="text-end">Rp <?= number_format($dp['harga_satuan'], 0, ',', '.') ?></td>
                                    <td>
                                        <input type="hidden" name="idbarang[]" value="<?= $dp['idbarang'] ?>">
                                        <input type="hidden" name="harga_satuan[]" value="<?= $dp['harga_satuan'] ?>">
                                        <input 
                                            type="number" 
                                            name="jumlah_terima[]" 
                                            class="form-control" 
                                            value="<?= $dp['sisa_belum_diterima'] ?>" 
                                            min="0" 
                                            max="<?= $dp['sisa_belum_diterima'] ?>" 
                                            placeholder="0"
                                        >
                                        <small class="text-muted">Max: <?= $dp['sisa_belum_diterima'] ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-3 mb-5">
                <button type="submit" name="simpan" class="btn btn-success btn-lg">
                    <i class="bi bi-check-circle"></i> Simpan Penerimaan
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>