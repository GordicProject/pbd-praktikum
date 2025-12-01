<?php
require_once 'config/database.php';

echo "=== DIAGNOSTIC: CEK TRIGGER & KARTU STOK ===\n\n";

// 1. Cek trigger aktif
echo "1. TRIGGER YANG ADA:\n";
$triggers = $pdo->query("SHOW TRIGGERS")->fetchAll();
foreach ($triggers as $t) {
    echo "   ✓ {$t['Trigger']} pada tabel {$t['Table']} ({$t['Timing']} {$t['Event']})\n";
}

// 2. Cek transaksi penerimaan terakhir
echo "\n2. PENERIMAAN TERAKHIR:\n";
$stmt = $pdo->query("
    SELECT dp.*, p.created_at, b.nama as nama_barang
    FROM detail_penerimaan dp
    JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
    JOIN barang b ON dp.barang_idbarang = b.idbarang
    ORDER BY p.created_at DESC
    LIMIT 3
");
$penerimaan = $stmt->fetchAll();
foreach ($penerimaan as $d) {
    echo "   - Barang: {$d['nama_barang']} | Jumlah: {$d['jumlah_terima']} | Waktu: {$d['created_at']}\n";
}

// 3. Cek transaksi penjualan terakhir
echo "\n3. PENJUALAN TERAKHIR:\n";
$stmt = $pdo->query("
    SELECT dp.*, p.created_at, b.nama as nama_barang
    FROM detail_penjualan dp
    JOIN penjualan p ON dp.penjualan_idpenjualan = p.idpenjualan
    JOIN barang b ON dp.idbarang = b.idbarang
    ORDER BY p.created_at DESC
    LIMIT 3
");
$penjualan = $stmt->fetchAll();
foreach ($penjualan as $d) {
    echo "   - Barang: {$d['nama_barang']} | Jumlah: {$d['jumlah']} | Waktu: {$d['created_at']}\n";
}

// 4. Cek kartu stok terakhir
echo "\n4. KARTU STOK TERAKHIR (10 transaksi):\n";
$stmt = $pdo->query("
    SELECT k.*, b.nama as nama_barang
    FROM kartu_stok k
    JOIN barang b ON k.idbarang = b.idbarang
    ORDER BY k.created_at DESC
    LIMIT 10
");
$kartu = $stmt->fetchAll();

if (count($kartu) == 0) {
    echo "   ❌ KARTU STOK KOSONG! Trigger tidak jalan!\n";
} else {
    foreach ($kartu as $k) {
        $jenis = $k['jenis_transaksi'] == 'I' ? 'MASUK' : 'KELUAR';
        echo "   - [{$jenis}] {$k['nama_barang']} | Masuk: {$k['masuk']} | Keluar: {$k['keluar']} | Stock: {$k['stock']} | {$k['created_at']}\n";
    }
}

// 5. Bandingkan waktu
echo "\n5. ANALISA:\n";
if (!empty($penerimaan) && !empty($kartu)) {
    $waktu_penerimaan = strtotime($penerimaan[0]['created_at']);
    $waktu_kartu = strtotime($kartu[0]['created_at']);
    
    if ($waktu_kartu >= $waktu_penerimaan) {
        echo "   ✅ Kartu stok ter-update setelah transaksi penerimaan\n";
    } else {
        echo "   ❌ Kartu stok TIDAK ter-update! Trigger tidak jalan!\n";
    }
}

if (!empty($penjualan) && !empty($kartu)) {
    $waktu_penjualan = strtotime($penjualan[0]['created_at']);
    $waktu_kartu = strtotime($kartu[0]['created_at']);
    
    if ($waktu_kartu >= $waktu_penjualan) {
        echo "   ✅ Kartu stok ter-update setelah transaksi penjualan\n";
    } else {
        echo "   ❌ Kartu stok TIDAK ter-update! Trigger tidak jalan!\n";
    }
}

echo "\n=== SELESAI ===\n";
