<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/database.php';

$success = '';
$error = '';

// Handle tambah penjualan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    try {
        $pdo->beginTransaction();
        
        $iduser = $_SESSION['user_id'];
        $items = json_decode($_POST['items'], true);
        
        if (empty($items)) {
            throw new Exception("Tidak ada barang yang dipilih!");
        }
        
        // Hitung subtotal
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['harga_satuan'] * $item['jumlah'];
        }
        
        // ==================== FUNCTION MySQL ====================
        // Memanggil: fn_hitung_ppn(subtotal)
        // Fungsi: Hitung PPN 11% dari subtotal
        // =========================================================
        // Hitung PPN 11% menggunakan function MySQL
        $stmt_ppn = $pdo->prepare("SELECT fn_hitung_ppn(?) as ppn");
        $stmt_ppn->execute([$subtotal]);
        $ppn = $stmt_ppn->fetchColumn();
        
        // Ambil margin aktif pertama yang lebih dari 0% (otomatis)
        $stmt_margin = $pdo->prepare("SELECT idmargin_penjualan, persen FROM margin_penjualan WHERE status = 1 AND persen > 0 ORDER BY persen ASC LIMIT 1");
        $stmt_margin->execute();
        $margin_data = $stmt_margin->fetch(PDO::FETCH_ASSOC);
        
        if (!$margin_data) {
            throw new Exception("Tidak ada margin aktif! Silakan buat margin terlebih dahulu.");
        }
        
        $idmargin = $margin_data['idmargin_penjualan'];
        $margin_persen = $margin_data['persen'];
        
        // Hitung margin dalam rupiah
        $margin_nilai = $subtotal * ($margin_persen / 100);
        
        // Total = Subtotal + Margin + PPN
        $total = $subtotal + $margin_nilai + $ppn;
        
        // Insert ke tabel penjualan dengan margin_penjualan
        $stmt = $pdo->prepare("INSERT INTO penjualan (iduser, idmargin_penjualan, subtotal_nilai, ppn, total_nilai, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$iduser, $idmargin, $subtotal, $ppn, $total]);
        $idpenjualan = $pdo->lastInsertId();
        
        // Insert detail penjualan
        $stmt_detail = $pdo->prepare("INSERT INTO detail_penjualan (penjualan_idpenjualan, idbarang, harga_satuan, jumlah, subtotal) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($items as $item) {
            $subtotal_item = $item['harga_satuan'] * $item['jumlah'];
            
            // Get stok saat ini dari kartu_stok
            $stmt_stok = $pdo->prepare("
                SELECT stock 
                FROM kartu_stok 
                WHERE idbarang = ? 
                ORDER BY created_at DESC, idkartu_stok DESC 
                LIMIT 1
            ");
            $stmt_stok->execute([$item['idbarang']]);
            $current_stock = $stmt_stok->fetchColumn();
            
            if (!$current_stock || $current_stock < $item['jumlah']) {
                throw new Exception("Stok barang tidak mencukupi! Stok tersedia: " . ($current_stock ?? 0));
            }
            
            // Insert detail penjualan (trigger akan otomatis update kartu_stok)
            $stmt_detail->execute([
                $idpenjualan,
                $item['idbarang'],
                $item['harga_satuan'],
                $item['jumlah'],
                $subtotal_item
            ]);
        }
        
        $pdo->commit();
        
        // Redirect untuk mencegah resubmit saat refresh (PRG Pattern)
        header("Location: penjualan.php?success=1&id=" . $idpenjualan);
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Handle hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'hapus') {
    try {
        $id = $_POST['id'];
        
        $pdo->beginTransaction();
        
        // Hapus detail (trigger akan otomatis kembalikan stok)
        $stmt = $pdo->prepare("DELETE FROM detail_penjualan WHERE penjualan_idpenjualan = ?");
        $stmt->execute([$id]);
        
        // Hapus header
        $stmt = $pdo->prepare("DELETE FROM penjualan WHERE idpenjualan = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        
        // Redirect untuk mencegah resubmit saat refresh
        header("Location: penjualan.php?deleted=1");
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Cek pesan dari redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $id = isset($_GET['id']) ? $_GET['id'] : '';
    $success = "Transaksi penjualan berhasil disimpan! ID: #" . $id;
}
if (isset($_GET['deleted']) && $_GET['deleted'] == 1) {
    $success = "Data penjualan berhasil dihapus dan stok dikembalikan!";
}

// Ambil data penjualan
$penjualans = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, u.username 
        FROM penjualan p
        LEFT JOIN user u ON p.iduser = u.iduser
        ORDER BY p.created_at DESC
    ");
    $penjualans = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Ambil data barang untuk form dengan stok dari kartu_stok
$barangs = [];
try {
    $stmt = $pdo->query("
        SELECT 
            b.*,
            COALESCE((
                SELECT stock 
                FROM kartu_stok 
                WHERE idbarang = b.idbarang 
                ORDER BY created_at DESC, idkartu_stok DESC 
                LIMIT 1
            ), 0) as stock
        FROM barang b
        WHERE b.status = 1
        HAVING stock > 0
        ORDER BY b.nama
    ");
    $barangs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error mengambil data barang: " . $e->getMessage();
}

// ========== MENGGUNAKAN VIEW MySQL ==========
// VIEW: v_margin_aktif (margin penjualan aktif saja)
// =============================================

// Ambil data margin aktif untuk digunakan otomatis
$margins = [];
$default_margin_persen = 0;
try {
    // Ambil margin yang lebih dari 0% (bukan margin 0%)
    $stmt = $pdo->query("SELECT * FROM v_margin_aktif WHERE persen > 0 ORDER BY persen ASC LIMIT 1");
    $margin_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($margin_data) {
        $default_margin_persen = $margin_data['persen']; // Margin pertama yang > 0%
    }
} catch (PDOException $e) {
    $error = "Error mengambil data margin: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan - Sistem Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .item-row { border-bottom: 1px solid #dee2e6; padding: 10px 0; }
        .item-row:last-child { border-bottom: none; }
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
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-cart-check"></i> Penjualan</h2>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-circle"></i> Tambah Penjualan
                </button>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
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

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead class="table-primary">
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>User</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end">Margin</th>
                                <th class="text-end">PPN (11%)</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($penjualans) > 0): ?>
                                <?php foreach($penjualans as $p): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?= $p['idpenjualan'] ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($p['username'] ?? '-') ?></td>
                                    <td class="text-end">Rp <?= number_format($p['subtotal_nilai'], 0, ',', '.') ?></td>
                                    <td class="text-end">Rp <?= number_format(($p['total_nilai'] - $p['subtotal_nilai'] - $p['ppn']), 0, ',', '.') ?></td>
                                    <td class="text-end">Rp <?= number_format($p['ppn'], 0, ',', '.') ?></td>
                                    <td class="text-end"><strong>Rp <?= number_format($p['total_nilai'], 0, ',', '.') ?></strong></td>
                                    <td class="text-center">
                                        <a href="detail_penjualan.php?id=<?= $p['idpenjualan'] ?>" class="btn btn-info btn-sm" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button class="btn btn-danger btn-sm" onclick="hapusData(<?= $p['idpenjualan'] ?>)" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                        <p class="mt-2">Belum ada data penjualan</p>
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
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Penjualan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="formTambah">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <input type="hidden" name="items" id="itemsInput">
                        
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <i class="bi bi-cart-plus"></i> Pilih Barang
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Barang</label>
                                        <select class="form-select" id="selectBarang">
                                            <option value="">-- Pilih Barang --</option>
                                            <?php foreach($barangs as $b): ?>
                                                <option value="<?= $b['idbarang'] ?>" 
                                                        data-nama="<?= htmlspecialchars($b['nama']) ?>"
                                                        data-harga="<?= $b['harga'] ?>"
                                                        data-stock="<?= $b['stock'] ?>">
                                                    <?= htmlspecialchars($b['nama']) ?> (Stok: <?= $b['stock'] ?>) - Rp <?= number_format($b['harga'], 0, ',', '.') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Jumlah</label>
                                        <input type="number" class="form-control" id="inputJumlah" min="1" value="1">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Harga Jual</label>
                                        <input type="number" class="form-control" id="inputHarga" min="0" step="1000">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">&nbsp;</label>
                                        <button type="button" class="btn btn-success w-100" onclick="tambahItem()">
                                            <i class="bi bi-plus"></i> Tambah
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-list-ul"></i> Item Penjualan</span>
                                <span id="itemCount" class="badge bg-primary">0 item</span>
                            </div>
                            <div class="card-body">
                                <div id="itemList" class="mb-3">
                                    <p class="text-muted text-center py-4">Belum ada item ditambahkan</p>
                                </div>
                                
                                <div class="border-top pt-3">
                                    <div class="row">
                                        <div class="col-md-8"></div>
                                        <div class="col-md-4">
                                            <table class="table table-sm">
                                                <tr>
                                                    <td><strong>Subtotal:</strong></td>
                                                    <td class="text-end"><strong id="displaySubtotal">Rp 0</strong></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Margin (0%):</strong></td>
                                                    <td class="text-end"><strong id="displayMargin">Rp 0</strong></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>PPN 11%:</strong></td>
                                                    <td class="text-end"><strong id="displayPPN">Rp 0</strong></td>
                                                </tr>
                                                <tr class="table-primary">
                                                    <td><strong>TOTAL:</strong></td>
                                                    <td class="text-end"><strong id="displayTotal">Rp 0</strong></td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnSimpan" disabled>
                            <i class="bi bi-save"></i> Simpan Penjualan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Form Hapus (hidden) -->
    <form method="POST" id="formHapus" style="display:none;">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id" id="hapusId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let items = [];

        // Auto-fill harga saat pilih barang
        document.getElementById('selectBarang').addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            if (selected.value) {
                document.getElementById('inputHarga').value = selected.dataset.harga;
            }
        });

        function tambahItem() {
            const select = document.getElementById('selectBarang');
            const jumlah = parseInt(document.getElementById('inputJumlah').value);
            const harga = parseInt(document.getElementById('inputHarga').value);
            
            if (!select.value) {
                alert('Pilih barang terlebih dahulu!');
                return;
            }
            
            if (!jumlah || jumlah < 1) {
                alert('Jumlah harus lebih dari 0!');
                return;
            }
            
            if (!harga || harga < 1) {
                alert('Harga harus diisi!');
                return;
            }
            
            const selected = select.options[select.selectedIndex];
            const stock = parseInt(selected.dataset.stock);
            
            if (jumlah > stock) {
                alert('Stok tidak mencukupi! Stok tersedia: ' + stock);
                return;
            }
            
            // Cek duplikat
            const existing = items.findIndex(item => item.idbarang == select.value);
            if (existing !== -1) {
                alert('Barang sudah ditambahkan! Hapus dulu jika ingin mengubah.');
                return;
            }
            
            items.push({
                idbarang: select.value,
                nama: selected.dataset.nama,
                jumlah: jumlah,
                harga_satuan: harga,
                stock: stock
            });
            
            renderItems();
            
            // Reset form
            select.value = '';
            document.getElementById('inputJumlah').value = 1;
            document.getElementById('inputHarga').value = '';
        }

        function hapusItem(index) {
            items.splice(index, 1);
            renderItems();
        }

        function renderItems() {
            const container = document.getElementById('itemList');
            
            if (items.length === 0) {
                container.innerHTML = '<p class="text-muted text-center py-4">Belum ada item ditambahkan</p>';
                document.getElementById('btnSimpan').disabled = true;
                document.getElementById('itemCount').textContent = '0 item';
            } else {
                let html = '';
                let subtotal = 0;
                
                items.forEach((item, index) => {
                    const total = item.jumlah * item.harga_satuan;
                    subtotal += total;
                    
                    html += `
                        <div class="item-row">
                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <strong>${item.nama}</strong>
                                </div>
                                <div class="col-md-2 text-center">
                                    ${item.jumlah} pcs
                                </div>
                                <div class="col-md-2 text-end">
                                    Rp ${formatNumber(item.harga_satuan)}
                                </div>
                                <div class="col-md-3 text-end">
                                    <strong>Rp ${formatNumber(total)}</strong>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-danger btn-sm" onclick="hapusItem(${index})">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                container.innerHTML = html;
                document.getElementById('btnSimpan').disabled = false;
                document.getElementById('itemCount').textContent = items.length + ' item';
                
                // Margin otomatis dari database
                const marginPersen = <?= $default_margin_persen ?>;
                const margin = subtotal * (marginPersen / 100);
                
                // Update total (Subtotal + Margin + PPN)
                const ppn = subtotal * 0.11;
                const total = subtotal + margin + ppn;
                
                document.getElementById('displaySubtotal').textContent = 'Rp ' + formatNumber(subtotal);
                document.getElementById('displayMargin').textContent = 'Rp ' + formatNumber(margin);
                document.getElementById('displayPPN').textContent = 'Rp ' + formatNumber(ppn);
                document.getElementById('displayTotal').textContent = 'Rp ' + formatNumber(total);
                
                // Update label margin dengan persentase
                document.querySelector('#displayMargin').closest('tr').querySelector('td:first-child').innerHTML = '<strong>Margin (' + marginPersen + '%):</strong>';
            }
            
            // Update hidden input
            document.getElementById('itemsInput').value = JSON.stringify(items);
        }

        function formatNumber(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        }

        function hapusData(id) {
            if (confirm('Yakin ingin menghapus data ini? Stok barang akan dikembalikan.')) {
                document.getElementById('hapusId').value = id;
                document.getElementById('formHapus').submit();
            }
        }

        // Reset saat modal ditutup
        document.getElementById('modalTambah').addEventListener('hidden.bs.modal', function() {
            items = [];
            renderItems();
            document.getElementById('selectBarang').value = '';
            document.getElementById('inputJumlah').value = 1;
            document.getElementById('inputHarga').value = '';
        });
    </script>
</body>
</html>
