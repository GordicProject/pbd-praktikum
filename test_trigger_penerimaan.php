<?php
require_once 'config/database.php';

echo "=== TEST TRIGGER: SIMULASI PENERIMAAN ===\n\n";

// Ambil data pengadaan terakhir
$stmt = $pdo->query("SELECT idpengadaan FROM pengadaan ORDER BY idpengadaan DESC LIMIT 1");
$pengadaan = $stmt->fetch();

if (!$pengadaan) {
    echo "Tidak ada data pengadaan. Buat pengadaan dulu!\n";
    exit;
}

$idpengadaan = $pengadaan['idpengadaan'];
echo "Menggunakan idpengadaan: $idpengadaan\n";

// Ambil barang pertama
$stmt = $pdo->query("SELECT idbarang FROM barang WHERE status = 1 LIMIT 1");
$barang = $stmt->fetch();
$idbarang = $barang['idbarang'];
echo "Menggunakan idbarang: $idbarang\n\n";

// Cek stok sebelum
$stmt = $pdo->query("SELECT stock FROM kartu_stok WHERE idbarang = $idbarang ORDER BY created_at DESC LIMIT 1");
$row = $stmt->fetch();
$stok_sebelum = $row ? $row['stock'] : 0;
echo "Stok sebelum: $stok_sebelum\n";

// Insert penerimaan (header)
try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("INSERT INTO penerimaan (created_at, status, iduser, idpengadaan) VALUES (NOW(), 'C', 1, ?)");
    $stmt->execute([$idpengadaan]);
    $idpenerimaan = $pdo->lastInsertId();
    echo "Penerimaan ID: $idpenerimaan berhasil dibuat\n";
    
    // Insert detail penerimaan (ini akan trigger kartu_stok)
    $jumlah = 10;
    $harga = 5000;
    $stmt = $pdo->prepare("INSERT INTO detail_penerimaan (idpenerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$idpenerimaan, $idbarang, $jumlah, $harga, $jumlah * $harga]);
    echo "Detail penerimaan berhasil, jumlah: $jumlah\n";
    
    $pdo->commit();
    
    // Cek stok sesudah
    $stmt = $pdo->query("SELECT stock FROM kartu_stok WHERE idbarang = $idbarang ORDER BY created_at DESC LIMIT 1");
    $row = $stmt->fetch();
    $stok_sesudah = $row ? $row['stock'] : 0;
    echo "Stok sesudah: $stok_sesudah\n";
    
    if ($stok_sesudah == $stok_sebelum + $jumlah) {
        echo "\n✅ TRIGGER BERFUNGSI! Stok bertambah $jumlah\n";
    } else {
        echo "\n❌ TRIGGER TIDAK BERFUNGSI! Stok tidak berubah\n";
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
