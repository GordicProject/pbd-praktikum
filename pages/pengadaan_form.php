<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

// Ambil data vendor dan barang
$vendors = $pdo->query("SELECT * FROM vendor WHERE status='A'")->fetchAll();
$barangs = $pdo->query("
    SELECT b.*, s.nama_satuan 
    FROM barang b 
    JOIN satuan s ON b.idsatuan = s.idsatuan 
    WHERE b.status = 1
")->fetchAll();

// PROSES SIMPAN PENGADAAN - MENGGUNAKAN STORED PROCEDURE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    try {
        $pdo->beginTransaction();

        $vendor_id = $_POST['vendor_idvendor'];
        $user_id   = $_SESSION['user_id'];
        $status    = 'A'; // A = Pending (belum ada penerimaan)

        $idbarangs     = $_POST['idbarang'];
        $jumlahs       = $_POST['jumlah'];
        $harga_satuans = $_POST['harga_satuan'];

        // 1. Hitung grand_subtotal di sisi server (jaga-jaga jika JS dimanipulasi)
        $grand_subtotal = 0;
        for ($i = 0; $i < count($idbarangs); $i++) {
            if (!empty($idbarangs[$i]) && $jumlahs[$i] > 0) {
                $grand_subtotal += $jumlahs[$i] * $harga_satuans[$i];
            }
        }

        if ($grand_subtotal <= 0) {
            throw new Exception("Detail barang tidak valid. Minimal 1 barang dengan jumlah > 0.");
        }

        // 2. Siapkan INOUT variable untuk idpengadaan
        $pdo->exec("SET @p_idpengadaan = 0;");

        // ==================== STORED PROCEDURE ====================
        // 3. Panggil SP: sp_simpan_pengadaan_dan_detail
        // Fungsi: Insert ke tabel pengadaan & detail_pengadaan
        // ==========================================================
        $stmt = $pdo->prepare("
            CALL sp_simpan_pengadaan_dan_detail(
                ?, ?, ?, ?, ?, ?, ?, @p_idpengadaan
            )
        ");

        // 4. Loop setiap baris detail, panggil SP
        for ($i = 0; $i < count($idbarangs); $i++) {
            if (!empty($idbarangs[$i]) && $jumlahs[$i] > 0) {
                $stmt->execute([
                    $user_id,          // p_user_id
                    $vendor_id,        // p_vendor_id
                    $status,           // p_status
                    $grand_subtotal,   // p_grand_subtotal
                    $idbarangs[$i],    // p_idbarang
                    $jumlahs[$i],      // p_jumlah
                    $harga_satuans[$i] // p_harga
                ]);
            }
        }

        // 5. (Opsional) ambil idpengadaan hasil insert
        $row = $pdo->query("SELECT @p_idpengadaan AS idpengadaan")->fetch(PDO::FETCH_ASSOC);
        // $idpengadaan_final = $row['idpengadaan']; // kalau mau dipakai

        $pdo->commit();
        header("Location: pengadaan.php");
        exit;

    } catch (Exception $e) {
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
    <title>Form Pengadaan - Sistem Inventory</title>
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
                    <i class="bi bi-person-circle"></i> <?= $_SESSION['username'] ?>
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-cart-plus"></i> Form Pengadaan Barang</h2>
            <a href="pengadaan.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" id="formPengadaan">
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Informasi Pengadaan</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label>Vendor</label>
                                <select name="vendor_idvendor" class="form-select" required>
                                    <option value="">-- Pilih Vendor --</option>
                                    <?php foreach($vendors as $v): ?>
                                        <option value="<?= $v['idvendor'] ?>"><?= $v['nama_vendor'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>User</label>
                                <input type="text" class="form-control" value="<?= $_SESSION['username'] ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">Total Pembayaran</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label>Subtotal</label>
                                <input type="number" name="subtotal_nilai" id="subtotal" class="form-control" readonly required>
                            </div>
                            <div class="mb-3">
                                <label>PPN (11%)</label>
                                <input type="number" name="ppn" id="ppn" class="form-control" readonly required>
                            </div>
                            <div class="mb-3">
                                <label>Total</label>
                                <input type="number" name="total_nilai" id="total" class="form-control" readonly required>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5>Detail Barang</h5>
                    <button type="button" class="btn btn-sm btn-success" onclick="tambahBaris()">
                        <i class="bi bi-plus"></i> Tambah Baris
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="tabelBarang">
                            <thead class="table-light">
                                <tr>
                                    <th width="40%">Barang</th>
                                    <th width="15%">Harga Satuan</th>
                                    <th width="15%">Jumlah</th>
                                    <th width="20%">Subtotal</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <select name="idbarang[]" class="form-select barang-select" onchange="updateHarga(this)">
                                            <option value="">-- Pilih Barang --</option>
                                            <?php foreach($barangs as $b): ?>
                                                <option value="<?= $b['idbarang'] ?>" data-harga="<?= $b['harga '] ?>">
                                                    <?= $b['nama'] ?> (<?= $b['nama_satuan'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="number" name="harga_satuan[]" class="form-control harga-input" onkeyup="hitungSubtotal(this)"></td>
                                    <td><input type="number" name="jumlah[]" class="form-control jumlah-input" onkeyup="hitungSubtotal(this)" min="1"></td>
                                    <td><input type="number" class="form-control subtotal-input" readonly></td>
                                    <td><button type="button" class="btn btn-sm btn-danger" onclick="hapusBaris(this)"><i class="bi bi-trash"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" name="simpan" class="btn btn-primary btn-lg">
                    <i class="bi bi-save"></i> Simpan Pengadaan
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function tambahBaris() {
        let tbody = document.querySelector('#tabelBarang tbody');
        let baris = tbody.rows[0].cloneNode(true);
        baris.querySelectorAll('input, select').forEach(el => el.value = '');
        tbody.appendChild(baris);
    }

    function hapusBaris(btn) {
        let tbody = document.querySelector('#tabelBarang tbody');
        if (tbody.rows.length > 1) {
            btn.closest('tr').remove();
            hitungTotal();
        }
    }

    function updateHarga(select) {
        let tr = select.closest('tr');
        let harga = select.options[select.selectedIndex].dataset.harga || 0;
        tr.querySelector('.harga-input').value = harga;
        hitungSubtotal(select);
    }

    function hitungSubtotal(el) {
        let tr = el.closest('tr');
        let harga = parseFloat(tr.querySelector('.harga-input').value) || 0;
        let jumlah = parseFloat(tr.querySelector('.jumlah-input').value) || 0;
        let subtotal = harga * jumlah;
        tr.querySelector('.subtotal-input').value = subtotal;
        hitungTotal();
    }

    function hitungTotal() {
        let subtotal = 0;
        document.querySelectorAll('.subtotal-input').forEach(el => {
            subtotal += parseFloat(el.value) || 0;
        });
        let ppn = subtotal * 0.11;
        let total = subtotal + ppn;

        document.getElementById('subtotal').value = Math.round(subtotal);
        document.getElementById('ppn').value = Math.round(ppn);
        document.getElementById('total').value = Math.round(total);
    }
    </script>
</body>
</html>
