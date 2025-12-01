<?php
require_once 'config/database.php';

echo "========================================\n";
echo "   CEK FUNCTION, SP, TRIGGER, VIEW\n";
echo "========================================\n\n";

// 1. CEK FUNCTION
echo "=== 1. MYSQL FUNCTION ===\n";
$stmt = $pdo->query("SHOW FUNCTION STATUS WHERE Db = 'project_pbd'");
$functions = $stmt->fetchAll();
if (count($functions) > 0) {
    foreach ($functions as $f) {
        echo "✅ {$f['Name']}\n";
    }
} else {
    echo "❌ Tidak ada function\n";
}

// 2. CEK STORED PROCEDURE
echo "\n=== 2. STORED PROCEDURE (SP) ===\n";
$stmt = $pdo->query("SHOW PROCEDURE STATUS WHERE Db = 'project_pbd'");
$procedures = $stmt->fetchAll();
if (count($procedures) > 0) {
    foreach ($procedures as $p) {
        echo "✅ {$p['Name']}\n";
    }
} else {
    echo "❌ Tidak ada SP\n";
}

// 3. CEK TRIGGER
echo "\n=== 3. TRIGGER ===\n";
$stmt = $pdo->query("SHOW TRIGGERS");
$triggers = $stmt->fetchAll();
if (count($triggers) > 0) {
    foreach ($triggers as $t) {
        echo "✅ {$t['Trigger']} (Table: {$t['Table']}, Event: {$t['Event']})\n";
    }
} else {
    echo "❌ Tidak ada trigger\n";
}

// 4. CEK VIEW
echo "\n=== 4. VIEW ===\n";
$stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
$views = $stmt->fetchAll();
if (count($views) > 0) {
    foreach ($views as $v) {
        $viewName = reset($v);
        echo "✅ {$viewName}\n";
    }
} else {
    echo "❌ Tidak ada view\n";
}

echo "\n========================================\n";
echo "   RINGKASAN\n";
echo "========================================\n";
echo "Function  : " . count($functions) . " item\n";
echo "SP        : " . count($procedures) . " item\n";
echo "Trigger   : " . count($triggers) . " item\n";
echo "View      : " . count($views) . " item\n";
echo "========================================\n";
