<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Proses Tambah/Edit/Hapus
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah'])) {
        $stmt = $pdo->prepare("INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['username'], $_POST['password'], $_POST['idrole']]);
        $success = "Data user berhasil ditambahkan!";
    } elseif (isset($_POST['edit'])) {
        if(!empty($_POST['password'])) {
            $stmt = $pdo->prepare("UPDATE user SET username=?, password=?, idrole=? WHERE iduser=?");
            $stmt->execute([$_POST['username'], $_POST['password'], $_POST['idrole'], $_POST['iduser']]);
        } else {
            $stmt = $pdo->prepare("UPDATE user SET username=?, idrole=? WHERE iduser=?");
            $stmt->execute([$_POST['username'], $_POST['idrole'], $_POST['iduser']]);
        }
        $success = "Data user berhasil diupdate!";
    } elseif (isset($_POST['hapus'])) {
        $stmt = $pdo->prepare("DELETE FROM user WHERE iduser=?");
        $stmt->execute([$_POST['iduser']]);
        $success = "Data user berhasil dihapus!";
    }
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_user (semua data user dengan role)
// Menampilkan semua user dengan JOIN ke tabel role untuk mendapatkan nama_role
// =============================================

// Ambil data user menggunakan VIEW
$users = $pdo->query("SELECT * FROM v_master_user ORDER BY iduser DESC")->fetchAll();

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_role (semua data role)
// Menampilkan semua role untuk dropdown
// =============================================

// Ambil data role menggunakan VIEW
$roles = $pdo->query("SELECT * FROM v_master_role ORDER BY idrole ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data User - Sistem Inventory</title>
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
            <h2><i class="bi bi-people"></i> Data User</h2>
            <a href="../index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah User
        </button>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Password</th>
                                <th>Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $u): ?>
                            <tr>
                                <td><?= $u['iduser'] ?></td>
                                <td><?= $u['username'] ?></td>
                                <td>
                                    <span class="password-mask">••••••••</span>
                                    <span class="password-text d-none"><?= htmlspecialchars($u['password']) ?></span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-show-pass ms-2">Show</button>
                                </td>
                                <td><span class="badge bg-info"><?= $u['nama_role'] ?></span></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $u['iduser'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $u['iduser'] ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>

                            <!-- Modal Edit -->
                            <div class="modal fade" id="modalEdit<?= $u['iduser'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit User</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="iduser" value="<?= $u['iduser'] ?>">
                                                <div class="mb-3">
                                                    <label>Username</label>
                                                    <input type="text" name="username" class="form-control" value="<?= $u['username'] ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Password <small class="text-muted">(Kosongkan jika tidak ingin diubah)</small></label>
                                                    <input type="password" name="password" class="form-control">
                                                </div>
                                                <div class="mb-3">
                                                    <label>Role</label>
                                                    <select name="idrole" class="form-select" required>
                                                        <?php foreach($roles as $r): ?>
                                                            <option value="<?= $r['idrole'] ?>" <?= $u['idrole']==$r['idrole'] ? 'selected' : '' ?>>
                                                                <?= $r['nama_role'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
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
                            <div class="modal fade" id="modalHapus<?= $u['iduser'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Hapus User</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="iduser" value="<?= $u['iduser'] ?>">
                                                <p>Yakin ingin menghapus user <strong><?= $u['username'] ?></strong>?</p>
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
                    <h5 class="modal-title">Tambah User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select name="idrole" class="form-select" required>
                                <option value="">-- Pilih Role --</option>
                                <?php foreach($roles as $r): ?>
                                    <option value="<?= $r['idrole'] ?>"><?= $r['nama_role'] ?></option>
                                <?php endforeach; ?>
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
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            document.querySelectorAll('.btn-show-pass').forEach(function(btn){
                btn.addEventListener('click', function(e){
                    var td = btn.closest('td');
                    var mask = td.querySelector('.password-mask');
                    var text = td.querySelector('.password-text');
                    if(text.classList.contains('d-none')){
                        text.classList.remove('d-none');
                        mask.classList.add('d-none');
                        btn.textContent = 'Hide';
                    } else {
                        text.classList.add('d-none');
                        mask.classList.remove('d-none');
                        btn.textContent = 'Show';
                    }
                });
            });
        });
    </script>
</body>
</html>