<?php
require_once 'config/database.php';

echo "=== Data Margin Penjualan ===\n\n";

$stmt = $pdo->query("SELECT * FROM margin_penjualan ORDER BY created_at DESC LIMIT 10");
$margins = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($margins as $m) {
    echo "ID: {$m['idmargin_penjualan']} | ";
    echo "Persen: {$m['persen']} | ";
    echo "Status: {$m['status']} | ";
    echo "User ID: {$m['iduser']} | ";
    echo "Created: {$m['created_at']}\n";
}

echo "\n=== Total Records: " . count($margins) . " ===\n";
