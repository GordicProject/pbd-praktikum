<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

$error = '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create':
                    $stmt = $pdo->prepare("INSERT INTO margin_penjualan (persen, status, iduser) VALUES (?, 1, ?)");
                    $stmt->execute([$_POST['persen'], $_SESSION['user_id']]);
                    $_SESSION['success'] = "Margin penjualan berhasil ditambahkan";
                    break;
                
                case 'edit':
                    $stmt = $pdo->prepare("UPDATE margin_penjualan SET persen = ?, iduser = ?, status = ? WHERE idmargin_penjualan = ?");
                    $stmt->execute([$_POST['persen'], $_POST['iduser'], $_POST['status'], $_POST['idmargin_penjualan']]);
                    $_SESSION['success'] = "Margin penjualan berhasil diupdate";
                    break;
                
                case 'toggle_status':
                    $stmt = $pdo->prepare("UPDATE margin_penjualan SET status = 0 WHERE idmargin_penjualan = ?");
                    $stmt->execute([$_POST['idmargin_penjualan']]);
                    $_SESSION['success'] = "Margin penjualan berhasil dinonaktifkan";
                    break;
                
                case 'delete':
                    // Check if margin is used in penjualan
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE idmargin_penjualan = ?");
                    $stmt->execute([$_POST['idmargin_penjualan']]);
                    if ($stmt->fetchColumn() > 0) {
                        $_SESSION['error'] = "Margin penjualan tidak dapat dihapus karena sudah digunakan dalam transaksi";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM margin_penjualan WHERE idmargin_penjualan = ?");
                        $stmt->execute([$_POST['idmargin_penjualan']]);
                        $_SESSION['success'] = "Margin penjualan berhasil dihapus";
                    }
                    break;
            }
        }
        header('Location: margin_penjualan.php');
        exit;
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_margin_penjualan (semua data margin penjualan)
// VIEW: v_margin_aktif (margin penjualan aktif saja)
// =============================================

