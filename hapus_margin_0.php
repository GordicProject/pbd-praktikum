<?php
require_once 'config/database.php';

echo "=== HAPUS MARGIN PENJUALAN DENGAN PERSEN 0% ===\n\n";

try {
    $pdo->beginTransaction();
    
    // 1. Hapus detail_penjualan dulu (karena FK ke penjualan)
    echo "Step 1: Hapus detail_penjualan yang terkait...\n";
    $stmt = $pdo->prepare("DELETE FROM detail_penjualan WHERE penjualan_idpenjualan IN (SELECT idpenjualan FROM penjualan WHERE idmargin_penjualan IN (35, 36, 37, 38, 39, 40, 41))");
    $stmt->execute();
    echo "Deleted " . $stmt->rowCount() . " detail_penjualan\n\n";
    
    // 2. Hapus penjualan yang terkait margin 0%
    echo "Step 2: Hapus penjualan yang terkait...\n";
    $stmt = $pdo->prepare("DELETE FROM penjualan WHERE idmargin_penjualan IN (35, 36, 37, 38, 39, 40, 41)");
    $stmt->execute();
    echo "Deleted " . $stmt->rowCount() . " penjualan\n\n";
    
    // 3. Hapus margin yang persen = 0
    echo "Step 3: Hapus margin dengan persen 0%...\n";
    $stmt = $pdo->prepare("DELETE FROM margin_penjualan WHERE idmargin_penjualan IN (35, 36, 37, 38, 39, 40, 41)");
    $stmt->execute();
    echo "Berhasil menghapus " . $stmt->rowCount() . " record margin\n\n";
    
    $pdo->commit();
    
    // Tampilkan sisa data
    echo "=== DATA MARGIN SETELAH DIHAPUS ===\n\n";
    $stmt = $pdo->query("SELECT * FROM margin_penjualan ORDER BY idmargin_penjualan");
    $margins = $stmt->fetchAll();
    
    if (count($margins) > 0) {
        foreach ($margins as $m) {
            $status = $m['status'] == 1 ? 'Aktif' : 'Nonaktif';
            echo "ID: {$m['idmargin_penjualan']} | Persen: {$m['persen']}% | Status: $status\n";
        }
    } else {
        echo "Tidak ada data margin\n";
    }
    
    echo "\n=== SELESAI ===\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
