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
        $stmt = $pdo->prepare("INSERT INTO satuan (nama_satuan, status) VALUES (?, ?)");
        $stmt->execute([$_POST['nama_satuan'], $_POST['status']]);
        $success = "Data satuan berhasil ditambahkan!";
    } elseif (isset($_POST['edit'])) {
        $stmt = $pdo->prepare("UPDATE satuan SET nama_satuan=?, status=? WHERE idsatuan=?");
        $stmt->execute([$_POST['nama_satuan'], $_POST['status'], $_POST['idsatuan']]);
        $success = "Data satuan berhasil diupdate!";
    } elseif (isset($_POST['hapus'])) {
        $stmt = $pdo->prepare("UPDATE satuan SET status=0 WHERE idsatuan=?");
        $stmt->execute([$_POST['idsatuan']]);
        $success = "Data satuan berhasil dihapus!";
    }
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_satuan (semua data satuan)
// VIEW: v_satuan_aktif (satuan aktif saja)
// =============================================

// Ambil data satuan berdasarkan filter menggunakan VIEW
if ($filter_status === 'aktif') {
    // ========== VIEW: v_satuan_aktif ==========
    // Menampilkan satuan dengan status aktif saja
    // ==========================================
    $query = "SELECT * FROM v_satuan_aktif ORDER BY idsatuan DESC";
} elseif ($filter_status === 'nonaktif') {
    // ========== VIEW: v_master_satuan ==========
    // Menampilkan satuan dengan status nonaktif saja
    // ===========================================
    $query = "SELECT * FROM v_master_satuan WHERE status = 0 ORDER BY idsatuan DESC";
} else {
    // ========== VIEW: v_master_satuan ==========
    // Menampilkan semua data satuan (aktif dan nonaktif)
    // ===========================================
    $query = "SELECT * FROM v_master_satuan ORDER BY idsatuan DESC";
}

$satuan = $pdo->query($query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Satuan - Sistem Inventory</title>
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
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-rulers"></i> Data Satuan</h2>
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
                        <small>(Total: <?= count($satuan) ?> data)</small>
                    </div>
                </form>
            </div>
        </div>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Satuan
        </button>

        <!-- Tabel Satuan -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="bi bi-table"></i> Daftar Satuan
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th width="10%">ID</th>
                                <th width="50%">Nama Satuan</th>
                                <th width="20%">Status</th>
                                <th width="20%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($satuan) == 0): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3">Tidak ada data satuan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($satuan as $s): ?>
                                <tr>
                                    <td><?= $s['idsatuan'] ?></td>
                                    <td><?= $s['nama_satuan'] ?></td>
                                    <td>
                                        <?php if($s['status'] == 1): ?>
                                        <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $s['idsatuan'] ?>">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $s['idsatuan'] ?>">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </td>
                                </tr>

                                <!-- Modal Edit -->
                                <div class="modal fade" id="modalEdit<?= $s['idsatuan'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Satuan</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="idsatuan" value="<?= $s['idsatuan'] ?>">
                                                <div class="mb-3">
                                                    <label>Nama Satuan</label>
                                                    <input type="text" name="nama_satuan" class="form-control" value="<?= $s['nama_satuan'] ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Status</label>
                                                    <select name="status" class="form-select" required>
                                                        <option value="1" <?= $s['status']==1 ? 'selected' : '' ?>>Aktif</option>
                                                        <option value="0" <?= $s['status']==0 ? 'selected' : '' ?>>Non-Aktif</option>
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
                            <div class="modal fade" id="modalHapus<?= $s['idsatuan'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Hapus Satuan</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="idsatuan" value="<?= $s['idsatuan'] ?>">
                                                <p>Yakin ingin menghapus satuan <strong><?= $s['nama_satuan'] ?></strong>?</p>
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
                    <h5 class="modal-title">Tambah Satuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Nama Satuan</label>
                            <input type="text" name="nama_satuan" class="form-control" placeholder="Contoh: Kg, Pcs, Liter" required>
                        </div>
                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status" class="form-select" required>
                                <option value="1">Aktif</option>
                                <option value="0">Non-Aktif</option>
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