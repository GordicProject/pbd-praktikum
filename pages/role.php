<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

$success = '';
$error = '';

// Proses Tambah/Edit/Hapus
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['tambah'])) {
            $stmt = $pdo->prepare("INSERT INTO role (nama_role) VALUES (?)");
            $stmt->execute([$_POST['nama_role']]);
            $success = "Role berhasil ditambahkan!";
        } elseif (isset($_POST['edit'])) {
            $stmt = $pdo->prepare("UPDATE role SET nama_role=? WHERE idrole=?");
            $stmt->execute([$_POST['nama_role'], $_POST['idrole']]);
            $success = "Role berhasil diupdate!";
        } elseif (isset($_POST['hapus'])) {
            // Cek apakah role digunakan oleh user
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE idrole = ?");
            $stmt->execute([$_POST['idrole']]);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                $error = "Role tidak dapat dihapus karena masih digunakan oleh $count user!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM role WHERE idrole=?");
                $stmt->execute([$_POST['idrole']]);
                $success = "Role berhasil dihapus!";
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_role (semua data role)
// Menampilkan semua role dari tabel role (idrole, nama_role)
// =============================================

// Ambil data role menggunakan VIEW
$roles = $pdo->query("SELECT * FROM v_master_role ORDER BY idrole ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Role - Sistem Inventory</title>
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
            <h2><i class="bi bi-shield-lock"></i> Data Role</h2>
            <a href="../index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Role
        </button>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> Daftar Role</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th width="15%">ID</th>
                                <th width="60%">Nama Role</th>
                                <th width="25%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($roles) > 0): ?>
                                <?php foreach($roles as $r): ?>
                                <tr>
                                    <td><?= $r['idrole'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['nama_role']) ?></strong>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $r['idrole'] ?>">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </td>
                                </tr>

                                <!-- Modal Hapus -->
                                <div class="modal fade" id="modalHapus<?= $r['idrole'] ?>">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title">
                                                    <i class="bi bi-trash"></i> Hapus Role
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="idrole" value="<?= $r['idrole'] ?>">
                                                    <p>Yakin ingin menghapus role <strong><?= htmlspecialchars($r['nama_role']) ?></strong>?</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" name="hapus" class="btn btn-danger">
                                                        <i class="bi bi-trash"></i> Hapus
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                        <p class="mt-2">Belum ada data role</p>
                                    </td>
                                </tr>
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
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle"></i> Tambah Role Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Role</label>
                            <input type="text" name="nama_role" class="form-control" 
                                   placeholder="Contoh: Admin, Manager, Staff" required autofocus>
                            <div class="form-text">
                                <i class="bi bi-info-circle"></i> Gunakan nama yang jelas dan mudah dipahami
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah" class="btn btn-primary">
                            <i class="bi bi-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
