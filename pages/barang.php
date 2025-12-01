<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

$success = '';
$error   = '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Proses Tambah/Edit/Hapus
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah'])) {
        try {
            // INSERT barang
            $stmt = $pdo->prepare("INSERT INTO barang (jenis, nama, idsatuan, status, harga) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['jenis'], 
                $_POST['nama'], 
                $_POST['idsatuan'], 
                $_POST['status'], 
                $_POST['harga']
            ]);
            
            $success = "Data barang berhasil ditambahkan!";
        } catch (PDOException $e) {
            $error = "Gagal menambah barang: " . $e->getMessage();
        }
    } elseif (isset($_POST['edit'])) {
        try {
            $stmt = $pdo->prepare("
                UPDATE barang 
                SET jenis = ?, nama = ?, idsatuan = ?, status = ?, harga = ? 
                WHERE idbarang = ?
            ");
            $stmt->execute([
                $_POST['jenis'], 
                $_POST['nama'], 
                $_POST['idsatuan'], 
                $_POST['status'], 
                $_POST['harga'], 
                $_POST['idbarang']
            ]);
            $success = "Data barang berhasil diupdate!";
        } catch (PDOException $e) {
            $error = "Gagal mengupdate barang: " . $e->getMessage();
        }
    } elseif (isset($_POST['hapus'])) {
        try {
            // Cek apakah barang sudah dipakai di transaksi
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM detail_pengadaan WHERE idbarang = ?");
            $stmt->execute([$_POST['idbarang']]);
            $count_pengadaan = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM detail_penjualan WHERE idbarang = ?");
            $stmt->execute([$_POST['idbarang']]);
            $count_penjualan = $stmt->fetchColumn();
            
            // Jika sudah pernah dipakai, hanya ubah status (soft delete)
            if ($count_pengadaan > 0 || $count_penjualan > 0) {
                $stmt = $pdo->prepare("UPDATE barang SET status = 0 WHERE idbarang = ?");
                $stmt->execute([$_POST['idbarang']]);
                $success = "Data barang berhasil dinonaktifkan (sudah pernah digunakan di transaksi)!";
            } else {
                // Jika belum pernah dipakai, hapus permanen
                $stmt = $pdo->prepare("DELETE FROM kartu_stok WHERE idbarang = ?");
                $stmt->execute([$_POST['idbarang']]);
                
                $stmt = $pdo->prepare("DELETE FROM barang WHERE idbarang = ?");
                $stmt->execute([$_POST['idbarang']]);
                $success = "Data barang berhasil dihapus permanen!";
            }
        } catch (PDOException $e) {
            $error = "Gagal menghapus barang: " . $e->getMessage();
        }
    }
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_master_barang (semua data barang)
// VIEW: v_barang_aktif (barang aktif saja)
// =============================================

// Ambil data barang berdasarkan filter menggunakan VIEW
if ($filter_status === 'aktif') {
    // ========== VIEW: v_barang_aktif ==========
    // Menampilkan barang dengan status aktif saja
    // ==========================================
    $query = "SELECT * FROM v_barang_aktif ORDER BY idbarang DESC";
} elseif ($filter_status === 'nonaktif') {
    // ========== VIEW: v_master_barang ==========
    // Menampilkan barang dengan status nonaktif saja
    // ===========================================
    $query = "SELECT * FROM v_master_barang WHERE status = 0 ORDER BY idbarang DESC";
} else {
    // ========== VIEW: v_master_barang ==========
    // Menampilkan semua data barang (aktif dan nonaktif)
    // ===========================================
    $query = "SELECT * FROM v_master_barang ORDER BY idbarang DESC";
}

$barang = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

$satuan = $pdo->query("SELECT * FROM v_satuan_aktif")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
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
        <!-- Judul & Tombol -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-box-seam"></i> Data Barang</h2>
            <div>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <!-- Alert -->
        <?php if (!empty($success)) : ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)) : ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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
                        <small>(Total: <?= count($barang) ?> data)</small>
                    </div>
                </form>
            </div>
        </div>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalBarang" onclick="openTambah()">
            <i class="bi bi-plus-circle"></i> Tambah Barang
        </button>

        <!-- Card Tabel Barang -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="bi bi-table"></i> Daftar Barang
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0 align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>ID</th>
                                <th>Jenis</th>
                                <th>Nama</th>
                                <th>Satuan</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($barang) == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-3">Tidak ada data barang.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; ?>
                                <?php foreach ($barang as $b): ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= $b['idbarang']; ?></td>
                                        <td><?= htmlspecialchars($b['jenis']); ?></td>
                                        <td><?= htmlspecialchars($b['nama']); ?></td>
                                        <td><?= htmlspecialchars($b['nama_satuan']); ?></td>
                                        <td>Rp <?= number_format($b['harga'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php if($b['status'] == 1): ?>
                                            <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button 
                                                class="btn btn-sm btn-warning me-1"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalBarang"
                                                onclick="openEdit(
                                                    '<?= $b['idbarang']; ?>',
                                                    '<?= htmlspecialchars($b['jenis'], ENT_QUOTES); ?>',
                                                    '<?= htmlspecialchars($b['nama'], ENT_QUOTES); ?>',
                                                    '<?= $b['idsatuan']; ?>',
                                                    '<?= $b['harga']; ?>',
                                                    '<?= $b['status']; ?>'
                                                )"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <form method="post" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus / menonaktifkan barang ini?');">
                                                <input type="hidden" name="idbarang" value="<?= $b['idbarang']; ?>">
                                                <button type="submit" name="hapus" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit -->
    <div class="modal fade" id="modalBarang" tabindex="-1" aria-labelledby="modalBarangLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalBarangLabel">Tambah Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="idbarang" id="idbarang">

                    <div class="mb-3">
                        <label for="jenis" class="form-label">Jenis</label>
                        <select class="form-select" name="jenis" id="jenis" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="A">Barang Jadi</option>
                            <option value="B">Barang Baku</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Barang</label>
                        <input type="text" class="form-control" name="nama" id="nama" required>
                    </div>

                    <div class="mb-3">
                        <label for="idsatuan" class="form-label">Satuan</label>
                        <select class="form-select" name="idsatuan" id="idsatuan" required>
                            <option value="">-- Pilih Satuan --</option>
                            <?php foreach ($satuan as $s): ?>
                                <option value="<?= $s['idsatuan']; ?>">
                                    <?= htmlspecialchars($s['nama_satuan']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="harga" class="form-label">Harga</label>
                        <input type="number" class="form-control" name="harga" id="harga" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" name="status" id="status" required>
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" id="btnSubmit" class="btn btn-primary">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JS Bootstrap & Modal Logic -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openTambah() {
            document.getElementById('modalBarangLabel').textContent = 'Tambah Barang';
            document.getElementById('idbarang').value = '';
            document.getElementById('jenis').value = '';
            document.getElementById('nama').value = '';
            document.getElementById('idsatuan').value = '';
            document.getElementById('harga').value = '';
            document.getElementById('status').value = '1';
            const btn = document.getElementById('btnSubmit');
            btn.textContent = 'Simpan';
            btn.name = 'tambah';
        }

        function openEdit(idbarang, jenis, nama, idsatuan, harga, status) {
            document.getElementById('modalBarangLabel').textContent = 'Edit Barang';
            document.getElementById('idbarang').value = idbarang;
            document.getElementById('jenis').value = jenis;
            document.getElementById('nama').value = nama;
            document.getElementById('idsatuan').value = idsatuan;
            document.getElementById('harga').value = harga;
            document.getElementById('status').value = status;
            const btn = document.getElementById('btnSubmit');
            btn.textContent = 'Update';
            btn.name = 'edit';
        }
    </script>
</body>
</html>
