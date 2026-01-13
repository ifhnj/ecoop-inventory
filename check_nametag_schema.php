<?php
require_once __DIR__ . '/config/database.php';
$stmt = $pdo->query("DESCRIBE nametag_orders");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "Field: {$r['Field']} | Type: {$r['Type']}<br>";
}
?>