try {
    // Ambil data margin berdasarkan filter menggunakan VIEW
    if ($filter_status === 'aktif') {
        // ========== VIEW: v_margin_aktif ==========
        // Menampilkan margin penjualan dengan status aktif saja
        // ==========================================
        $query = "SELECT * FROM v_margin_aktif ORDER BY created_at DESC";
    } elseif ($filter_status === 'nonaktif') {
        // ========== VIEW: v_master_margin_penjualan ==========
        // Menampilkan margin penjualan dengan status nonaktif saja
        // =====================================================
        $query = "SELECT * FROM v_master_margin_penjualan WHERE status = 0 ORDER BY created_at DESC";
    } else {
        // ========== VIEW: v_master_margin_penjualan ==========
        // Menampilkan semua data margin penjualan (aktif dan nonaktif)
        // =====================================================
        $query = "SELECT * FROM v_master_margin_penjualan ORDER BY created_at DESC";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $margins = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Get all users for dropdown
try {
    $stmt_users = $pdo->query("SELECT iduser, username FROM user ORDER BY username");
    $users = $stmt_users->fetchAll();
} catch (PDOException $e) {
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Margin Penjualan - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        @media print { 
            .no-print { display: none !important; }
            body { font-size: 10pt; }
            .card { border: 1px solid #ddd; box-shadow: none; }
        }
        .summary-card { 
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .summary-card.success { border-left-color: #198754; }
        .summary-card.primary { border-left-color: #0d6efd; }
        .summary-card.warning { border-left-color: #ffc107; }
        .summary-card.info { border-left-color: #0dcaf0; }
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
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-graph-up-arrow text-success"></i> Data Margin Penjualan</h2>
            <a href="../index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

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
                        <small>(Total: <?= count($margins) ?> data)</small>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tombol Tambah Margin -->
        <div class="mb-3">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreate">
                <i class="bi bi-plus-circle"></i> Tambah Margin
            </button>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                <i class="bi bi-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tabel Detail Transaksi -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-table"></i> Tabel Margin Penjualan</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th style="width: 40px;">No</th>
                                <th style="width: 80px;">ID Margin</th>
                                <th class="text-center" style="width: 120px;">Persentase (%)</th>
                                <th>User</th>
                                <th style="width: 160px;">Tanggal Dibuat</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-center no-print" style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($margins) > 0): ?>
                                <?php $no = 1; foreach($margins as $margin): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><span class="badge bg-primary"><?= $margin['idmargin_penjualan'] ?></span></td>
                                    <td class="text-center">
                                        <span class="badge bg-info"><?= number_format($margin['persen'], 2) ?>%</span>
                                    </td>
                                    <td><?= htmlspecialchars($margin['username'] ?? '-') ?></td>
                                    <td><?= date('d/m/Y H:i:s', strtotime($margin['created_at'])) ?></td>
                                    <td class="text-center">
                                        <?php if($margin['status'] == 1): ?>
                                        <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center no-print">
                                        <button class="btn btn-warning btn-sm" onclick="editMargin(<?= $margin['idmargin_penjualan'] ?>, <?= $margin['persen'] ?>, <?= $margin['iduser'] ?>, <?= $margin['status'] ?>)" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteMargin(<?= $margin['idmargin_penjualan'] ?>)" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        <i class="bi bi-inbox" style="font-size: 4rem; opacity: 0.3;"></i>
                                        <p class="mt-3 mb-0 fw-bold">Tidak ada data margin penjualan untuk periode yang dipilih</p>
                                        <small class="text-muted d-block mb-2">Silakan pilih periode yang berbeda atau tambah margin penjualan terlebih dahulu</small>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Print Footer -->
        <div class="d-none d-print-block mt-4">
            <hr>
            <div class="text-center text-muted">
                <small>Dicetak pada: <?= date('d F Y H:i:s') ?> | Sistem Inventory PBD</small>
            </div>
        </div>
    </div>

    <!-- Modal Create -->
    <div class="modal fade" id="modalCreate" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Margin Penjualan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Persentase Margin (%)</label>
                            <input type="number" name="persen" class="form-control" step="0.01" min="0" max="100" required>
                            <div class="form-text">Masukkan persentase margin (0-100)</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="idmargin_penjualan" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Margin Penjualan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Persentase Margin (%)</label>
                            <input type="number" name="persen" id="edit_persen" class="form-control" step="0.01" min="0" max="100" required>
                            <div class="form-text">Masukkan persentase margin (0-100)</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <select name="iduser" id="edit_iduser" class="form-select" required>
                                <option value="">-- Pilih User --</option>
                                <?php foreach($users as $user): ?>
                                <option value="<?= $user['iduser'] ?>"><?= htmlspecialchars($user['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning"><i class="bi bi-save"></i> Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Toggle Status -->
    <div class="modal fade" id="modalToggle" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="idmargin_penjualan" id="toggle_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-archive"></i> Nonaktifkan Margin</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menonaktifkan margin penjualan ini?</p>
                        <p class="text-muted"><small>Margin akan dipindahkan ke halaman nonaktif dan tidak akan muncul dalam laporan aktif.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-secondary"><i class="bi bi-archive"></i> Nonaktifkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Delete -->
    <div class="modal fade" id="modalDelete" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="idmargin_penjualan" id="delete_id">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Margin</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>PERHATIAN!</strong> Apakah Anda yakin ingin menghapus margin penjualan ini secara permanen?</p>
                        <p class="text-danger"><small><i class="bi bi-exclamation-triangle"></i> Margin yang sudah digunakan dalam transaksi tidak dapat dihapus.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Hapus Permanen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editMargin(id, persen, iduser, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_persen').value = persen;
            document.getElementById('edit_iduser').value = iduser;
            document.getElementById('edit_status').value = status;
            new bootstrap.Modal(document.getElementById('modalEdit')).show();
        }

        function toggleStatus(id) {
            document.getElementById('toggle_id').value = id;
            new bootstrap.Modal(document.getElementById('modalToggle')).show();
        }

        function deleteMargin(id) {
            document.getElementById('delete_id').value = id;
            new bootstrap.Modal(document.getElementById('modalDelete')).show();
        }
    </script>
</body>
</html>
