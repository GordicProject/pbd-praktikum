<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Proses Tambah/Edit/Hapus
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah'])) {
        $stmt = $pdo->prepare("INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['nama_vendor'], $_POST['badan_hukum'], $_POST['status']]);
        $success = "Data vendor berhasil ditambahkan!";
    } elseif (isset($_POST['edit'])) {
        $stmt = $pdo->prepare("UPDATE vendor SET nama_vendor=?, badan_hukum=?, status=? WHERE idvendor=?");
        $stmt->execute([$_POST['nama_vendor'], $_POST['badan_hukum'], $_POST['status'], $_POST['idvendor']]);
        $success = "Data vendor berhasil diupdate!";
    } elseif (isset($_POST['hapus'])) {
        $stmt = $pdo->prepare("UPDATE vendor SET status='I' WHERE idvendor=?");
        $stmt->execute([$_POST['idvendor']]);
        $success = "Data vendor berhasil dihapus!";
    }
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_vendor (semua data vendor)
// VIEW: v_vendor_aktif (vendor aktif saja)
// =============================================

// Ambil data vendor berdasarkan filter menggunakan VIEW
if ($filter_status === 'aktif') {
    // ========== VIEW: v_vendor_aktif ==========
    // Menampilkan vendor dengan status aktif saja
    // ==========================================
    $query = "SELECT * FROM v_vendor_aktif ORDER BY idvendor DESC";
} elseif ($filter_status === 'nonaktif') {
    // ========== VIEW: v_master_vendor ==========
    // Menampilkan vendor dengan status nonaktif saja
    // ===========================================
    $query = "SELECT * FROM v_master_vendor WHERE status = 'I' ORDER BY idvendor DESC";
} else {
    // ========== VIEW: v_master_vendor ==========
    // Menampilkan semua data vendor (aktif dan nonaktif)
    // ===========================================
    $query = "SELECT * FROM v_master_vendor ORDER BY idvendor DESC";
}

$vendor = $pdo->query($query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Vendor - Sistem Inventory</title>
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

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-truck"></i> Data Vendor</h2>
            <div>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filter Status -->
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="get" class="row align-items-center">
                    <div class="col-auto">
                        <label class="form-label mb-0 me-2"><i class="bi bi-funnel"></i> Filter Status:</label>
                    </div>
                    <div class="col-auto">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>Semua</option>
                            <option value="aktif" <?= $filter_status === 'aktif' ? 'selected' : '' ?>>Aktif Saja</option>
                            <option value="nonaktif" <?= $filter_status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif Saja</option>
                        </select>
                    </div>
                    <div class="col-auto text-muted">
                        <small>(Total: <?= count($vendor) ?> data)</small>
                    </div>
                </form>
            </div>
        </div>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Vendor
        </button>

        <!-- Tabel Vendor -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="bi bi-table"></i> Daftar Vendor
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th>ID</th>
                                <th>Nama Vendor</th>
                                <th>Badan Hukum</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($vendor) == 0): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3">Tidak ada data vendor.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($vendor as $v): ?>
                                <tr>
                                    <td><?= $v['idvendor'] ?></td>
                                    <td><?= $v['nama_vendor'] ?></td>
                                    <td>
                                        <?php 
                                        $bh = ['P'=>'PT', 'C'=>'CV', 'U'=>'UD', 'T'=>'Toko'];
                                        echo $bh[$v['badan_hukum']] ?? $v['badan_hukum'];
                                        ?>
                                    </td>
                                    <td>
                                        <?php if($v['status'] == 'A'): ?>
                                        <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $v['idvendor'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $v['idvendor'] ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- Modal Edit -->
                                <div class="modal fade" id="modalEdit<?= $v['idvendor'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Vendor</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="idvendor" value="<?= $v['idvendor'] ?>">
                                                <div class="mb-3">
                                                    <label>Nama Vendor</label>
                                                    <input type="text" name="nama_vendor" class="form-control" value="<?= $v['nama_vendor'] ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Badan Hukum</label>
                                                    <select name="badan_hukum" class="form-select" required>
                                                        <option value="P" <?= $v['badan_hukum']=='P' ? 'selected' : '' ?>>PT</option>
                                                        <option value="C" <?= $v['badan_hukum']=='C' ? 'selected' : '' ?>>CV</option>
                                                        <option value="U" <?= $v['badan_hukum']=='U' ? 'selected' : '' ?>>UD</option>
                                                        <option value="T" <?= $v['badan_hukum']=='T' ? 'selected' : '' ?>>Toko</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Status</label>
                                                    <select name="status" class="form-select" required>
                                                        <option value="A" <?= $v['status']=='A' ? 'selected' : '' ?>>Aktif</option>
                                                        <option value="I" <?= $v['status']=='I' ? 'selected' : '' ?>>Tidak Aktif</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="edit" class="btn btn-primary">Update</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Hapus -->
                            <div class="modal fade" id="modalHapus<?= $v['idvendor'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Hapus Vendor</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="idvendor" value="<?= $v['idvendor'] ?>">
                                                <p>Yakin ingin menghapus vendor <strong><?= $v['nama_vendor'] ?></strong>?</p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="hapus" class="btn btn-danger">Hapus</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div class="modal fade" id="modalTambah">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Vendor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Nama Vendor</label>
                            <input type="text" name="nama_vendor" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Badan Hukum</label>
                            <select name="badan_hukum" class="form-select" required>
                                <option value="">-- Pilih Badan Hukum --</option>
                                <option value="P">PT</option>
                                <option value="C">CV</option>
                                <option value="U">UD</option>
                                <option value="T">Toko</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status" class="form-select" required>
                                <option value="A">Aktif</option>
                                <option value="I">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>