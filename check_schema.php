<?php
require_once 'config/database.php';
$u = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
$s = $pdo->query("SHOW COLUMNS FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);
echo "Users Cols: " . implode(', ', $u) . "\n";
echo "Suppliers Cols: " . implode(', ', $s) . "\n";
?>
