<?php
require_once 'config/database.php';

// Update margin persen untuk testing
$pdo->exec("UPDATE margin_penjualan SET persen = 15.50 WHERE idmargin_penjualan = 6");
$pdo->exec("UPDATE margin_penjualan SET persen = 20.00 WHERE idmargin_penjualan = 5");
$pdo->exec("UPDATE margin_penjualan SET persen = 10.25 WHERE idmargin_penjualan = 4");

echo "Updated margin data:\n";
$stmt = $pdo->query("SELECT idmargin_penjualan, persen, status FROM margin_penjualan WHERE idmargin_penjualan IN (4,5,6)");
while($row = $stmt->fetch()) {
    echo "ID: {$row['idmargin_penjualan']} | Persen: {$row['persen']}% | Status: {$row['status']}\n";
}
