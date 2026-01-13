<?php
require_once __DIR__ . '/config/database.php';
$stmt = $pdo->query("DESCRIBE transactions");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    if (in_array($r['Field'], ['status', 'delivery_status'])) {
        echo "Field: {$r['Field']} | Type: {$r['Type']}<br>";
    }
}
?>
