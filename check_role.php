<?php
require_once 'config/database.php';

$stmt = $pdo->query("SELECT idrole, nama_role FROM role");
while($row = $stmt->fetch()) {
    echo $row['idrole'] . ' - ' . $row['nama_role'] . "\n";
}
