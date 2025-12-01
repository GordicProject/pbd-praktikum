<?php
require_once 'config/database.php';

echo "=== Daftar Tabel di Database ===\n\n";

$stmt = $pdo->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach($tables as $table) {
    echo "- $table\n";
}

echo "\n=== Struktur Tabel 'user' (jika ada) ===\n";
try {
    $stmt = $pdo->query("DESCRIBE user");
    while($row = $stmt->fetch()) {
        echo "{$row['Field']} | {$row['Type']} | {$row['Key']}\n";
    }
} catch(Exception $e) {
    echo "Tabel 'user' tidak ada\n";
}

echo "\n=== Struktur Tabel 'users' (jika ada) ===\n";
try {
    $stmt = $pdo->query("DESCRIBE users");
    while($row = $stmt->fetch()) {
        echo "{$row['Field']} | {$row['Type']} | {$row['Key']}\n";
    }
} catch(Exception $e) {
    echo "Tabel 'users' tidak ada\n";
}

echo "\n=== Foreign Keys di tabel 'user' ===\n";
try {
    $stmt = $pdo->query("SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
                         FROM information_schema.KEY_COLUMN_USAGE 
                         WHERE TABLE_NAME = 'user' 
                         AND TABLE_SCHEMA = 'pbd_teori' 
                         AND REFERENCED_TABLE_NAME IS NOT NULL");
    while($row = $stmt->fetch()) {
        echo "FK: {$row['CONSTRAINT_NAME']} | {$row['COLUMN_NAME']} -> {$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']}\n";
    }
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
